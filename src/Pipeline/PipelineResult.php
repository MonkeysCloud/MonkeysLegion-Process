<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Pipeline;

use MonkeysLegion\Process\ProcessResult;

/**
 * Result of a pipeline execution with per-stage details.
 *
 * Uses PHP 8.4 property hooks for computed state.
 */
final class PipelineResult
{
    /**
     * Whether all stages completed successfully.
     */
    public bool $successful {
        get {
            foreach ($this->stageResults as $result) {
                if ($result->failed) {
                    return false;
                }
            }

            return true;
        }
    }

    /**
     * Whether any stage failed.
     */
    public bool $failed {
        get => !$this->successful;
    }

    /**
     * The final output from the last stage.
     */
    public string $finalOutput {
        get {
            if ($this->stageResults === []) {
                return '';
            }

            $copy = $this->stageResults;

            return end($copy)->output();
        }
    }

    /**
     * @param list<ProcessResult> $stageResults Results from each stage in order.
     */
    public function __construct(
        private readonly array $stageResults,
    ) {}

    /**
     * Get the result for a specific stage (0-indexed).
     */
    public function stage(int $index): ?ProcessResult
    {
        return $this->stageResults[$index] ?? null;
    }

    /**
     * Get all stage results.
     *
     * @return list<ProcessResult>
     */
    public function stages(): array
    {
        return $this->stageResults;
    }

    /**
     * Get the exit code of the last stage.
     */
    public function exitCode(): int
    {
        if ($this->stageResults === []) {
            return -1;
        }

        $copy = $this->stageResults;

        return end($copy)->exitCode();
    }

    /**
     * Get the final stdout output.
     */
    public function output(): string
    {
        return $this->finalOutput;
    }

    /**
     * Get the combined stderr from all stages.
     */
    public function errorOutput(): string
    {
        $errors = [];

        foreach ($this->stageResults as $i => $result) {
            $err = $result->errorOutput();
            if ($err !== '') {
                $errors[] = "[stage {$i}] {$err}";
            }
        }

        return implode("\n", $errors);
    }
}
