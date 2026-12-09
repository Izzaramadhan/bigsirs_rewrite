<?php

namespace Database\Seeders;

use App\Enums\ActiveFlag;
use App\Models\Logistics\GoodsIssue;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\StockLog;
use App\Models\Logistics\StockMutation;
use App\Models\MasterData\GenericMedicine;
use App\Models\MasterData\MedicationSigna;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineCategory;
use App\Models\MasterData\MedicineClassification;
use App\Models\MasterData\MedicinePackage;
use App\Models\MasterData\MedicinePackageItem;
use App\Models\MasterData\MedicineRoute;
use App\Models\MasterData\MedicineUnit;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\Warehouse;

final class LogisticsDevelopmentSeeder extends DevelopmentModuleSeeder
{
    public const array MENU_LABELS = [
        MedicineCategory::MENU_LINK => 'Kategori Obat',
        MedicineUnit::MENU_LINK => 'Satuan Obat',
        Medicine::MENU_LINK => 'Obat',
        Supplier::MENU_LINK => 'Supplier',
        Warehouse::MENU_LINK => 'Gudang',
        MedicineRoute::MENU_LINK => 'Jalur Masuk Obat',
        MedicationSigna::MENU_LINK => 'Signa Obat',
        MedicinePackage::MENU_LINK => 'Master Paket Obat',
        Invoice::MENU_LINK => 'Faktur',
        StockMutation::MENU_LINK => 'Mutasi',
        StockLog::OPNAME_MENU_LINK => 'Stok Opname',
        GoodsIssue::MENU_LINK => 'Pengeluaran',
        GoodsIssue::POS_SALE_MENU_LINK => 'Penjualan Bebas',
    ];

    protected function seed(): void
    {
        $this->seedMedicineCategories();
        $this->seedMedicineUnits();
        $this->seedMedicineClassifications();
        $this->seedMedicineRoutes();
        $this->seedGenericMedicines();
        $this->seedMedicines();
        $this->seedSuppliers();
        $this->seedWarehouses();
        $this->seedMedicationSignas();
        $this->seedMedicinePackages();
    }

