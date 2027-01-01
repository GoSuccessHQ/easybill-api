<?php

declare(strict_types=1);

namespace GoSuccess\Easybill\Tests\Support;

use GoSuccess\Easybill\RateLimit\Clock;

/**
 * Deterministic clock for tests: never really sleeps, but records every requested
 * sleep and advances its virtual time accordingly.
 */
final class FakeClock implements Clock
{
    /** @var list<float> */
    public array $sleeps = [];

    /** Change of the system clock that happens during the next sleep. */
    public float $adjustmentDuringSleep = 0.0;

    public function __construct(private float $time = 0.0) {}

    public function now(): float
    {
        return $this->time;
    }

    public function sleep(float $seconds): void
    {
        $this->sleeps[] = $seconds;
        $this->time += $seconds + $this->adjustmentDuringSleep;
        $this->adjustmentDuringSleep = 0.0;
    }

    /**
     * Change the time without sleeping, like an adjustment of the system clock.
     */
    public function adjust(float $seconds): void
    {
        $this->time += $seconds;
    }

    public function totalSlept(): float
    {
        return array_sum($this->sleeps);
    }
}
