<?php

namespace App\Modules\User\Enums;

enum ModulePermission: string
{
    case FarmsView = 'farms.view';
    case FarmsCreate = 'farms.create';
    case FarmsUpdate = 'farms.update';
    case FarmsDelete = 'farms.delete';
    case HousesView = 'houses.view';
    case HousesCreate = 'houses.create';
    case HousesUpdate = 'houses.update';
    case HousesDelete = 'houses.delete';
    case LivestockView = 'livestock.view';
    case LivestockCreate = 'livestock.create';
    case LivestockUpdate = 'livestock.update';
    case LivestockDelete = 'livestock.delete';
    case ProductionView = 'production.view';
    case ProductionCreate = 'production.create';
    case ProductionUpdate = 'production.update';
    case ProductionDelete = 'production.delete';
    case ReportsView = 'reports.view';
    case FinanceView = 'finance.view';
    case FinanceCreate = 'finance.create';
    case FinanceUpdate = 'finance.update';
    case FinanceDelete = 'finance.delete';
    case InventoryView = 'inventory.view';
    case InventoryCreate = 'inventory.create';
    case InventoryUpdate = 'inventory.update';
    case InventoryDelete = 'inventory.delete';
    case HealthView = 'health.view';
    case HealthCreate = 'health.create';
    case HealthUpdate = 'health.update';
    case HealthDelete = 'health.delete';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
