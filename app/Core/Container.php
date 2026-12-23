<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Core;

final class Container
{
    /** @var array<string, mixed> */
    private array $instances = [];

    /** @var array<string, callable(self):mixed> */
    private array $factories = [];

    public function set(string $id, mixed $value): void
    {
        $this->instances[$id] = $value;
    }

    /** @param callable(self):mixed $factory */
    public function factory(string $id, callable $factory): void
    {
        $this->factories[$id] = $factory;
    }

    public function has(string $id): bool
    {
        return array_key_exists($id, $this->instances) || array_key_exists($id, $this->factories);
    }

    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }

        if (!isset($this->factories[$id])) {
            throw new \RuntimeException("Container service not found: {$id}");
        }

        $this->instances[$id] = ($this->factories[$id])($this);
        return $this->instances[$id];
    }
}
