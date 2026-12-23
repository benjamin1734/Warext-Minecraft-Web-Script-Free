<?php
declare(strict_types=1);

use Warext\MinecraftWeb\Install\Installer;
use Warext\MinecraftWeb\Install\WizardState;

$basePath = dirname(__DIR__);

require_once $basePath . '/runtime-compatibility.php';
require_once $basePath . '/bootstrap/error-logging.php';

$autoload = $basePath . '/vendor/autoload.php';

require_once is_file($autoload)
    ? $autoload
    : $basePath . '/bootstrap/autoload.php';

if (is_file($basePath . '/storage/installed.lock')) {
    http_response_code(403);
    exit(
        'Kurulum kilitli. Yükleyiciye yeniden erişmeniz gerekiyorsa yalnızca '
        . 'bilinçli olarak CLI kilit açma komutunu kullanın.'
    );
}

require_once $basePath . '/install/storage-directories.php';
warextPrepareInstallStorage($basePath);

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (
        isset($_SERVER['HTTPS'])
        && is_string($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== ''
        && $_SERVER['HTTPS'] !== 'off'
    );

    session_name('warext_installer');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$installer = new Installer($basePath);
$installerErrors = [
    'Installer CSRF validation failed.' => 'Oturum doğrulaması başarısız oldu. Sayfayı yenileyip tekrar deneyin.',
    'You must accept the installation notice to continue.' => 'Devam etmek için kurulum bilgilendirmesini onaylayın.',
    'Server requirements are not satisfied.' => 'Sunucu gereksinimleri karşılanmıyor.',
    'Required files/directories are not writable or readable.' => 'Gerekli dosya veya klasör izinleri uygun değil.',
    'Database server version is not supported.' => 'Veritabanı sunucusu sürümü desteklenmiyor.',
    'Database preflight no longer passes. No existing data was changed.' => 'Veritabanı son kontrolü başarısız oldu. Mevcut veriler değiştirilmedi.',
    'Invalid installer action or step.' => 'Kurulum adımı geçersiz. Sayfayı yenileyip tekrar deneyin.',
    'Database connection failed. Verify host, port, database name, username and password.' => 'Veritabanına bağlanılamadı. Sunucu, port, veritabanı adı, kullanıcı adı ve parolayı kontrol edin.',
    'Site name must be between 2 and 100 characters.' => 'Site adı 2 ile 100 karakter arasında olmalıdır.',
    'Site URL is invalid.' => 'Site adresi geçersiz.',
    'Production site URL must use HTTPS.' => 'Canlı site adresi HTTPS kullanmalıdır.',
    'Locale must use a format such as tr_TR or en_US.' => 'Dil biçimi tr_TR veya en_US gibi olmalıdır.',
    'Selected timezone is invalid.' => 'Seçilen saat dilimi geçersiz.',
    'Admin username must be 3-32 characters and contain only letters, numbers or underscore.' => 'Yönetici kullanıcı adı 3-32 karakter olmalı; yalnızca harf, rakam ve alt çizgi içerebilir.',
    'Admin email is invalid.' => 'Yönetici e-posta adresi geçersiz.',
    'Admin password must be at least 12 characters and contain letters and numbers.' => 'Yönetici parolası en az 12 karakter olmalı ve harf ile rakam içermelidir.',
    'Database port is invalid.' => 'Veritabanı portu geçersiz.',
    'Missing database field: db_host' => 'Veritabanı sunucusu alanı boş bırakılamaz.',
    'Missing database field: db_port' => 'Veritabanı portu alanı boş bırakılamaz.',
    'Missing database field: db_database' => 'Veritabanı adı alanı boş bırakılamaz.',
    'Missing database field: db_username' => 'Veritabanı kullanıcı adı alanı boş bırakılamaz.',
    'Unsafe database field: db_host' => 'Veritabanı sunucusu alanında geçersiz karakter var.',
    'Unsafe database field: db_database' => 'Veritabanı adı alanında geçersiz karakter var.',
    'Target database is not empty and is not a compatible Warext installation. No data was changed.' => 'Hedef veritabanı boş değil ve uyumlu bir Warext kurulumu değil. Hiçbir veri değiştirilmedi.',
    'An existing .env file was found, but the selected database is not a compatible Warext installation. No configuration or database data was changed.' => 'Mevcut .env dosyası bulundu ancak seçilen veritabanı uyumlu bir Warext kurulumu değil. Yapılandırma ve veritabanı verileri değiştirilmedi.',
    'The selected database is empty. Confirm the fresh installation to update only the .env site/database settings; other environment settings and the existing APP_KEY will be preserved.' => 'Seçilen veritabanı boş. Temiz kurulumu onaylarsanız .env içindeki yalnızca site/veritabanı ayarları güncellenir; diğer ortam ayarları ve mevcut APP_KEY korunur.',
    'Confirm the Warext installation. Existing non-Warext tables and their data will be preserved; no existing tables will be deleted.' => 'Warext kurulumunu onaylayın. Warext dışındaki mevcut tablolar ve verileri korunur; hiçbir mevcut tablo silinmez.',
    'Confirm that the selected database is empty and that you want to initialize a new Warext installation.' => 'Seçilen veritabanının boş olduğunu ve yeni Warext kurulumu başlatmak istediğinizi onaylayın.',
    'The existing .env file does not contain APP_KEY. Configuration and database data were left unchanged.' => 'Mevcut .env dosyasında APP_KEY bulunamadı. Yapılandırma ve veritabanı verileri değiştirilmedi.',
    'The entered APP_KEY does not match the existing .env file.' => 'Girilen APP_KEY mevcut .env dosyasıyla eşleşmiyor.',
    'Enter the APP_KEY from the existing installation .env file to preserve access to encrypted settings.' => 'Şifreli ayarlara erişimi korumak için mevcut kurulumun .env dosyasındaki APP_KEY değerini girin.',
    'Final installer health check failed.' => 'Kurulum son sağlık kontrolü başarısız oldu.',
    'Unable to write temporary environment file.' => 'Geçici ortam yapılandırma dosyası yazılamadı.',
    'Unable to finalize environment file.' => 'Ortam yapılandırma dosyası tamamlanamadı.',
    'Unable to create installation lock.' => 'Kurulum kilidi oluşturulamadı.',
    'The selected database connection does not match the existing .env file. No database data or configuration was changed.' => 'Seçilen veritabanı bağlantısı mevcut .env dosyasıyla eşleşmiyor. Veritabanı ve yapılandırma değiştirilmedi.',
];
$genericInstallerError = 'Kurulum tamamlanamadı; mevcut veriler korundu. Bu ekrandaki tanılama kodunu storage/logs/php-error.log içinde, bulunmuyorsa storage/logs/installer-diagnostics.log veya hosting PHP hata günlüğünde arayın.';
$translateInstallerError = static function (string $message) use (
    $installerErrors,
    $genericInstallerError
): string {
    $diagnosticPrefixes = [
        'Server requirements are not satisfied: ' => [
            'title' => 'Eksik sunucu gereksinimleri',
            'labels' => [
                'ext-pdo_mysql' => 'pdo_mysql PHP eklentisi',
                'ext-mbstring' => 'mbstring PHP eklentisi',
                'ext-curl' => 'curl PHP eklentisi',
                'ext-intl' => 'intl PHP eklentisi',
                'ext-fileinfo' => 'fileinfo PHP eklentisi',
                'ext-openssl' => 'openssl PHP eklentisi',
                'ext-sodium' => 'sodium PHP eklentisi',
                'ext-gd' => 'gd PHP eklentisi',
                'ext-zip' => 'zip PHP eklentisi',
                'ext-json' => 'json PHP eklentisi',
            ],
        ],
        'Required files or directories are not writable/readable: ' => [
            'title' => 'Eksik dosya veya klasör izinleri',
            'labels' => [
                'project root writable for .env' => '.env için proje ana dizini yazılabilir değil',
                'storage writable' => 'storage yazılabilir değil',
                'storage/logs writable' => 'storage/logs yazılabilir değil',
                'storage/cache writable' => 'storage/cache yazılabilir değil',
                'storage/sessions writable' => 'storage/sessions yazılabilir değil',
                'migrations readable' => 'database/migrations okunabilir değil',
                'VERSION readable' => 'VERSION okunabilir değil',
            ],
        ],
    ];

    foreach ($diagnosticPrefixes as $prefix => $diagnostic) {
        if (!str_starts_with($message, $prefix)) {
            continue;
        }

        $checks = explode(', ', substr($message, strlen($prefix)));
        $labels = array_map(
            static fn(string $check): string =>
                $diagnostic['labels'][$check] ?? $check,
            $checks
        );

        return $diagnostic['title'] . ': ' . implode('; ', $labels) . '.';
    }

    return $installerErrors[$message] ?? $genericInstallerError;
};
$logInstallerFailure = static function (Throwable $exception) use ($warextWriteLog): ?string {
    try {
        $reference = strtoupper(bin2hex(random_bytes(6)));
        $written = $warextWriteLog('Installer failure', $exception->getMessage(), [
            'reference' => $reference,
            'exception' => $exception::class,
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
        ]);

        return $written ? $reference : null;
    } catch (Throwable) {
        return null;
    }
};
$state = WizardState::fromSession(
    $_SESSION['_warext_installer_state'] ?? null
);

$error = null;
$result = null;
$databaseCheck = null;

if (
    !isset($_SESSION['_warext_installer_csrf'])
    || !is_string($_SESSION['_warext_installer_csrf'])
) {
    $_SESSION['_warext_installer_csrf'] = bin2hex(
        random_bytes(32)
    );
}

/** @var string $csrf */
$csrf = $_SESSION['_warext_installer_csrf'];

$requestedStep = filter_input(
    INPUT_GET,
    'step',
    FILTER_VALIDATE_INT
);

$step = is_int($requestedStep)
    ? max(1, min($requestedStep, $state->step()))
    : $state->step();

$postString = static function (
    string $key,
    string $default = ''
): string {
    $value = $_POST[$key] ?? $default;

    return is_string($value) ? $value : $default;
};

$redirectTo = static function (int $nextStep): never {
    header('Location: ?step=' . $nextStep, true, 303);
    exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        $token = $postString('_csrf');

        if (!hash_equals($csrf, $token)) {
            throw new RuntimeException(
                'Installer CSRF validation failed.'
            );
        }

        $action = $postString('action');

        if ($step === 1 && $action === 'next') {
            $state->advanceTo(2);
        } elseif ($step === 2 && $action === 'next') {
            if ($postString('accept_notice') !== '1') {
                throw new RuntimeException(
                    'You must accept the installation notice to continue.'
                );
            }

            $state->advanceTo(3);
        } elseif ($step === 3 && $action === 'next') {
            if (
                in_array(
                    false,
                    $installer->requirements(),
                    true
                )
            ) {
                throw new RuntimeException(
                    'Server requirements are not satisfied.'
                );
            }

            $state->advanceTo(4);
        } elseif ($step === 4 && $action === 'next') {
            if (
                in_array(
                    false,
                    $installer->permissionChecks(),
                    true
                )
            ) {
                throw new RuntimeException(
                    'Required files/directories are not writable or readable.'
                );
            }

            $state->advanceTo(5);
        } elseif (
            $step === 5
            && $action === 'database'
        ) {
            $database = [
                'db_host' => trim(
                    $postString('db_host', '127.0.0.1')
                ),
                'db_port' => trim(
                    $postString('db_port', '3306')
                ),
                'db_database' => trim(
                    $postString('db_database')
                ),
                'db_username' => trim(
                    $postString('db_username')
                ),
                'db_password' => $postString(
                    'db_password'
                ),
            ];

            $check = $installer->testDatabase(
                $database
            );

            if (!$check['supported']) {
                throw new RuntimeException(
                    'Database server version is not supported.'
                );
            }

            if (!$check['schema_compatible']) {
                throw new RuntimeException(
                    'Veritabanı boş değil ve uyumlu bir Warext kurulumu olarak doğrulanamadı. Veriye dokunulmadı.'
                );
            }

            $state->setDatabase($database);
            $state->advanceTo(6);
        } elseif ($step === 6 && $action === 'next') {
            $databaseCheck = $installer->testDatabase(
                $state->database()
            );

            if (
                !$databaseCheck['supported']
                || !$databaseCheck['schema_compatible']
            ) {
                throw new RuntimeException(
                    'Database preflight no longer passes. No existing data was changed.'
                );
            }

            $state->advanceTo(7);
        } elseif ($step === 7 && $action === 'site') {
            $currentDatabaseCheck = $installer->testDatabase(
                $state->database()
            );
            if (!$currentDatabaseCheck['supported'] || !$currentDatabaseCheck['schema_compatible']) {
                throw new RuntimeException('Database preflight no longer passes. No existing data was changed.');
            }
            $siteInput = $currentDatabaseCheck['schema_mode'] === 'existing_warext'
                ? $currentDatabaseCheck['site']
                : [
                'site_name' => trim(
                    $postString(
                        'site_name',
                        'Warext Minecraft Web Script'
                    )
                ),
                'site_url' => rtrim(
                    trim($postString('site_url')),
                    '/'
                ),
                'site_locale' => trim(
                    $postString('site_locale', 'tr_TR')
                ),
                'site_timezone' => trim(
                    $postString(
                        'site_timezone',
                        'Europe/Istanbul'
                    )
                ),
                ];

            $installer->validateSiteInput(
                $siteInput
            );
            $state->setSite($siteInput);
            $state->advanceTo(8);
        } elseif ($step === 8 && $action === 'admin') {
            $currentDatabaseCheck = $installer->testDatabase(
                $state->database()
            );
            if (!$currentDatabaseCheck['supported'] || !$currentDatabaseCheck['schema_compatible']) {
                throw new RuntimeException('Database preflight no longer passes. No existing data was changed.');
            }
            if ($currentDatabaseCheck['schema_mode'] === 'existing_warext') {
                $existingAppKey = $postString('existing_app_key');
                if (trim($existingAppKey) === '' && !is_file($basePath . '/.env')) {
                    throw new RuntimeException(
                        'Eski kurulumun .env dosyasındaki APP_KEY değerini girin; bu, şifreli ayarların okunabilmesi için gereklidir.'
                    );
                }
                $state->setAdmin(['existing_app_key' => $existingAppKey]);
                $state->advanceTo(9);
            } else {
            $admin = [
                'admin_username' => trim(
                    $postString('admin_username')
                ),
                'admin_email' => strtolower(
                    trim($postString('admin_email'))
                ),
                'admin_password' => $postString(
                    'admin_password'
                ),
            ];

            $freshInstallConfirmed = $postString('fresh_install_confirmed');
            $freshInstallNeedsConfirmation = in_array(
                $currentDatabaseCheck['schema_mode'],
                ['fresh', 'fresh_shared_database'],
                true
            ) && (
                is_file($basePath . '/.env')
                || $currentDatabaseCheck['schema_mode'] === 'fresh_shared_database'
            );
            if ($freshInstallNeedsConfirmation && $freshInstallConfirmed !== '1') {
                throw new RuntimeException(
                    'Confirm the Warext installation. Existing non-Warext tables and their data will be preserved; no existing tables will be deleted.'
                );
            }
            if ($freshInstallNeedsConfirmation) {
                $admin['fresh_install_confirmed'] = $freshInstallConfirmed;
            }

            $installer->validateAdminInput($admin);
            $state->setAdmin($admin);
            $state->advanceTo(9);
            }
        } elseif ($step === 9 && $action === 'install') {
            $result = $installer->install(
                $state->allInput()
            );

            $state->clearSensitive();
            $_SESSION['_warext_installer_csrf'] = bin2hex(
                random_bytes(32)
            );
        } else {
            throw new RuntimeException(
                'Invalid installer action or step.'
            );
        }

        $_SESSION['_warext_installer_state'] =
            $state->toSession();

        if ($result === null) {
            $redirectTo($state->step());
        }
    } catch (Throwable $exception) {
        $reference = null;
        if ($step === 9 && ($action ?? null) === 'install') {
            $reference = $logInstallerFailure($exception);
        }
        $error = $translateInstallerError($exception->getMessage());
        if ($reference !== null && $error === $genericInstallerError) {
            $error .= ' Tanılama kodu: ' . $reference . '.';
        }
        $_SESSION['_warext_installer_state'] =
            $state->toSession();
    }
}

