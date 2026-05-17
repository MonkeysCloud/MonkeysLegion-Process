<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Contracts;

use MonkeysLegion\Process\Enum\ProcessStatus;
use MonkeysLegion\Process\Enum\Signal;

/**
 * Contract for a subprocess instance.
 */
interface ProcessInterface
{
    /**
     * Run the process synchronously and block until completion.
     *
     * @param callable(string, string): void|null $callback Real-time output callback (type, data).
     */
    public function run(?callable $callback = null): ProcessResultInterface;

    /**
     * Run the process and throw on non-zero exit code.
     *
     * @param callable(string, string): void|null $callback Real-time output callback.
     */
    public function mustRun(?callable $callback = null): ProcessResultInterface;

    /**
     * Start the process asynchronously.
     *
     * @param callable(string, string): void|null $callback Real-time output callback.
     */
    public function start(?callable $callback = null): self;

    /**
     * Wait for the process to finish.
     *
     * @param callable(string, string): void|null $callback Real-time output callback.
     */
    public function wait(?callable $callback = null): ProcessResultInterface;

    /**
     * Stop the process gracefully (SIGTERM then SIGKILL after timeout).
     *
     * @param float $timeout Seconds to wait after SIGTERM before SIGKILL.
     */
    public function stop(float $timeout = 10): ?int;

    /**
     * Send a signal to the process.
     */
    public function signal(Signal|int $signal): self;

    /**
     * Whether the process is currently running.
     */
    public function isRunning(): bool;

    /**
     * Whether the process exited with code 0.
     */
    public function isSuccessful(): bool;

    /**
     * Get collected stdout.
     */
    public function getOutput(): string;

    /**
     * Get collected stderr.
     */
    public function getErrorOutput(): string;

    /**
     * Get the exit code (null if not yet terminated).
     */
    public function getExitCode(): ?int;

    /**
     * Get the process PID (null if not started).
     */
    public function getPid(): ?int;

    /**
     * Get the current process status.
     */
    public function getStatus(): ProcessStatus;

    /**
     * Get the command that was executed.
     *
     * @return list<string>
     */
    public function getCommand(): array;
}
