<?php

use App\Models\Access\GroupMenu;
use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\Billing\Billing;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Logistics\GoodsIssue;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\StockLog;
use App\Models\Logistics\StockMutation;
use App\Models\MasterData\ActivityType;
use App\Models\MasterData\Bed;
use App\Models\MasterData\Building;
use App\Models\MasterData\DietType;
use App\Models\MasterData\District;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\DoctorSchedule;
use App\Models\MasterData\Education;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Floor;
use App\Models\MasterData\FollowUpHandling;
use App\Models\MasterData\GenericMedicine;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\Icd10Code;
use App\Models\MasterData\Icd9Cm;
use App\Models\MasterData\LaboratoryCategory;
use App\Models\MasterData\LaboratoryGroup;
use App\Models\MasterData\LaboratoryGroupItem;
use App\Models\MasterData\LaboratoryItem;
use App\Models\MasterData\LetterType;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\MedicalProcedurePolyclinic;
use App\Models\MasterData\MedicalProcedureReportGroup;
use App\Models\MasterData\MedicalProcedureTariffComponent;
use App\Models\MasterData\MedicationSigna;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineCategory;
use App\Models\MasterData\MedicineClassification;
use App\Models\MasterData\MedicinePackage;
use App\Models\MasterData\MedicinePackageItem;
use App\Models\MasterData\MedicineRoute;
use App\Models\MasterData\MedicineUnit;
use App\Models\MasterData\Occupation;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Position;
use App\Models\MasterData\ProcedureCategory;
use App\Models\MasterData\ProcedurePackage;
use App\Models\MasterData\ProcedurePackageItem;
use App\Models\MasterData\ProcedureUserMapping;
use App\Models\MasterData\Province;
use App\Models\MasterData\RadiologyCategory;
use App\Models\MasterData\RadiologyGroup;
use App\Models\MasterData\RadiologyGroupItemGroup;
use App\Models\MasterData\RadiologyItem;
use App\Models\MasterData\RadiologyItemGroup;
use App\Models\MasterData\RadiologyType;
use App\Models\MasterData\Regency;
use App\Models\MasterData\ReportGroup;
use App\Models\MasterData\Room;
use App\Models\MasterData\RoomClass;
use App\Models\MasterData\ServiceType;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\TariffComponent;
use App\Models\MasterData\TariffType;
use App\Models\MasterData\TariffTypeComponent;
use App\Models\MasterData\Village;
use App\Models\MasterData\Ward;
use App\Models\MasterData\Warehouse;
use App\Models\Registration\Patient;
use App\Models\User;
use Database\Seeders\DevelopmentSeeder;

