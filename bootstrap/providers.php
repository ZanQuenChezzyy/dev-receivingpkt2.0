<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\PlanningNonSpPanelProvider;
use App\Providers\Filament\PortalAuthPanelProvider;
use App\Providers\Filament\SparepartWarehousePanelProvider;

return [
    AppServiceProvider::class,
    PortalAuthPanelProvider::class,
    AdminPanelProvider::class,
    PlanningNonSpPanelProvider::class,
    SparepartWarehousePanelProvider::class,
];
