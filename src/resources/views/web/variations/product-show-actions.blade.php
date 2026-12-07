<div class="col w-1/4">
    <div class="bg-white p-indent border border-stroke rounded-base">
        <livewire:pv-chosen-variation-info :$product />
        <div class="flex justify-between items-center space-x-indent-half">
            @include("pv::web.variations.variation-button")
            @includeIf("pf::web.favorite.btn-switcher")
        </div>
    </div>
</div>