it('membuat akun demo dengan izin master data dan aman dijalankan ulang', function () {
    app()->instance('env', 'local');

    $this->seed(DevelopmentSeeder::class);
    $this->seed(DevelopmentSeeder::class);

    expect(User::query()->count())->toBe(1)
        ->and(GroupMenu::query()->count())->toBe(56)
        ->and(Polyclinic::query()->count())->toBe(4)
        ->and(Province::query()->count())->toBe(1)
        ->and(Regency::query()->count())->toBe(2)
        ->and(District::query()->count())->toBe(2)
        ->and(Village::query()->count())->toBe(2)
        ->and(Education::query()->count())->toBe(6)
        ->and(Occupation::query()->count())->toBe(6)
        ->and(Guarantor::query()->count())->toBe(4)
        ->and(ServiceType::query()->count())->toBe(6)
        ->and(DietType::query()->count())->toBe(5)
        ->and(ActivityType::query()->count())->toBe(6)
        ->and(LetterType::query()->count())->toBe(5)
        ->and(Specialization::query()->count())->toBe(5)
        ->and(Doctor::query()->count())->toBe(2)
        ->and(DoctorSchedule::query()->count())->toBe(3)
        ->and(Position::query()->count())->toBe(4)
        ->and(Employee::query()->count())->toBe(2)
        ->and(ProcedureCategory::query()->count())->toBe(4)
        ->and(TariffComponent::query()->count())->toBe(4)
        ->and(TariffType::query()->count())->toBe(3)
        ->and(TariffTypeComponent::query()->count())->toBe(6)
        ->and(Icd9Cm::query()->count())->toBe(4)
        ->and(ReportGroup::query()->count())->toBe(3)
        ->and(MedicalProcedure::query()->count())->toBe(3)
        ->and(MedicalProcedureTariffComponent::query()->count())->toBe(8)
        ->and(MedicalProcedurePolyclinic::query()->count())->toBe(3)
        ->and(MedicalProcedureReportGroup::query()->count())->toBe(2)
        ->and(ProcedurePackage::query()->count())->toBe(2)
        ->and(ProcedurePackageItem::query()->count())->toBe(3)
        ->and(ProcedureUserMapping::query()->count())->toBe(2)
        ->and(LaboratoryCategory::query()->count())->toBe(5)
        ->and(LaboratoryItem::query()->count())->toBe(5)
        ->and(LaboratoryGroup::query()->count())->toBe(3)
        ->and(LaboratoryGroupItem::query()->count())->toBe(4)
        ->and(RadiologyCategory::query()->count())->toBe(4)
        ->and(RadiologyType::query()->count())->toBe(4)
        ->and(RadiologyItemGroup::query()->count())->toBe(4)
        ->and(RadiologyItem::query()->count())->toBe(4)
        ->and(RadiologyGroup::query()->count())->toBe(4)
        ->and(RadiologyGroupItemGroup::query()->count())->toBe(4)
        ->and(MedicineCategory::query()->count())->toBe(5)
        ->and(MedicineUnit::query()->count())->toBe(5)
        ->and(MedicineClassification::query()->count())->toBe(4)
        ->and(MedicineRoute::query()->count())->toBe(4)
        ->and(GenericMedicine::query()->count())->toBe(4)
        ->and(Medicine::query()->count())->toBe(4)
        ->and(Supplier::query()->count())->toBe(4)
        ->and(Warehouse::query()->count())->toBe(4)
        ->and(MedicationSigna::query()->count())->toBe(4)
        ->and(MedicinePackage::query()->count())->toBe(3)
        ->and(MedicinePackageItem::query()->count())->toBeGreaterThanOrEqual(3)
        ->and(Building::query()->count())->toBe(4)
        ->and(Floor::query()->count())->toBe(4)
        ->and(Ward::query()->count())->toBe(4)
        ->and(RoomClass::query()->count())->toBe(4)
        ->and(Room::query()->count())->toBe(4)
        ->and(Bed::query()->count())->toBe(4)
        ->and(Icd10Code::query()->count())->toBe(4)
        ->and(FollowUpHandling::query()->count())->toBe(5)
        ->and(Patient::query()->count())->toBe(2)
        ->and(Admission::query()->count())->toBe(1)
        ->and(Visit::query()->count())->toBe(1)
        ->and(Queue::query()->count())->toBe(1);

    Polyclinic::query()->where('kode', 'DEMO-UMUM')->firstOrFail()->delete();
    $this->seed(DevelopmentSeeder::class);
    expect(Polyclinic::query()->count())->toBe(3)
        ->and(Polyclinic::query()->withDeleted()->count())->toBe(4);

    $this->postJson(route('v1.auth.login'), ['username' => 'admin', 'password' => 'admin123'])
        ->assertOk()->assertJsonFragment(['link' => Patient::MENU_LINK])
        ->assertJsonFragment(['link' => Admission::MENU_LINK])
        ->assertJsonFragment(['link' => ClinicalExamination::MENU_LINK])
        ->assertJsonFragment(['link' => PrescriptionOrder::MENU_LINK])
        ->assertJsonFragment(['link' => Billing::MENU_LINK])
        ->assertJsonFragment(['link' => Polyclinic::MENU_LINK])
        ->assertJsonFragment(['link' => Regency::MENU_LINK])
        ->assertJsonFragment(['link' => District::MENU_LINK])
        ->assertJsonFragment(['link' => Village::MENU_LINK])
        ->assertJsonFragment(['link' => Education::MENU_LINK])
        ->assertJsonFragment(['link' => Occupation::MENU_LINK])
        ->assertJsonFragment(['link' => Guarantor::MENU_LINK])
        ->assertJsonFragment(['link' => ServiceType::MENU_LINK])
        ->assertJsonFragment(['link' => DietType::MENU_LINK])
        ->assertJsonFragment(['link' => ActivityType::MENU_LINK])
        ->assertJsonFragment(['link' => LetterType::MENU_LINK])
        ->assertJsonFragment(['link' => Doctor::MENU_LINK])
        ->assertJsonFragment(['link' => DoctorSchedule::MENU_LINK])
        ->assertJsonFragment(['link' => Employee::MENU_LINK])
        ->assertJsonFragment(['link' => Position::MENU_LINK])
        ->assertJsonFragment(['link' => ProcedureCategory::MENU_LINK])
        ->assertJsonFragment(['link' => TariffComponent::MENU_LINK])
        ->assertJsonFragment(['link' => TariffType::MENU_LINK])
        ->assertJsonFragment(['link' => MedicalProcedure::MENU_LINK])
        ->assertJsonFragment(['link' => ProcedurePackage::MENU_LINK])
        ->assertJsonFragment(['link' => ProcedureUserMapping::MENU_LINK])
        ->assertJsonFragment(['link' => LaboratoryCategory::MENU_LINK])
        ->assertJsonFragment(['link' => LaboratoryItem::MENU_LINK])
        ->assertJsonFragment(['link' => LaboratoryGroup::MENU_LINK])
        ->assertJsonFragment(['link' => RadiologyCategory::MENU_LINK])
        ->assertJsonFragment(['link' => RadiologyType::MENU_LINK])
        ->assertJsonFragment(['link' => RadiologyItemGroup::MENU_LINK])
        ->assertJsonFragment(['link' => RadiologyItem::MENU_LINK])
        ->assertJsonFragment(['link' => RadiologyGroup::MENU_LINK])
        ->assertJsonFragment(['link' => MedicineCategory::MENU_LINK])
        ->assertJsonFragment(['link' => MedicineUnit::MENU_LINK])
        ->assertJsonFragment(['link' => Medicine::MENU_LINK])
        ->assertJsonFragment(['link' => Supplier::MENU_LINK])
        ->assertJsonFragment(['link' => Warehouse::MENU_LINK])
        ->assertJsonFragment(['link' => MedicineRoute::MENU_LINK])
        ->assertJsonFragment(['link' => MedicationSigna::MENU_LINK])
        ->assertJsonFragment(['link' => MedicinePackage::MENU_LINK])
        ->assertJsonFragment(['link' => Invoice::MENU_LINK])
        ->assertJsonFragment(['link' => StockMutation::MENU_LINK])
        ->assertJsonFragment(['link' => StockLog::OPNAME_MENU_LINK])
        ->assertJsonFragment(['link' => GoodsIssue::MENU_LINK])
        ->assertJsonFragment(['link' => GoodsIssue::POS_SALE_MENU_LINK])
        ->assertJsonFragment(['link' => Building::MENU_LINK])
        ->assertJsonFragment(['link' => Floor::MENU_LINK])
        ->assertJsonFragment(['link' => Ward::MENU_LINK])
        ->assertJsonFragment(['link' => Room::MENU_LINK])
        ->assertJsonFragment(['link' => Bed::MENU_LINK])
        ->assertJsonFragment(['link' => RoomClass::MENU_LINK])
        ->assertJsonFragment(['link' => Icd10Code::MENU_LINK])
        ->assertJsonFragment(['link' => Icd9Cm::MENU_LINK])
        ->assertJsonFragment(['link' => FollowUpHandling::MENU_LINK]);
});

it('melewati database yang berisi akun SIMRS dan tidak memiliki akun demo', function () {
    app()->instance('env', 'local');
    User::factory()->create();

    $this->seed(DevelopmentSeeder::class);

    expect(User::query()->count())->toBe(1)
        ->and(GroupMenu::query()->exists())->toBeFalse()
        ->and(Polyclinic::query()->exists())->toBeFalse();
});
