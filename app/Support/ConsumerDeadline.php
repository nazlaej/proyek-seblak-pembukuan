<?php

namespace App\Support;

use App\Exceptions\ConsumerDeadlineExceeded;

class ConsumerDeadline
{
    private function __construct(private int $deadlineNanoseconds) {}

    public static function afterSeconds(float $seconds): self
    {
        if (! is_finite($seconds) || $seconds <= 0) {
            throw new \InvalidArgumentException('Deadline harus berupa angka positif yang finite.');
        }

        return new self(hrtime(true) + (int) ceil($seconds * 1_000_000_000));
    }

    public function remainingSeconds(): float
    {
        return max(0, ($this->deadlineNanoseconds - hrtime(true)) / 1_000_000_000);
    }

    public function isExpired(): bool
    {
        return $this->remainingSeconds() <= 0;
    }

    public function timeoutFor(float $operationCapSeconds): float
    {
        $remainingSeconds = $this->remainingSeconds();

        if ($remainingSeconds <= 0) {
            throw new ConsumerDeadlineExceeded('Deadline operasi telah terlampaui.');
        }

        return min($remainingSeconds, $operationCapSeconds);
    }

    public function throwIfExpired(): void
    {
        if ($this->isExpired()) {
            throw new ConsumerDeadlineExceeded('Deadline operasi telah terlampaui.');
        }
    }
}
