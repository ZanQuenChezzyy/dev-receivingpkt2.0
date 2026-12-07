<?php

namespace App\Enums;

enum PlanningCommodityGroup: string
{
    case ChemicalMethanol = 'chemical_methanol';
    case CoalBoiler = 'coal_boiler';
    case Catalyst = 'catalyst';
    case SackThread = 'sack_thread';
    case OilFuelGas = 'oil_fuel_gas';
    case NpkRawMaterial = 'npk_raw_material';

    public function label(): string
    {
        return match ($this) {
            self::ChemicalMethanol => 'Kimia & Methanol',
            self::CoalBoiler => 'Batubara & Bahan Boiler',
            self::Catalyst => 'Katalis & Bahan Isian',
            self::SackThread => 'Karung & Benang Jahit',
            self::OilFuelGas => 'Oli, Solar, Grease & Gas',
            self::NpkRawMaterial => 'Bahan Baku NPK',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::ChemicalMethanol => 'Kimia',
            self::CoalBoiler => 'Batubara',
            self::Catalyst => 'Katalis',
            self::SackThread => 'Karung',
            self::OilFuelGas => 'Oli & Gas',
            self::NpkRawMaterial => 'Bahan Baku',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::ChemicalMethanol => 'info',
            self::CoalBoiler => 'gray',
            self::Catalyst => 'warning',
            self::SackThread => 'primary',
            self::OilFuelGas => 'danger',
            self::NpkRawMaterial => 'success',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
