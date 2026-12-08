<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\PlanningNonSpPanelProvider;
use App\Providers\Filament\PortalAuthPanelProvider;

return [
    AppServiceProvider::class,
    PortalAuthPanelProvider::class,
    AdminPanelProvider::class,
    PlanningNonSpPanelProvider::class,
];
