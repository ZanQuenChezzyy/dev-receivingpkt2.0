<?php

namespace Database\Seeders;

use App\Models\SparepartWarehouse;
use App\Models\User;
use App\Models\WarehouseDestination;
use Illuminate\Database\Seeder;

class SparepartWarehouseSeeder extends Seeder
{
    public function run(): void
    {
        $destSp1 = $this->findOrCreateDestination('GUDANG SPAREPART 1');
        $destSp2 = $this->findOrCreateDestination('GUDANG SPAREPART 2');
        $destExKpa = $this->findOrCreateDestination('GUDANG EX-KPA');
        $destSp3 = $this->findOrCreateDestination('GUDANG SPAREPART 3');

        $definitions = [
            [
                'storage_location' => '3B01',
                'group_code' => 'GS1',
                'group_name' => 'Gudang Sparepart 1',
                'name' => 'Gudang Sparepart 1',
                'warehouse_destination_id' => $destSp1?->id,
            ],
            [
                'storage_location' => '3B02',
                'group_code' => 'GS1',
                'group_name' => 'Gudang Sparepart 1',
                'name' => 'Gudang Sparepart 1',
                'warehouse_destination_id' => $destSp1?->id,
            ],
            [
                'storage_location' => '3C01',
                'group_code' => 'GS2',
                'group_name' => 'Gudang Sparepart 2',
                'name' => 'Gudang Bulk Material',
                'warehouse_destination_id' => $destSp2?->id,
            ],
            [
                'storage_location' => '3H01',
                'group_code' => 'GS2',
                'group_name' => 'Gudang Sparepart 2',
                'name' => 'Gudang Alat Berat',
                'warehouse_destination_id' => $destSp2?->id,
            ],
            [
                'storage_location' => '3B04',
                'group_code' => 'GS3',
                'group_name' => 'Gudang Sparepart 3',
                'name' => 'Gudang Ex KPA',
                'warehouse_destination_id' => $destExKpa?->id ?? $destSp3?->id,
            ],
            [
                'storage_location' => '3C02',
                'group_code' => 'GS3',
                'group_name' => 'Gudang Sparepart 3',
                'name' => 'Gudang Rotor',
                'warehouse_destination_id' => $destSp3?->id ?? $destExKpa?->id,
            ],
        ];

        foreach ($definitions as $item) {
            SparepartWarehouse::query()->updateOrCreate(
                ['storage_location' => $item['storage_location']],
                [
                    'group_code' => $item['group_code'],
                    'group_name' => $item['group_name'],
                    'name' => $item['name'],
                    'warehouse_destination_id' => $item['warehouse_destination_id'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Mencari `warehouse_destinations` berdasarkan nama; bila belum ada, hanya membuat baru
     * jika tersedia `pic_id` yang valid (karena kolom `pic_id` NOT NULL pada skema MySQL produksi).
     */
    private function findOrCreateDestination(string $name): ?WarehouseDestination
    {
        $existing = WarehouseDestination::query()->where('name', $name)->first();
        if ($existing instanceof WarehouseDestination) {
            return $existing;
        }

        $fallbackPicId = WarehouseDestination::query()->whereNotNull('pic_id')->value('pic_id')
            ?? User::query()->orderBy('id')->value('id');

        try {
            $payload = ['name' => $name];
            if ($fallbackPicId !== null) {
                $payload['pic_id'] = $fallbackPicId;
            }

            return WarehouseDestination::query()->create($payload);
        } catch (\Throwable) {
            return null;
        }
    }
}
