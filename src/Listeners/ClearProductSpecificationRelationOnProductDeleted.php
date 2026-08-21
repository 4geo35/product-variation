<?php

namespace GIS\ProductVariation\Listeners;

use GIS\CategoryProduct\Events\ProductDeletedEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;

class ClearProductSpecificationRelationOnProductDeleted implements ShouldQueue
{
    public function __construct() {}

    public function handle(ProductDeletedEvent $event): void
    {
        DB::table("product_variation_specification")
            ->where("product_id", $event->productId)
            ->delete();
    }
}
