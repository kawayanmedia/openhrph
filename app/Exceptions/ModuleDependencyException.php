<?php

namespace App\Exceptions;

use App\Enums\HrModule;
use LogicException;

/**
 * Thrown when disabling a module would leave enabled modules without a
 * prerequisite.
 */
class ModuleDependencyException extends LogicException
{
    /**
     * @param  array<int, HrModule>  $dependents
     */
    public function __construct(public readonly HrModule $module, public readonly array $dependents)
    {
        $labels = implode(', ', array_map(fn (HrModule $dependent): string => $dependent->label(), $dependents));

        parent::__construct(sprintf(
            'The %s module is required by %s. Disable those modules first or allow a cascade.',
            $module->label(),
            $labels,
        ));
    }
}
