<div>
    <div class="card">
        <div class="card-header border-b-0">
            <div class="space-y-indent-half">
                @include("pv::admin.product-specifications.includes.title")
                <x-tt::notifications.error prefix="product-specification-" />
                <x-tt::notifications.success prefix="product-specification-" />
            </div>
        </div>
        @include("pv::admin.product-specifications.includes.table")
    </div>

    @include("pv::admin.product-specifications.includes.table-modals")
    @include("pv::admin.product-specifications.includes.order-modal")
</div>
