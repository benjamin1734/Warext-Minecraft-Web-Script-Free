<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Install;

use InvalidArgumentException;
use PDO;
use PDOException;
use RuntimeException;
use Warext\MinecraftWeb\Database\MigrationRunner;
use Warext\MinecraftWeb\Security\AppKeyCipher;
use Warext\MinecraftWeb\Support\Env;
use Warext\MinecraftWeb\Support\RuntimeRequirements;

final class Installer
{
    /** @var list<string> */
    private array $requiredExtensions = RuntimeRequirements::REQUIRED_EXTENSIONS;

    public function __construct(private readonly string $basePath)
    {
    }

    /** @return array<string,bool> */
    public function requirements(): array
    {
        $checks = [
            'PHP 8.4.26+ (8.4) veya PHP 8.5.11+' =>
                PHP_VERSION_ID >= 80511 || (PHP_VERSION_ID >= 80426 && PHP_VERSION_ID < 80500),
        ];

        foreach ($this->requiredExtensions as $extension) {
            $checks['ext-' . $extension] = extension_loaded($extension);
        }

        return $checks;
    }

    /** @return array<string,bool> */
    public function permissionChecks(): array
    {
        return [
            'project root writable for .env' =>
                is_file($this->basePath . '/.env')
                    ? is_readable($this->basePath . '/.env')
                    : $this->canWriteDirectory($this->basePath),
            'storage writable' =>
                $this->canWriteDirectory($this->basePath . '/storage'),
            'storage/logs writable' =>
                $this->canWriteDirectory($this->basePath . '/storage/logs'),
            'storage/cache writable' =>
                $this->canWriteDirectory($this->basePath . '/storage/cache'),
            'storage/sessions writable' =>
                $this->canWriteDirectory($this->basePath . '/storage/sessions'),
            'migrations readable' =>
                is_dir($this->basePath . '/database/migrations')
                && is_readable($this->basePath . '/database/migrations'),
            'VERSION readable' =>
                is_file($this->basePath . '/VERSION')
                && is_readable($this->basePath . '/VERSION'),
        ];
    }

    /**
     * Check the operation the installer and runtime need, instead of trusting
     * a permission-bit check that can disagree with hosting ACLs or mounts.
     */
    private function canWriteDirectory(string $directory): bool
    {
        if (!is_dir($directory) || !is_writable($directory)) {
            return false;
        }

        try {
            $probe = rtrim($directory, '/\\') . '/.warext-write-check-' . bin2hex(random_bytes(8));
        } catch (\Throwable) {
            return false;
        }

        $handle = @fopen($probe, 'x');
        if ($handle === false) {
            return false;
        }

        $written = false;
        try {
            $written = fwrite($handle, 'ok') === 2 && fflush($handle);
        } finally {
            fclose($handle);
            if (is_file($probe) && !@unlink($probe)) {
                $written = false;
            }
        }

        return $written;
    }

