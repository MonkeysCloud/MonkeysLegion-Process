<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Pipeline;

use MonkeysLegion\Process\Process;
use MonkeysLegion\Process\ProcessResult;

/**
 * Chain processes where stdout of one feeds stdin of the next.
 */
final class ProcessPipeline
{
    /** @var list<PipelineStage> */
    private array $stages = [];

    private function __construct() {}

    /**
     * Create a new pipeline.
     */
    public static function create(): self
    {
        return new self();
    }

    /**
     * Add a stage to the pipeline.
     *
     * @param list<string>               $command Command and arguments.
     * @param string|null                $cwd     Working directory.
     * @param array<string, string>|null $env     Environment variables.
     * @param float|null                 $timeout Timeout in seconds.
     */
    public function pipe(
        array $command,
        ?string $cwd = null,
        ?array $env = null,
        ?float $timeout = 60,
    ): self {
        $this->stages[] = new PipelineStage(
            command: $command,
            cwd: $cwd,
            env: $env,
            timeout: $timeout,
        );

        return $this;
    }

    /**
     * Add a stage from a PipelineStage DTO.
     */
    public function addStage(PipelineStage $stage): self
    {
        $this->stages[] = $stage;

        return $this;
    }

    /**
     * Run the entire pipeline, passing stdout from each stage as stdin to the next.
     */
    public function run(): PipelineResult
    {
        $stageResults = [];
        $previousOutput = null;

        foreach ($this->stages as $stage) {
            $process = new Process(
                command: $stage->command,
                cwd: $stage->cwd,
                env: $stage->env,
                input: $previousOutput,
                timeout: $stage->timeout,
            );

            $processResult = $process->run();
            \assert($processResult instanceof ProcessResult);

            $stageResults[] = $processResult;

            // If this stage failed, stop the pipeline
            if ($processResult->failed) {
                break;
            }

            $previousOutput = $processResult->output();
        }

        return new PipelineResult($stageResults);
    }

    /**
     * Get the number of stages in the pipeline.
     */
    public function stageCount(): int
    {
        return count($this->stages);
    }
}
