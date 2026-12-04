<x-tt::table>
    <x-slot name="head">
        <tr>
            <x-tt::table.heading class="text-left text-nowrap">Заголовок/SKU</x-tt::table.heading>
            <x-tt::table.heading class="text-left text-nowrap">Цена</x-tt::table.heading>
            <x-tt::table.heading class="text-left text-nowrap">Мин. заказ</x-tt::table.heading>
            <x-tt::table.heading class="text-left text-nowrap">Характеристики</x-tt::table.heading>
            <x-tt::table.heading>Действия</x-tt::table.heading>
        </tr>
    </x-slot>
    <x-slot name="body">
        @foreach($variations as $item)
            <tr>
                <td>
                    <div>{{ $item->title }}</div>
                    <div class="text-sm text-body/60">{{ $item->sku }}</div>
                </td>
                <td>
                    <div class="text-nowrap font-medium">{{ $item->human_price }} р./{{ $item->unit_text }}</div>
                    @if ($item->old_price)
                        <div class="text-nowrap line-through text-body/60 font-medium">
                            {{ $item->human_old_price }} р./{{ $item->unit_text }}
                        </div>
                    @endif
                    @if ($item->sale)
                        <div class="font-semibold text-sm">Скидка активна</div>
                    @endif
                </td>
                <td>{{ $item->minimal_order ?? "-" }}</td>
                <td>
                    <div class="space-y-indent-xs">
                        @foreach($item->orderedSpecificationValues as $specificationValue)
                            <div class="flex items-start justify-between space-x-2">
                                <span>{{ $specificationValue->specification->title }}:</span>
                                <span class="font-medium">{{ $specificationValue->value }}</span>
                            </div>
                        @endforeach
                    </div>
                </td>
                <td>
                    <div class="flex justify-center">
                        <button type="button" class="btn btn-dark px-btn-x-ico rounded-e-none"
                                wire:loading.attr="disabled"
                                wire:click="showEdit({{ $item->id }})">
                            <x-tt::ico.edit />
                        </button>
                        <button type="button" class="btn btn-danger px-btn-x-ico rounded-s-none"
                                wire:loading.attr="disabled"
                                wire:click="showDelete({{ $item->id }})">
                            <x-tt::ico.trash />
                        </button>

                        <button type="button" class="btn {{ $item->published_at ? 'btn-success' : 'btn-danger' }} px-btn-x-ico ml-indent-half"
                                wire:loading.attr="disabled"
                                wire:click="switchPublish({{ $item->id }})">
                            @if ($item->published_at)
                                <x-tt::ico.toggle-on />
                            @else
                                <x-tt::ico.toggle-off />
                            @endif
                        </button>
                    </div>
                </td>
            </tr>
        @endforeach
    </x-slot>
</x-tt::table>
