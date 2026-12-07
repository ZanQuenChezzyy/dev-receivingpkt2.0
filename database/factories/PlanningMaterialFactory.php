<?php

namespace Database\Factories;

use App\Enums\PlanningCommodityGroup;
use App\Models\PlanningMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanningMaterial>
 */
class PlanningMaterialFactory extends Factory
{
    protected $model = PlanningMaterial::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'material_code' => (string) fake()->unique()->numberBetween(4000001, 4999999),
            'name' => fake()->words(3, true),
            'commodity_group' => PlanningCommodityGroup::ChemicalMethanol,
            'material_group' => '6810',
            'purchasing_group' => '30',
            'uom' => 'Kg',
            'is_import' => false,
            'boh' => 1000,
            'boo' => 0,
            'qc_qty' => 0,
            'monthly_usage' => 500,
            'min_stock' => 500,
            'safety_stock' => 1000,
            'rop' => 2500,
            'last_oe_format' => 'cif_pv',
        ];
    }
}
