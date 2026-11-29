<?php

use App\Jurisdictions\Support\JurisdictionServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\DesktopServiceProvider;
use App\Providers\FeatureFlagServiceProvider;
use App\Providers\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    FeatureFlagServiceProvider::class,
    JurisdictionServiceProvider::class,
    TenancyServiceProvider::class,
    DesktopServiceProvider::class,
];
