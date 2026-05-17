<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Provider;

use MonkeysLegion\Process\Contracts\ProcessFactoryInterface;
use MonkeysLegion\Process\ProcessFactory;

/**
 * DI service provider for the Process package.
 *
 * Registers ProcessFactoryInterface singleton with config-driven defaults.
 */
final class ProcessProvider
{
    /**
     * Register the process factory with configuration.
     *
     * @param array<string, mixed> $config Configuration from process.mlc.
     */
    public static function register(array $config = []): ProcessFactoryInterface
    {
        $timeout = null;
        $rawTimeout = $config['default_timeout'] ?? 60;
        if (is_int($rawTimeout) || is_float($rawTimeout)) {
            $timeout = (float) $rawTimeout;
        }

        $idleTimeout = null;
        $rawIdle = $config['idle_timeout'] ?? null;
        if (is_int($rawIdle) || is_float($rawIdle)) {
            $idleTimeout = (float) $rawIdle;
        }

        $cwd = null;
        $rawCwd = $config['default_cwd'] ?? null;
        if (is_string($rawCwd) && $rawCwd !== '') {
            $cwd = $rawCwd;
        }

        return new ProcessFactory(
            defaultTimeout: $timeout,
            defaultIdleTimeout: $idleTimeout,
            defaultCwd: $cwd,
        );
    }
}
