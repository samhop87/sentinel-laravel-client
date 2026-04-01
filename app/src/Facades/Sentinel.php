<?php

namespace Sentinel\LaravelClient\Facades;

use Illuminate\Support\Facades\Facade;

class Sentinel extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'sentinel-client';
    }
}
