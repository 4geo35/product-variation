<?php

namespace GIS\ProductVariation\Livewire\Admin\ProductSpecifications;

use GIS\CategoryProduct\Interfaces\ProductInterface;
use GIS\CategoryProduct\Interfaces\SpecificationInterface;
use GIS\CategoryProduct\Models\Specification;
use GIS\ProductVariation\Facades\ProductVariationSpecificationActions;
use GIS\ProductVariation\Interfaces\ProductVariationInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class ListWire extends Component
{
    public ProductInterface $product;

    public EloquentCollection|null $specificationList = null;
    public string $searchTitle = "";

    public bool $displayData = false;
    public bool $displayDelete = false;
    public bool $displayOrder = false;

    public int|null $specificationId = null;

    public EloquentCollection|null $productVariations = null;
    public SpecificationInterface|null $specification = null;
    public array $availableSpecificationValues = [];
    public array $newSpecificationValues = [];

    public EloquentCollection|null $list = null;
    public bool $hasSearch = false;

    public function rules(): array
    {
        return [
            "newSpecificationValues" => ["nullable", "array"],
            "newSpecificationValues.*" => ["required", "numeric", "exists:specification_values,id"],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            "newSpecificationValues" => "Характеристики",
            "newSpecificationValues.*" => "Характеристика",
        ];
    }

    public function mount(): void
    {
        $this->freshSpecificationList();
    }

    public function updatedSearchTitle(): void
    {
        $this->freshSpecificationList();
    }

    public function render(): View
    {
        $specifications = $this->product->orderedVariationSpecifications;
        return view("pv::livewire.admin.product-specifications.list-wire", compact("specifications"));
    }

    public function clearSearch(): void
    {
        $this->reset("searchTitle");
        $this->freshSpecificationList();
    }

    public function closeData(): void
    {
        $this->resetFields();
        $this->displayData = false;
    }

    public function showCreate(): void
    {
        $this->resetFields();
        if (! $this->checkAuth()) { return; }
        $this->displayData = true;
        $this->freshSpecificationList();
    }

    public function clearChoose(): void
    {
        $this->resetFields();
        $this->freshSpecificationList();
    }

    public function chooseSpecification(int $specificationId): void
    {
        $this->productVariations = $this->product->variations()
            ->with(["specificationValues" => function ($query) {
                $query->select("id", "specification_id", "value");
                $query->with("specification:id,title");
            }])
            ->orderBy("title")
            ->get();

        if (! $this->productVariations->count()) {
            $this->addSpecification($specificationId);
            return;
        }

        $this->specificationId = $specificationId;
        $this->specification = $this->findModel();
        $this->availableSpecificationValues = ProductVariationSpecificationActions::getAvailableSpecification($this->product, $specificationId);
        $this->newSpecificationValues = [];
        foreach ($this->productVariations as $productVariation) {
            $this->newSpecificationValues[$productVariation->id] = "";
        }
    }

    public function addSpecification(int $specificationId): void
    {
        $this->specificationId = $specificationId;
        $model = $this->findModel();
        if (! $model) { return; }
        $this->validate();

        $exists = $this->product->variationSpecifications()->where("specification_id", $specificationId)->exists();
        if ($exists) {
            session()->flash("product-specification-modal-error", "Характеристика уже добавлена в список");
            $this->clearChoose();
            return;
        }

        $latestItem = $this->product->variationSpecifications()->orderByPivotDesc("priority")->first();
        if (! $latestItem) { $maxPriority = 0; }
        else { $maxPriority = $latestItem->pivot->priority; }
        $this->product->variationSpecifications()->attach($specificationId, [
            "priority" => $maxPriority + 1,
        ]);

        $errors = [];
        foreach ($this->productVariations as $productVariation) {
            /**
             * @var ProductVariationInterface $productVariation
             */
            if (empty($this->newSpecificationValues[$productVariation->id])) { continue; }
            $valueId = $this->newSpecificationValues[$productVariation->id];
            $exists = $productVariation->specificationValues()->where("specification_value_id", $valueId)->exists();
            if ($exists) {
                $errors[] = "Характеристика уже добавлена к вариации " . $productVariation->title;
                continue;
            }
            $productVariation->specificationValues()->attach($valueId);
        }
        if (! empty($errors)) {
            session()->flash("product-specification-modal-error", implode("; ", $errors));
        }

        $this->clearChoose();
        session()->flash("product-specification-modal-success", "Характеристика добавлена в список");
        $this->fireUpdateEvent();
    }

    public function closeDelete(): void
    {
        $this->resetFields();
        $this->displayDelete = false;
    }

    public function showDelete(int $modelId): void
    {
        $this->resetFields();
        $this->specificationId = $modelId;
        if (! $this->checkAuth()) { return; }
        $this->displayDelete = true;
    }

    public function confirmDelete(): void
    {
        if (! $this->checkAuth()) { return; }

        try {
            $this->product->variationSpecifications()->detach($this->specificationId);
            $values = $this->product->specifications()->where("specification_id", $this->specificationId)->pluck("id")->toArray();
            foreach ($this->product->variations as $variation) {
                /**
                 * @var ProductVariationInterface $variation
                 */
                $variation->specificationValues()->detach($values);
            }
        } catch (\Exception $exception) {
            session()->flash("product-specification-error", "Ошибка при удалении характеристики");
            $this->closeDelete();
            return;
        }

        session()->flash("product-specification-success", "Характеристика успешно удалено из списка");
        $this->closeDelete();
        $this->freshSpecificationList();
        $this->fireUpdateEvent();
    }

    public function showOrder(): void
    {
        if (! $this->checkAuth()) { return; }
        $this->displayOrder = true;
        $this->setItemList();
        $this->dispatch("update-list-product-specifications");
    }

    public function reorderItems(array $newOrder): void
    {
        if (! $this->checkAuth()) { return; }

        foreach ($newOrder as $priority => $id) {
            $this->product->variationSpecifications()->updateExistingPivot($id, [
                "priority" => $priority
            ]);
        }

        $this->resetFields();
        $this->setItemList();
        $this->freshSpecificationList();
    }

    protected function fireUpdateEvent(): void
    {
        $this->dispatch("add-new-specification-to-product-specifications");
    }

    protected function setItemList(): void
    {
        $this->list = $this->product->orderedVariationSpecifications;
    }

    protected function freshSpecificationList(): void
    {
        $existingSpecifications = DB::table("product_variation_specification")
            ->select("specification_id")
            ->where("product_id", $this->product->id);
        $modelClass = config("category-product.customSpecificationModel") ?? Specification::class;
        $this->specificationList = $modelClass::query()
            ->leftJoinSub($existingSpecifications, "exists", function ($join) {
                $join->on("specifications.id", "=", "exists.specification_id");
            })
            ->whereNull("specification_id")
            ->where("title", "LIKE", "%{$this->searchTitle}%")
            ->orderBy("title")
            ->get();
    }

    protected function resetFields(): void
    {
        $this->reset("specificationId", "specification", "availableSpecificationValues", "newSpecificationValues");
    }

    protected function findModel(): ?SpecificationInterface
    {
        $modelClass = config("category-product.customSpecificationModel") ?? Specification::class;
        $model = $modelClass::query()->find($this->specificationId);
        if (! $model) {
            session()->flash("product-specification-error", "Характеристика не найдена");
            $this->closeData();
            $this->closeDelete();
            $this->freshSpecificationList();
            return null;
        }
        return $model;
    }

    protected function checkAuth(): bool
    {
        try {
            $this->authorize("update", $this->product);
            return true;
        } catch (AuthorizationException $e) {
            session()->flash("product-specification-error", "Неавторизованное действие");
            $this->closeData();
            $this->closeDelete();
            return false;
        }
    }
}
