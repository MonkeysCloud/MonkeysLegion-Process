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
 * Factory for creating process instances.
 */
interface ProcessFactoryInterface
{
    /**
     * Create a new process.
     *
     * @param list<string>|string          $command     Command and arguments.
     * @param string|null                  $cwd         Working directory.
     * @param array<string, string>|null   $env         Environment variables.
     * @param string|null                  $input       Stdin data.
     * @param float|null                   $timeout     Timeout in seconds.
     */
    public function create(
        array|string $command,
        ?string $cwd = null,
        ?array $env = null,
        ?string $input = null,
        ?float $timeout = null,
    ): ProcessInterface;
}
