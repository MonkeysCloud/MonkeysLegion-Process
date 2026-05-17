<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process;

use MonkeysLegion\Process\Contracts\ProcessResultInterface;
use MonkeysLegion\Process\Exception\ProcessFailedException;

/**
 * Immutable result of a completed subprocess execution.
 *
 * Uses PHP 8.4 property hooks for computed state.
 */
final class ProcessResult implements ProcessResultInterface
{
    /**
     * Whether the process exited with code 0.
     */
    public bool $successful {
        get => $this->processExitCode === 0;
    }

    /**
     * Whether the process exited with a non-zero code.
     */
    public bool $failed {
        get => $this->processExitCode !== 0;
    }

    /**
     * @param list<string> $processCommand The command that was executed.
     * @param int          $processExitCode The exit code.
     * @param string       $processOutput Collected stdout.
     * @param string       $processErrorOutput Collected stderr.
     */
    public function __construct(
        private readonly array $processCommand,
        private readonly int $processExitCode,
        private readonly string $processOutput,
        private readonly string $processErrorOutput,
    ) {}

    public function output(): string
    {
        return $this->processOutput;
    }

    public function errorOutput(): string
    {
        return $this->processErrorOutput;
    }

    public function exitCode(): int
    {
        return $this->processExitCode;
    }

    public function successful(): bool
    {
        return $this->successful;
    }

    public function failed(): bool
    {
        return $this->failed;
    }

    /**
     * @return list<string>
     */
    public function command(): array
    {
        return $this->processCommand;
    }

    public function throwIfFailed(): static
    {
        if ($this->failed) {
            throw new ProcessFailedException(
                $this->processCommand,
                $this->processExitCode,
                $this->processOutput,
                $this->processErrorOutput,
            );
        }

        return $this;
    }
}
