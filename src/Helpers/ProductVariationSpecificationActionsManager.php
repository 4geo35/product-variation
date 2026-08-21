<?php

namespace GIS\ProductVariation\Helpers;

use GIS\CategoryProduct\Facades\ProductActions;
use GIS\CategoryProduct\Interfaces\ProductInterface;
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
}
