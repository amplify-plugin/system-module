<?php

namespace Amplify\System\Support;

use Illuminate\Support\Facades\File;
use RuntimeException;

class EnvFile
{
    protected string $path;

    protected array $variables = [];

    protected array $lines = [];

    public function __construct(?string $path = null)
    {
        $this->path = $path ?? app()->environmentFilePath();

        $this->load();
    }

    /**
     * Load the environment file.
     */
    protected function load(): void
    {
        if (!File::exists($this->path)) {
            throw new RuntimeException(
                "Environment file not found: {$this->path}"
            );
        }

        $this->lines = file($this->path, FILE_IGNORE_NEW_LINES);

        $this->variables = [];

        foreach ($this->lines as $line) {
            if (preg_match('/^\s*([A-Za-z_][A-Za-z0-9_]*)\s*=(.*)$/', $line, $matches)) {
                $this->variables[$matches[1]] = $this->parseValue(
                    trim($matches[2])
                );
            }
        }
    }

    /**
     * Parse an environment value.
     */
    protected function parseValue(string $value): string
    {
        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = substr($value, -1);

            if (($first === '"' && $last === '"') ||
                ($first === "'" && $last === "'")) {
                return substr($value, 1, -1);
            }
        }

        return $value;
    }

    /**
     * Get an environment variable.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->variables[$key] ?? $default;
    }

    /**
     * Check if an environment variable exists.
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->variables);
    }

    /**
     * Get all environment variables.
     */
    public function all(): array
    {
        return $this->variables;
    }

    /**
     * Set or update an environment variable.
     */
    public function set(string $key, mixed $value): static
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
            throw new RuntimeException("Invalid environment key: {$key}");
        }

        $formattedValue = $this->formatValue($value);

        $found = false;

        foreach ($this->lines as $index => $line) {
            if (preg_match('/^\s*' . preg_quote($key, '/') . '\s*=/', $line)) {
                $this->lines[$index] = "{$key}={$formattedValue}";
                $found = true;
                break;
            }
        }

        if (!$found) {
            $this->lines[] = "{$key}={$formattedValue}";
        }

        $this->variables[$key] = $value === null ? '' : (string) $value;

        return $this;
    }

    /**
     * Set multiple environment variables.
     */
    public function setMany(array $variables): static
    {
        foreach ($variables as $key => $value) {
            $this->set($key, $value);
        }

        return $this;
    }

    /**
     * Format value for .env storage.
     */
    protected function formatValue(mixed $value): string
    {
        if ($value === null) {
            return '""';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_array($value) || is_object($value)) {
            $value = json_encode($value, JSON_UNESCAPED_SLASHES);
        }

        $value = (string) $value;

        // Quote values containing spaces or special characters.
        if (
            $value === '' ||
            preg_match('/[\s#\'"$\\\\]/', $value)
        ) {
            return '"' . addcslashes($value, "\\\"") . '"';
        }

        return $value;
    }

    /**
     * Save changes to the environment file.
     */
    public function save(): bool
    {
        $content = implode(PHP_EOL, $this->lines);

        if (file_put_contents($this->path, $content . PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException(
                "Unable to write environment file: {$this->path}"
            );
        }

        return true;
    }

    /**
     * Reload the environment file.
     */
    public function refresh(): static
    {
        $this->load();

        return $this;
    }

    /**
     * Get the environment file path.
     */
    public function getPath(): string
    {
        return $this->path;
    }
}