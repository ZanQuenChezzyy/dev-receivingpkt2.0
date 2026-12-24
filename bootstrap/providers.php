<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\ExecutivePanelProvider;
use App\Providers\Filament\PlanningNonSpPanelProvider;
use App\Providers\Filament\PlanningSparepartPanelProvider;
use App\Providers\Filament\PortalAuthPanelProvider;
use App\Providers\Filament\SparepartWarehousePanelProvider;

return [
    AppServiceProvider::class,
    PortalAuthPanelProvider::class,
    AdminPanelProvider::class,
    PlanningNonSpPanelProvider::class,
    PlanningSparepartPanelProvider::class,
    SparepartWarehousePanelProvider::class,
    ExecutivePanelProvider::class,
];
