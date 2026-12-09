<?php

namespace GIS\ProductVariation\Facades;

use GIS\CategoryProduct\Interfaces\ProductInterface;
use GIS\ProductVariation\Helpers\ProductVariationSpecificationActionsManager;
use GIS\ProductVariation\Interfaces\ProductVariationInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;

/**
 * @method static Collection getAvailableSpecifications(ProductInterface $product)
 * @method static array getAvailableSpecification(ProductInterface $product, int $specificationId)
 *
 * @method static array getCurrentSpecificationValueIds(ProductInterface $product, int|null $exceptId = null)
 * @method static string makeVariationSpecificationValuesString(ProductVariationInterface $variation, array $additionalIds = [])
 * @method static string makeSpecificationStringByArray(array $ids)
 *
 * @method static array makeListOfAvailableValues(EloquentCollection $variations)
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
