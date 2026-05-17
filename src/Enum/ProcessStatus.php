<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Process Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Process\Enum;

/**
 * Lifecycle status of a process.
 */
enum ProcessStatus: string
{
    case Ready      = 'ready';
    case Started    = 'started';
    case Running    = 'running';
    case Terminated = 'terminated';
}
