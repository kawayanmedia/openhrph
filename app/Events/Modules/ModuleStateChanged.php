<?php

namespace App\Events\Modules;

use App\Enums\HrModule;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired after an HR module switch is written.
 *
 * Listeners can flush navigation, search or dashboard caches. A null module
 * means several modules changed at once, for example when a preset is applied.
 */
class ModuleStateChanged
{
    use Dispatchable;

    public function __construct(
        public readonly ?HrModule $module,
        public readonly bool $enabled,
    ) {}
}
