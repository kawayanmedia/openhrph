<?php

namespace App\Livewire\Admin\Metrics;

use App\Enums\HrModule;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

abstract class Metric
{
    public string $name = '';

    public function name(): string
    {
        return $this->name ?: class_basename(static::class);
    }

    /**
     * Optional HR module that owns this metric. The dashboard hides the card
     * when the module is disabled or the user's group cannot use it.
     */
    public function module(): ?HrModule
    {
        return null;
    }

    /**
     * Optional menu permission key required to see this card.
     */
    public function permission(): ?string
    {
        return null;
    }

    public function uriKey(): string
    {
        return Str::kebab(class_basename(static::class));
    }

    /**
     * Calculate the metric and return a value to display.
     */
    abstract public function calculate(Request $request): mixed;

    /**
     * The Blade component used to render this metric.
     */
    public function component(): string
    {
        return 'value';
    }
}
