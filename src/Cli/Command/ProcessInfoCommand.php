<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Cli\Command;

use MonkeysLegion\Process\ExecutableFinder;

/**
 * CLI command: process:info — shows system process capabilities.
 */
final class ProcessInfoCommand
{
    public const string NAME = 'process:info';
    public const string DESCRIPTION = 'Display system process capabilities and binary paths';

    /**
     * Execute the command.
     *
     * @return array<string, string|bool> System info map.
     */
    public function execute(): array
    {
        return [
            'php_binary'    => ExecutableFinder::findPhp(),
            'php_version'   => PHP_VERSION,
            'os'            => PHP_OS_FAMILY,
            'pcntl'         => extension_loaded('pcntl') ? 'loaded' : 'missing',
            'posix'         => extension_loaded('posix') ? 'loaded' : 'missing',
            'proc_open'     => function_exists('proc_open') ? 'available' : 'disabled',
            'git'           => ExecutableFinder::find('git') ?? 'not found',
            'node'          => ExecutableFinder::find('node') ?? 'not found',
            'npm'           => ExecutableFinder::find('npm') ?? 'not found',
            'composer'      => ExecutableFinder::find('composer') ?? 'not found',
        ];
    }

    /**
     * Render the output for CLI display.
     */
    public function render(): string
    {
        $info = $this->execute();
        $lines = ["Process System Info\n" . str_repeat('─', 50)];

        foreach ($info as $key => $value) {
            $label = str_pad(str_replace('_', ' ', ucfirst($key)), 20);
            $lines[] = "  {$label} {$value}";
        }

        return implode("\n", $lines) . "\n";
    }
}
