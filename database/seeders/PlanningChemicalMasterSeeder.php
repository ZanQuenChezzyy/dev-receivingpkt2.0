<?php

namespace Database\Seeders;

use App\Enums\PlanningCommodityGroup;
use App\Models\PlanningMaterial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class PlanningChemicalMasterSeeder extends Seeder
{
    /**
     * Peta halaman Buku Spesifikasi Bahan Kimia Rev 2 untuk 54 material resmi PKT.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const SPEK_CATALOG = [
        '3000023' => ['METHANOL', 'Buku hal. 54'],
        '4000027' => ['Pewarna Urea', 'Buku hal. 51'],
        '4000214' => ['Lubricating Oil, General P: DOW; DOTHERM-A', 'Buku hal. 53'],
        '4000633' => ['Degreaser (Afduner)', 'Buku hal. 48'],
        '4000634' => ['Sulfamic Acid', 'Buku hal. 49'],
        '4000638' => ['Sodium Hydroxide (NaOH) Flake', 'Buku hal. 28'],
        '4000653' => ['Potassium Vanadate (KVO3)', 'Buku hal. 41'],
        '4000656' => ['Potassium Carbonate (K2CO3)', 'Buku hal. 40'],
        '4000657' => ['Hydrochloric Acid (HCl) - 30%', 'Buku hal. 26'],
        '4000666' => ['Biocide / Anti bakteri', 'Buku hal. 35'],
        '4000667' => ['LIMESTONE PULVERIZED [CAO] 70% MIN', 'Buku hal. 56'],
        '4000668' => ['Anti Foaming (UCON)', 'Revisi 2'],
        '4000669' => ['Ethylene Glycol', 'Buku hal. 52'],
        '4000671' => ['Trisodium Phosphate (TSP)', 'Buku hal. 31'],
        '4000674' => ['Benfield Activator Tech Grade (ACT-1)', 'Buku hal. 42'],
        '4000675' => ['Trichloroethylene', 'Buku hal. 50'],
        '4000677' => ['ALUMUNIUM SULPHATE (TAWAS) ; MIN 17.00%', 'Buku hal. 57'],
        '4000678' => ['Anti Scale Inhibitor P-1A', 'Buku hal. 8'],
        '4000680' => ['Calcium Hypochlorite 54.00%wt min.', 'Buku hal. 59'],
        '4000681' => ['Citric Acid Inhibited', 'Buku hal. 12'],
        '4000682' => ['Sulfuric Acid (H2SO4) - 98%', 'Buku hal. 27'],
        '4000683' => ['METHYL DIETANOLAMINE ACTIVATED', 'Buku hal. 45'],
        '4000684' => ['Antifoam Amerel 1500', 'Revisi 2'],
        '4000689' => ['Anti Scale Low Temperature', 'Buku hal. 7'],
        '4000691' => ['Potassium Nitrite (KNO2)', 'Buku hal. 43'],
        '4000693' => ['Diethanolamine (DEA)', 'Buku hal. 39'],
        '4000694' => ['Anti Foam', 'Buku hal. 9'],
        '4000695' => ['Anti Scale High Temperature', 'Buku hal. 6'],
        '4000698' => ['CALCIUM STEARATE:96% MIN', 'Buku hal. 55'],
        '4000699' => ['Sodium Nitrite Inhibited', 'Buku hal. 32'],
        '4000704' => ['Neutralizing Amine', 'Buku hal. 29'],
        '4000717' => ['Sodium Hydroxide (Liquid, 48%wt)', 'Buku hal. 16'],
        '4000719' => ['Scale Inhibitor (Phosphoric Acid)', 'Buku hal. 34'],
        '4000720' => ['FIRE SUPPRESION CHEMICAL', 'Buku hal. 58'],
        '4000730' => ['Sodium Hypochlorite (NaOCl)', 'Buku hal. 10'],
        '4000731' => ['Anti Scalant SWRO/BWRO', 'Buku hal. 11'],
        '4000732' => ['Sodium EDTA (EDTA Base)', 'Buku hal. 13'],
        '4000733' => ['Phosphate Base RO Membrane Cleaning', 'Buku hal. 14'],
        '4000734' => ['Phosphate Base RO Membrane Cleaning', 'Buku hal. 15'],
        '4000741' => ['METHYL DIETANOLAMINE ACTIVATED (ENRICHED)', 'Buku hal. 44'],
        '4000743' => ['Sodium Meta Bisulphite (Flake)', 'Buku hal. 18'],
        '4000745' => ['Dispersant / Scale Inhibitor', 'Buku hal. 36'],
        '4000746' => ['Anti Scalant SWRO/BWRO P-5', 'Buku hal. 17'],
        '4000748' => ['Bromine / Chlorine Enhancer', 'Buku hal. 37'],
        '4000751' => ['O2 Scavanger', 'Buku hal. 30'],
        '4001415' => ['EDTA 4Na P-5', 'Buku hal. 19'],
        '4001419' => ['SDBS; LAS-80', 'Buku hal. 20'],
        '4001812' => ['Degreaser (Biocleaner)', 'Buku hal. 47'],
        '4003060' => ['Anti-Adhesion RO P5', 'Buku hal. 21'],
        '4003061' => ['Alkaline-Based Membrane Cleaning RO P5', 'Buku hal. 25'],
        '4003072' => ['Anti Scalant RO P5', 'Buku hal. 23'],
        '4003073' => ['Acid-Based Membrane Cleaning RO P5', 'Buku hal. 24'],
        '4003074' => ['Stabilized Biocide RO P5', 'Buku hal. 22'],
        '6060989' => ['Sodium Nitrite Pabrik 1A (liquid)', 'Buku hal. 33'],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! Schema::hasTable('planning_materials')) {
            return;
        }

        $jsonPath = database_path('data/planning_prtext.json');
        if (! is_file($jsonPath)) {
            return;
        }

        $decoded = json_decode((string) file_get_contents($jsonPath), true);
        if (! is_array($decoded)) {
            return;
        }

        $specs = is_array($decoded['spec'] ?? null) ? $decoded['spec'] : [];
        $reqs = is_array($decoded['req'] ?? null) ? $decoded['req'] : [];

        $chemicalCodes = array_values(array_unique([
            ...array_keys(self::SPEK_CATALOG),
            ...array_keys($specs),
        ]));

        foreach ($chemicalCodes as $code) {
            $code = (string) $code;
            $spec = $specs[$code] ?? null;
            $req = $reqs[$code] ?? null;
            $spekMeta = self::SPEK_CATALOG[$code] ?? null;

            $name = (string) ($spec['n'] ?? $req['n'] ?? ($spekMeta[0] ?? "Material {$code}"));
            $specReference = $spekMeta[1] ?? null;

            $flags = null;
            $ownText = null;
            if (is_array($req)) {
                $ownText = isset($req['own']) ? (string) $req['own'] : null;
                $flags = array_filter([
                    'coa' => $req['coa'] ?? null,
                    'kim' => $req['kim'] ?? null,
                    'pk' => $req['pk'] ?? null,
                    'k3' => $req['k3'] ?? null,
                    'b3' => $req['b3'] ?? null,
                    'kh' => $req['kh'] ?? null,
                    'sp' => $req['sp'] ?? null,
                    'tol' => $req['tol'] ?? null,
                ], static fn (mixed $v): bool => is_string($v) && trim($v) !== '');
            }

            $existing = PlanningMaterial::query()->where('material_code', $code)->first();

            if ($existing instanceof PlanningMaterial) {
                $existing->forceFill([
                    'spec_reference' => $existing->spec_reference ?: $specReference,
                    'spec_json' => $existing->spec_json ?: $spec,
                    'requirement_flags' => $existing->requirement_flags ?: $flags,
                    'own_requirement_text' => $existing->own_requirement_text ?: $ownText,
                ])->save();

                continue;
            }

            PlanningMaterial::query()->create([
                'material_code' => $code,
                'name' => $name,
                'commodity_group' => PlanningCommodityGroup::ChemicalMethanol,
                'uom' => 'Kg',
                'is_import' => $code === '3000023',
                'last_oe_format' => $code === '3000023' ? 'import_mp' : 'cif_pv',
                'manufacturer' => is_array($spec) && ! empty($spec['b']) ? (string) $spec['b'] : null,
                'spec_reference' => $specReference,
                'spec_json' => $spec,
                'requirement_flags' => $flags,
                'own_requirement_text' => $ownText,
            ]);
        }
    }
}
