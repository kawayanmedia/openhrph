<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Environment module overrides
    |--------------------------------------------------------------------------
    |
    | HR modules are switched at runtime from Settings → Features or with
    | `php artisan features:toggle`. These two lists pin modules for a whole
    | deployment: `HR_MODULES_DISABLED` forces them off and `HR_MODULES_ENABLED`
    | forces them on, ignoring the stored value. The disabled list wins when a
    | module appears in both. Leave both empty to manage every module at
    | runtime. Values are module keys, for example `recruitment,compliance`.
    |
    */

    'disabled' => array_values(array_filter(array_map(
        static fn (string $module): string => strtolower(trim($module)),
        explode(',', (string) env('HR_MODULES_DISABLED', '')),
    ))),

    'enabled' => array_values(array_filter(array_map(
        static fn (string $module): string => strtolower(trim($module)),
        explode(',', (string) env('HR_MODULES_ENABLED', '')),
    ))),

];
