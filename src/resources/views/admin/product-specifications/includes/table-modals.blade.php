<x-tt::modal.confirm wire:model="displayDelete">
    <x-slot name="title">Удалить характеристику</x-slot>
    <x-slot name="text">
        <div>Характеристика перестанет быть доступной для вариаций, а ее значения для вариации будут удалены!</div>
        <div class="font-semibold">Это может привести к появлению дублирующихся значений параметров у вариаций!</div>
    </x-slot>
</x-tt::modal.confirm>

<x-tt::modal.dialog wire:model="displayData">
    <x-slot name="title">Добавить характеристику</x-slot>
    <x-slot name="content">
        <div class="space-y-indent-half">
            @if (!$specification)
                <div class="flex flex-col space-y-indent-half md:flex-row md:space-x-indent-half md:space-y-0">
                    <input type="text" aria-label="Заголовок" placeholder="Заголовок" class="form-control"
                           wire:model.live="searchTitle">
                    <button type="button" class="btn btn-outline-primary" wire:click="clearSearch">
                        Очистить
                    </button>
                </div>
            @endif

            <x-tt::notifications.error prefix="product-specification-modal-" />
            <x-tt::notifications.success prefix="product-specification-modal-" />

            @if ($specificationList && ! $specification)
                <ul>
                    @if (!$specificationList->count())
                        <li class="py-2">
                            По вашему запросу ничего не нашлось. Возможно, характеристики, которые вас интересуют, уже добавлены к списку.
                        </li>
                    @endif
                    @foreach($specificationList as $specificationItem)
                        <li class="py-2 border-b border-secondary last-of-type:border-b-0">
                            <div class="flex items-start justify-between space-x-indent-half">
                                <a href="{{ route('admin.specifications.index') }}?title={{ $specificationItem->title }}"
                                   class="font-semibold hover:text-primary-hover"
                                   target="_blank">
                                    {{ $specificationItem->title }}
                                </a>
                                <button type="button"
                                        wire:loading.attr="disabled"
                                        wire:click="chooseSpecification({{ $specificationItem->id }})"
                                        class="cursor-pointer text-success hover:text-success-hover">
                                    <x-tt::ico.circle-plus />
                                </button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($specification)
                <div>Значения <span class="font-semibold">{{ $specification->title }}</span> для вариаций</div>

                @foreach($productVariations as $productVariationItem)
                    <div>
                        <div class="inline-block mb-2">
                            <span class="font-medium">{{ $productVariationItem->title }}</span> {{ $productVariationItem->specification_value_string }}
                        </div>
                        @isset($availableSpecificationValues)
                            <select class="form-select {{ $errors->has('newSpecificationValues.' . $productVariationItem->id) || $errors->has("newSpecificationValues") ? 'border-danger' : '' }}"
                                    wire:model="newSpecificationValues.{{ $productVariationItem->id }}">
                                <option value="">Выберите...</option>
                                @foreach($availableSpecificationValues as $specificationValueItem)
                                    <option
                                        value="{{ $specificationValueItem->id }}">{{ $specificationValueItem->value }}</option>
                                @endforeach
                            </select>
                            <x-tt::form.error name="newSpecificationValues.{{ $productVariationItem->id }}"/>
                        @endisset
                        @if ($loop->last)
                            <x-tt::form.error name="newSpecificationValues"/>
                        @endif
                    </div>
                @endforeach

                <div class="flex items-center space-x-indent-half">
                    <button type="button" class="btn btn-outline-dark" wire:click="clearChoose">
                        Отмена
                    </button>
                    <button type="button" class="btn btn-primary"
                            wire:click="addSpecification({{ $specification->id }})"
                            wire:loading.attr="disabled">
                        Добавить
                    </button>
                </div>
            @endif
        </div>
    </x-slot>
</x-tt::modal.dialog>
