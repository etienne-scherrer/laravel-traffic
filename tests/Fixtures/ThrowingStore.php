<?php

namespace EtienneScherrer\Traffic\Tests\Fixtures;

use Illuminate\Cache\ArrayStore;
use RuntimeException;

class ThrowingStore extends ArrayStore
{
    public function get($key): never
    {
        throw new RuntimeException('cache store is down');
    }

    public function put($key, $value, $seconds): never
    {
        throw new RuntimeException('cache store is down');
    }
}
