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
        $this->fillChosenSpecifications();
        $this->fillHighlightedValues();
    }

    public function updatedVariationId($value): void
    {
        $this->changeVariationModel((int) $value);
    }

    public function render(): View
    {
        if ($this->availableSpecifications && count($this->availableSpecifications)) {
            return view("pv::livewire.web.catalog.choose-variation-specification-wire");
        }
        return view("pv::livewire.web.catalog.choose-variation-wire");
    }

    public function chooseVariation(string $title, string $value): void
    {
        [$specificationId, $valueId] = $this->getIdByTitle($title, $value);
        if (empty($specificationId) || empty($valueId)) { return; }

        if (($this->chosenSpecifications[$specificationId] ?? null) == $valueId) { return; }

        $variationId = $this->findVariationId($specificationId, $valueId);
        if (empty($variationId)) { return; }

        $this->variationId = $variationId;
        $this->changeVariationModel($variationId);
    }

    protected function changeVariationModel(int $id): void
    {
        $this->variation = $this->variations->find($id);
        $this->changeVariationEvent();

        $this->fillChosenSpecifications();
        $this->fillHighlightedValues();
    }

    protected function findVariationId(int $specificationId, int $valueId): ?int
    {
//        $fallbackId = null;
//
//        foreach ($this->variations as $variation) {
//            $values = $this->variationMap[$variation->id] ?? null;
//            if ($values === null || ($values[$specificationId] ?? null) != $valueId) {
//                continue;
//            }
//
//            $fallbackId ??= (int) $variation->id;
//
//            $fullMatch = true;
//            foreach ($this->chosenSpecifications as $chosenSpecId => $chosenValueId) {
//                if ($chosenSpecId == $specificationId) { continue; }
//                if (($values[$chosenSpecId] ?? null) != $chosenValueId) {
//                    $fullMatch = false;
//                    break;
//                }
//            }
//
//            if ($fullMatch) {
//                return (int) $variation->id;
//            }
//        }
//
//        return $fallbackId;

        $candidates = $this->variations->filter(
            fn ($variation) => ($this->variationMap[$variation->id][$specificationId] ?? null) == $valueId
        );
        if ($candidates->isEmpty()) { return null; }

        $matched = $candidates->first(function ($variation) use ($specificationId) {
            $values = $this->variationMap[$variation->id] ?? [];

            foreach ($this->chosenSpecifications as $specId => $chosenValueId) {
                if ($specId == $specificationId) { continue; }
                if (($values[$specId] ?? null) != $chosenValueId) { return false; }
            }

            return true;
        });

        return (int) ($matched?->id ?? $candidates->first()->id);
    }

    protected function getIdByTitle(string $title, string $value): array
    {
        $specification = collect($this->availableSpecifications)->firstWhere("title", $title);
        if ($specification === null) { return [null, null]; }

        $valueItem = collect($specification->available)->firstWhere("value", $value);

        return [$specification->id, $valueItem->id ?? null];
    }

    protected function checkVariationSpecifications(): void
    {
        if (! $this->product->orderedVariationSpecifications->count()) { return; }

        $this->availableSpecifications = $this->product->orderedVariationSpecifications
            ->map(fn ($variationSpecification) => (object) [
                "title" => $variationSpecification->title,
                "id" => $variationSpecification->id,
                "available" => [],
            ])
            ->all();
//        foreach ($this->product->orderedVariationSpecifications as $variationSpecification) {
//            $this->availableSpecifications[] = (object) [
//                "title" => $variationSpecification->title,
//                "id" => $variationSpecification->id,
//                "available" => [],
//            ];
//        }
    }

    protected function fillAvailableVariationSpecificationValues(): void
    {
        if ($this->variations->count() <= 1) { return; }
        if (! $this->availableSpecifications || ! count($this->availableSpecifications)) { return; }

        [$availableValues, $this->variationMap] = ProductVariationSpecificationActions::makeListOfAvailableValues($this->variations);
        foreach ($this->availableSpecifications as $index => $item) {
            if (empty($availableValues[$item->id])) { continue; }
            $this->availableSpecifications[$index]->available = $availableValues[$item->id];
        }
    }

    protected function fillChosenSpecifications(): void
    {
        if (! $this->availableSpecifications || ! count($this->availableSpecifications)) { return; }

        $this->chosenSpecifications = [];
        foreach ($this->variation->orderedSpecificationValues as $specificationValue) {
            $this->chosenSpecifications[$specificationValue->specification_id] = $specificationValue->id;
        }
    }

    protected function fillHighlightedValues(): void
    {
        if (! $this->availableSpecifications || ! count($this->availableSpecifications)) { return; }

        $highlightedValues = array_fill_keys(array_values($this->chosenSpecifications), true);

        foreach ($this->variationMap as $id => $values) {
            if ($id == $this->variationId) { continue; }
            $diffCount = 0;
            $candidate = [];
            foreach ($this->chosenSpecifications as $specificationId => $valueId) {
                if (empty($values[$specificationId])) { continue; }
                if ($values[$specificationId] != $valueId) {
                    $diffCount++;
                    if ($diffCount > 1) { break; }
                }
                $candidate[$values[$specificationId]] = true;
            }

            if ($diffCount <= 1) {
                $highlightedValues += $candidate;
            }
        }
        $this->highlightedValues = $highlightedValues;
    }

    protected function changeVariationEvent(): void
    {
        $this->dispatch("switch-variation", $this->variationId, $this->product->id);
    }
}
