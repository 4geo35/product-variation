<x-tt::table>
    <x-slot name="head">
        <tr>
            <x-tt::table.heading class="text-left text-nowrap">Характеристика</x-tt::table.heading>
            <x-tt::table.heading>Действия</x-tt::table.heading>
        </tr>
    </x-slot>
    <x-slot name="body">
        @foreach($specifications as $item)
            <tr>
                <td>
                    <a href="{{ route('admin.specifications.index') }}?title={{ $item->title }}"
                       target="_blank"
                       class="text-primary hover:text-primary-hover">
                        {{ $item->title }}
                    </a>
                </td>
                <td>
                    @can("update", $product)
                        <div class="flex justify-center">
                            <button type="button" class="btn btn-danger px-btn-x-ico"
                                    wire:loading.attr="disabled"
                                    wire:click="showDelete({{ $item->id }})">
                                <x-tt::ico.trash/>
                            </button>
                        </div>
                    @endcan
                </td>
            </tr>
        @endforeach
    </x-slot>
</x-tt::table>
