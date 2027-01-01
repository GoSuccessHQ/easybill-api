<?php

declare(strict_types=1);

namespace GoSuccess\Easybill\RateLimit;

/**
 * Default {@see Clock} implementation backed by the real system clock.
 */
final class SystemClock implements Clock
{
    public function now(): float
    {
        return microtime(true);
    }

    public function sleep(float $seconds): void
    {
        $end = hrtime(true) / 1e9 + $seconds;

        // usleep() returns early when the process handles a signal.
        while (($remaining = $end - hrtime(true) / 1e9) > 0.0) {
            usleep((int) ceil($remaining * 1_000_000));
        }
    }
}
