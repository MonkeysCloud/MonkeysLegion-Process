<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Pipeline;

/**
 * Configuration for a single pipeline stage.
 */
final class PipelineStage
{
    /**
     * @param list<string>               $command Command and arguments.
     * @param string|null                $cwd     Working directory.
     * @param array<string, string>|null $env     Environment variables.
     * @param float|null                 $timeout Timeout in seconds.
     */
    public function __construct(
        public readonly array $command,
        public readonly ?string $cwd = null,
        public readonly ?array $env = null,
        public readonly ?float $timeout = 60,
    ) {}
}
