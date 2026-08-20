<?php

namespace GIS\ProductVariation\Livewire\Admin\ProductSpecifications;

use GIS\CategoryProduct\Interfaces\SpecificationInterface;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class ProductListWire extends Component
{
    use WithPagination, WithoutUrlPagination;
    #[Locked]
    public SpecificationInterface $specification;

    public function render(): View
    {
        $products = $this->specification->variationProducts()->paginate();
        return view("pv::livewire.admin.product-specifications.product-list-wire", compact("products"));
    }
}
