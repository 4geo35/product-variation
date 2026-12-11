<div class="col w-full 2xl:w-3/8 mb-indent 2xl:order-last">
    <div class="bg-white p-indent border border-stroke rounded-base">
        <livewire:pv-chosen-variation-info :$product />
        <div class="flex flex-wrap justify-between items-center space-x-indent-half">
            @include("pv::web.variations.variation-button")
            @includeIf("pf::web.favorite.btn-switcher")
        </div>
    </div>
</div>
