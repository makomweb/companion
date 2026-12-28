<?php

declare(strict_types=1);

namespace App\AI\Profiler;

final readonly class Event
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        public string $name,
        public string $class,
        public float $timestamp,
        public array $data,
    ) {
    }

    public function getValue(string $key): mixed
    {
        assert(array_key_exists($key, $this->data), sprintf('Key "%s" not present!', $key));

        return $this->data[$key];
    }
}
