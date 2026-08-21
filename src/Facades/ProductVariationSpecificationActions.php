<?php

namespace GIS\ProductVariation\Facades;

use GIS\CategoryProduct\Interfaces\ProductInterface;
use GIS\ProductVariation\Helpers\ProductVariationSpecificationActionsManager;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;

/**
 * @method static Collection getAvailableSpecifications(ProductInterface $product)
 *
 * @see ProductVariationSpecificationActionsManager
 */
class ProductVariationSpecificationActions extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return "product-variation-specification-actions";
    }
}