    private function seedMedicineCategories(): void
    {
        if (MedicineCategory::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $categories = [
            [
                'nama' => 'Analgesik',
                'deskripsi' => 'Obat pereda nyeri dan inflamasi.',
                'status' => '1',
            ],
            [
                'nama' => 'Antibiotik',
                'deskripsi' => 'Obat antimikroba untuk infeksi bakteri.',
                'status' => '1',
            ],
            [
                'nama' => 'Antipiretik',
                'deskripsi' => 'Obat penurun demam.',
                'status' => '1',
            ],
            [
                'nama' => 'Antasida',
                'deskripsi' => 'Obat penetral asam lambung.',
                'status' => '1',
            ],
            [
                'nama' => 'Kategori Obat Lama (Nonaktif)',
                'deskripsi' => 'Contoh kategori obat nonaktif.',
                'status' => '0',
            ],
        ];

        foreach ($categories as $category) {
            MedicineCategory::create($category);
        }
    }

    private function seedMedicineUnits(): void
    {
        if (MedicineUnit::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $units = [
            [
                'nama' => 'Tablet',
                'deskripsi' => 'Bentuk sediaan padat tablet.',
                'status' => '1',
            ],
            [
                'nama' => 'Kapsul',
                'deskripsi' => 'Bentuk sediaan kapsul.',
                'status' => '1',
            ],
            [
                'nama' => 'Botol',
                'deskripsi' => 'Kemasan botol untuk sediaan cair.',
                'status' => '1',
            ],
            [
                'nama' => 'Ampul',
                'deskripsi' => 'Wadah injeksi dosis tunggal.',
                'status' => '1',
            ],
            [
                'nama' => 'Satuan Obat Lama (Nonaktif)',
                'deskripsi' => 'Contoh satuan obat nonaktif.',
                'status' => '0',
            ],
        ];

        foreach ($units as $unit) {
            MedicineUnit::create($unit);
        }
    }

    private function seedMedicineClassifications(): void
    {
        if (MedicineClassification::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $classifications = [
            ['name' => 'Obat Bebas', 'description' => 'Golongan obat bebas berlogo hijau.', 'status' => 1],
            ['name' => 'Obat Bebas Terbatas', 'description' => 'Golongan obat bebas terbatas berlogo biru.', 'status' => 1],
            ['name' => 'Obat Keras', 'description' => 'Golongan obat keras dengan resep dokter.', 'status' => 1],
            ['name' => 'Golongan Lama (Nonaktif)', 'description' => 'Contoh golongan obat nonaktif.', 'status' => 0],
        ];

        foreach ($classifications as $classification) {
            MedicineClassification::create($classification);
        }
    }

    private function seedMedicineRoutes(): void
    {
        if (MedicineRoute::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $routes = [
            ['rute_obat' => 'Oral', 'obj_id' => 'MDCTx000000002', 'status' => 1],
            ['rute_obat' => 'Intravena', 'obj_id' => 'MDCTx000000003', 'status' => 1],
            ['rute_obat' => 'Topikal', 'obj_id' => 'MDCTx000000012', 'status' => 1],
            ['rute_obat' => 'Rute Lama (Nonaktif)', 'obj_id' => null, 'status' => 0],
        ];

        foreach ($routes as $route) {
            MedicineRoute::create($route);
        }
    }

    private function seedGenericMedicines(): void
    {
        if (GenericMedicine::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $generics = [
            ['nama_objek' => 'Paracetamol', 'sediaan' => 'Tablet 500 mg', 'status' => 1],
            ['nama_objek' => 'Amoxicillin', 'sediaan' => 'Kapsul 500 mg', 'status' => 1],
            ['nama_objek' => 'Omeprazole', 'sediaan' => 'Kapsul 20 mg', 'status' => 1],
            ['nama_objek' => 'Generik Lama (Nonaktif)', 'sediaan' => null, 'status' => 0],
        ];

        foreach ($generics as $generic) {
            GenericMedicine::create($generic);
        }
    }

    private function seedMedicines(): void
    {
        if (Medicine::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $units = MedicineUnit::query()->lockForUpdate()->pluck('id', 'nama');
        $categories = MedicineCategory::query()->lockForUpdate()->pluck('id', 'nama');
        $classifications = MedicineClassification::query()->lockForUpdate()->pluck('id', 'name');
        $routes = MedicineRoute::query()->lockForUpdate()->pluck('id', 'rute_obat');
        $generics = GenericMedicine::query()->lockForUpdate()->pluck('id', 'nama_objek');

        $medicines = [
            [
                'kode' => 'OBT-001',
                'nama' => 'Paracetamol 500mg Tablet',
                'kode_kfa' => '93001001',
                'fungsi' => 'Analgesik & antipiretik',
                'deskripsi' => 'Obat penurun demam dan pereda nyeri ringan.',
                'id_satuan_obat' => $units['Tablet'] ?? null,
                'id_kategori_obat' => $categories['Analgesik'] ?? null,
                'id_golongan' => $classifications['Obat Bebas'] ?? null,
                'id_obat_jalur_masuk' => $routes['Oral'] ?? null,
                'id_generik' => $generics['Paracetamol'] ?? null,
                'status' => '1',
            ],
            [
                'kode' => 'OBT-002',
                'nama' => 'Amoxicillin 500mg Kapsul',
                'kode_kfa' => '93001002',
                'fungsi' => 'Antibakteri spektrum luas',
                'deskripsi' => 'Antibiotik golongan penisilin.',
                'id_satuan_obat' => $units['Kapsul'] ?? null,
                'id_kategori_obat' => $categories['Antibiotik'] ?? null,
                'id_golongan' => $classifications['Obat Keras'] ?? null,
                'id_obat_jalur_masuk' => $routes['Oral'] ?? null,
                'id_generik' => $generics['Amoxicillin'] ?? null,
                'status' => '1',
            ],
            [
                'kode' => 'OBT-003',
                'nama' => 'Antasida Doen Suspensi 60ml',
                'kode_kfa' => null,
                'fungsi' => 'Penetral asam lambung',
                'deskripsi' => 'Suspensi untuk gejala maag dan hiperasiditas.',
                'id_satuan_obat' => $units['Botol'] ?? null,
                'id_kategori_obat' => $categories['Antasida'] ?? null,
                'id_golongan' => $classifications['Obat Bebas'] ?? null,
                'id_obat_jalur_masuk' => $routes['Oral'] ?? null,
                'id_generik' => null,
                'status' => '1',
            ],
            [
                'kode' => 'OBT-OLD',
                'nama' => 'Obat Lama (Nonaktif)',
                'kode_kfa' => null,
                'fungsi' => 'Arsip obat lama',
                'deskripsi' => 'Contoh data obat nonaktif.',
                'id_satuan_obat' => $units['Ampul'] ?? null,
                'id_kategori_obat' => $categories['Analgesik'] ?? null,
                'id_golongan' => $classifications['Obat Keras'] ?? null,
                'id_obat_jalur_masuk' => $routes['Intravena'] ?? null,
                'id_generik' => null,
                'status' => '0',
            ],
        ];

        foreach ($medicines as $medicine) {
            Medicine::create($medicine);
        }
    }

    private function seedSuppliers(): void
    {
        if (Supplier::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $suppliers = [
            [
                'nama' => 'PT Kimia Farma Trading',
                'telp' => '0215550101',
                'alamat' => 'Jl. Budi Utomo No. 1, Jakarta Pusat',
                'status' => 1,
            ],
            [
                'nama' => 'PT Enseval Putera Megatrading',
                'telp' => '0215550202',
                'alamat' => 'Jl. Pulo Lentut No. 10, Jakarta Timur',
                'status' => 1,
            ],
            [
                'nama' => 'PT Anugrah Argon Medica',
                'telp' => '0215550303',
                'alamat' => 'Jl. Boulevard Bintaro Jaya, Tangerang Selatan',
                'status' => 1,
            ],
            [
                'nama' => 'Supplier Lama (Nonaktif)',
                'telp' => '0245550999',
                'alamat' => 'Jl. Arsip Logistik No. 99, Semarang',
                'status' => 0,
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::create($supplier);
        }
    }

    private function seedWarehouses(): void
    {
        if (Warehouse::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $warehouses = [
            [
                'kode' => 'GDG-01',
                'nama' => 'Gudang Utama Farmasi',
                'deskripsi' => 'Gudang induk perbekalan farmasi',
                'status' => ActiveFlag::Active,
            ],
            [
                'kode' => '002',
                'nama' => 'Gudang Rawat Inap',
                'deskripsi' => 'Depo distribusi ruang rawat inap',
                'status' => ActiveFlag::Active,
            ],
            [
                'kode' => 'GDG-03',
                'nama' => 'Gudang IGD',
                'deskripsi' => 'Depo gawat darurat 24 jam',
                'status' => ActiveFlag::Active,
            ],
            [
                'kode' => 'GDG-OLD',
                'nama' => 'Gudang Lama (Nonaktif)',
                'deskripsi' => 'Gudang penyimpanan arsip lama',
                'status' => ActiveFlag::Inactive,
            ],
        ];

        foreach ($warehouses as $warehouse) {
            Warehouse::create($warehouse);
        }
    }

    private function seedMedicationSignas(): void
    {
        if (MedicationSigna::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $signas = [
            ['nama' => '3x sehari 1 Tablet/Kapsul', 'status' => 1],
            ['nama' => '2x sehari 1 Tablet/Kapsul', 'status' => 1],
            ['nama' => '1x sehari 1 Tablet/Kapsul sesudah makan', 'status' => 1],
            ['nama' => 'Signa Lama (Nonaktif)', 'status' => 0],
        ];

        foreach ($signas as $signa) {
            MedicationSigna::create($signa);
        }
    }

    private function seedMedicinePackages(): void
    {
        if (MedicinePackage::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $medicines = Medicine::query()
            ->where('status', '1')
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id', 'harga_jual']);

        if ($medicines->isEmpty()) {
            return;
        }

        $firstMed = $medicines->first();
        $secondMed = $medicines->skip(1)->first() ?? $firstMed;
        $timestamp = (float) now()->timestamp;

        $packages = [
            [
                'nama' => 'Paket Demam & Nyeri Dewasa',
                'harga' => 25000,
                'jumlah' => 1,
                'deskripsi' => 'Paket obat antipiretik dewasa',
                'status' => ActiveFlag::Active,
                'created_at' => $timestamp,
                'items' => [
                    ['medicine' => $firstMed, 'jumlah' => 10, 'sub_total' => 15000],
                    ['medicine' => $secondMed, 'jumlah' => 5, 'sub_total' => 10000],
                ],
            ],
            [
                'nama' => 'Paket Infeksi Ringan',
                'harga' => 45000,
                'jumlah' => 2,
                'deskripsi' => 'Paket antibiotik dan simtomatik',
                'status' => ActiveFlag::Active,
                'created_at' => $timestamp,
                'items' => [
                    ['medicine' => $secondMed, 'jumlah' => 10, 'sub_total' => 45000],
                ],
            ],
            [
                'nama' => 'Paket Obat Lama (Nonaktif)',
                'harga' => 10000,
                'jumlah' => 1,
                'deskripsi' => 'Arsip paket obat lama',
                'status' => ActiveFlag::Inactive,
                'created_at' => $timestamp,
                'items' => [
                    ['medicine' => $firstMed, 'jumlah' => 2, 'sub_total' => 10000],
                ],
            ],
        ];

        foreach ($packages as $packageData) {
            $items = $packageData['items'];
            unset($packageData['items']);

            $package = MedicinePackage::create($packageData);
            $seenMedicineIds = [];

            foreach ($items as $itemData) {
                $medId = $itemData['medicine']->id;
                if (in_array($medId, $seenMedicineIds, true)) {
                    continue;
                }
                $seenMedicineIds[] = $medId;

                MedicinePackageItem::create([
                    'id_ref_paket_obat' => $package->id,
                    'id_ref_obat' => $medId,
                    'jumlah' => $itemData['jumlah'],
                    'sub_total' => $itemData['sub_total'],
                    'status' => $package->status,
                ]);
            }
        }
    }
}