if (in_array($step, [6, 7, 8, 9], true) && $databaseCheck === null) {
    try {
        $database = $state->database();

        if ($database !== []) {
            $databaseCheck = $installer->testDatabase(
                $database
            );
        }
    } catch (Throwable $exception) {
        $reference = null;
        if ($step === 9) {
            $reference = $logInstallerFailure($exception);
        }
        $error = $translateInstallerError($exception->getMessage());
        if ($reference !== null && $error === $genericInstallerError) {
            $error .= ' Tanılama kodu: ' . $reference . '.';
        }
    }
}

$requirements = $installer->requirements();
$permissions = $installer->permissionChecks();
$site = $state->site();
$hasExistingEnvironment = is_file($basePath . '/.env');
$freshInstallWithExistingEnvironment = $hasExistingEnvironment
    && in_array(
        ($databaseCheck['schema_mode'] ?? ''),
        ['fresh', 'fresh_shared_database'],
        true
    );
$freshInstallNeedsConfirmation = in_array(
    ($databaseCheck['schema_mode'] ?? ''),
    ['fresh', 'fresh_shared_database'],
    true
) && (
    $hasExistingEnvironment
    || ($databaseCheck['schema_mode'] ?? '') === 'fresh_shared_database'
);

$escape = static fn(string $value): string =>
    htmlspecialchars(
        $value,
        ENT_QUOTES,
        'UTF-8'
    );

