<?php

namespace GIS\ProductVariation\Livewire\Admin\ProductVariations;

use GIS\CategoryProduct\Interfaces\ProductInterface;
use GIS\CategoryProduct\Interfaces\SpecificationInterface;
use GIS\CategoryProduct\Models\Specification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class ProductSpecificationListWire extends Component
{
    public ProductInterface $product;

    public EloquentCollection|null $specificationList = null;
    public string $searchTitle = "";

    public bool $displayData = false;
    public bool $displayDelete = false;
    public bool $displayOrder = false;

    public int|null $specificationId = null;

    public SpecificationInterface|null $specification = null;

    public EloquentCollection|null $list = null;
    public bool $hasSearch = false;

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
        if (! $this->product->variations->count()) {
            $this->addSpecification($specificationId);
            return;
        }

        $this->specificationId = $specificationId;
        $this->specification = $this->findModel();
        // TODO: set variation list
    }

    public function addSpecification(int $specificationId): void
    {
        $this->specificationId = $specificationId;
        $model = $this->findModel();
        if (! $model) { return; }

        // TODO: make variation values validation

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
        $this->clearChoose();
        session()->flash("product-specification-modal-success", "Характеристика добавлена в список");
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
            // TODO: clear specification values for variations
        } catch (\Exception $exception) {
            session()->flash("product-specification-error", "Ошибка при удалении характеристики");
            $this->closeDelete();
            return;
        }

        session()->flash("product-specification-success", "Характеристика успешно удалено из списка");
        $this->closeDelete();
        $this->freshSpecificationList();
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
        $this->reset("specificationId", "specification");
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
