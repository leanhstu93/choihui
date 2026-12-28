<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use App\Providers\KidsServiceProvider;
use App\Providers\VoltServiceProvider;

return [
    AppServiceProvider::class,
    KidsServiceProvider::class,
    VoltServiceProvider::class,
];
