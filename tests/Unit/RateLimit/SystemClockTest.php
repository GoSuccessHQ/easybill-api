<?php

declare(strict_types=1);

namespace GoSuccess\Easybill\Tests\Unit\RateLimit;

use GoSuccess\Easybill\RateLimit\SystemClock;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

#[CoversClass(SystemClock::class)]
final class SystemClockTest extends TestCase
{
    #[RequiresPhpExtension('pcntl')]
    public function testSleepsTheFullTimeWhenASignalInterruptsIt(): void
    {
        $signals = 0;
        $async = pcntl_async_signals(true);
        pcntl_signal(\SIGALRM, static function () use (&$signals): void {
            ++$signals;
        });

        try {
            pcntl_alarm(1);
            $start = hrtime(true);
            new SystemClock()->sleep(1.3);
            $slept = (hrtime(true) - $start) / 1e9;
        } finally {
            pcntl_alarm(0);
            pcntl_signal(\SIGALRM, \SIG_DFL);
            pcntl_async_signals($async);
        }

        self::assertSame(1, $signals);
        self::assertGreaterThanOrEqual(1.3, $slept);
    }
}
