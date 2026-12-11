<div class="{{ $variations->count() > 1 ? '' : 'hidden' }}">
    @if ($variations->count() > 1)
        @foreach($availableSpecifications as $item)
            <div>
                <x-tt::h5 class="mb-indent-xs">{{ $item->title }}:</x-tt::h5>
                <div class="flex flex-wrap">
                    @foreach($item->available as $valueItem)
                        @php
                            $isActive = ! empty($chosenSpecifications[$item->id]) && $chosenSpecifications[$item->id] == $valueItem->id;
                            $isHighlighted = ! empty($highlightedValues[$valueItem->id]);
                            $activeClass = "text-primary border-primary bg-primary/10";
                            $highlightedClass = "text-body border-stroke bg-body-bg cursor-pointer";
                            $defaultClass = "text-body border-stroke bg-stroke hover:bg-body-bg cursor-pointer";
                        @endphp
                        <button type="button"
                                wire:click="chooseVariation({{ Js::from($item->title) }}, {{ Js::from($valueItem->value) }})"
                                wire:loading.attr="disabled"
                                class="inline-flex items-center justify-center h-10 px-indent-half mr-indent-xs mb-indent-xs text-sm border rounded-base {{ $isActive ? $activeClass : ($isHighlighted ? $highlightedClass : $defaultClass) }} hover:text-primary hover:border-primary transition-colors disabled:cursor-default disabled:pointer-events-none disabled:opacity-25">
                            {{ $valueItem->value }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endforeach
    @endif
</div>
