<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\PlanningNonSpPanelProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    PlanningNonSpPanelProvider::class,
];
