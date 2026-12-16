<?php

declare(strict_types=1);

namespace MonkeysLegion\Process\Tests\Unit\Pool;

use MonkeysLegion\Process\Exception\ProcessFailedException;
use MonkeysLegion\Process\Pool\ProcessPoolResults;
use MonkeysLegion\Process\ProcessResult;
use PHPUnit\Framework\TestCase;

final class ProcessPoolResultsTest extends TestCase
{
    public function testPartitionsNamedResultsWithoutLosingTheirNames(): void
    {
        $summary = new ProcessResult(['summary'], 0, 'Complete', '');
        $report = new ProcessResult(['report'], 2, '', 'Missing rows');
        $pool = new ProcessPoolResults(['daily' => $report, 'weekly' => $summary]);

        self::assertSame(2, $pool->count);
        self::assertSame(['daily' => $report, 'weekly' => $summary], $pool->all());
        self::assertSame($summary, $pool->get('weekly'));
        self::assertNull($pool->get('monthly'));
        self::assertSame(['weekly' => $summary], $pool->successes());
        self::assertSame(['daily' => $report], $pool->failures());
        self::assertFalse($pool->successful);
        self::assertTrue($pool->failed);
    }

    public function testThrowIfAnyFailedReportsFirstFailure(): void
    {
        $pool = new ProcessPoolResults([
            'summary' => new ProcessResult(['summary'], 0, 'Complete', ''),
            'daily' => new ProcessResult(['report', 'daily'], 2, '', 'Missing rows'),
            'weekly' => new ProcessResult(['report', 'weekly'], 3, '', 'Missing totals'),
        ]);

        try {
            $pool->throwIfAnyFailed();
            self::fail('Expected the first process failure.');
        } catch (ProcessFailedException $exception) {
            self::assertSame(['report', 'daily'], $exception->getCommand());
            self::assertSame(2, $exception->getProcessExitCode());
        }
    }

    public function testSuccessfulPoolReturnsItselfWithoutThrowing(): void
    {
        $pool = new ProcessPoolResults([
            'summary' => new ProcessResult(['summary'], 0, 'Complete', ''),
        ]);

        self::assertTrue($pool->successful);
        self::assertFalse($pool->failed);
        self::assertSame([], $pool->failures());
        self::assertSame($pool, $pool->throwIfAnyFailed());
    }
}
