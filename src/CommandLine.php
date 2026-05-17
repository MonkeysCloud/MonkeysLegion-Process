<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process;

/**
 * Safe command-line builder with argument escaping.
 *
 * Prevents shell injection by constructing commands as arrays.
 */
final class CommandLine
{
    /** @var list<string> */
    private array $parts;

    /**
     * @param list<string> $parts
     */
    private function __construct(array $parts)
    {
        $this->parts = $parts;
    }

    /**
     * Create a new command builder from an executable.
     */
    public static function create(string $executable): self
    {
        return new self([$executable]);
    }

    /**
     * Add a positional argument.
     */
    public function addArg(string $argument): self
    {
        $this->parts[] = $argument;

        return $this;
    }

    /**
     * Add multiple positional arguments.
     *
     * @param list<string> $arguments
     */
    public function addArgs(array $arguments): self
    {
        foreach ($arguments as $arg) {
            $this->parts[] = $arg;
        }

        return $this;
    }

    /**
     * Add a named option with an optional value.
     *
     * Examples:
     *   addOption('--verbose')          → ['--verbose']
     *   addOption('-m', 'message')      → ['-m', 'message']
     *   addOption('--format', 'json')   → ['--format', 'json']
     */
    public function addOption(string $option, ?string $value = null): self
    {
        $this->parts[] = $option;

        if ($value !== null) {
            $this->parts[] = $value;
        }

        return $this;
    }

    /**
     * Add a flag only if a condition is true.
     */
    public function addIf(bool $condition, string $argument): self
    {
        if ($condition) {
            $this->parts[] = $argument;
        }

        return $this;
    }

    /**
     * Get the command as an array (safe for proc_open).
     *
     * @return list<string>
     */
    public function toArray(): array
    {
        return $this->parts;
    }

    /**
     * Get the command as an escaped string (for display/logging only).
     */
    public function toString(): string
    {
        return implode(' ', array_map('escapeshellarg', $this->parts));
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
