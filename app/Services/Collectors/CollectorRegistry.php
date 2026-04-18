<?php

namespace App\Services\Collectors;

use App\Services\Collectors\Contracts\CollectorContract;
use InvalidArgumentException;

class CollectorRegistry
{
    /**
     * @param  array<string, class-string<CollectorContract>>  $map
     */
    public function __construct(
        protected array $map = []
    ) {
        $this->map = $map ?: config('collectors', []);
    }

    public function resolve(string $key): CollectorContract
    {
        if (! isset($this->map[$key])) {
            throw new InvalidArgumentException("Unknown collector [{$key}].");
        }

        $class = $this->map[$key];

        return app($class);
    }

    /**
     * @return array<string, class-string<CollectorContract>>
     */
    public function all(): array
    {
        return $this->map;
    }
}
