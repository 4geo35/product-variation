<?php

namespace GIS\ProductVariation;

use GIS\CategoryProduct\Events\ProductDeletedEvent;
use GIS\ProductVariation\Events\CreateNewOrderEvent;
use GIS\ProductVariation\Events\VariationDeletedEvent;
use GIS\ProductVariation\Helpers\OrderActionsManager;
use GIS\ProductVariation\Helpers\ProductVariationActionsManager;
use GIS\ProductVariation\Helpers\ProductVariationSpecificationActionsManager;
use GIS\ProductVariation\Interfaces\OrderInterface;
use GIS\ProductVariation\Interfaces\ProductVariationInterface;
use GIS\ProductVariation\Listeners\ClearProductSpecificationRelationOnProductDeleted;
use GIS\ProductVariation\Listeners\DeleteProductVariationsOnProductDeletedListener;
use GIS\ProductVariation\Listeners\RemoveProductFromOrderItemOnProductDeletedListener;
use GIS\ProductVariation\Listeners\RemoveVariationFromOrderItemListener;
use GIS\ProductVariation\Listeners\SendNewOrderNotifyListener;
use GIS\ProductVariation\Livewire\Admin\Orders\ManageCustomerWire;
use GIS\ProductVariation\Livewire\Admin\Orders\MangeItemsWire;
use GIS\ProductVariation\Livewire\Admin\ProductSpecifications\ListWire as AdminProductSpecificationsListWire;
use GIS\ProductVariation\Livewire\Admin\ProductSpecifications\ProductListWire as AdminProductSpecificationListInProductWire;
use GIS\ProductVariation\Livewire\Web\Catalog\ChooseVariationWire;
use GIS\ProductVariation\Livewire\Web\Catalog\ChosenVariationInfoWire;
use GIS\ProductVariation\Livewire\Web\Catalog\OrderSingleVariationWire;
use GIS\ProductVariation\Livewire\Web\Catalog\ProductTeaserChooseVariationWire;
use GIS\ProductVariation\Livewire\Web\Catalog\ShowOrderSingleVariationButtonWire;
use GIS\ProductVariation\Models\MeasurementUnit;
use GIS\ProductVariation\Models\Order;
use GIS\ProductVariation\Models\OrderItem;
use GIS\ProductVariation\Models\OrderState;
use GIS\ProductVariation\Models\ProductVariation;
use GIS\ProductVariation\Observers\OrderItemObserver;
use GIS\ProductVariation\Observers\OrderObserver;
use GIS\ProductVariation\Observers\OrderStateObserver;
use GIS\ProductVariation\Observers\ProductVariationObserver;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use GIS\ProductVariation\Livewire\Admin\ProductVariations\ListWire as AdminVariationListWire;
use GIS\ProductVariation\Livewire\Admin\OrderStates\IndexWire as AdminOrderStateIndexWire;
use GIS\ProductVariation\Livewire\Admin\MeasurementUnits\IndexWire as AdminMeasurementUnitIndexWire;
use GIS\ProductVariation\Livewire\Admin\Orders\IndexWire as AdminOrderIndexWire;
use GIS\ProductVariation\Livewire\Admin\Orders\InfoWire as AdminOrderInfoWire;

class ProductVariationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->loadMigrationsFrom(__DIR__ . "/database/migrations");
        $this->mergeConfigFrom(__DIR__ . "/config/product-variation.php", "product-variation");
        $this->initFacades();
        $this->bindInterfaces();
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . "/resources/views", "pv");
        $this->loadRoutesFrom(__DIR__ . "/routes/admin.php");
        $this->expandConfiguration();
        $this->observeModels();
        $this->setPolicies();
        $this->addLivewireComponents();
        $this->listenEvents();
    }

    protected function setPolicies(): void
    {
        Gate::policy(config("product-variation.customVariationModel") ?? ProductVariation::class, config("product-variation.variationPolicy"));
        Gate::policy(config("product-variation.customOrderStateModel") ?? OrderState::class, config("product-variation.statePolicy"));
        Gate::policy(config("product-variation.customOrderModel") ?? Order::class, config("product-variation.orderPolicy"));
        Gate::policy(config("product-variation.customUnitModel") ?? MeasurementUnit::class, config("product-variation.unitPolicy"));
    }

    protected function initFacades(): void
    {
        $this->app->singleton("order-actions", function () {
            $managerClass = config("product-variation.customOrderActionsManager") ?? OrderActionsManager::class;
            return new $managerClass();
        });

        $this->app->singleton("product-variation-actions", function () {
            $managerClass = config("product-variation.customProductVariationActionsManager") ?? ProductVariationActionsManager::class;
            return new $managerClass();
        });

        $this->app->singleton("product-variation-specification-actions", function () {
            $managerClass = config("product-variation.customProductVariationSpecificationActionsManager") ?? ProductVariationSpecificationActionsManager::class;
            return new $managerClass();
        });
    }

    protected function bindInterfaces(): void
    {
        $variationClass = config("product-variation.customVariationModel") ?? ProductVariation::class;
        $this->app->bind(ProductVariationInterface::class, $variationClass);

        $orderClass = config("product-variation.customOrderModel") ?? Order::class;
        $this->app->bind(OrderInterface::class, $orderClass);
    }

    protected function listenEvents(): void
    {
        $listenerClass = config("product-variation.customNewOrderListener") ?? SendNewOrderNotifyListener::class;
        Event::listen(CreateNewOrderEvent::class, $listenerClass);

        $listenerClass = config("product-variation.customRemoveVariationFromOrderItemListener") ?? RemoveVariationFromOrderItemListener::class;
        Event::listen(VariationDeletedEvent::class, $listenerClass);

        $listenerClass = config("product-variation.customRemoveProductFromOrderItemOnProductDeletedListener") ?? RemoveProductFromOrderItemOnProductDeletedListener::class;
        Event::listen(ProductDeletedEvent::class, $listenerClass);

        $listenerClass = config("product-variation.customDeleteProductVariationsOnProductDeletedListener") ?? DeleteProductVariationsOnProductDeletedListener::class;
        Event::listen(ProductDeletedEvent::class, $listenerClass);

        $listenerClass = config("product.variation.customClearProductSpecificationRelationOnProductDeletedListener") ?? ClearProductSpecificationRelationOnProductDeleted::class;
        Event::listen(ProductDeletedEvent::class, $listenerClass);
    }

    protected function observeModels(): void
    {
        $variationModelClass = config("product-variation.customVariationModel") ?? ProductVariation::class;
        $variationObserverClass = config("product-variation.customVariationModelObserver") ?? ProductVariationObserver::class;
        $variationModelClass::observe($variationObserverClass);

        $stateModelClass = config("product-variation.customOrderStateModel") ?? OrderState::class;
        $stateObserverClass = config("product-variation.customOrderStateModelObserver") ?? OrderStateObserver::class;
        $stateModelClass::observe($stateObserverClass);

        $orderModelClass = config("product-variation.customOrderModel") ?? Order::class;
        $orderObserverClass = config("product-variation.customOrderModelObserver") ?? OrderObserver::class;
        $orderModelClass::observe($orderObserverClass);

        $itemModelClass = config("product-variation.customOrderItemModel") ?? OrderItem::class;
        $itemObserverClass = config("product-variation.customOrderItemModelObserver") ?? OrderItemObserver::class;
        $itemModelClass::observe($itemObserverClass);
    }

    protected function expandConfiguration(): void
    {
        $pv = app()->config["product-variation"];

        $um = app()->config["user-management"];
        $permissions = $um["permissions"];
        $permissions[] = [
            "title" => $pv["variationPolicyTitle"],
            "key" => $pv["variationPolicyKey"],
            "policy" => $pv["variationPolicy"]
        ];
        $permissions[] = [
            "title" => $pv["statePolicyTitle"],
            "key" => $pv["statePolicyKey"],
            "policy" => $pv["statePolicy"]
        ];
        $permissions[] = [
            "title" => $pv["orderPolicyTitle"],
            "key" => $pv["orderPolicyKey"],
            "policy" => $pv["orderPolicy"]
        ];
        $permissions[] = [
            "title" => $pv["unitPolicyTitle"],
            "key" => $pv["unitPolicyKey"],
            "policy" => $pv["unitPolicy"]
        ];
        app()->config["user-management.permissions"] = $permissions;

        // Sort options
        $sortOptions = $this->app->config["category-product.sortOptions"];
        $sortOptions = array_merge($sortOptions, config("product-variation.sortOptions"));
        app()->config["category-product.sortOptions"] = $sortOptions;
    }

    protected function addLivewireComponents(): void
    {
        $component = config("product-variation.customAdminVariationListComponent");
        Livewire::component(
            "pv-admin-variation-list",
            $component ?? AdminVariationListWire::class
        );

        $component = config("product-variation.customAdminProductSpecificationListComponent");
        Livewire::component(
            "pv-admin-product-specification-list",
            $component ?? AdminProductSpecificationsListWire::class
        );

        $component = config("product-variation.customAdminProductSpecificationListInProductComponent");
        Livewire::component(
            "pv-admin-product-specification-list-in-product",
            $component ?? AdminProductSpecificationListInProductWire::class
        );

        $component = config("product-variation.customAdminOrderStateIndexComponent");
        Livewire::component(
            "pv-admin-order-states-index",
            $component ?? AdminOrderStateIndexWire::class
        );

        $component = config("product-variation.customAminUnitIndexComponent");
        Livewire::component(
            "pv-admin-measurement-units-index",
            $component ?? AdminMeasurementUnitIndexWire::class
        );

        $component = config("product-variation.customAdminOrderIndexComponent");
        Livewire::component(
            "pv-admin-orders-index",
            $component ?? AdminOrderIndexWire::class
        );

        $component = config("product-variation.customAdminManageCustomerComponent");
        Livewire::component(
            "pv-admin-manage-customer",
            $component ?? ManageCustomerWire::class
        );

        $component = config("product-variation.customAdminManageItemsComponent");
        Livewire::component(
            "pv-admin-manage-items",
            $component ?? MangeItemsWire::class
        );

        $component = config("product-variation.customAdminOrderInfoComponent");
        Livewire::component(
            "pv-admin-order-info",
            $component ?? AdminOrderInfoWire::class
        );

        $component = config("product-variation.customWebChooseVariationComponent");
        Livewire::component(
            "pv-choose-variation",
            $component ?? ChooseVariationWire::class
        );

        $component = config("product-variation.customWebOrderSingleVariationComponent");
        Livewire::component(
            "pv-order-single-variation",
            $component ?? OrderSingleVariationWire::class
        );

        $component = config("product-variation.customWebTeaserChooseVariationComponent");
        Livewire::component(
            "pv-teaser-choose-variation",
            $component ?? ProductTeaserChooseVariationWire::class
        );

        $component = config("product-variation.customWebShowOrderSingleVariationButtonComponent");
        Livewire::component(
            "pv-show-order-single-variation-button",
            $component ?? ShowOrderSingleVariationButtonWire::class
        );

        $component = config("product-variation.customWebChosenVariationInfoComponent");
        Livewire::component(
            "pv-chosen-variation-info",
            $component ?? ChosenVariationInfoWire::class
        );
    }
}
