<?php

declare(strict_types=1);

namespace GoSuccess\Easybill\RateLimit;

use InvalidArgumentException;

/**
 * In-memory sliding-window rate limiter.
 *
 * Keeps the timestamps of the most recent requests within a rolling window
 * (60 seconds by default). When the window is full, {@see acquire()} blocks until
 * the oldest request leaves the window, guaranteeing that no more than
 * `$maxRequests` requests are sent per window — and thus avoiding `429` responses
 * from the easybill API entirely.
 *
 * This limiter is process-local. For multi-process or distributed setups, provide
 * a custom {@see RateLimiter} (e.g. backed by Redis).
 */
final class SlidingWindowRateLimiter implements RateLimiter
{
    /**
     * Timestamps (seconds) of the requests currently inside the window.
     *
     * @var list<float>
     */
    private array $timestamps = [];

    /**
     * @param int   $maxRequests   Maximum number of requests allowed per window.
     * @param float $windowSeconds Length of the rolling window in seconds.
     */
    public function __construct(
        private readonly int $maxRequests,
        private readonly float $windowSeconds = 60.0,
        private readonly Clock $clock = new SystemClock(),
    ) {
        if ($maxRequests < 1) {
            throw new InvalidArgumentException('maxRequests must be at least 1.');
        }

        if ($windowSeconds <= 0.0) {
            throw new InvalidArgumentException('windowSeconds must be greater than 0.');
        }
    }

    public function acquire(): void
    {
        $now = $this->clock->now();
        $this->followClockSetBack($now, $now);
        $this->prune($now);

        if (\count($this->timestamps) >= $this->maxRequests) {
            $oldest = $this->timestamps[0];
            $waitFor = ($oldest + $this->windowSeconds) - $now;

            if ($waitFor > 0.0) {
                $this->clock->sleep($waitFor);
            }

            // The wait is over, so its slot is free and at least this time has been
            // reached, even if the clock was set back meanwhile.
            array_shift($this->timestamps);
            $reached = $now + max($waitFor, 0.0);
            $now = $this->clock->now();
            $this->followClockSetBack($now, $reached);
            $this->prune($now);
        }

        $this->timestamps[] = $now;
    }

    /**
     * Shift the timestamps when the clock has been set back, so that they keep their
     * distance to the present and no wait exceeds the window.
     *
     * @param float $reached Time that has been reached for certain, by the clock as it was.
     */
    private function followClockSetBack(float $now, float $reached): void
    {
        if ($this->timestamps === []) {
            return;
        }

        $ahead = max($reached, $this->timestamps[\count($this->timestamps) - 1]) - $now;

        if ($ahead > 0.0) {
            $this->timestamps = array_map(static fn(float $timestamp): float => $timestamp - $ahead, $this->timestamps);
        }
    }

    /**
     * Drop timestamps that have left the rolling window.
     */
    private function prune(float $now): void
    {
        $threshold = $now - $this->windowSeconds;
        $expired = 0;

        foreach ($this->timestamps as $timestamp) {
            if ($timestamp > $threshold) {
                break;
            }

            ++$expired;
        }

        if ($expired > 0) {
            array_splice($this->timestamps, 0, $expired);
        }
    }
}
