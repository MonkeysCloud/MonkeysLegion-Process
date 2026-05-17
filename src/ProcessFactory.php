<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process;

use MonkeysLegion\Process\Contracts\ProcessFactoryInterface;
use MonkeysLegion\Process\Contracts\ProcessInterface;

/**
 * Default factory for creating Process instances with configurable defaults.
 */
final class ProcessFactory implements ProcessFactoryInterface
{
    /**
     * @param float|null                 $defaultTimeout Default timeout in seconds.
     * @param float|null                 $defaultIdleTimeout Default idle timeout.
     * @param string|null                $defaultCwd Default working directory.
     * @param array<string, string>|null $defaultEnv Default environment variables.
     */
    public function __construct(
        private readonly ?float $defaultTimeout = 60,
        private readonly ?float $defaultIdleTimeout = null,
        private readonly ?string $defaultCwd = null,
        private readonly ?array $defaultEnv = null,
    ) {}

    public function create(
        array|string $command,
        ?string $cwd = null,
        ?array $env = null,
        ?string $input = null,
        ?float $timeout = null,
    ): ProcessInterface {
        /** @var list<string> $cmdArray */
        $cmdArray = is_string($command) ? explode(' ', $command) : $command;

        $process = new Process(
            command: $cmdArray,
            cwd: $cwd ?? $this->defaultCwd,
            env: $env ?? $this->defaultEnv,
            input: $input,
            timeout: $timeout ?? $this->defaultTimeout,
        );

        if ($this->defaultIdleTimeout !== null) {
            $process->setIdleTimeout($this->defaultIdleTimeout);
        }

        return $process;
    }
}
