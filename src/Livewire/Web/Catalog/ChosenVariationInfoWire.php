<?php

namespace GIS\ProductVariation\Livewire\Web\Catalog;

use GIS\ProductVariation\Traits\InitFirstVariation;
use Illuminate\View\View;
use Livewire\Attributes\On;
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

    #[On("switch-variation")]
    public function setVariation(int $variationId, int $productId): void
    {
        if ($this->product->id !== $productId) { return; }
        $this->variation = $this->variations->find($variationId);
        if (!$this->variation) { return; }
        $this->reset("variationId");
        $this->variationId = $variationId;
    }
}
