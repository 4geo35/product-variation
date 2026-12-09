<?php

namespace GIS\ProductVariation\Livewire\Web\Catalog;

use GIS\ProductVariation\Facades\ProductVariationSpecificationActions;
use GIS\ProductVariation\Traits\InitFirstVariation;
use Illuminate\View\View;
use Livewire\Component;

class ChooseVariationWire extends Component
{
    use InitFirstVariation;

    public array|null $availableSpecifications = null;
    public array|null $chosenSpecifications = null;
    public array|null $variationMap = null;
    public array|null $highlightedValues = null;

    public function mount(): void
    {
        $this->checkVariationSpecifications();
        $this->setFirstVariation();
        $this->fillAvailableVariationSpecificationValues();
    }

    public function updatedVariationId($value): void
    {
        $this->variation = $this->variations->find($value);
        $this->changeVariationEvent();
    }

    public function render(): View
    {
        if ($this->availableSpecifications && count($this->availableSpecifications)) {
            return view("pv::livewire.web.catalog.choose-variation-specification-wire");
        } else {
            return view("pv::livewire.web.catalog.choose-variation-wire");
        }
    }

    public function chooseVariation(string $title, string $value): void
    {
        debugbar()->info($title);
        debugbar()->info($value);
        debugbar()->info($this->availableSpecifications);
        debugbar()->info($this->chosenSpecifications);
        list($specificationId, $valueId) = $this->getIdByTitle($title, $value);
        debugbar()->info([$specificationId, $valueId]);
    }

    public function test(): void
    {

    }

    protected function getIdByTitle(string $title, string $value): array
    {
        $specificationId = null;
        $valueId = null;
        foreach ($this->availableSpecifications as $specification) {
            if ($specification->title !== $title) { continue; }
            $specificationId = $specification->id;
            foreach ($specification->available as $item) {
                if ($item->value !== $value) { continue; }
                $valueId = $item->id;
                break;
            }
            break;
        }
        return [$specificationId, $valueId];
    }

    protected function checkVariationSpecifications(): void
    {
        if (! $this->product->orderedVariationSpecifications->count()) { return; }
        foreach ($this->product->orderedVariationSpecifications as $variationSpecification) {
            $this->availableSpecifications[] = (object) [
                "title" => $variationSpecification->title,
                "id" => $variationSpecification->id,
                "available" => [],
            ];
        }
    }

    protected function fillAvailableVariationSpecificationValues(): void
    {
        if ($this->variations->count() <= 1) { return; }
        if (! $this->availableSpecifications || ! count($this->availableSpecifications)) { return; }

        list($availableValues, $this->variationMap) = ProductVariationSpecificationActions::makeListOfAvailableValues($this->variations);
        foreach ($this->availableSpecifications as $index => $item) {
            $id = $item->id;
            $this->chosenSpecifications[$item->id] = null;
            if (empty($availableValues[$id])) { continue; }
            $this->availableSpecifications[$index]->available = $availableValues[$id];
        }

        foreach ($this->variation->orderedSpecificationValues as $specificationValue) {
            $this->chosenSpecifications[$specificationValue->specification_id] = $specificationValue->id;
        }

        $this->fillHighlightedValues();
    }

    protected function fillHighlightedValues(): void
    {
        $highlightedValues = [];
        array_push($highlightedValues, ...array_values($this->chosenSpecifications));
        foreach ($this->variationMap as $id => $values) {
            if ($id === $this->variationId) { continue; }
            $count = 0;
            $tmp = [];
            foreach ($this->chosenSpecifications as $specificationId => $valueId) {
                if (empty($values[$specificationId])) { continue; }
                if ($values[$specificationId] !== $valueId) { $count++; }
                $tmp[] = $values[$specificationId];
            }
            if ($count <= 1) { array_push($highlightedValues, ...$tmp); }
        }
        $this->highlightedValues = array_fill_keys($highlightedValues, true);
    }

    protected function changeVariationEvent(): void
    {
        $this->dispatch("switch-variation", $this->variationId, $this->product->id);
    }
}
