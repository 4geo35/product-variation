<div class="card">
    <div class="card-header">
        <h2 class="font-medium text-2xl text-nowrap mr-indent-half">
            Привязана к вариации
        </h2>
    </div>
    <div class="card-body">
        <div class="space-y-indent-xs">
            @foreach($products as $product)
                <div>
                    <a href="{{ route('admin.products.show', ['product' => $product]) }}"
                       class="text-primary hover:text-primary-hover">
                        {{ $product->title }}
                    </a>
                </div>
            @endforeach
        </div>
        <div class="flex items-center justify-between mt-indent-half">
            <div>{{ __("Total") }}: {{ $products->total() }}</div>
            {{ $products->links("tt::pagination.live") }}
        </div>
    </div>
</div>
