<?php

namespace GIS\ProductVariation\Rules;

use Closure;
use GIS\CategoryProduct\Interfaces\ProductInterface;
use GIS\ProductVariation\Facades\ProductVariationSpecificationActions;
use GIS\ProductVariation\Interfaces\ProductVariationInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class UniqueProductVariationSpecificationSet implements ValidationRule
{
    public function __construct(
        public ProductInterface $product,
        public int|null $variationId = null
    ){}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $newValue = ProductVariationSpecificationActions::makeSpecificationStringByArray(array_values($value));
        $currentValues = ProductVariationSpecificationActions::getCurrentSpecificationValueIds($this->product, $this->variationId);
        if (in_array($newValue, $currentValues)) {
            $fail("Вариация с таким набором параметров уже существует");
        }
    }
}
