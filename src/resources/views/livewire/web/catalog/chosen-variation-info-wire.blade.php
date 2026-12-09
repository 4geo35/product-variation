<div class="flex flex-col items-start pb-indent-half border-b border-stroke space-y-indent-xs">
    @if ($variation)
        <div class="text-3xl font-semibold text-nowrap">
            {{ $variation->human_price }} р. <span class="text-body/60 text-sm">/ {{ $variation->unit_text }}</span>
        </div>
        @if ($variation->sale)
            <div class="text-body/60 line-through text-nowrap">{{ $variation->human_old_price }} р.</div>
        @endif
    @else
        <div class="text-xl font-semibold text-nowrap">
            Нет в продаже
        </div>
    @endif
</div>
