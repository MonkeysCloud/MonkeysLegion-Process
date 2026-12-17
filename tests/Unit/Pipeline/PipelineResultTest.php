<?php

declare(strict_types=1);

namespace MonkeysLegion\Process\Tests\Unit\Pipeline;

use MonkeysLegion\Process\Pipeline\PipelineResult;
use MonkeysLegion\Process\ProcessResult;
use PHPUnit\Framework\TestCase;

final class PipelineResultTest extends TestCase
{
    public function testUsesLastStageOutputAndLabelsNonEmptyStderrByStage(): void
    {
        $read = new ProcessResult(['read'], 0, 'Raw rows', 'Using defaults');
        $format = new ProcessResult(['format'], 0, 'Formatted rows', '');
        $publish = new ProcessResult(['publish'], 4, 'Partial report', 'Missing destination');
        $pipeline = new PipelineResult([$read, $format, $publish]);

        self::assertSame([$read, $format, $publish], $pipeline->stages());
        self::assertSame($format, $pipeline->stage(1));
        self::assertNull($pipeline->stage(3));
        self::assertSame(4, $pipeline->exitCode());
        self::assertSame('Partial report', $pipeline->finalOutput);
        self::assertSame('Partial report', $pipeline->output());
        self::assertSame("[stage 0] Using defaults\n[stage 2] Missing destination", $pipeline->errorOutput());
        self::assertFalse($pipeline->successful);
        self::assertTrue($pipeline->failed);
    }

    public function testEarlierFailureIsNotHiddenByLastStageExitCode(): void
    {
        $pipeline = new PipelineResult([
            new ProcessResult(['read'], 2, '', 'Missing rows'),
            new ProcessResult(['format'], 0, 'Empty report', ''),
        ]);

        self::assertSame(0, $pipeline->exitCode());
        self::assertFalse($pipeline->successful);
        self::assertTrue($pipeline->failed);
    }

    public function testEmptyPipelineHasNoOutputOrStageResults(): void
    {
        $pipeline = new PipelineResult([]);

        self::assertTrue($pipeline->successful);
        self::assertFalse($pipeline->failed);
        self::assertSame([], $pipeline->stages());
        self::assertNull($pipeline->stage(0));
        self::assertSame(-1, $pipeline->exitCode());
        self::assertSame('', $pipeline->output());
        self::assertSame('', $pipeline->errorOutput());
    }
}
