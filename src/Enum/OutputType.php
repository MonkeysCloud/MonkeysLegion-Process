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
 * Output stream type.
 */
enum OutputType: string
{
    case Stdout = 'stdout';
    case Stderr = 'stderr';
}
