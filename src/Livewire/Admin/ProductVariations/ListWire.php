<?php

namespace GIS\ProductVariation\Livewire\Admin\ProductVariations;

use GIS\CategoryProduct\Interfaces\ProductInterface;
use GIS\ProductVariation\Facades\ProductVariationSpecificationActions;
use GIS\ProductVariation\Interfaces\ProductVariationInterface;
use GIS\ProductVariation\Models\MeasurementUnit;
use GIS\ProductVariation\Models\ProductVariation;
use GIS\ProductVariation\Rules\UniqueProductVariationSpecificationSet;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class ListWire extends Component
{
    public ProductInterface $product;

    public EloquentCollection|null $units = null;
    public Collection|null $specificationList = null;

    public bool $displayData = false;
    public bool $displayDelete = false;

    public float $price = 0;
    public float|null $oldPrice = null;
    public bool $sale = false;
    public string $sku = "";
    public string $title = "";
    public string $unit = "";
    public int|null $minimalOrder = null;
    public array $specifications = [];

    public int|null $variationId = null;

    public function rules(): array
    {
        $uniqueCondition = "unique:product_variations,sku";
        if ($this->variationId) $uniqueCondition .= ",{$this->variationId}";
        $rules = [
            "title" => ["required", "string", "max:150"],
            "price" => ["required", "numeric", "min:0"],
            "oldPrice" => ["nullable", "numeric", "min:0"],
            "sku" => ["nullable", "string", "max:150", $uniqueCondition],
            "unit" => ["nullable", "exists:measurement_units,id"],
            "minimalOrder" => ["nullable", "numeric", "min:2"],
        ];
        if ($this->specificationList?->isNotEmpty()) {
            $rules["specifications.*"] = ["required", "numeric", "exists:specification_values,id"];
            $rules["specifications"] = ["required", "array", new UniqueProductVariationSpecificationSet($this->product, $this->variationId)];
        }
        return $rules;
    }

    public function validationAttributes(): array
    {
        return [
            "price" => "Цена",
            "oldPrice" => "Цена без скидки",
            "sku" => "SKU",
            "title" => "Заголовок",
            "unit" => "Единица измерения",
            "minimalOrder" => "Минимальный заказ",
            "specifications.*" => "Характеристика",
            "specifications" => "Характеристики",
        ];
    }

    public function render(): View
    {
        $variations = $this->product->variations()
            ->with(["unit:id,title", "specificationValues" => function ($query) {
                $query->select("id", "specification_id", "value");
                $query->with("specification:id,title");
            }])
            ->orderBy("sku")
            ->get();
        return view("pv::livewire.admin.product-variations.list-wire", compact("variations"));
    }

    public function closeData(): void
    {
        $this->resetFields();
        $this->displayData = false;
    }

    public function showCreate(): void
    {
        $this->resetFields();
        if (! $this->checkAuth("create")) { return; }

        $this->displayData = true;
        $this->setVariables();
    }

    public function store(): void
    {
        if (! $this->checkAuth("create")) { return; }
        $this->validate();

        $variation = $this->product->variations()->create([
            "price" => $this->price,
            "old_price" => $this->oldPrice,
            "sale" => $this->sale ? now() : null,
            "sku" => $this->sku,
            "title" => $this->title,
            "unit_id" => empty($this->unit) ? null : $this->unit,
            "minimalOrder" => $this->minimalOrder,
        ]);
        /**
         * @var ProductVariationInterface $variation
         */
        $variation->specificationValues()->sync(array_values($this->specifications));

        session()->flash("variation-success", "Вариация успешно добавлена");
        $this->closeData();
    }

    public function showEdit(int $variationId): void
    {
        $this->resetFields();
        $this->variationId = $variationId;
        $variation = $this->findModel();
        if (! $variation) { return; }
        if (! $this->checkAuth("update", $variation)) { return; }

        $this->price = $variation->price;
        $this->oldPrice = $variation->old_price;
        $this->sale = (bool) $variation->sale;
        $this->sku = $variation->sku;
        $this->title = $variation->title;
        $this->unit = $variation->unit_id ?? "";
        $this->minimalOrder = $variation->minimal_order;
        foreach ($variation->specificationValues as $specificationValue) {
            $this->specifications[$specificationValue->specification_id] = $specificationValue->id;
        }

        $this->displayData = true;
        $this->setVariables();
    }

    public function update(): void
    {
        $variation = $this->findModel();
        if (! $variation) { return; }
        if (! $this->checkAuth("update", $variation)) { return; }
        $this->validate();

        $variation->update([
            "price" => $this->price,
            "old_price" => $this->oldPrice,
            "sale" => $this->sale ? now() : null,
            "sku" => $this->sku,
            "title" => $this->title,
            "unit_id" => empty($this->unit) ? null : $this->unit,
            "minimal_order" => $this->minimalOrder,
        ]);
        $variation->specificationValues()->sync(array_values($this->specifications));

        session()->flash("variation-success", "Вариация успешно обновлена");
        $this->closeData();
    }

    public function closeDelete(): void
    {
        $this->displayDelete = false;
        $this->resetFields();
    }

    public function showDelete(int $variationId): void
    {
        $this->resetFields();
        $this->variationId = $variationId;
        $variation = $this->findModel();
        if (! $variation) { return; }
        if (! $this->checkAuth("delete", $variation)) { return; }
        $this->displayDelete = true;
    }

    public function confirmDelete(): void
    {
        $variation = $this->findModel();
        if (! $variation) { return; }
        if (! $this->checkAuth("delete", $variation)) { return; }

        try {
            $variation->delete();
            session()->flash("variation-success", "Вариация успешно удалена");
        } catch (\Exception $exception) {
            session()->flash("variation-error", "Ошибка при удалении вариации");
        }

        $this->closeDelete();
    }

    public function switchPublish(int $variationId): void
    {
        $this->resetFields();
        $this->variationId = $variationId;
        $variation = $this->findModel();
        if (! $variation) { return; }
        if (! $this->checkAuth("update", $variation)) { return; }

        $variation->update([
            "published_at" => $variation->published_at ? null : now(),
        ]);
    }

    #[On("add-new-specification-to-product-specifications")]
    public function freshList(): void
    {
        $this->product = $this->product->fresh();
        $this->setSpecifications();
    }

    protected function setVariables(): void
    {
        $this->setUnits();
        $this->setSpecifications();
    }

    protected function setUnits(): void
    {
        $modelClass = config("product-variation.customUnitModel") ?? MeasurementUnit::class;
        $this->units = $modelClass::query()
            ->select("id", "title")
            ->orderBy("title")
            ->get();
        if (! $this->units->count()) { $this->units = null; }
    }

    protected function setSpecifications(): void
    {
        $this->specificationList = ProductVariationSpecificationActions::getAvailableSpecifications($this->product);
        if (! empty($this->specifications)) { return; }
        $this->specifications = [];
        foreach ($this->specificationList as $item) {
            $this->specifications[$item->id] = null;
        }
    }

    protected function findModel(): ?ProductVariationInterface
    {
        $variationModelClass = config("product-variation.customVariationModel") ?? ProductVariation::class;
        $variation = $variationModelClass::find($this->variationId);
        if (! $variation) {
            session()->flash("variation-error", "Вариация не найдена");
            $this->closeData();
            $this->closeDelete();
            return null;
        }
        return $variation;
    }

    protected function resetFields(): void
    {
        $this->reset(["variationId", "price", "oldPrice", "sale", "sku", "title", "minimalOrder", "unit", "specifications"]);
    }

    protected function checkAuth(string $action, ?ProductVariationInterface $variation = null): bool
    {
        try {
            $variationModelClass = config("product-variation.customVariationModel") ?? ProductVariation::class;
            $this->authorize($action, $variation ?? $variationModelClass);
            return true;
        } catch (AuthorizationException $e) {
            session()->flash("variation-error", "Неавторизованное действие");
            $this->closeData();
            $this->closeDelete();
            return false;
        }
    }
}
