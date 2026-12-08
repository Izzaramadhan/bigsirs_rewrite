<?php

namespace Database\Seeders;

use App\Enums\ActiveFlag;
use App\Models\MasterData\ActivityType;
use App\Models\MasterData\RadiologyCategory;
use App\Models\MasterData\RadiologyGroup;
use App\Models\MasterData\RadiologyGroupItemGroup;
use App\Models\MasterData\RadiologyItem;
use App\Models\MasterData\RadiologyItemGroup;
use App\Models\MasterData\RadiologyType;

final class RadiologyDevelopmentSeeder extends DevelopmentModuleSeeder
{
    public const array MENU_LABELS = [
        RadiologyCategory::MENU_LINK => 'Kategori Rad',
        RadiologyType::MENU_LINK => 'Tipe Rad',
        RadiologyItemGroup::MENU_LINK => 'Kelompok Item Rad',
        RadiologyItem::MENU_LINK => 'Item Rad',
        RadiologyGroup::MENU_LINK => 'Grup Rad',
    ];

    protected function seed(): void
    {
        $this->seedRadiologyCategories();
        $this->seedRadiologyTypes();
        $this->seedRadiologyItemGroups();
        $this->seedRadiologyItems();
        $this->seedRadiologyGroups();
    }

    private function seedRadiologyCategories(): void
    {
        if (RadiologyCategory::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $categories = [
            [
                'nama' => 'Radiografi Konvensional',
                'deskripsi' => 'Pemeriksaan rontgen konvensional polos.',
                'status' => '1',
                'loinc_code' => '24606-6',
                'loinc_url' => 'https://loinc.org/24606-6/',
                'snomed_code' => '363680008',
                'snomed_url' => 'https://snomed.info/id/363680008',
            ],
            [
                'nama' => 'Ultrasonografi',
                'deskripsi' => 'Pemeriksaan ultrasonografi (USG) organ.',
                'status' => '1',
                'loinc_code' => '24598-5',
                'loinc_url' => 'https://loinc.org/24598-5/',
                'snomed_code' => '16310003',
                'snomed_url' => 'https://snomed.info/id/16310003',
            ],
            [
                'nama' => 'CT Scan',
                'deskripsi' => 'Pemeriksaan tomografi komputer.',
                'status' => '1',
                'loinc_code' => '24725-4',
                'loinc_url' => 'https://loinc.org/24725-4/',
                'snomed_code' => null,
                'snomed_url' => null,
            ],
            [
                'nama' => 'Radiologi Lama (Nonaktif)',
                'deskripsi' => 'Contoh kategori radiologi nonaktif.',
                'status' => '0',
                'loinc_code' => null,
                'loinc_url' => null,
                'snomed_code' => null,
                'snomed_url' => null,
            ],
        ];

        foreach ($categories as $category) {
            RadiologyCategory::create($category);
        }
    }

    private function seedRadiologyTypes(): void
    {
        if (RadiologyType::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $types = [
            [
                'nama' => 'Foto Polos',
                'deskripsi' => 'Pemeriksaan radiografi polos standar.',
                'status' => 1,
            ],
            [
                'nama' => 'Kontras',
                'deskripsi' => 'Pemeriksaan radiologi dengan media kontras.',
                'status' => 1,
            ],
            [
                'nama' => 'Intervensi',
                'deskripsi' => 'Tindakan radiologi intervensional.',
                'status' => 1,
            ],
            [
                'nama' => 'Tipe Rad Lama (Nonaktif)',
                'deskripsi' => 'Contoh tipe radiologi nonaktif.',
                'status' => 0,
            ],
        ];

        foreach ($types as $type) {
            RadiologyType::create($type);
        }
    }

    private function seedRadiologyItemGroups(): void
    {
        if (RadiologyItemGroup::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $groups = [
            [
                'nama' => 'Thorax & Paru',
                'deskripsi' => 'Kelompok pemeriksaan radiologi area dada dan paru.',
                'status' => '1',
            ],
            [
                'nama' => 'Kepala & Leher',
                'deskripsi' => 'Kelompok pemeriksaan radiologi kranial dan servikal.',
                'status' => '1',
            ],
            [
                'nama' => 'Abdomen & Pelvis',
                'deskripsi' => 'Kelompok pemeriksaan radiologi rongga perut dan panggul.',
                'status' => '1',
            ],
            [
                'nama' => 'Kelompok Rad Lama (Nonaktif)',
                'deskripsi' => 'Contoh kelompok item radiologi nonaktif.',
                'status' => '0',
            ],
        ];

        foreach ($groups as $group) {
            RadiologyItemGroup::create($group);
        }
    }

    private function seedRadiologyItems(): void
    {
        if (RadiologyItem::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $groupIds = RadiologyItemGroup::query()
            ->whereIn('nama', ['Thorax & Paru', 'Kepala & Leher', 'Abdomen & Pelvis'])
            ->pluck('id', 'nama');

        $items = [
            [
                'nama' => 'Rontgen Thorax PA',
                'id_kelompok_item_rad' => $groupIds->get('Thorax & Paru'),
                'status' => 1,
            ],
            [
                'nama' => 'Rontgen Thorax Lateral',
                'id_kelompok_item_rad' => $groupIds->get('Thorax & Paru'),
                'status' => 1,
            ],
            [
                'nama' => 'Rontgen Skull AP/Lateral',
                'id_kelompok_item_rad' => $groupIds->get('Kepala & Leher'),
                'status' => 1,
            ],
            [
                'nama' => 'Item Rad Lama (Nonaktif)',
                'id_kelompok_item_rad' => $groupIds->get('Abdomen & Pelvis'),
                'status' => 0,
            ],
        ];

        foreach ($items as $item) {
            RadiologyItem::create($item);
        }
    }

    private function seedRadiologyGroups(): void
    {
        if (RadiologyGroup::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $categoryIds = RadiologyCategory::query()->pluck('id', 'nama');
        $typeIds = RadiologyType::query()->pluck('id', 'nama');
        $activityIds = ActivityType::query()->pluck('id', 'nama');
        $itemGroupIds = RadiologyItemGroup::query()->pluck('id', 'nama');

        $groups = [
            [
                'nama' => 'Rontgen Thorax Standar',
                'id_kategori_rad' => $categoryIds->get('Radiografi Konvensional'),
                'id_tipe_rad' => $typeIds->get('Foto Polos'),
                'id_ref_jenis_kegiatan' => $activityIds->get('Radiodiagnostik'),
                'harga' => 150000,
                'harga_interpretasi' => 50000,
                'deskripsi' => 'Pemeriksaan foto polos dada standar.',
                'status' => 1,
                'loinc_code' => '24606-6',
                'loinc_url' => 'https://loinc.org/24606-6/',
                'item_groups' => ['Thorax & Paru'],
            ],
            [
                'nama' => 'CT Scan Kepala Tanpa Kontras',
                'id_kategori_rad' => $categoryIds->get('CT Scan'),
                'id_tipe_rad' => $typeIds->get('Foto Polos'),
                'id_ref_jenis_kegiatan' => $activityIds->get('C.T. Scan'),
                'harga' => 850000,
                'harga_interpretasi' => 200000,
                'deskripsi' => 'Pemindaian CT Scan kepala non-kontras.',
                'status' => 1,
                'loinc_code' => '24725-4',
                'loinc_url' => 'https://loinc.org/24725-4/',
                'item_groups' => ['Kepala & Leher'],
            ],
            [
                'nama' => 'USG Abdomen Upper-Lower',
                'id_kategori_rad' => $categoryIds->get('Ultrasonografi'),
                'id_tipe_rad' => $typeIds->get('Kontras'),
                'id_ref_jenis_kegiatan' => $activityIds->get('Radiodiagnostik'),
                'harga' => 350000,
                'harga_interpretasi' => 100000,
                'deskripsi' => 'Ultrasonografi abdomen atas dan bawah.',
                'status' => 1,
                'loinc_code' => null,
                'loinc_url' => null,
                'item_groups' => ['Abdomen & Pelvis', 'Thorax & Paru'],
            ],
            [
                'nama' => 'Grup Rad Lama (Nonaktif)',
                'id_kategori_rad' => $categoryIds->get('Radiografi Konvensional'),
                'id_tipe_rad' => $typeIds->get('Foto Polos'),
                'id_ref_jenis_kegiatan' => $activityIds->get('Radiodiagnostik'),
                'harga' => 100000,
                'harga_interpretasi' => 25000,
                'deskripsi' => 'Contoh grup radiologi nonaktif.',
                'status' => 0,
                'loinc_code' => null,
                'loinc_url' => null,
                'item_groups' => [],
            ],
        ];

        foreach ($groups as $payload) {
            $groupNames = $payload['item_groups'];
            unset($payload['item_groups']);

            $group = RadiologyGroup::create($payload);
            foreach ($groupNames as $groupName) {
                $itemGroupId = $itemGroupIds->get($groupName);
                if ($itemGroupId !== null) {
                    RadiologyGroupItemGroup::create([
                        'id_grup_rad' => $group->id,
                        'id_kelompok_rad' => $itemGroupId,
                        'status' => ActiveFlag::Active,
                    ]);
                }
            }
        }
    }
}
