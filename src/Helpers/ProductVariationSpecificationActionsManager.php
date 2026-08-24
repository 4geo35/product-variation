<?php

namespace GIS\ProductVariation\Helpers;

use GIS\CategoryProduct\Facades\ProductActions;
use GIS\CategoryProduct\Interfaces\ProductInterface;
use GIS\ProductVariation\Interfaces\ProductVariationInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class ProductVariationSpecificationActionsManager
{
    public function getAvailableSpecifications(ProductInterface $product): Collection
    {
        $array = [];
        $specifications = $product->variationSpecifications()
            ->select("id")
            ->get();
        $specificationIds = [];
        foreach ($specifications as $specification) {
            $specificationIds[] = $specification->id;
        }
        $specificationValues = ProductActions::getSpecificationFullList($product);
        foreach ($specificationValues as $specificationValue) {
            if (! in_array($specificationValue->id, $specificationIds)) { continue; }
            $array[] = $specificationValue;
        }
        return collect($array);
    }

    public function getAvailableSpecification(ProductInterface $product, int $specificationId): array
    {
        $specificationValues = ProductActions::getSpecificationFullList($product);
        if (empty($specificationValues[$specificationId])) { return []; }
        $object = $specificationValues[$specificationId];
        if (empty($object->rawValues)) { return []; }
        return $object->rawValues;
    }

    public function getCurrentSpecificationValueIds(ProductInterface $product, int $exceptId = null): array
    {
        $array = [];
        foreach ($product->variations as $variation) {
            if ($exceptId && $variation->id === $exceptId) { continue; }
            $array[] = $this->makeVariationSpecificationValuesString($variation);
        }
        return $array;
    }

    public function makeVariationSpecificationValuesString(ProductVariationInterface $variation, array $additionalIds = []): string
    {
        $array = $additionalIds;
        foreach ($variation->specificationValues as $specificationValue) {
            if (in_array($specificationValue->id, $array)) { continue; }
            $array[] = $specificationValue->id;
        }
        return $this->makeSpecificationStringByArray($array);
    }

    public function makeSpecificationStringByArray(array $ids): string
    {
        $array = Arr::map($ids, function ($id) {
            return (int) $id;
        });
        return implode(":", Arr::sort($array));
    }
}