$labels = [
    1 => 'Hoş geldiniz',
    2 => 'Bilgilendirme',
    3 => 'PHP',
    4 => 'Dosya izinleri',
    5 => 'Veritabanı',
    6 => 'Bağlantı testi',
    7 => 'Site bilgileri',
    8 => 'Yönetici hesabı',
    9 => 'Kurulum',
    10 => 'Başlangıç kayıtları',
    11 => 'APP_KEY',
    12 => '.env',
    13 => 'Kurulum kilidi',
    14 => 'Son kontrol',
];

$requirementLabel = static function (string $name): string {
    if (str_starts_with($name, 'ext-')) {
        return 'PHP ' . substr($name, 4) . ' uzantısı';
    }

    return $name;
};

$permissionLabels = [
    'project root writable for .env' => 'Proje ana dizini .env için yazılabilir',
    'storage writable' => 'storage yazılabilir',
    'storage/logs writable' => 'storage/logs yazılabilir',
    'storage/cache writable' => 'storage/cache yazılabilir',
    'storage/sessions writable' => 'storage/sessions yazılabilir',
    'migrations readable' => 'Migration dosyaları okunabilir',
    'VERSION readable' => 'Sürüm dosyası okunabilir',
];
$healthLabels = [
    'env_present' => '.env dosyası hazır',
    'lock_present' => 'Kurulum kilidi hazır',
    'database_ping' => 'Veritabanı bağlantısı çalışıyor',
    'migration_recorded' => 'Migration kaydı bulundu',
    'admin_created' => 'Yönetici hesabı hazır',
    'site_seeded' => 'Site ayarları hazır',
];


