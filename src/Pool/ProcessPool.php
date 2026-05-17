<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Pool;

use MonkeysLegion\Process\Process;
use MonkeysLegion\Process\ProcessResult;

/**
 * Run multiple processes concurrently with named results.
 */
final class ProcessPool
{
    /** @var array<string, Process> */
    private array $processes = [];

    /** @var array<string, ProcessResult> */
    private array $results = [];

    private int $maxConcurrent;

    /** @var callable(string, ProcessResult): void|null */
    private mixed $onComplete = null;

    private function __construct(int $maxConcurrent = 5)
    {
        $this->maxConcurrent = $maxConcurrent;
    }

    /**
     * Create a new process pool.
     */
    public static function create(int $maxConcurrent = 5): self
    {
        return new self($maxConcurrent);
    }

    /**
     * Add a named process to the pool.
     *
     * @param list<string>               $command Command and arguments.
     * @param string|null                $cwd     Working directory.
     * @param array<string, string>|null $env     Environment variables.
     * @param float|null                 $timeout Per-process timeout.
     */
    public function add(
        string $name,
        array $command,
        ?string $cwd = null,
        ?array $env = null,
        ?float $timeout = 60,
    ): self {
        $this->processes[$name] = new Process(
            command: $command,
            cwd: $cwd,
            env: $env,
            timeout: $timeout,
        );

        return $this;
    }

    /**
     * Add an existing Process instance.
     */
    public function addProcess(string $name, Process $process): self
    {
        $this->processes[$name] = $process;

        return $this;
    }

    /**
     * Set a callback to fire when each process completes.
     *
     * @param callable(string, ProcessResult): void $callback
     */
    public function onComplete(callable $callback): self
    {
        $this->onComplete = $callback;

        return $this;
    }

    /**
     * Start all processes (respecting concurrency limit) and return self for chaining.
     */
    public function start(): self
    {
        $names = array_keys($this->processes);
        $running = [];
        $index = 0;

        while ($index < count($names) || $running !== []) {
            // Launch processes up to concurrency limit
            while ($index < count($names) && count($running) < $this->maxConcurrent) {
                $name = $names[$index];
                $this->processes[$name]->start();
                $running[$name] = $this->processes[$name];
                $index++;
            }

            // Poll running processes
            foreach ($running as $name => $process) {
                if (!$process->isRunning()) {
                    $result = new ProcessResult(
                        $process->getCommand(),
                        $process->getExitCode() ?? -1,
                        $process->getOutput(),
                        $process->getErrorOutput(),
                    );

                    $this->results[$name] = $result;
                    unset($running[$name]);

                    if ($this->onComplete !== null) {
                        ($this->onComplete)($name, $result);
                    }
                }
            }

            if ($running !== []) {
                usleep(5000); // 5ms poll interval
            }
        }

        return $this;
    }

    /**
     * Start and wait, returning aggregated results.
     */
    public function wait(): ProcessPoolResults
    {
        if ($this->results === []) {
            $this->start();
        }

        return new ProcessPoolResults($this->results);
    }

    /**
     * Stop all running processes in the pool.
     */
    public function stopAll(float $timeout = 10): self
    {
        foreach ($this->processes as $process) {
            if ($process->isRunning()) {
                $process->stop($timeout);
            }
        }

        return $this;
    }

    /**
     * Get the max concurrency setting.
     */
    public function getMaxConcurrent(): int
    {
        return $this->maxConcurrent;
    }
}