    /**
     * @param array<string,string> $database
     * @return array{
     *   driver:string,
     *   version:string,
     *   supported:bool,
     *   table_count:int,
     *   schema_empty:bool,
     *   schema_compatible:bool,
     *   schema_mode:string,
     *   schema_conflicts:list<string>,
     *   site:array<string,string>
     * }
     */
    public function testDatabase(array $database): array
    {
        $this->validateDatabaseInput($database);

        try {
            $pdo = $this->connect($database);
            $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
            $supported = $this->serverVersionSupported($version);

            $statement = $pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?'
            );
            $statement->execute([$database['db_database']]);
            $tableCount = (int) $statement->fetchColumn();
            $schemaEmpty = $tableCount === 0;
            $existingWarext = !$schemaEmpty
                && $this->isCompatibleWarextSchema($pdo);
            $incompleteWarext = !$schemaEmpty && !$existingWarext
                && $this->isRecoverableUnseededWarextSchema($pdo);
            $conflicts = $schemaEmpty || $existingWarext || $incompleteWarext
                ? []
                : $this->warextTableConflicts($pdo);
            $schemaCompatible = $schemaEmpty
                || $existingWarext
                || $incompleteWarext
                || $conflicts === [];
            $existingSite = $schemaCompatible && !$schemaEmpty
                && ($existingWarext || $incompleteWarext)
                    ? $this->readSiteSettings($pdo)
                : [];

            return [
                'driver' => str_contains(strtolower($version), 'mariadb')
                    ? 'MariaDB'
                    : 'MySQL',
                'version' => $version,
                'supported' => $supported,
                'table_count' => $tableCount,
                'schema_empty' => $schemaEmpty,
                'schema_compatible' => $schemaCompatible,
                'schema_mode' => $schemaEmpty
                    ? 'fresh'
                    : ($existingWarext
                        ? 'existing_warext'
                        : ($incompleteWarext
                            ? 'incomplete_warext'
                            : ($schemaCompatible
                                ? 'fresh_shared_database'
                                : 'unsupported'))),
                'schema_conflicts' => $conflicts,
                'site' => $existingSite,
            ];
        } catch (PDOException) {
            throw new RuntimeException(
                'Database connection failed. Verify host, port, database name, username and password.'
            );
        }
    }

    /** @param array<string,string> $site */
    public function validateSiteInput(array $site): void
    {
        $name = trim($site['site_name'] ?? '');
        $url = trim($site['site_url'] ?? '');
        $locale = trim($site['site_locale'] ?? 'tr_TR');
        $timezone = trim($site['site_timezone'] ?? 'Europe/Istanbul');

        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            throw new InvalidArgumentException(
                'Site name must be between 2 and 100 characters.'
            );
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('Site URL is invalid.');
        }

        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $localHosts = ['localhost', '127.0.0.1', '::1'];

        if ($scheme !== 'https' && !in_array($host, $localHosts, true)) {
            throw new InvalidArgumentException(
                'Production site URL must use HTTPS.'
            );
        }

        if (!preg_match('/^[a-z]{2}_[A-Z]{2}$/', $locale)) {
            throw new InvalidArgumentException(
                'Locale must use a format such as tr_TR or en_US.'
            );
        }

        if (!in_array($timezone, timezone_identifiers_list(), true)) {
            throw new InvalidArgumentException('Selected timezone is invalid.');
        }
    }

    /** @param array<string,string> $admin */
    public function validateAdminInput(array $admin): void
    {
        $username = trim($admin['admin_username'] ?? '');
        $email = strtolower(trim($admin['admin_email'] ?? ''));
        $password = $admin['admin_password'] ?? '';

        if (!preg_match('/^[A-Za-z0-9_]{3,32}$/', $username)) {
            throw new InvalidArgumentException(
                'Admin username must be 3-32 characters and contain only letters, numbers or underscore.'
            );
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Admin email is invalid.');
        }

        if (
            strlen($password) < 12
            || !preg_match('/[A-Za-z]/', $password)
            || !preg_match('/\d/', $password)
        ) {
            throw new InvalidArgumentException(
                'Admin password must be at least 12 characters and contain letters and numbers.'
            );
        }
    }

    /**
     * Executes installer phases 9-14 after the wizard collected phases 1-8.
     *
     * @param array<string,string> $input
     * @return array{
     *   migrations:list<string>,
     *   phases:array<string,bool>,
     *   health:array<string,bool>,
     *   version:string
     * }
     */
    public function install(array $input): array
    {
        $lockPath = $this->basePath . '/storage/installed.lock';
        $envPath = $this->basePath . '/.env';

        if (is_file($lockPath)) {
            throw new RuntimeException('Installation is already locked.');
        }

        $existingEnvironment = is_file($envPath);

        $failedRequirements = array_keys(array_filter(
            $this->requirements(),
            static fn(bool $passed): bool => !$passed
        ));
        if ($failedRequirements !== []) {
            throw new RuntimeException(
                'Server requirements are not satisfied: '
                . implode(', ', $failedRequirements)
            );
        }

        $failedPermissions = array_keys(array_filter(
            $this->permissionChecks(),
            static fn(bool $passed): bool => !$passed
        ));
        if ($failedPermissions !== []) {
            throw new RuntimeException(
                'Required files or directories are not writable/readable: '
                . implode(', ', $failedPermissions)
            );
        }

        $database = $this->databaseSlice($input);
        $site = $this->siteSlice($input);
        $databaseCheck = $this->testDatabase($database);

        if (!$databaseCheck['supported']) {
            throw new RuntimeException(
                'Database server version is not supported.'
            );
        }

        if (!$databaseCheck['schema_compatible']) {
            throw new RuntimeException(
                'Target database is not empty and is not a compatible Warext installation. No data was changed.'
            );
        }

        $existingWarext = $databaseCheck['schema_mode'] === 'existing_warext';
        $incompleteWarext = $databaseCheck['schema_mode'] === 'incomplete_warext';
        $freshSchema = in_array(
            $databaseCheck['schema_mode'],
            ['fresh', 'fresh_shared_database'],
            true
        );
        $freshInstallWithExistingEnvironment = $existingEnvironment && $freshSchema;
        $freshInstallNeedsConfirmation = $freshSchema
            && ($existingEnvironment || $databaseCheck['schema_mode'] === 'fresh_shared_database');
        if (
            $freshInstallNeedsConfirmation
            && ($input['fresh_install_confirmed'] ?? '') !== '1'
        ) {
            throw new RuntimeException(
                'Confirm the Warext installation. Existing non-Warext tables and their data will be preserved; no existing tables will be deleted.'
            );
        }

        if ($existingWarext) {
            $site = $databaseCheck['site'];
        }
        $this->validateSiteInput($site);
        $admin = $existingWarext ? [] : $this->adminSlice($input);
        $appKey = trim($input['existing_app_key'] ?? '');
        if ($existingWarext) {
            if ($existingEnvironment) {
                $environment = new Env($envPath);
                $environment->load();
                $this->assertEnvironmentDatabaseMatches($environment, $database);
                $configuredAppKey = trim($environment->get('APP_KEY', '') ?? '');
                if ($configuredAppKey === '') {
                    throw new RuntimeException(
                        'The existing .env file does not contain APP_KEY. Configuration and database data were left unchanged.'
                    );
                }
                if ($appKey !== '' && !hash_equals($configuredAppKey, $appKey)) {
                    throw new InvalidArgumentException(
                        'The entered APP_KEY does not match the existing .env file.'
                    );
                }
                $appKey = $configuredAppKey;
            } elseif ($appKey === '') {
                throw new InvalidArgumentException(
                    'Enter the APP_KEY from the existing installation .env file to preserve access to encrypted settings.'
                );
            }
        } elseif ($incompleteWarext && $existingEnvironment) {
            $environment = new Env($envPath);
            $environment->load();
            $this->assertEnvironmentDatabaseMatches($environment, $database);
            $appKey = trim($environment->get('APP_KEY', '') ?? '');
        } elseif ($freshInstallWithExistingEnvironment) {
            $environment = new Env($envPath);
            $environment->load();
            $appKey = trim($environment->get('APP_KEY', '') ?? '');
        }
        if (!$existingWarext) {
            $this->validateAdminInput($admin);
        }

        $pdo = $this->connect($database);
        if ($existingWarext) {
            $this->assertExistingAppKey($pdo, $appKey);
        }
        $phases = [
            'migrations' => false,
            'seed' => false,
            'app_key' => false,
            'environment' => false,
            'installation_lock' => false,
            'final_health' => false,
        ];

        $envWritten = false;
        $originalEnvironment = null;
        if ($freshInstallWithExistingEnvironment) {
            $originalEnvironment = file_get_contents($envPath);
            if (!is_string($originalEnvironment)) {
                throw new RuntimeException('Unable to safely read the existing .env file. No data was changed.');
            }
        }
        $lockWritten = false;

        try {
            $runner = new MigrationRunner(
                $pdo,
                $this->basePath . '/database/migrations'
            );
            $applied = $runner->migrate();
            $phases['migrations'] = true;

            if (!$existingWarext) {
                $this->seedEssentialRecords($pdo, $site, $admin);
                $phases['seed'] = true;
            }

            if (!$existingWarext && $appKey === '') {
                $appKey = 'base64:' . base64_encode(random_bytes(32));
            }
            $phases['app_key'] = true;

            if (
                !$existingEnvironment
                || $freshInstallWithExistingEnvironment
                || ($incompleteWarext && $appKey === '')
            ) {
                $this->writeEnvironment(
                    $database,
                    $site,
                    $appKey,
                    $freshInstallWithExistingEnvironment || $incompleteWarext
                );
                $envWritten = true;
            }
            $phases['environment'] = true;

            $this->writeInstallationLock($lockPath);
            $lockWritten = true;
            $phases['installation_lock'] = true;

            $health = $this->finalHealth($pdo);
            $phases['final_health'] = !in_array(false, $health, true);

            if (!$phases['final_health']) {
                throw new RuntimeException(
                    'Final installer health check failed.'
                );
            }

            return [
                'migrations' => $applied,
                'phases' => $phases,
                'health' => $health,
                'version' => trim(
                    (string) file_get_contents($this->basePath . '/VERSION')
                ),
            ];
        } catch (\Throwable $exception) {
            if ($lockWritten) {
                @unlink($lockPath);
            }

            if ($envWritten) {
                if (is_string($originalEnvironment)) {
                    $this->restoreEnvironment($originalEnvironment);
                } else {
                    @unlink($envPath);
                }
            }

            // Never drop tables on installer failure. MySQL DDL can commit
            // independently; leaving migration state intact permits a safe
            // retry and protects data if the target changed during install.

            throw $exception;
        }
    }

    /** @param array<string,string> $database */
    public static function seedDefaultCommunityContent(
        PDO $pdo,
        int $userId = 0
    ): void {
        if ($userId < 1) {
            $userId = (int) $pdo->query(
                'SELECT id FROM users ORDER BY id LIMIT 1'
            )->fetchColumn();
        }

        if ($userId < 1) {
            return;
        }

        $announcementCount = (int) $pdo->query(
            'SELECT COUNT(*) FROM content_announcements'
        )->fetchColumn();
        if ($announcementCount === 0) {
            $announcement = $pdo->prepare(
                'INSERT IGNORE INTO content_announcements
                    (author_user_id, slug, title, body_html, level, status,
                     starts_at, published_at)
                 VALUES (?, ?, ?, ?, ?, "published", UTC_TIMESTAMP(), UTC_TIMESTAMP())'
            );
            $announcement->execute([
                $userId,
                'demo-topluluk-etkinligi',
                'Topluluk etkinliği başladı',
                '<p>Yeni sezon duyuruları ve gelişmeler için topluluğa katıl.</p>',
                'info',
            ]);
        }
    }

    private function connect(array $database): PDO
    {
        return new PDO(
            sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $database['db_host'],
                (int) $database['db_port'],
                $database['db_database']
            ),
            $database['db_username'],
            $database['db_password'] ?? '',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }

    /** @param array<string,string> $database */
    private function validateDatabaseInput(array $database): void
    {
        foreach (
            ['db_host', 'db_port', 'db_database', 'db_username']
            as $key
        ) {
            if (trim($database[$key] ?? '') === '') {
                throw new InvalidArgumentException(
                    "Missing database field: {$key}"
                );
            }
        }

        $port = filter_var(
            $database['db_port'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 65535]]
        );

        if ($port === false) {
            throw new InvalidArgumentException(
                'Database port is invalid.'
            );
        }

        foreach (['db_host', 'db_database'] as $key) {
            $value = $database[$key] ?? '';
            if (preg_match('/[;\x00-\x1F\x7F]/', $value)) {
                throw new InvalidArgumentException(
                    "Unsafe database field: {$key}"
                );
            }
        }
    }

    private function serverVersionSupported(string $version): bool
    {
        if (!preg_match('/(\d+\.\d+(?:\.\d+)?)/', $version, $matches)) {
            return false;
        }

        if (str_contains(strtolower($version), 'mariadb')) {
            return version_compare($matches[1], '10.6.0', '>=');
        }

        return version_compare($matches[1], '8.0.0', '>=');
    }

    /**
     * @param array<string,string> $site
     * @param array<string,string> $admin
     */
    private function seedEssentialRecords(
        PDO $pdo,
        array $site,
        array $admin
    ): void {
        $pdo->beginTransaction();

        try {
            $pdo->prepare(
                'INSERT IGNORE INTO roles (role_key, name) VALUES (?, ?)'
            )->execute(['administrator', 'Administrator']);

            $permissions = [
                'admin.access',
                'users.view',
                'users.edit',
                'users.ban',
                'store.products.manage',
                'orders.manage',
                'payments.view',
                'settings.manage',
                'themes.manage',
                'updates.manage',
                'backups.manage',
            ];

            $permissionInsert = $pdo->prepare(
                'INSERT IGNORE INTO permissions (permission_key, description) VALUES (?, ?)'
            );

            foreach ($permissions as $permission) {
                $permissionInsert->execute(
                    [$permission, 'Core permission']
                );
            }

            $publicId = strtoupper(
                substr(bin2hex(random_bytes(16)), 0, 26)
            );

            $user = $pdo->prepare(
                'INSERT INTO users (
                    public_id,
                    username,
                    email,
                    password_hash,
                    email_verified_at
                 ) VALUES (?, ?, ?, ?, UTC_TIMESTAMP())'
            );

            $user->execute([
                $publicId,
                trim($admin['admin_username']),
                strtolower(trim($admin['admin_email'])),
                password_hash(
                    $admin['admin_password'],
                    PASSWORD_DEFAULT
                ),
            ]);

            $userId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                "INSERT INTO wallets (user_id, currency, balance_minor)
                 VALUES (?, 'TRY', 0)"
            )->execute([$userId]);

            $roleId = (int) $pdo->query(
                "SELECT id FROM roles
                 WHERE role_key = 'administrator'
                 LIMIT 1"
            )->fetchColumn();
            if ($roleId < 1) {
                throw new RuntimeException('Unable to find or create the administrator role.');
            }

            $pdo->prepare(
                'INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)'
            )->execute([$userId, $roleId]);

            $permissionIds = $pdo->query(
                'SELECT id FROM permissions'
            )->fetchAll(PDO::FETCH_COLUMN);

            $link = $pdo->prepare(
                'INSERT IGNORE INTO role_permissions (
                    role_id,
                    permission_id
                 ) VALUES (?, ?)'
            );

            foreach ($permissionIds as $permissionId) {
                $link->execute([$roleId, (int) $permissionId]);
            }

            $setting = $pdo->prepare(
                'INSERT INTO settings (
                    setting_group,
                    setting_key,
                    setting_value
                 ) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );

            $setting->execute(
                ['site', 'name', trim($site['site_name'])]
            );
            $setting->execute(
                ['site', 'url', rtrim(trim($site['site_url']), '/')]
            );
            $setting->execute(
                ['site', 'locale', trim($site['site_locale'])]
            );
            $setting->execute(
                ['site', 'timezone', trim($site['site_timezone'])]
            );

            $pdo->prepare(
                'INSERT INTO modules (
                    module_key,
                    name,
                    version,
                    enabled,
                    metadata
                 ) VALUES (?, ?, ?, 1, ?)
                 ON DUPLICATE KEY UPDATE
                    version = VALUES(version), enabled = 1, metadata = VALUES(metadata)'
            )->execute([
                'core',
                'Warext Core',
                trim(
                    (string) file_get_contents(
                        $this->basePath . '/VERSION'
                    )
                ),
                json_encode(
                    ['required' => true],
                    JSON_THROW_ON_ERROR
                ),
            ]);

            self::seedDefaultCommunityContent($pdo, $userId);

            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @param array<string,string> $database
     * @param array<string,string> $site
     */
    private function writeEnvironment(
        array $database,
        array $site,
        string $appKey,
        bool $preserveExisting = false
    ): void {
        $escape = static fn(string $value): string =>
            '"' . addcslashes($value, "\\\"\r\n") . '"';
        $siteUrl = rtrim(trim($site['site_url']), '/');
        $secureSession = strtolower(
            (string) parse_url($siteUrl, PHP_URL_SCHEME)
        ) === 'https';

        $lines = [
            'APP_ENV=production',
            'APP_DEBUG=false',
            'APP_URL=' . $escape($siteUrl),
            'APP_KEY=' . $escape($appKey),
            'DISCORD_CLIENT_ID=""',
            'DISCORD_CLIENT_SECRET=""',
            'DISCORD_REDIRECT_URI=""',
            'DISCORD_LOGIN_REDIRECT_URI=""',
            'GOOGLE_CLIENT_ID=""',
            'GOOGLE_CLIENT_SECRET=""',
            'GOOGLE_REDIRECT_URI=""',
            '',
            'DB_HOST=' . $escape($database['db_host']),
            'DB_PORT=' . (int) $database['db_port'],
            'DB_DATABASE=' . $escape($database['db_database']),
            'DB_USERNAME=' . $escape($database['db_username']),
            'DB_PASSWORD=' . $escape($database['db_password'] ?? ''),
            'DB_CHARSET=utf8mb4',
            '',
            'SESSION_NAME=warext_session',
            'SESSION_SECURE=' . ($secureSession ? 'true' : 'false'),
            'SESSION_SAME_SITE=Lax',
            '',
        ];

        if ($preserveExisting) {
            $existing = file_get_contents($this->basePath . '/.env');
            if (!is_string($existing)) {
                throw new RuntimeException('Unable to read the existing environment file.');
            }

            $overrides = [];
            foreach ($lines as $line) {
                if (preg_match('/^([A-Z][A-Z0-9_]*)=(.*)$/', $line, $matches) === 1) {
                    $overrides[$matches[1]] = $matches[2];
                }
            }
            $preservedKeys = [];
            foreach (preg_split('/\r\n|\r|\n/', $existing) ?: [] as $line) {
                if (preg_match('/^\s*([A-Z][A-Z0-9_]*)\s*=/', $line, $matches) === 1) {
                    $preservedKeys[$matches[1]] = true;
                }
            }
            foreach ([
                'APP_ENV',
                'APP_DEBUG',
                'DISCORD_CLIENT_ID',
                'DISCORD_CLIENT_SECRET',
                'DISCORD_REDIRECT_URI',
                'DISCORD_LOGIN_REDIRECT_URI',
                'GOOGLE_CLIENT_ID',
                'GOOGLE_CLIENT_SECRET',
                'GOOGLE_REDIRECT_URI',
                'SESSION_NAME',
                'SESSION_SAME_SITE',
            ] as $integrationKey) {
                if (isset($preservedKeys[$integrationKey])) {
                    unset($overrides[$integrationKey]);
                }
            }
            $updated = [];
            $written = [];
            foreach (preg_split('/\r\n|\r|\n/', $existing) ?: [] as $line) {
                if (preg_match('/^\s*([A-Z][A-Z0-9_]*)\s*=/', $line, $matches) === 1) {
                    $key = $matches[1];
                    if (isset($overrides[$key])) {
                        if (!isset($written[$key])) {
                            $updated[] = $key . '=' . $overrides[$key];
                            $written[$key] = true;
                        }
                        continue;
                    }
                }
                $updated[] = $line;
            }
            foreach ($overrides as $key => $value) {
                if (!isset($written[$key])) {
                    $updated[] = $key . '=' . $value;
                }
            }
            $lines = $updated;
        }

        $content = implode(PHP_EOL, $lines);

        $target = $this->basePath . '/.env';
        $temp = $this->basePath
            . '/.env.installing-'
            . bin2hex(random_bytes(6));

        if (file_put_contents($temp, $content, LOCK_EX) === false) {
            throw new RuntimeException(
                'Unable to write temporary environment file.'
            );
        }

        @chmod($temp, 0600);

        if (!rename($temp, $target)) {
            @unlink($temp);
            throw new RuntimeException(
                'Unable to finalize environment file.'
            );
        }
    }

    private function restoreEnvironment(string $content): void
    {
        $target = $this->basePath . '/.env';
        $temp = $this->basePath . '/.env.restore-' . bin2hex(random_bytes(6));
        if (file_put_contents($temp, $content, LOCK_EX) === false) {
            throw new RuntimeException('Installer failed and the previous .env could not be restored.');
        }
        @chmod($temp, 0600);
        if (!rename($temp, $target)) {
            @unlink($temp);
            throw new RuntimeException('Installer failed and the previous .env could not be restored.');
        }
    }

    private function writeInstallationLock(string $lockPath): void
    {
        $lockData = json_encode(
            [
                'product' => 'warext-minecraft-web-script-free',
                'installed_at' => gmdate('c'),
                'version' => trim(
                    (string) file_get_contents(
                        $this->basePath . '/VERSION'
                    )
                ),
            ],
            JSON_PRETTY_PRINT
                | JSON_UNESCAPED_SLASHES
                | JSON_THROW_ON_ERROR
        );

        if (
            file_put_contents(
                $lockPath,
                $lockData . PHP_EOL,
                LOCK_EX
            ) === false
        ) {
            throw new RuntimeException(
                'Unable to create installation lock.'
            );
        }

        @chmod($lockPath, 0600);
    }

    /** @return array<string,bool> */
    private function finalHealth(PDO $pdo): array
    {
        return [
            'env_present' =>
                is_file($this->basePath . '/.env'),
            'lock_present' =>
                is_file($this->basePath . '/storage/installed.lock'),
            'database_ping' =>
                (int) $pdo->query('SELECT 1')->fetchColumn() === 1,
            'migration_recorded' =>
                (int) $pdo->query(
                    'SELECT COUNT(*) FROM schema_migrations'
                )->fetchColumn() > 0,
            'admin_created' =>
                (int) $pdo->query(
                    "SELECT COUNT(*)
                     FROM users u
                     JOIN user_roles ur ON ur.user_id = u.id
                     JOIN roles r ON r.id = ur.role_id
                     WHERE r.role_key = 'administrator'"
                )->fetchColumn() > 0,
            'site_seeded' =>
                (int) $pdo->query(
                    "SELECT COUNT(*)
                     FROM settings
                     WHERE setting_group = 'site'
                     AND setting_key IN (
                        'name',
                        'url',
                        'locale',
                        'timezone'
                     )"
                )->fetchColumn() === 4,
        ];
    }

    private function isCompatibleWarextSchema(PDO $pdo): bool
    {
        try {
            $requiredTables = [
                'schema_migrations', 'settings', 'modules', 'users',
                'roles', 'permissions', 'role_permissions', 'user_roles',
            ];
            $statement = $pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.tables
                 WHERE table_schema = DATABASE() AND table_name = ?'
            );
            foreach ($requiredTables as $table) {
                $statement->execute([$table]);
                if ((int) $statement->fetchColumn() !== 1) {
                    return false;
                }
            }

            $migration = $pdo->prepare(
                'SELECT 1 FROM schema_migrations
                 WHERE migration = ? LIMIT 1'
            );
            $migration->execute(['20260923_000001_core']);
            if (!$migration->fetchColumn()) {
                return false;
            }

            $admin = (int) $pdo->query(
                "SELECT COUNT(*) FROM users u
                 JOIN user_roles ur ON ur.user_id = u.id
                 JOIN roles r ON r.id = ur.role_id
                 WHERE r.role_key = 'administrator'"
            )->fetchColumn();
            $siteValues = (int) $pdo->query(
                "SELECT COUNT(*) FROM settings
                 WHERE setting_group = 'site'
                 AND setting_key IN ('name','url','locale','timezone')"
            )->fetchColumn();

            return $admin > 0 && $siteValues === 4;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Recognize an interrupted first installation after migrations have
     * created the Warext schema. Baseline role/permission/settings rows may
     * already exist; only user identity rows must be empty before first-admin
     * setup can resume safely.
     */
    private function isRecoverableUnseededWarextSchema(PDO $pdo): bool
    {
        try {
            $requiredTables = [
                'schema_migrations', 'settings', 'modules', 'users',
                'roles', 'permissions', 'role_permissions', 'user_roles',
            ];
            $tableCheck = $pdo->prepare(
                'SELECT 1 FROM information_schema.tables
                 WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1'
            );
            foreach ($requiredTables as $table) {
                $tableCheck->execute([$table]);
                if (!$tableCheck->fetchColumn()) {
                    return false;
                }
            }

            $migration = $pdo->prepare(
                'SELECT 1 FROM schema_migrations
                 WHERE migration = ? LIMIT 1'
            );
            $migration->execute(['20260923_000001_core']);
            if (!$migration->fetchColumn()) {
                return false;
            }

            foreach (['users', 'user_roles'] as $table) {
                $tableCheck->execute([$table]);
                if (!$tableCheck->fetchColumn()) {
                    return false;
                }
                $count = (int) $pdo->query(
                    'SELECT COUNT(*) FROM `' . $table . '`'
                )->fetchColumn();
                if ($count !== 0) {
                    return false;
                }
            }

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Return existing tables that collide with tables owned by Warext migrations.
     * Foreign tables can safely coexist when no names overlap; migrations only
     * create Warext tables and never remove or modify unrelated tables.
     *
     * @return list<string>
     */
    private function warextTableConflicts(PDO $pdo): array
    {
        $ownedTables = array_fill_keys(
            array_map('strtolower', $this->warextOwnedTableNames()),
            true
        );

        $statement = $pdo->query(
            'SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE()'
        );
        $conflicts = [];
        foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $table) {
            $name = (string) $table;
            if (isset($ownedTables[strtolower($name)])) {
                $conflicts[] = $name;
            }
        }
        sort($conflicts, SORT_STRING | SORT_FLAG_CASE);

        return $conflicts;
    }

    /** @return list<string> */
    private function warextOwnedTableNames(): array
    {
        $ownedTables = ['schema_migrations'];
        $migrationPath = $this->basePath . '/database/migrations';
        foreach (glob($migrationPath . '/*.php') ?: [] as $file) {
            $contents = file_get_contents($file);
            if (!is_string($contents)) {
                continue;
            }
            if (preg_match_all(
                '/\\bCREATE\\s+TABLE\\s+(?:IF\\s+NOT\\s+EXISTS\\s+)?`?([a-zA-Z0-9_]+)`?/i',
                $contents,
                $matches
            ) > 0) {
                array_push($ownedTables, ...$matches[1]);
            }
        }

        return array_values(array_unique($ownedTables));
    }

    /** @return array<string,string> */
    private function readSiteSettings(PDO $pdo): array
    {
        $rows = $pdo->query(
            "SELECT setting_key, setting_value FROM settings
             WHERE setting_group = 'site'
             AND setting_key IN ('name','url','locale','timezone')"
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        return [
            'site_name' => (string) ($rows['name'] ?? ''),
            'site_url' => (string) ($rows['url'] ?? ''),
            'site_locale' => (string) ($rows['locale'] ?? 'tr_TR'),
            'site_timezone' => (string) ($rows['timezone'] ?? 'Europe/Istanbul'),
        ];
    }

    private function assertExistingAppKey(PDO $pdo, string $appKey): void
    {
        try {
            $cipher = new AppKeyCipher($appKey);
            $encryptedValues = [];

            if ($this->tableExists($pdo, 'payment_gateways')) {
                foreach ($pdo->query(
                    'SELECT gateway_key, encrypted_secrets
                     FROM payment_gateways
                     WHERE encrypted_secrets IS NOT NULL
                     AND encrypted_secrets <> \'\''
                )->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $encryptedValues[] = [
                        (string) $row['encrypted_secrets'],
                        'payment.gateway.' . (string) $row['gateway_key'] . '.secrets',
                    ];
                }
            }

            if ($this->tableExists($pdo, 'webhooks')) {
                foreach ($pdo->query(
                    'SELECT encrypted_url, encrypted_secret FROM webhooks'
                )->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    foreach ([
                        [$row['encrypted_url'] ?? null, 'integration.webhook.url'],
                        [$row['encrypted_secret'] ?? null, 'integration.webhook.secret'],
                    ] as [$value, $context]) {
                        if (is_string($value) && $value !== '') {
                            $encryptedValues[] = [$value, $context];
                        }
                    }
                }
            }

            if ($this->tableExists($pdo, 'minecraft_servers')) {
                foreach ($pdo->query(
                    'SELECT rcon_password_encrypted
                     FROM minecraft_servers
                     WHERE rcon_password_encrypted <> \'\''
                )->fetchAll(PDO::FETCH_COLUMN) as $value) {
                    if (is_string($value) && $value !== '') {
                        $encryptedValues[] = [$value, 'warext:minecraft:rcon:v1'];
                    }
                }
            }

            foreach ($encryptedValues as [$value, $context]) {
                $cipher->decrypt($value, $context);
            }
        } catch (\Throwable $exception) {
            throw new InvalidArgumentException(
                'APP_KEY could not unlock existing encrypted settings. Verify it against the previous installation; no database data was changed.',
                0,
                $exception
            );
        }
    }

    /** @param array<string,string> $database */
    private function assertEnvironmentDatabaseMatches(
        Env $environment,
        array $database
    ): void {
        $configuredHost = trim($environment->get('DB_HOST', '') ?? '');
        $configuredPort = trim($environment->get('DB_PORT', '') ?? '3306');
        $configuredDatabase = trim($environment->get('DB_DATABASE', '') ?? '');
        $configuredUsername = trim($environment->get('DB_USERNAME', '') ?? '');
        $configuredPassword = $environment->get('DB_PASSWORD', '') ?? '';

        $matches = strcasecmp($configuredHost, trim($database['db_host'])) === 0
            && (int) $configuredPort === (int) $database['db_port']
            && hash_equals($configuredDatabase, trim($database['db_database']))
            && hash_equals($configuredUsername, trim($database['db_username']))
            && hash_equals($configuredPassword, (string) ($database['db_password'] ?? ''));

        if (!$matches) {
            throw new RuntimeException(
                'The selected database connection does not match the existing .env file. No database data or configuration was changed.'
            );
        }
    }

    private function tableExists(PDO $pdo, string $table): bool
    {
        $statement = $pdo->prepare(
            'SELECT 1 FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1'
        );
        $statement->execute([$table]);

        return (bool) $statement->fetchColumn();
    }

    /**
     * @param array<string,string> $input
     * @return array<string,string>
     */
    private function databaseSlice(array $input): array
    {
        return [
            'db_host' => $input['db_host'] ?? '',
            'db_port' => $input['db_port'] ?? '',
            'db_database' => $input['db_database'] ?? '',
            'db_username' => $input['db_username'] ?? '',
            'db_password' => $input['db_password'] ?? '',
        ];
    }

    /**
     * @param array<string,string> $input
     * @return array<string,string>
     */
    private function siteSlice(array $input): array
    {
        return [
            'site_name' => $input['site_name'] ?? '',
            'site_url' => $input['site_url'] ?? '',
            'site_locale' => $input['site_locale'] ?? 'tr_TR',
            'site_timezone' =>
                $input['site_timezone'] ?? 'Europe/Istanbul',
        ];
    }

    /**
     * @param array<string,string> $input
     * @return array<string,string>
     */
    private function adminSlice(array $input): array
    {
        return [
            'admin_username' => $input['admin_username'] ?? '',
            'admin_email' => $input['admin_email'] ?? '',
            'admin_password' => $input['admin_password'] ?? '',
        ];
    }
}