$activeStep = $result !== null ? 14 : $step;
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta
    name="viewport"
    content="width=device-width,initial-scale=1"
>
<title>Warext Minecraft Web Script — Kurulum</title>
<style>
:root{font-family:Inter,ui-sans-serif,system-ui,sans-serif;color-scheme:dark;background:#08111f;color:#e8eef8}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;background:radial-gradient(circle at top,#14213a 0,#08111f 42%);padding:28px 16px}
main{max-width:980px;margin:auto;background:rgba(13,24,43,.96);border:1px solid #263957;border-radius:22px;box-shadow:0 24px 80px #0007;overflow:hidden}
header{padding:28px 30px;border-bottom:1px solid #263957}
header h1{margin:0 0 6px;font-size:clamp(24px,4vw,36px)}
header p{margin:0;color:#9fb0c7}
section{padding:28px 30px}
.progress{display:grid;grid-template-columns:repeat(7,1fr);gap:8px;list-style:none;margin:0;padding:18px 30px;background:#0a1527;border-bottom:1px solid #263957}
.progress li{font-size:11px;color:#7589a5;display:flex;align-items:center;gap:6px;min-width:0}
.progress span{display:grid;place-items:center;width:22px;height:22px;border-radius:50%;background:#1b2a42;flex:0 0 auto}
.progress .done,.progress .active{color:#dce9fa}
.progress .done span{background:#166534}
.progress .active span{background:#2563eb}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px}
.checks{display:grid;gap:8px}
.check{padding:11px 13px;border:1px solid #2b3d59;border-radius:10px;background:#0b1729}
.ok{color:#86efac}
.bad{color:#fca5a5}
.notice{padding:14px 16px;border:1px solid #334a6c;border-radius:12px;background:#101f35;margin:14px 0}
.notice.bad{border-color:#7f1d1d}
.notice.ok{border-color:#166534}
label{display:grid;gap:7px;color:#cbd8e8;font-weight:600}
input,select{width:100%;padding:12px;border-radius:10px;border:1px solid #354a68;background:#081321;color:#f8fafc;outline:none}
input:focus,select:focus{border-color:#60a5fa}
.actions{display:flex;gap:10px;justify-content:flex-end;margin-top:22px}
button,a.button{border:0;border-radius:10px;padding:12px 18px;font-weight:750;background:#2563eb;color:white;text-decoration:none;cursor:pointer}
button:disabled{opacity:.45;cursor:not-allowed}
.summary{display:grid;gap:9px}
.summary div{padding:12px;border-radius:10px;background:#0a1527;border:1px solid #273a55}
small,code{color:#9fb0c7}
@media(max-width:760px){
    .progress{grid-template-columns:repeat(4,1fr);padding:14px}
    .progress li{font-size:0}
    .progress li span{font-size:11px}
    header,section{padding:22px 18px}
}
</style>
</head>
<body>
<main>
<header>
    <h1>Warext Minecraft Web Script</h1>
    <p>Güvenli temiz kurulum sihirbazı · PHP 8.4.26+ (8.4) veya PHP 8.5.11+</p>
</header>
<ol class="progress">
<?php foreach ($labels as $number => $label): ?>
<?php
$class = $number < $activeStep
    ? 'done'
    : ($number === $activeStep ? 'active' : '');
?>
<li class="<?= $class ?>">
    <span><?= $number ?></span><?= $escape($label) ?>
</li>
<?php endforeach; ?>
</ol>
<section>
<?php if ($error !== null): ?>
<div class="notice bad">
    <strong>Hata:</strong> <?= $escape($error) ?>
</div>
<?php endif; ?>

<?php if ($result !== null): ?>
<h2>14. Son sağlık kontrolü</h2>
<div class="notice ok">
    <strong>Kurulum tamamlandı.</strong>
    <?= $escape($result['phases']['seed'] ? 'Başlangıç kayıtları oluşturuldu' : 'Mevcut kayıtlar korundu') ?>,
    yapılandırma yazıldı ve installer kilitlendi.
</div>
<div class="checks">
<?php foreach ($result['health'] as $name => $passed): ?>
<div class="check <?= $passed ? 'ok' : 'bad' ?>">
    <?= $passed ? '✓' : '✗' ?> <?= $escape($healthLabels[$name] ?? $name) ?>
</div>
<?php endforeach; ?>
</div>
<p>
    <small>
        Sürüm: <?= $escape($result['version']) ?>
        · Uygulanan migration: <?= count($result['migrations']) ?>
    </small>
</p>
<div class="actions">
    <a class="button" href="/">Siteyi aç</a>
</div>

<?php elseif ($step === 1): ?>
<h2>1. Hoş geldiniz</h2>
<p>
    Bu sihirbaz yeni kurulum yapabilir veya migration geçmişiyle doğrulanan
    Warext veritabanını mevcut kayıtları koruyarak güncelleyebilir.
</p>
<form method="post">
    <input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>">
    <input type="hidden" name="action" value="next">
    <div class="actions"><button>Başla</button></div>
</form>

<?php elseif ($step === 2): ?>
<h2>2. Lisans ve gereksinim bilgilendirmesi</h2>
<div class="notice">
    Bu proje bağımsız clean-room implementasyondur.
    Production ortamı HTTPS, PHP 8.4.26+ (8.4) veya PHP 8.5.11+ ve desteklenen
    MySQL/MariaDB sürümü gerektirir.
</div>
<form method="post">
    <input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>">
    <input type="hidden" name="action" value="next">
    <label>
        <span>
            <input
                type="checkbox"
                name="accept_notice"
                value="1"
                required
                style="width:auto"
            >
            Kurulum koşullarını ve mevcut Warext verilerinin korunacağını anladım.
        </span>
    </label>
    <div class="actions"><button>Devam</button></div>
</form>

<?php elseif ($step === 3): ?>
<h2>3. PHP ve uzantılar</h2>
<div class="checks">
<?php foreach ($requirements as $name => $passed): ?>
<div class="check <?= $passed ? 'ok' : 'bad' ?>">
    <?= $passed ? '✓' : '✗' ?> <?= $escape($requirementLabel($name)) ?>
</div>
<?php endforeach; ?>
</div>
<form method="post">
    <input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>">
    <input type="hidden" name="action" value="next">
    <div class="actions">
        <button
            <?= in_array(false, $requirements, true)
                ? 'disabled'
                : '' ?>
        >Devam</button>
    </div>
</form>

<?php elseif ($step === 4): ?>
<h2>4. Dosya ve klasör izinleri</h2>
<div class="checks">
<?php foreach ($permissions as $name => $passed): ?>
<div class="check <?= $passed ? 'ok' : 'bad' ?>">
    <?= $passed ? '✓' : '✗' ?> <?= $escape($permissionLabels[$name] ?? $name) ?>
</div>
<?php endforeach; ?>
</div>
<form method="post">
    <input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>">
    <input type="hidden" name="action" value="next">
    <div class="actions">
        <button
            <?= in_array(false, $permissions, true)
                ? 'disabled'
                : '' ?>
        >Devam</button>
    </div>
</form>

<?php elseif ($step === 5): ?>
<h2>5. Veritabanı bağlantı bilgileri</h2>
<form method="post" autocomplete="off">
    <input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>">
    <input type="hidden" name="action" value="database">
    <div class="grid">
        <label>
            Veritabanı sunucusu
            <input name="db_host" value="127.0.0.1" required>
        </label>
        <label>
            Veritabanı portu
            <input
                name="db_port"
                value="3306"
                inputmode="numeric"
                required
            >
        </label>
        <label>
            Veritabanı adı
            <input name="db_database" required>
        </label>
        <label>
            Veritabanı kullanıcısı
            <input name="db_username" required>
        </label>
        <label>
            Veritabanı parolası
            <input
                type="password"
                name="db_password"
                autocomplete="new-password"
            >
        </label>
    </div>
    <p>
        <small>
            Parola doğrulama sonrasında ekrana geri yazdırılmaz.
        </small>
    </p>
    <div class="actions">
        <button>Bağlantıyı Test Et</button>
    </div>
</form>

<?php elseif ($step === 6): ?>
<h2>6. Veritabanı bağlantı testi</h2>
<?php if ($databaseCheck !== null): ?>
<div class="summary">
    <div>
        <strong>Sunucu:</strong>
        <?= $escape($databaseCheck['driver']) ?>
        <?= $escape($databaseCheck['version']) ?>
    </div>
    <div>
        <strong>Sürüm desteği:</strong>
        <span class="<?= $databaseCheck['supported'] ? 'ok' : 'bad' ?>">
            <?= $databaseCheck['supported']
                ? 'Uygun'
                : 'Desteklenmiyor' ?>
        </span>
    </div>
    <div>
        <strong>Şema:</strong>
        <span class="<?= $databaseCheck['schema_compatible'] ? 'ok' : 'bad' ?>">
            <?= $databaseCheck['schema_mode'] === 'fresh'
                ? 'Boş; yeni kurulum yapılabilir'
                : ($databaseCheck['schema_mode'] === 'existing_warext'
                    ? 'Mevcut Warext; veri korunarak migration uygulanabilir'
                    : ($databaseCheck['schema_mode'] === 'incomplete_warext'
                        ? 'Yarım kalmış Warext kurulumu; başlangıç verileri korunarak sürdürülebilir'
                        : ($databaseCheck['schema_mode'] === 'fresh_shared_database'
                            ? 'Diğer tablolarla uyumlu; Warext tabloları eklenebilir'
                            : 'Warext tablo adı çakışması; kurulum durdurulur'))) ?>
        </span>
    </div>
    <?php if ($databaseCheck['schema_mode'] === 'incomplete_warext'): ?>
    <div><strong>Koruma:</strong> İlk yönetici ve kullanıcı tabloları boş. Migration’ların eklediği başlangıç ayarları korunacak; bekleyen işlemler sürdürülecek ve tablo silinmeyecek.</div>
    <?php endif; ?>
    <?php if ($databaseCheck['schema_mode'] === 'fresh_shared_database'): ?>
    <div><strong>Koruma:</strong> <?= (int) $databaseCheck['table_count'] ?> mevcut tabloya dokunulmayacak; yalnızca çakışmayan Warext tabloları oluşturulacak.</div>
    <?php elseif ($databaseCheck['schema_mode'] === 'unsupported' && ($databaseCheck['schema_conflicts'] ?? []) !== []): ?>
    <div><strong>Çakışan tablolar:</strong> <?= $escape(implode(', ', $databaseCheck['schema_conflicts'])) ?>. Veri güvenliği için bu tabloların üzerine yazılmaz; ayrı bir veritabanı kullanın.</div>
    <?php endif; ?>
    <?php if ($databaseCheck['schema_mode'] === 'existing_warext'): ?>
    <div><strong>Koruma:</strong> Üyeler, yöneticiler, içerik, ayarlar ve bakiye kayıtları korunur; seed yapılmaz.</div>
    <?php endif; ?>
</div>
<?php endif; ?>
<form method="post">
    <input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>">
    <input type="hidden" name="action" value="next">
    <div class="actions"><button <?= $databaseCheck === null || !$databaseCheck['supported'] || !$databaseCheck['schema_compatible'] ? 'disabled' : '' ?>>Devam</button></div>
</form>

<?php elseif ($step === 7): ?>
<h2>7. Site adresi ve ayarları</h2>
<?php if (($databaseCheck['schema_mode'] ?? '') === 'existing_warext'): ?>
<div class="notice ok">Var olan site ayarları kullanılacak ve değiştirilmeden korunacak.</div>
<?php elseif (($databaseCheck['schema_mode'] ?? '') === 'incomplete_warext'): ?>
<div class="notice">Önceki Warext kurulumu yarım kalmış. Kullanıcı ve kullanıcı-rol kayıtları boş; mevcut roller, migration kayıtları, ayarlar ve tema verileri korunarak kurulum tamamlanacak.</div>
<?php endif; ?>
<form method="post">
    <input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>">
    <input type="hidden" name="action" value="site">
    <div class="grid">
        <label>
            Site adı
            <input
                name="site_name"
                value="<?= $escape(
                    $databaseCheck['site']['site_name']
                    ?? $site['site_name']
                    ?? 'Warext Minecraft Web Script'
                ) ?>"
                minlength="2"
                maxlength="100"
                required
                <?= ($databaseCheck['schema_mode'] ?? '') === 'existing_warext' ? 'readonly' : '' ?>
            >
        </label>
        <label>
            Site URL
            <input
                type="url"
                name="site_url"
                value="<?= $escape($databaseCheck['site']['site_url'] ?? $site['site_url'] ?? '') ?>"
                placeholder="https://example.com"
                required
                <?= ($databaseCheck['schema_mode'] ?? '') === 'existing_warext' ? 'readonly' : '' ?>
            >
        </label>
        <label>
            Dil
            <select name="site_locale" <?= ($databaseCheck['schema_mode'] ?? '') === 'existing_warext' ? 'disabled' : '' ?>>
                <option value="tr_TR" <?= ($databaseCheck['site']['site_locale'] ?? $site['site_locale'] ?? 'tr_TR') === 'tr_TR' ? 'selected' : '' ?>>Türkçe (tr_TR)</option>
                <option value="en_US" <?= ($databaseCheck['site']['site_locale'] ?? $site['site_locale'] ?? 'tr_TR') === 'en_US' ? 'selected' : '' ?>>English (en_US)</option>
            </select>
        </label>
        <label>
            Saat dilimi
            <input
                name="site_timezone"
                value="<?= $escape(
                    $databaseCheck['site']['site_timezone']
                    ?? $site['site_timezone']
                    ?? 'Europe/Istanbul'
                ) ?>"
                required
                <?= ($databaseCheck['schema_mode'] ?? '') === 'existing_warext' ? 'readonly' : '' ?>
            >
        </label>
    </div>
    <div class="actions"><button>Devam</button></div>
</form>

<?php elseif ($step === 8): ?>
<?php if (($databaseCheck['schema_mode'] ?? '') === 'existing_warext'): ?>
<h2>8. Mevcut kurulum anahtarı</h2>
<?php $hasExistingEnvironment = is_file($basePath . '/.env'); ?>
<div class="notice">Mevcut kullanıcılar, yönetici parolaları ve veriler korunacak; eksik migration’lar uygulanacak. <?= $hasExistingEnvironment ? 'Mevcut .env dosyası ve APP_KEY değeri korunur. Veritabanı bağlantısı bu dosyayla eşleşmelidir.' : 'Eski kurulumun ana dizinindeki .env dosyasından APP_KEY değerini girin.' ?> Yeni anahtar şifreli ayarların okunmasını engeller.</div>
<form method="post" autocomplete="off">
    <input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>">
    <input type="hidden" name="action" value="admin">
    <label>Mevcut APP_KEY
        <input type="password" name="existing_app_key" autocomplete="new-password" <?= $hasExistingEnvironment ? 'placeholder="Boş bırakılırsa mevcut .env içinden alınır"' : 'required' ?>>
    </label>
    <div class="actions"><button>Devam</button></div>
</form>
<?php else: ?>
<h2>8. Yönetici hesabı</h2>
<?php if ($freshInstallWithExistingEnvironment): ?>
<div class="notice">Warext şeması henüz yok. Kurulum yalnızca çakışmayan Warext tablolarını ekler; diğer veritabanı tablolarına ve verilerine dokunmaz. Kurulum sonunda .env içindeki site/veritabanı alanları güncellenirken diğer entegrasyon ayarları ve APP_KEY korunur.</div>
<?php elseif (($databaseCheck['schema_mode'] ?? '') === 'fresh_shared_database'): ?>
<div class="notice">Bu veritabanında başka tablolar var. Warext yalnızca kendi tablolarını ekler; mevcut tabloları silmez veya değiştirmez.</div>
<?php elseif (($databaseCheck['schema_mode'] ?? '') === 'incomplete_warext'): ?>
<div class="notice">Yarım kalan Warext veritabanında kullanıcı kayıtları boş. Var olan rol ve başlangıç kayıtları korunacak; eksik yönetici kurulumu ve migration’lar tamamlanacak. .env bağlantısı doğrulanacak.</div>
<?php endif; ?>
<form method="post" autocomplete="off">
    <input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>">
    <input type="hidden" name="action" value="admin">
    <div class="grid">
        <label>
            Kullanıcı adı
            <input
                name="admin_username"
                minlength="3"
                maxlength="32"
                pattern="[A-Za-z0-9_]+"
                required
            >
        </label>
        <label>
            E-posta
            <input type="email" name="admin_email" required>
        </label>
        <label>
            Parola
            <input
                type="password"
                name="admin_password"
                minlength="12"
                autocomplete="new-password"
                required
            >
        </label>
    </div>
    <p>
        <small>
            En az 12 karakter; harf ve sayı içermelidir.
        </small>
    </p>
    <?php if ($freshInstallNeedsConfirmation): ?>
    <label class="check"><input type="checkbox" name="fresh_install_confirmed" value="1" required> Warext tablolarının mevcut veritabanına eklenmesini, diğer tabloların ve verilerin korunmasını onaylıyorum.</label>
    <?php endif; ?>
    <div class="actions"><button>Devam</button></div>
</form>
<?php endif; ?>

<?php elseif ($step === 9): ?>
<h2>9. Veritabanı güncellemesi ve kurulum kilidi</h2>
<p>
    Son işlem bekleyen migration'ları çalıştırır, .env dosyasını atomik yazar ve installer kilidini
    oluşturur.
</p>
<div class="notice">
    Hedef veritabanı final işlemden hemen önce tekrar doğrulanır.
    <?php if (($databaseCheck['schema_mode'] ?? '') === 'existing_warext'): ?>
    Mevcut Warext verileri ve yönetici hesabı korunur; seed veya tablo silme uygulanmaz.
    <?php elseif (($databaseCheck['schema_mode'] ?? '') === 'incomplete_warext'): ?>
    Migration’ların eklediği başlangıç verileri korunur; bekleyen migration’lar ve eksik ilk kurulum kayıtları tamamlanır. Hiçbir tablo silinmez.
    <?php else: ?>
    Diğer tablolar korunur; yalnızca Warext tabloları oluşturulur. Hiçbir mevcut tablo silinmez.
    <?php endif; ?>
</div>
<?php if ($freshInstallWithExistingEnvironment): ?>
<div class="notice">Yeni kurulum onaylandı. Mevcut .env içindeki APP_KEY ve diğer entegrasyon ayarları korunacak; yalnızca site ve seçilen veritabanı bağlantısı güncellenecek.</div>
<?php elseif (($databaseCheck['schema_mode'] ?? '') === 'incomplete_warext'): ?>
<div class="notice">İlk kullanıcı ve rol tabloları boş olan yarım Warext kurulumu bulundu. Bekleyen adımlar tamamlanacak; migration’ların eklediği başlangıç kayıtları korunacak, tablo silinmeyecek.</div>
<?php endif; ?>
<form method="post">
    <input type="hidden" name="_csrf" value="<?= $escape($csrf) ?>">
    <input type="hidden" name="action" value="install">
    <div class="actions">
        <button>Kurulumu Tamamla</button>
    </div>
</form>
<?php endif; ?>
</section>
</main>
</body>
</html>
