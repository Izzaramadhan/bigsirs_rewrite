<?php

namespace Database\Seeders;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Bed;
use App\Models\MasterData\Building;
use App\Models\MasterData\Floor;
use App\Models\MasterData\Room;
use App\Models\MasterData\RoomClass;
use App\Models\MasterData\Ward;

final class BedsDevelopmentSeeder extends DevelopmentModuleSeeder
{
    public const array MENU_LABELS = [
        Building::MENU_LINK => 'Gedung',
        Floor::MENU_LINK => 'Lantai',
        Ward::MENU_LINK => 'Bangsal',
        Room::MENU_LINK => 'Kamar',
        Bed::MENU_LINK => 'Bed',
        RoomClass::MENU_LINK => 'Kelas',
    ];

    protected function seed(): void
    {
        $this->seedBuildings();
        $this->seedFloors();
        $this->seedWards();
        $this->seedRoomClasses();
        $this->seedRooms();
        $this->seedBeds();
    }

    private function seedBuildings(): void
    {
        if (Building::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $buildings = [
            ['nama' => 'Gedung Teratai', 'deskripsi' => 'Gedung Rawat Jalan dan Poliklinik Utama', 'status' => ActiveFlag::Active],
            ['nama' => 'Gedung Mawar', 'deskripsi' => 'Gedung Rawat Inap Terpadu', 'status' => ActiveFlag::Active],
            ['nama' => 'Gedung Anggrek', 'deskripsi' => 'Gedung Instalasi Bedah Sentral dan ICU', 'status' => ActiveFlag::Active],
            ['nama' => 'Gedung Melati (Lama)', 'deskripsi' => 'Gedung lama tidak aktif', 'status' => ActiveFlag::Inactive],
        ];

        foreach ($buildings as $building) {
            Building::create($building);
        }
    }

    private function seedFloors(): void
    {
        if (Floor::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $teratai = Building::query()->where('nama', 'Gedung Teratai')->first(['id']);
        $mawar = Building::query()->where('nama', 'Gedung Mawar')->first(['id']);

        if ($teratai === null || $mawar === null) {
            return;
        }

        $floors = [
            ['id_gedung' => $teratai->id, 'nama' => 'Lantai 1', 'deskripsi' => 'Poliklinik Umum & Pendaftaran', 'status' => ActiveFlag::Active],
            ['id_gedung' => $teratai->id, 'nama' => 'Lantai 2', 'deskripsi' => 'Poliklinik Spesialis', 'status' => ActiveFlag::Active],
            ['id_gedung' => $mawar->id, 'nama' => 'Lantai 1', 'deskripsi' => 'Rawat Inap Kelas 1 & 2', 'status' => ActiveFlag::Active],
            ['id_gedung' => $mawar->id, 'nama' => 'Lantai Basement (Lama)', 'deskripsi' => 'Lantai nonaktif sementara', 'status' => ActiveFlag::Inactive],
        ];

        foreach ($floors as $floor) {
            Floor::create($floor);
        }
    }

    private function seedWards(): void
    {
        if (Ward::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $teratai = Building::query()->where('nama', 'Gedung Teratai')->first(['id']);
        $mawar = Building::query()->where('nama', 'Gedung Mawar')->first(['id']);

        if ($teratai === null || $mawar === null) {
            return;
        }

        $terataiL1 = Floor::query()->where('id_gedung', $teratai->id)->where('nama', 'Lantai 1')->first(['id']);
        $terataiL2 = Floor::query()->where('id_gedung', $teratai->id)->where('nama', 'Lantai 2')->first(['id']);
        $mawarL1 = Floor::query()->where('id_gedung', $mawar->id)->where('nama', 'Lantai 1')->first(['id']);

        if ($terataiL1 === null || $terataiL2 === null || $mawarL1 === null) {
            return;
        }

        $wards = [
            ['id_lantai' => $terataiL1->id, 'kode' => 'BGS-T1', 'nama' => 'Bangsal Melati', 'deskripsi' => 'Bangsal rawat jalan & observasi Teratai', 'status' => ActiveFlag::Active],
            ['id_lantai' => $terataiL2->id, 'kode' => 'BGS-T2', 'nama' => 'Bangsal Anggrek', 'deskripsi' => 'Bangsal bedah & spesialis Teratai', 'status' => ActiveFlag::Active],
            ['id_lantai' => $mawarL1->id, 'kode' => 'BGS-M1', 'nama' => 'Bangsal Melati', 'deskripsi' => 'Bangsal rawat inap Mawar Lantai 1', 'status' => ActiveFlag::Active],
            ['id_lantai' => $mawarL1->id, 'kode' => 'BGS-M0', 'nama' => 'Bangsal Kenanga (Lama)', 'deskripsi' => 'Bangsal lama nonaktif', 'status' => ActiveFlag::Inactive],
        ];

        foreach ($wards as $ward) {
            Ward::create($ward);
        }
    }

    private function seedRoomClasses(): void
    {
        if (RoomClass::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $classes = [
            ['kode' => 'VIP', 'nama' => 'VIP', 'harga' => 350000, 'kode_aplicares' => 'VVP', 'kode_sirs' => '1', 'deskripsi' => 'Kelas perawatan VIP', 'status' => ActiveFlag::Active],
            ['kode' => 'KLS-1', 'nama' => 'Kelas 1', 'harga' => 200000, 'kode_aplicares' => 'KL1', 'kode_sirs' => '3', 'deskripsi' => 'Kelas perawatan 1', 'status' => ActiveFlag::Active],
            ['kode' => 'KLS-2', 'nama' => 'Kelas 2', 'harga' => 125000, 'kode_aplicares' => 'KL2', 'kode_sirs' => '4', 'deskripsi' => 'Kelas perawatan 2', 'status' => ActiveFlag::Active],
            ['kode' => 'KLS-3', 'nama' => 'Kelas 3', 'harga' => 75000, 'kode_aplicares' => 'KL3', 'kode_sirs' => '5', 'deskripsi' => 'Kelas perawatan 3 (lama)', 'status' => ActiveFlag::Inactive],
        ];

        foreach ($classes as $roomClass) {
            RoomClass::create($roomClass);
        }
    }

    private function seedRooms(): void
    {
        if (Room::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $wardMelatiT1 = Ward::query()->where('kode', 'BGS-T1')->first(['id']);
        $wardAnggrekT2 = Ward::query()->where('kode', 'BGS-T2')->first(['id']);
        $wardMelatiM1 = Ward::query()->where('kode', 'BGS-M1')->first(['id']);

        $vip = RoomClass::query()->where('kode', 'VIP')->first(['id']);
        $kelas1 = RoomClass::query()->where('kode', 'KLS-1')->first(['id']);
        $kelas2 = RoomClass::query()->where('kode', 'KLS-2')->first(['id']);

        if ($wardMelatiT1 === null || $wardAnggrekT2 === null || $wardMelatiM1 === null
            || $vip === null || $kelas1 === null || $kelas2 === null) {
            return;
        }

        $rooms = [
            ['id_bangsal' => $wardMelatiT1->id, 'id_kelas' => $vip->id, 'kode' => 'KMR-01', 'nama' => 'Kamar Melati 1', 'deskripsi' => 'Kamar VIP dekat nurse station', 'status' => ActiveFlag::Active],
            ['id_bangsal' => $wardMelatiT1->id, 'id_kelas' => $kelas1->id, 'kode' => 'KMR-02', 'nama' => 'Kamar Melati 2', 'deskripsi' => 'Kamar Kelas 1 dua bed', 'status' => ActiveFlag::Active],
            ['id_bangsal' => $wardAnggrekT2->id, 'id_kelas' => $kelas2->id, 'kode' => 'KMR-03', 'nama' => 'Kamar Anggrek 1', 'deskripsi' => 'Kamar pasca operasi lantai 2', 'status' => ActiveFlag::Active],
            ['id_bangsal' => $wardMelatiM1->id, 'id_kelas' => $kelas1->id, 'kode' => 'KMR-04', 'nama' => 'Kamar Mawar Lama', 'deskripsi' => 'Kamar nonaktif sementara', 'status' => ActiveFlag::Inactive],
        ];

        foreach ($rooms as $room) {
            Room::create($room);
        }
    }

    private function seedBeds(): void
    {
        if (Bed::query()->withDeleted()->lockForUpdate()->first(['id']) !== null) {
            return;
        }

        $melati1 = Room::query()->where('kode', 'KMR-01')->first(['id']);
        $melati2 = Room::query()->where('kode', 'KMR-02')->first(['id']);
        $anggrek1 = Room::query()->where('kode', 'KMR-03')->first(['id']);

        if ($melati1 === null || $melati2 === null || $anggrek1 === null) {
            return;
        }

        $beds = [
            ['id_kamar' => $melati1->id, 'nama' => 'Bed Melati 1A', 'deskripsi' => 'Bed utama VIP dekat jendela', 'status' => ActiveFlag::Active],
            ['id_kamar' => $melati2->id, 'nama' => 'Bed Melati 2A', 'deskripsi' => 'Bed sisi kiri Kelas 1', 'status' => ActiveFlag::Active],
            ['id_kamar' => $anggrek1->id, 'nama' => 'Bed Anggrek 1A', 'deskripsi' => 'Bed pemulihan lantai 2', 'status' => ActiveFlag::Active],
            ['id_kamar' => $melati2->id, 'nama' => 'Bed Melati 2B (Lama)', 'deskripsi' => 'Bed nonaktif sementara', 'status' => ActiveFlag::Inactive],
        ];

        foreach ($beds as $bed) {
            Bed::create($bed);
        }
    }
}
