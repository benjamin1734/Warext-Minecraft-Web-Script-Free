<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Install;

final class WizardState
{
    /** @param array<string,mixed> $data */
    private function __construct(private array $data)
    {
        $this->data['step'] = max(1, min(9, (int) ($this->data['step'] ?? 1)));
    }

    public static function fromSession(mixed $value): self
    {
        return new self(is_array($value) ? $value : []);
    }

    /** @return array<string,mixed> */
    public function toSession(): array
    {
        return $this->data;
    }

    public function step(): int
    {
        return (int) $this->data['step'];
    }

    public function advanceTo(int $step): void
    {
        $this->data['step'] = max($this->step(), max(1, min(9, $step)));
    }

    /** @param array<string,string> $database */
    public function setDatabase(array $database): void
    {
        $this->data['database'] = $database;
    }

    /** @return array<string,string> */
    public function database(): array
    {
        return $this->stringMap($this->data['database'] ?? []);
    }

    /** @param array<string,string> $site */
    public function setSite(array $site): void
    {
        $this->data['site'] = $site;
    }

    /** @return array<string,string> */
    public function site(): array
    {
        return $this->stringMap($this->data['site'] ?? []);
    }

    /** @param array<string,string> $admin */
    public function setAdmin(array $admin): void
    {
        $this->data['admin'] = $admin;
    }

    /** @return array<string,string> */
    public function admin(): array
    {
        return $this->stringMap($this->data['admin'] ?? []);
    }

    /** @return array<string,string> */
    public function allInput(): array
    {
        return [...$this->database(), ...$this->site(), ...$this->admin()];
    }

    public function clearSensitive(): void
    {
        unset($this->data['database'], $this->data['admin']);
        $this->data['step'] = 1;
    }

    /** @return array<string,string> */
    private function stringMap(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $result = [];
        foreach ($value as $key => $item) {
            if (is_string($key) && is_string($item)) {
                $result[$key] = $item;
            }
        }

        return $result;
    }
}
