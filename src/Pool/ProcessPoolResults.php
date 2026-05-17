<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Pool;

use MonkeysLegion\Process\ProcessResult;

/**
 * Collection of named ProcessResult objects from a pool execution.
 *
 * Uses PHP 8.4 property hooks for aggregate state.
 */
final class ProcessPoolResults
{
    /**
     * Whether all processes succeeded.
     */
    public bool $successful {
        get {
            foreach ($this->results as $result) {
                if ($result->failed) {
                    return false;
                }
            }

            return true;
        }
    }

    /**
     * Whether any process failed.
     */
    public bool $failed {
        get => !$this->successful;
    }

    /**
     * Number of results in the pool.
     */
    public int $count {
        get => count($this->results);
    }

    /**
     * @param array<string, ProcessResult> $results
     */
    public function __construct(
        private readonly array $results,
    ) {}

    /**
     * Get a result by name.
     */
    public function get(string $name): ?ProcessResult
    {
        return $this->results[$name] ?? null;
    }

    /**
     * Get all results.
     *
     * @return array<string, ProcessResult>
     */
    public function all(): array
    {
        return $this->results;
    }

    /**
     * Get only the failed results.
     *
     * @return array<string, ProcessResult>
     */
    public function failures(): array
    {
        return array_filter(
            $this->results,
            static fn(ProcessResult $r): bool => $r->failed,
        );
    }

    /**
     * Get only the successful results.
     *
     * @return array<string, ProcessResult>
     */
    public function successes(): array
    {
        return array_filter(
            $this->results,
            static fn(ProcessResult $r): bool => $r->successful,
        );
    }

    /**
     * Throw if any process failed (throws the first failure).
     */
    public function throwIfAnyFailed(): self
    {
        foreach ($this->results as $result) {
            $result->throwIfFailed();
        }

        return $this;
    }
}
