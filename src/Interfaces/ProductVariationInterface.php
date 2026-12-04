<?php

namespace GIS\ProductVariation\Interfaces;

use ArrayAccess;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use JsonSerializable;
use Stringable;
use Illuminate\Contracts\Broadcasting\HasBroadcastChannel;
use Illuminate\Contracts\Queue\QueueableEntity;
use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\CanBeEscapedWhenCastToString;
use Illuminate\Contracts\Support\Jsonable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

interface ProductVariationInterface extends Arrayable, ArrayAccess, CanBeEscapedWhenCastToString,
    HasBroadcastChannel, Jsonable, JsonSerializable, QueueableEntity, Stringable, UrlRoutable
{
    public function product(): BelongsTo;
    public function specifications(): BelongsToMany;
    public function specificationValues(): BelongsToMany;
    public function orderedSpecificationValues(): BelongsToMany;
    public function unit(): BelongsTo;
    public function items(): HasMany;
    public function carts(): BelongsToMany;
    public function fixSku(bool $updating = false): void;
}
