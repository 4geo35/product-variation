<div class="p-indent-half bg-white border border-stroke rounded-base space-y-indent-xs {{ $variations->count() > 1 ? '' : 'hidden' }}">
    @if ($variations->count() > 1)
        @foreach($variations as $item)
            <div>
                @php($isActive = $variation->id == $item->id)
                <input class="hidden peer" id="productVariation-{{ $item->sku }}"
                       wire:loading.attr="disabled"
                       type="radio" name="productVariation" value="{{ $item->id }}" wire:model.live="variationId">
                <label class="flex items-start justify-between w-full space-x-indent p-indent-half border {{ $isActive ? 'border-primary bg-primary/10' : 'border-stroke hover:border-primary cursor-pointer' }} rounded-base group transition-colors peer-disabled:opacity-25 peer-disabled:pointer-events-none"
                       for="productVariation-{{ $item->sku }}">
                    <span class="{{ $isActive ? 'text-primary' : 'group-hover:text-primary' }} transition-colors">{{ $item->title }}</span>
                    <span class="flex flex-col space-y-1.25 text-right">
                        <span class="text-lg font-semibold">
                            {{ $item->human_price }} р. <span class="text-body/60 text-sm">/ {{ $variation->unit_text }}</span>
                        </span>
                        @if ($item->sale)
                            <span class="text-sm text-body line-through">{{ $item->human_old_price }} р.</span>
                        @endif
                    </span>
                </label>
            </div>
        @endforeach
    @endif
</div>
