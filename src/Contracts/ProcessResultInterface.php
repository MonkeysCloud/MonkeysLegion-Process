<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Contracts;

/**
 * Immutable result of a completed process execution.
 */
interface ProcessResultInterface
{
    /**
     * Collected stdout.
     */
    public function output(): string;

    /**
     * Collected stderr.
     */
    public function errorOutput(): string;

    /**
     * Exit code of the process.
     */
    public function exitCode(): int;

    /**
     * Whether the process exited with code 0.
     */
    public function successful(): bool;

    /**
     * Whether the process exited with a non-zero code.
     */
    public function failed(): bool;

    /**
     * The command that was executed.
     *
     * @return list<string>
     */
    public function command(): array;

    /**
     * Throw if the process failed.
     *
     * @return $this
     */
    public function throwIfFailed(): static;
}
