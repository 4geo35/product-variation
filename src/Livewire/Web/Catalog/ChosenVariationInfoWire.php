<?php

namespace GIS\ProductVariation\Livewire\Web\Catalog;

use GIS\ProductVariation\Traits\InitFirstVariation;
use Illuminate\View\View;
use Livewire\Component;

class ChosenVariationInfoWire extends Component
{
    use InitFirstVariation;

    public function mount(): void
    {
        $this->setFirstVariation();
    }

    public function render(): View
    {
        return view("pv::livewire.web.catalog.chosen-variation-info-wire");
    }
}
