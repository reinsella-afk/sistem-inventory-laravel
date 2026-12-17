<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Location;
use App\Models\Supplier;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['code' => 'CAT-ELK', 'name' => 'Elektronik', 'description' => 'Perangkat komputer, monitor, dan elektronik kantor'],
            ['code' => 'CAT-PGD', 'name' => 'Perangkat Gudang', 'description' => 'Scanner barcode, timbangan digital, dan alat bantu gudang'],
            ['code' => 'CAT-ATK', 'name' => 'Alat Tulis', 'description' => 'Kertas, tinta printer, dan perlengkapan tulis kantor'],
            ['code' => 'CAT-KMS', 'name' => 'Kemasan', 'description' => 'Kardus, lakban, bubble wrap, dan material pengepakan'],
            ['code' => 'CAT-GDG', 'name' => 'Perlengkapan Gudang', 'description' => 'Pallet plastik, label thermal, dan perlengkapan penyimpanan'],
            ['code' => 'CAT-FRN', 'name' => 'Furnitur', 'description' => 'Kursi ergonomis, meja kerja, dan rak arsip'],
            ['code' => 'CAT-K3L', 'name' => 'Keselamatan Kerja', 'description' => 'Rompi safety, sarung tangan, dan perlengkapan K3'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['code' => $category['code']], $category);
        }

        $units = [
            ['name' => 'Pieces', 'abbreviation' => 'pcs'],
            ['name' => 'Box', 'abbreviation' => 'box'],
            ['name' => 'Unit', 'abbreviation' => 'unit'],
            ['name' => 'Liter', 'abbreviation' => 'liter'],
            ['name' => 'Kilogram', 'abbreviation' => 'kg'],
            ['name' => 'Rim', 'abbreviation' => 'rim'],
            ['name' => 'Botol', 'abbreviation' => 'botol'],
            ['name' => 'Roll', 'abbreviation' => 'roll'],
        ];

        foreach ($units as $unit) {
            Unit::updateOrCreate(['abbreviation' => $unit['abbreviation']], $unit);
        }

        $suppliers = [
            [
                'name' => 'PT Nusantara Elektro Mandiri',
                'phone' => '021-5550192',
                'email' => 'sales@nusantaraelektro.co.id',
                'address' => 'Jl. Jend. Sudirman Kav. 45, Jakarta Selatan',
            ],
            [
                'name' => 'CV Paperindo Jaya Abadi',
                'phone' => '021-8843210',
                'email' => 'order@paperindojaya.co.id',
                'address' => 'Kawasan Industri Jababeka Blok C-12, Bekasi',
            ],
            [
                'name' => 'PT Kemas Prima Logistik',
                'phone' => '031-7402291',
                'email' => 'cs@kemasprima.id',
                'address' => 'Jl. Rungkut Industri III No. 18, Surabaya',
            ],
            [
                'name' => 'UD Sentosa Safety & Tools',
                'phone' => '022-4219087',
                'email' => 'halo@sentosatools.com',
                'address' => 'Jl. Soekarno Hatta No. 310, Bandung',
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::updateOrCreate(['name' => $supplier['name']], $supplier);
        }

        $locations = [
            ['warehouse' => 'Gudang Pusat', 'rack' => 'Rak A-01', 'location_name' => 'Zona Elektronik & IT', 'capacity' => 200],
            ['warehouse' => 'Gudang Pusat', 'rack' => 'Rak B-02', 'location_name' => 'Zona Alat Tulis Kantor', 'capacity' => 500],
            ['warehouse' => 'Gudang Pusat', 'rack' => 'Rak C-01', 'location_name' => 'Zona Material Kemasan', 'capacity' => 1000],
            ['warehouse' => 'Gudang Timur', 'rack' => 'Rak D-03', 'location_name' => 'Zona Perlengkapan & Pallet', 'capacity' => 350],
            ['warehouse' => 'Gudang Barat', 'rack' => 'Rak E-01', 'location_name' => 'Zona Furnitur & K3', 'capacity' => 150],
        ];

        foreach ($locations as $location) {
            Location::updateOrCreate(
                [
                    'warehouse' => $location['warehouse'],
                    'rack' => $location['rack'],
                    'location_name' => $location['location_name'],
                ],
                ['capacity' => $location['capacity']]
            );
        }
    }
}
