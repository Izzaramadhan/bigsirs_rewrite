<?php

use App\Http\Controllers\Api\V1\Admission\AdmissionController;
use App\Http\Controllers\Api\V1\Auth\ActiveGroupController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\Billing\BillingController;
use App\Http\Controllers\Api\V1\Examination\ExaminationController;
use App\Http\Controllers\Api\V1\Examination\ExaminationDiagnosisController;
use App\Http\Controllers\Api\V1\Examination\ExaminationOperationController;
use App\Http\Controllers\Api\V1\Examination\ExaminationOrderController;
use App\Http\Controllers\Api\V1\Examination\ExaminationProcedureController;
use App\Http\Controllers\Api\V1\Logistics\GoodsIssueController;
use App\Http\Controllers\Api\V1\Logistics\InvoiceController;
use App\Http\Controllers\Api\V1\Logistics\PosSaleController;
use App\Http\Controllers\Api\V1\Logistics\StockMutationController;
use App\Http\Controllers\Api\V1\Logistics\StockOpnameController;
use App\Http\Controllers\Api\V1\Logistics\StockOpnameCountController;
use App\Http\Controllers\Api\V1\Logistics\WarehouseStockController;
use App\Http\Controllers\Api\V1\MasterData\ActivityTypeController;
use App\Http\Controllers\Api\V1\MasterData\ActivityTypeOptionsController;
use App\Http\Controllers\Api\V1\MasterData\BedController;
use App\Http\Controllers\Api\V1\MasterData\BedOptionsController;
use App\Http\Controllers\Api\V1\MasterData\BuildingController;
use App\Http\Controllers\Api\V1\MasterData\BuildingOptionsController;
use App\Http\Controllers\Api\V1\MasterData\DietTypeController;
use App\Http\Controllers\Api\V1\MasterData\DietTypeOptionsController;
use App\Http\Controllers\Api\V1\MasterData\DistrictController;
use App\Http\Controllers\Api\V1\MasterData\DistrictOptionsController;
use App\Http\Controllers\Api\V1\MasterData\DoctorController;
use App\Http\Controllers\Api\V1\MasterData\DoctorOptionsController;
use App\Http\Controllers\Api\V1\MasterData\DoctorScheduleController;
use App\Http\Controllers\Api\V1\MasterData\EducationController;
use App\Http\Controllers\Api\V1\MasterData\EducationOptionsController;
use App\Http\Controllers\Api\V1\MasterData\EmployeeController;
use App\Http\Controllers\Api\V1\MasterData\EmployeeOptionsController;
use App\Http\Controllers\Api\V1\MasterData\FloorController;
use App\Http\Controllers\Api\V1\MasterData\FloorOptionsController;
use App\Http\Controllers\Api\V1\MasterData\FollowUpHandlingController;
use App\Http\Controllers\Api\V1\MasterData\FollowUpHandlingOptionsController;
use App\Http\Controllers\Api\V1\MasterData\GenericMedicineController;
use App\Http\Controllers\Api\V1\MasterData\GenericMedicineOptionsController;
use App\Http\Controllers\Api\V1\MasterData\GuarantorController;
use App\Http\Controllers\Api\V1\MasterData\GuarantorOptionsController;
use App\Http\Controllers\Api\V1\MasterData\Icd10CodeController;
use App\Http\Controllers\Api\V1\MasterData\Icd10CodeOptionsController;
use App\Http\Controllers\Api\V1\MasterData\Icd9CmController;
use App\Http\Controllers\Api\V1\MasterData\Icd9CmOptionsController;
use App\Http\Controllers\Api\V1\MasterData\LaboratoryCategoryController;
use App\Http\Controllers\Api\V1\MasterData\LaboratoryCategoryOptionsController;
use App\Http\Controllers\Api\V1\MasterData\LaboratoryGroupController;
use App\Http\Controllers\Api\V1\MasterData\LaboratoryGroupOptionsController;
use App\Http\Controllers\Api\V1\MasterData\LaboratoryItemController;
use App\Http\Controllers\Api\V1\MasterData\LaboratoryItemOptionsController;
use App\Http\Controllers\Api\V1\MasterData\LetterTypeController;
use App\Http\Controllers\Api\V1\MasterData\LetterTypeOptionsController;
use App\Http\Controllers\Api\V1\MasterData\MedicalProcedureController;
use App\Http\Controllers\Api\V1\MasterData\MedicalProcedureOptionsController;
use App\Http\Controllers\Api\V1\MasterData\MedicationSignaController;
use App\Http\Controllers\Api\V1\MasterData\MedicationSignaOptionsController;
use App\Http\Controllers\Api\V1\MasterData\MedicineCategoryController;
use App\Http\Controllers\Api\V1\MasterData\MedicineCategoryOptionsController;
use App\Http\Controllers\Api\V1\MasterData\MedicineClassificationOptionsController;
use App\Http\Controllers\Api\V1\MasterData\MedicineController;
use App\Http\Controllers\Api\V1\MasterData\MedicineOptionsController;
use App\Http\Controllers\Api\V1\MasterData\MedicinePackageController;
use App\Http\Controllers\Api\V1\MasterData\MedicinePackageOptionsController;
use App\Http\Controllers\Api\V1\MasterData\MedicineRouteController;
use App\Http\Controllers\Api\V1\MasterData\MedicineRouteOptionsController;
use App\Http\Controllers\Api\V1\MasterData\MedicineUnitController;
use App\Http\Controllers\Api\V1\MasterData\MedicineUnitOptionsController;
use App\Http\Controllers\Api\V1\MasterData\OccupationController;
use App\Http\Controllers\Api\V1\MasterData\OccupationOptionsController;
use App\Http\Controllers\Api\V1\MasterData\PolyclinicController;
use App\Http\Controllers\Api\V1\MasterData\PolyclinicOptionsController;
use App\Http\Controllers\Api\V1\MasterData\PositionController;
use App\Http\Controllers\Api\V1\MasterData\PositionOptionsController;
use App\Http\Controllers\Api\V1\MasterData\ProcedureCategoryController;
use App\Http\Controllers\Api\V1\MasterData\ProcedureCategoryOptionsController;
use App\Http\Controllers\Api\V1\MasterData\ProcedurePackageController;
use App\Http\Controllers\Api\V1\MasterData\ProcedurePackageOptionsController;
use App\Http\Controllers\Api\V1\MasterData\ProcedureUserMappingController;
use App\Http\Controllers\Api\V1\MasterData\ProvinceOptionsController;
use App\Http\Controllers\Api\V1\MasterData\RadiologyCategoryController;
use App\Http\Controllers\Api\V1\MasterData\RadiologyCategoryOptionsController;
use App\Http\Controllers\Api\V1\MasterData\RadiologyGroupController;
use App\Http\Controllers\Api\V1\MasterData\RadiologyGroupOptionsController;
use App\Http\Controllers\Api\V1\MasterData\RadiologyItemController;
use App\Http\Controllers\Api\V1\MasterData\RadiologyItemGroupController;
use App\Http\Controllers\Api\V1\MasterData\RadiologyItemGroupOptionsController;
use App\Http\Controllers\Api\V1\MasterData\RadiologyItemOptionsController;
use App\Http\Controllers\Api\V1\MasterData\RadiologyTypeController;
use App\Http\Controllers\Api\V1\MasterData\RadiologyTypeOptionsController;
use App\Http\Controllers\Api\V1\MasterData\ReferralSourceOptionsController;
use App\Http\Controllers\Api\V1\MasterData\RegencyController;
use App\Http\Controllers\Api\V1\MasterData\RegencyOptionsController;
use App\Http\Controllers\Api\V1\MasterData\ReportGroupOptionsController;
use App\Http\Controllers\Api\V1\MasterData\RoomClassController;
use App\Http\Controllers\Api\V1\MasterData\RoomClassOptionsController;
use App\Http\Controllers\Api\V1\MasterData\RoomController;
use App\Http\Controllers\Api\V1\MasterData\RoomOptionsController;
use App\Http\Controllers\Api\V1\MasterData\ServiceTypeController;
use App\Http\Controllers\Api\V1\MasterData\ServiceTypeOptionsController;
use App\Http\Controllers\Api\V1\MasterData\SpecializationOptionsController;
use App\Http\Controllers\Api\V1\MasterData\SupplierController;
use App\Http\Controllers\Api\V1\MasterData\SupplierOptionsController;
use App\Http\Controllers\Api\V1\MasterData\TariffComponentController;
use App\Http\Controllers\Api\V1\MasterData\TariffComponentOptionsController;
use App\Http\Controllers\Api\V1\MasterData\TariffTypeController;
use App\Http\Controllers\Api\V1\MasterData\TariffTypeOptionsController;
use App\Http\Controllers\Api\V1\MasterData\VillageController;
use App\Http\Controllers\Api\V1\MasterData\VillageOptionsController;
use App\Http\Controllers\Api\V1\MasterData\WardController;
use App\Http\Controllers\Api\V1\MasterData\WardOptionsController;
use App\Http\Controllers\Api\V1\MasterData\WarehouseController;
use App\Http\Controllers\Api\V1\MasterData\WarehouseOptionsController;
use App\Http\Controllers\Api\V1\Pharmacy\PharmacyController;
use App\Http\Controllers\Api\V1\Registration\PatientController;
use App\Models\Admission\Admission;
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
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\Icd10Code;
use App\Models\MasterData\Icd9Cm;
use App\Models\MasterData\LaboratoryCategory;
use App\Models\MasterData\LaboratoryGroup;
use App\Models\MasterData\LaboratoryItem;
use App\Models\MasterData\LetterType;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\MedicationSigna;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineCategory;
use App\Models\MasterData\MedicinePackage;
use App\Models\MasterData\MedicineRoute;
use App\Models\MasterData\MedicineUnit;
use App\Models\MasterData\Occupation;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Position;
use App\Models\MasterData\ProcedureCategory;
use App\Models\MasterData\ProcedurePackage;
use App\Models\MasterData\ProcedureUserMapping;
use App\Models\MasterData\RadiologyCategory;
use App\Models\MasterData\RadiologyGroup;
use App\Models\MasterData\RadiologyItem;
use App\Models\MasterData\RadiologyItemGroup;
use App\Models\MasterData\RadiologyType;
use App\Models\MasterData\Regency;
use App\Models\MasterData\Room;
use App\Models\MasterData\RoomClass;
use App\Models\MasterData\ServiceType;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\TariffComponent;
use App\Models\MasterData\TariffType;
use App\Models\MasterData\Village;
use App\Models\MasterData\Ward;
use App\Models\MasterData\Warehouse;
use App\Models\Registration\Patient;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('v1.')->group(function () {
    Route::post('auth/login', LoginController::class)->middleware('throttle:login')->name('auth.login');

    Route::middleware('auth:sanctum')->group(function () {
        $staffAddressMenus = ['masterdata/pegawai/', 'masterdata/dokter/', Patient::MENU_LINK];

        Route::middleware('menu:'.Patient::MENU_LINK)->group(function () {
            Route::prefix('patients')->name('patients.')->where(['patient' => '[0-9]+'])->group(function () {
                Route::get('/', [PatientController::class, 'index'])->name('index');
                Route::post('/', [PatientController::class, 'store'])->name('store');
                Route::match(['put', 'patch'], '{patient}', [PatientController::class, 'update'])->name('update');
            });
        });

        Route::middleware('menu:'.implode(',', [Patient::MENU_LINK, Admission::MENU_LINK]))->group(function () {
            Route::prefix('patients')->name('patients.')->where(['patient' => '[0-9]+'])->group(function () {
                Route::get('search', [PatientController::class, 'search'])->name('search');
                Route::get('{patient}', [PatientController::class, 'show'])->name('show');
            });
        });

        Route::middleware('menu:'.Admission::MENU_LINK)->group(function () {
            Route::prefix('admissions')->name('admissions.')->where(['admission' => '[0-9]+'])->group(function () {
                Route::get('next-queue', [AdmissionController::class, 'nextQueue'])->name('next-queue');
                Route::get('/', [AdmissionController::class, 'index'])->name('index');
                Route::post('/', [AdmissionController::class, 'store'])->name('store');
                Route::get('{admission}', [AdmissionController::class, 'show'])->name('show');
                Route::match(['put', 'patch'], '{admission}', [AdmissionController::class, 'update'])->name('update');
                Route::post('{admission}/cancel', [AdmissionController::class, 'cancel'])->name('cancel');
                Route::delete('{admission}', [AdmissionController::class, 'destroy'])->name('destroy');
            });
        });

        Route::get('lookups/referral-sources', ReferralSourceOptionsController::class)->name('lookups.referral-sources')
            ->middleware('menu:'.Admission::MENU_LINK);

        Route::middleware('menu:'.ClinicalExamination::MENU_LINK)->group(function () {
            Route::prefix('examinations')->name('examinations.')->where(['visit' => '[0-9]+'])->group(function () {
                Route::get('/', [ExaminationController::class, 'index'])->name('index');
                Route::get('{visit}', [ExaminationController::class, 'show'])->name('show');
                Route::put('{visit}/status', [ExaminationController::class, 'updateStatus'])->name('status');
                Route::post('{visit}/call', [ExaminationController::class, 'call'])->name('call');
                Route::match(['put', 'post'], '{visit}/assessment', [ExaminationController::class, 'saveAssessment'])->name('assessment.save');
                Route::match(['put', 'post'], '{visit}/vitals', [ExaminationController::class, 'saveVitals'])->name('vitals');
                Route::match(['put', 'post'], '{visit}/clinical', [ExaminationController::class, 'saveClinical'])->name('clinical');
                Route::get('{visit}/allergies', [ExaminationController::class, 'allergies'])->name('allergies.show');
                Route::match(['put', 'post'], '{visit}/allergies', [ExaminationController::class, 'saveAllergies'])->name('allergies.save');
                Route::get('{visit}/diagnoses', [ExaminationDiagnosisController::class, 'index'])->name('diagnoses.index');
                Route::post('{visit}/diagnoses', [ExaminationDiagnosisController::class, 'storeIcd10'])->name('diagnoses.store');
                Route::match(['put', 'patch'], '{visit}/diagnoses/{diagnosis}', [ExaminationDiagnosisController::class, 'updateIcd10'])
                    ->where(['diagnosis' => '[0-9]+'])
                    ->name('diagnoses.update');
                Route::delete('{visit}/diagnoses/{diagnosis}', [ExaminationDiagnosisController::class, 'destroyIcd10'])
                    ->where(['diagnosis' => '[0-9]+'])
                    ->name('diagnoses.destroy');
                Route::post('{visit}/icd9', [ExaminationDiagnosisController::class, 'storeIcd9'])->name('icd9.store');
                Route::match(['put', 'patch'], '{visit}/icd9/{icd9}', [ExaminationDiagnosisController::class, 'updateIcd9'])
                    ->where(['icd9' => '[0-9]+'])
                    ->name('icd9.update');
                Route::delete('{visit}/icd9/{icd9}', [ExaminationDiagnosisController::class, 'destroyIcd9'])
                    ->where(['icd9' => '[0-9]+'])
                    ->name('icd9.destroy');
                Route::get('{visit}/procedures', [ExaminationProcedureController::class, 'index'])->name('procedures.index');
                Route::post('{visit}/procedures', [ExaminationProcedureController::class, 'store'])->name('procedures.store');
                Route::match(['put', 'patch'], '{visit}/procedures/{procedure}', [ExaminationProcedureController::class, 'update'])
                    ->where(['procedure' => '[0-9]+'])
                    ->name('procedures.update');
                Route::delete('{visit}/procedures/{procedure}', [ExaminationProcedureController::class, 'destroy'])
                    ->where(['procedure' => '[0-9]+'])
                    ->name('procedures.destroy');
                Route::get('{visit}/prescriptions', [ExaminationOrderController::class, 'prescriptions'])->name('prescriptions.index');
                Route::post('{visit}/prescriptions', [ExaminationOrderController::class, 'storePrescription'])->name('prescriptions.store');
                Route::match(['put', 'patch'], '{visit}/prescriptions/{prescription}', [ExaminationOrderController::class, 'updatePrescription'])
                    ->where(['prescription' => '[0-9]+'])
                    ->name('prescriptions.update');
                Route::delete('{visit}/prescriptions/{prescription}', [ExaminationOrderController::class, 'destroyPrescription'])
                    ->where(['prescription' => '[0-9]+'])
                    ->name('prescriptions.destroy');
                Route::get('{visit}/labs', [ExaminationOrderController::class, 'labs'])->name('labs.index');
                Route::post('{visit}/labs', [ExaminationOrderController::class, 'storeLab'])->name('labs.store');
                Route::match(['put', 'patch'], '{visit}/labs/{lab}', [ExaminationOrderController::class, 'updateLab'])
                    ->where(['lab' => '[0-9]+'])
                    ->name('labs.update');
                Route::delete('{visit}/labs/{lab}', [ExaminationOrderController::class, 'destroyLab'])
                    ->where(['lab' => '[0-9]+'])
                    ->name('labs.destroy');
                Route::get('{visit}/radiologies', [ExaminationOrderController::class, 'radiologies'])->name('radiologies.index');
                Route::post('{visit}/radiologies', [ExaminationOrderController::class, 'storeRadiology'])->name('radiologies.store');
                Route::match(['put', 'patch'], '{visit}/radiologies/{radiology}', [ExaminationOrderController::class, 'updateRadiology'])
                    ->where(['radiology' => '[0-9]+'])
                    ->name('radiologies.update');
                Route::delete('{visit}/radiologies/{radiology}', [ExaminationOrderController::class, 'destroyRadiology'])
                    ->where(['radiology' => '[0-9]+'])
                    ->name('radiologies.destroy');
                Route::get('{visit}/surgery-schedules', [ExaminationOperationController::class, 'schedules'])->name('surgery-schedules.index');
                Route::post('{visit}/surgery-schedules', [ExaminationOperationController::class, 'storeSchedule'])->name('surgery-schedules.store');
                Route::match(['put', 'patch'], '{visit}/surgery-schedules/{schedule}', [ExaminationOperationController::class, 'updateSchedule'])
                    ->where(['schedule' => '[0-9]+'])
                    ->name('surgery-schedules.update');
                Route::delete('{visit}/surgery-schedules/{schedule}', [ExaminationOperationController::class, 'destroySchedule'])
                    ->where(['schedule' => '[0-9]+'])
                    ->name('surgery-schedules.destroy');
                Route::get('{visit}/vk-logs', [ExaminationOperationController::class, 'vkLogs'])->name('vk-logs.index');
                Route::post('{visit}/vk-logs', [ExaminationOperationController::class, 'storeVkLog'])->name('vk-logs.store');
                Route::match(['put', 'patch'], '{visit}/vk-logs/{vkLog}', [ExaminationOperationController::class, 'updateVkLog'])
                    ->where(['vkLog' => '[0-9]+'])
                    ->name('vk-logs.update');
                Route::delete('{visit}/vk-logs/{vkLog}', [ExaminationOperationController::class, 'destroyVkLog'])
                    ->where(['vkLog' => '[0-9]+'])
                    ->name('vk-logs.destroy');
                Route::get('{visit}/surgery-reports', [ExaminationOperationController::class, 'reports'])->name('surgery-reports.index');
                Route::post('{visit}/surgery-reports', [ExaminationOperationController::class, 'storeReport'])->name('surgery-reports.store');
                Route::match(['put', 'patch'], '{visit}/surgery-reports/{report}', [ExaminationOperationController::class, 'updateReport'])
                    ->where(['report' => '[0-9]+'])
                    ->name('surgery-reports.update');
                Route::delete('{visit}/surgery-reports/{report}', [ExaminationOperationController::class, 'destroyReport'])
                    ->where(['report' => '[0-9]+'])
                    ->name('surgery-reports.destroy');
                Route::match(['put', 'post'], '{visit}/resume', [ExaminationOperationController::class, 'saveResume'])->name('resume.save');
                Route::get('{visit}/billing', [ExaminationOperationController::class, 'billingSummary'])->name('billing.show');
            });
        });

        Route::middleware('menu:'.PrescriptionOrder::MENU_LINK)->group(function () {
            Route::prefix('pharmacies')->name('pharmacies.')->group(function () {
                Route::get('lookups/dispensing-staff', [PharmacyController::class, 'dispensingStaff'])->name('lookups.dispensing-staff');

                Route::where(['order' => '[0-9]+'])->group(function () {
                    Route::get('/', [PharmacyController::class, 'index'])->name('index');
                    Route::get('{order}/examination', [PharmacyController::class, 'showExamination'])->name('examination.show');
                    Route::put('{order}/examination', [PharmacyController::class, 'updateExamination'])->name('examination.update');
                    Route::post('{order}/complete', [PharmacyController::class, 'complete'])->name('examination.complete');
                    Route::get('{order}/dispensing', [PharmacyController::class, 'showDispensing'])->name('dispensing.show');
                    Route::post('{order}/dispense', [PharmacyController::class, 'dispense'])->name('dispense');
                    Route::get('{order}/history', [PharmacyController::class, 'history'])->name('history.index');
                });
            });
        });

        Route::middleware('menu:'.Billing::MENU_LINK)->group(function () {
            Route::prefix('billings')->name('billings.')->where(['visit' => '[0-9]+', 'detail' => '[0-9]+', 'payment' => '[0-9]+'])->group(function () {
                Route::get('/', [BillingController::class, 'index'])->name('index');
                Route::get('export', [BillingController::class, 'export'])->name('export');
                Route::get('history', [BillingController::class, 'history'])->name('history');
                Route::get('{visit}', [BillingController::class, 'show'])->name('show');
                Route::post('{visit}/reconcile-legacy', [BillingController::class, 'reconcileLegacy'])->name('reconcile-legacy');
                Route::post('{visit}/generate', [BillingController::class, 'generate'])->name('generate');
                Route::post('{visit}/items', [BillingController::class, 'addCharge'])->name('items.store');
                Route::patch('{visit}/items/{detail}', [BillingController::class, 'updateItem'])->name('items.update');
                Route::delete('{visit}/items/{detail}', [BillingController::class, 'cancelItem'])->name('items.destroy');
                Route::put('{visit}/discount', [BillingController::class, 'updateDiscount'])->name('discount.update');
                Route::post('{visit}/confirm', [BillingController::class, 'confirm'])->name('confirm');
                Route::post('{visit}/reopen', [BillingController::class, 'reopen'])->name('reopen');
                Route::post('{visit}/verify-claim', [BillingController::class, 'verifyClaim'])->name('verify-claim');
                Route::post('{visit}/payments', [BillingController::class, 'storePayment'])->name('payments.store');
                Route::post('{visit}/payments/{payment}/reverse', [BillingController::class, 'reversePayment'])->name('payments.reverse');
                Route::post('{visit}/cancel', [BillingController::class, 'cancel'])->name('cancel');
                Route::get('{visit}/invoice', [BillingController::class, 'invoice'])->name('invoice');
                Route::get('{visit}/payments/{payment}/receipt', [BillingController::class, 'receipt'])->name('payments.receipt');
            });
        });

        Route::get('auth/me', MeController::class)->name('auth.me');
        Route::put('auth/active-group', ActiveGroupController::class)->name('auth.active-group');
        Route::post('auth/logout', LogoutController::class)->name('auth.logout');

        Route::middleware('menu:'.Polyclinic::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['polyclinic' => '[0-9]+'])->group(function () {
                Route::get('polyclinics/service-types', [PolyclinicController::class, 'serviceTypes'])->name('polyclinics.service-types');
                Route::patch('polyclinics/{polyclinic}/status', [PolyclinicController::class, 'status'])->name('polyclinics.status');
                Route::apiResource('polyclinics', PolyclinicController::class);
            });
        });

        Route::middleware('menu:'.Regency::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->group(function () {
                Route::apiResource('regencies', RegencyController::class);
            });
        });

        Route::middleware('menu:'.District::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->group(function () {
                Route::apiResource('districts', DistrictController::class);
            });
        });

        Route::middleware('menu:'.Village::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['village' => '[0-9]+'])->group(function () {
                Route::apiResource('villages', VillageController::class);
            });
        });

        Route::middleware('menu:'.Education::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['education' => '[0-9]+'])->group(function () {
                Route::patch('educations/{education}/status', [EducationController::class, 'status'])->name('educations.status');
                Route::apiResource('educations', EducationController::class);
            });
        });

        Route::get('lookups/educations', EducationOptionsController::class)->name('lookups.educations')
            ->middleware('menu:'.implode(',', [Education::MENU_LINK, ...$staffAddressMenus]));

        Route::middleware('menu:'.Occupation::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['occupation' => '[0-9]+'])->group(function () {
                Route::patch('occupations/{occupation}/status', [OccupationController::class, 'status'])->name('occupations.status');
                Route::apiResource('occupations', OccupationController::class);
            });
        });

        Route::get('lookups/occupations', OccupationOptionsController::class)->name('lookups.occupations')
            ->middleware('menu:'.implode(',', [Occupation::MENU_LINK, ...$staffAddressMenus]));

        Route::middleware('menu:'.Guarantor::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['guarantor' => '[0-9]+'])->group(function () {
                Route::patch('guarantors/{guarantor}/status', [GuarantorController::class, 'status'])->name('guarantors.status');
                Route::apiResource('guarantors', GuarantorController::class);
            });
        });

        Route::get('lookups/guarantors', GuarantorOptionsController::class)->name('lookups.guarantors')
            ->middleware('menu:'.implode(',', [Guarantor::MENU_LINK, Patient::MENU_LINK, Admission::MENU_LINK, Billing::MENU_LINK]));

        Route::middleware('menu:'.ServiceType::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['service_type' => '[0-9]+'])->group(function () {
                Route::patch('service-types/{service_type}/status', [ServiceTypeController::class, 'status'])->name('service-types.status');
                Route::apiResource('service-types', ServiceTypeController::class);
            });
            Route::get('lookups/service-types', ServiceTypeOptionsController::class)->name('lookups.service-types');
        });

        Route::middleware('menu:'.DietType::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['diet_type' => '[0-9]+'])->group(function () {
                Route::patch('diet-types/{diet_type}/status', [DietTypeController::class, 'status'])->name('diet-types.status');
                Route::apiResource('diet-types', DietTypeController::class);
            });
            Route::get('lookups/diet-types', DietTypeOptionsController::class)->name('lookups.diet-types');
        });

        Route::get('master-data/activity-types/lookup', ActivityTypeOptionsController::class)
            ->name('master-data.activity-types.lookup')
            ->middleware('menu:'.implode(',', [ActivityType::MENU_LINK, RadiologyGroup::MENU_LINK]));

        Route::middleware('menu:'.ActivityType::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['activity_type' => '[0-9]+'])->group(function () {
                Route::patch('activity-types/{activity_type}/status', [ActivityTypeController::class, 'status'])->name('activity-types.status');
                Route::apiResource('activity-types', ActivityTypeController::class);
            });
        });

        Route::middleware('menu:'.LetterType::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['letter_type' => '[0-9]+'])->group(function () {
                Route::patch('letter-types/{letter_type}/status', [LetterTypeController::class, 'status'])->name('letter-types.status');
                Route::apiResource('letter-types', LetterTypeController::class);
            });
            Route::get('lookups/letter-types', LetterTypeOptionsController::class)->name('lookups.letter-types');
        });

        Route::get('lookups/provinces', ProvinceOptionsController::class)->name('lookups.provinces')
            ->middleware('menu:'.implode(',', [Regency::MENU_LINK, ...$staffAddressMenus]));
        Route::get('lookups/regencies', RegencyOptionsController::class)->name('lookups.regencies')
            ->middleware('menu:'.implode(',', [District::MENU_LINK, Village::MENU_LINK, ...$staffAddressMenus]));

        Route::middleware('menu:'.implode(',', [Village::MENU_LINK, ...$staffAddressMenus]))->group(function () {
            Route::get('lookups/districts', DistrictOptionsController::class)->name('lookups.districts');
            Route::get('lookups/villages', VillageOptionsController::class)->name('lookups.villages');
        });

        Route::middleware('menu:'.Doctor::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['doctor' => '[0-9]+'])->group(function () {
                Route::patch('doctors/{doctor}/status', [DoctorController::class, 'status'])->name('doctors.status');
                Route::apiResource('doctors', DoctorController::class);
            });
        });

        Route::get('lookups/doctors', DoctorOptionsController::class)->name('lookups.doctors')
            ->middleware('menu:'.implode(',', [Doctor::MENU_LINK, DoctorSchedule::MENU_LINK, Admission::MENU_LINK, ClinicalExamination::MENU_LINK, PrescriptionOrder::MENU_LINK]));

        Route::get('lookups/specializations', SpecializationOptionsController::class)->name('lookups.specializations')
            ->middleware('menu:'.implode(',', [Doctor::MENU_LINK, Specialization::MENU_LINK, ClinicalExamination::MENU_LINK]));

        Route::get('lookups/polyclinics', PolyclinicOptionsController::class)->name('lookups.polyclinics')
            ->middleware('menu:'.implode(',', [Polyclinic::MENU_LINK, DoctorSchedule::MENU_LINK, 'masterdata/tindakan/', Admission::MENU_LINK, ClinicalExamination::MENU_LINK, PrescriptionOrder::MENU_LINK, Billing::MENU_LINK]));

        Route::middleware('menu:'.DoctorSchedule::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['doctor_schedule' => '[0-9]+'])->group(function () {
                Route::get('doctor-schedules/recap', [DoctorScheduleController::class, 'recap'])->name('doctor-schedules.recap');
                Route::apiResource('doctor-schedules', DoctorScheduleController::class);
            });
        });

        Route::middleware('menu:'.Employee::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['employee' => '[0-9]+'])->group(function () {
                Route::patch('employees/{employee}/status', [EmployeeController::class, 'status'])->name('employees.status');
                Route::apiResource('employees', EmployeeController::class);
            });
        });

        Route::get('lookups/employees', EmployeeOptionsController::class)->name('lookups.employees')
            ->middleware('menu:'.implode(',', [Employee::MENU_LINK, ProcedureUserMapping::MENU_LINK, GoodsIssue::MENU_LINK, GoodsIssue::POS_SALE_MENU_LINK, ClinicalExamination::MENU_LINK, PrescriptionOrder::MENU_LINK]));

        Route::get('lookups/positions', PositionOptionsController::class)->name('lookups.positions')
            ->middleware('menu:'.implode(',', [Employee::MENU_LINK, Position::MENU_LINK]));

        Route::middleware('menu:'.Position::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['position' => '[0-9]+'])->group(function () {
                Route::patch('positions/{position}/status', [PositionController::class, 'status'])->name('positions.status');
                Route::apiResource('positions', PositionController::class);
            });
        });

        Route::middleware('menu:'.ProcedureCategory::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['procedure_category' => '[0-9]+'])->group(function () {
                Route::patch('procedure-categories/{procedure_category}/status', [ProcedureCategoryController::class, 'status'])->name('procedure-categories.status');
                Route::apiResource('procedure-categories', ProcedureCategoryController::class);
            });
        });

        Route::get('lookups/procedure-categories', ProcedureCategoryOptionsController::class)->name('lookups.procedure-categories')
            ->middleware('menu:'.implode(',', [ProcedureCategory::MENU_LINK, MedicalProcedure::MENU_LINK, ProcedurePackage::MENU_LINK]));

        Route::middleware('menu:'.TariffComponent::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['tariff_component' => '[0-9]+'])->group(function () {
                Route::patch('tariff-components/{tariff_component}/status', [TariffComponentController::class, 'status'])->name('tariff-components.status');
                Route::apiResource('tariff-components', TariffComponentController::class);
            });
        });

        Route::get('lookups/tariff-components', TariffComponentOptionsController::class)->name('lookups.tariff-components')
            ->middleware('menu:'.implode(',', [TariffComponent::MENU_LINK, 'masterdata/jenis_tarif/']));

        Route::middleware('menu:'.TariffType::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['tariff_type' => '[0-9]+'])->group(function () {
                Route::patch('tariff-types/{tariff_type}/status', [TariffTypeController::class, 'status'])->name('tariff-types.status');
                Route::apiResource('tariff-types', TariffTypeController::class);
            });
        });

        Route::get('lookups/tariff-types', TariffTypeOptionsController::class)->name('lookups.tariff-types')
            ->middleware('menu:'.implode(',', [TariffType::MENU_LINK, MedicalProcedure::MENU_LINK, ProcedurePackage::MENU_LINK]));

        Route::middleware('menu:'.MedicalProcedure::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['procedure' => '[0-9]+'])->group(function () {
                Route::get('procedures/export', [MedicalProcedureController::class, 'export'])->name('procedures.export');
                Route::patch('procedures/{procedure}/visibility', [MedicalProcedureController::class, 'status'])->name('procedures.visibility');
                Route::apiResource('procedures', MedicalProcedureController::class);
            });

            Route::get('lookups/report-groups', ReportGroupOptionsController::class)->name('lookups.report-groups');
        });

        Route::middleware('menu:'.Icd9Cm::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['icd9_cm' => '[0-9]+'])->group(function () {
                Route::patch('icd9-cms/{icd9_cm}/status', [Icd9CmController::class, 'status'])
                    ->name('icd9-cms.status');
                Route::apiResource('icd9-cms', Icd9CmController::class);
            });
        });

        Route::get('lookups/icd9-cms', Icd9CmOptionsController::class)
            ->name('lookups.icd9-cms')
            ->middleware('menu:'.implode(',', [Icd9Cm::MENU_LINK, MedicalProcedure::MENU_LINK, ClinicalExamination::MENU_LINK]));

        Route::get('lookups/procedures', MedicalProcedureOptionsController::class)->name('lookups.procedures')
            ->middleware('menu:'.implode(',', [MedicalProcedure::MENU_LINK, ProcedurePackage::MENU_LINK, ProcedureUserMapping::MENU_LINK, ClinicalExamination::MENU_LINK, Billing::MENU_LINK]));

        Route::middleware('menu:'.ProcedurePackage::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['procedure_package' => '[0-9]+'])->group(function () {
                Route::patch('procedure-packages/{procedure_package}/status', [ProcedurePackageController::class, 'status'])->name('procedure-packages.status');
                Route::apiResource('procedure-packages', ProcedurePackageController::class);
            });
        });

        Route::get('lookups/procedure-packages', ProcedurePackageOptionsController::class)
            ->name('lookups.procedure-packages')
            ->middleware('menu:'.implode(',', [ProcedurePackage::MENU_LINK, ClinicalExamination::MENU_LINK]));

        Route::middleware('menu:'.ProcedureUserMapping::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['procedure' => '[0-9]+'])->group(function () {
                Route::apiResource('procedure-user-mappings', ProcedureUserMappingController::class)
                    ->parameters(['procedure-user-mappings' => 'procedure']);
            });
        });

        Route::middleware('menu:'.LaboratoryCategory::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['laboratory_category' => '[0-9]+'])->group(function () {
                Route::patch('laboratory-categories/{laboratory_category}/status', [LaboratoryCategoryController::class, 'status'])
                    ->name('laboratory-categories.status');
                Route::apiResource('laboratory-categories', LaboratoryCategoryController::class);
            });
        });

        Route::get('lookups/laboratory-categories', LaboratoryCategoryOptionsController::class)
            ->name('lookups.laboratory-categories')
            ->middleware('menu:'.implode(',', [LaboratoryCategory::MENU_LINK, LaboratoryGroup::MENU_LINK]));

        Route::middleware('menu:'.LaboratoryItem::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['laboratory_item' => '[0-9]+'])->group(function () {
                Route::patch('laboratory-items/{laboratory_item}/status', [LaboratoryItemController::class, 'status'])
                    ->name('laboratory-items.status');
                Route::apiResource('laboratory-items', LaboratoryItemController::class);
            });
        });

        Route::get('lookups/laboratory-items', LaboratoryItemOptionsController::class)
            ->name('lookups.laboratory-items')
            ->middleware('menu:'.implode(',', [LaboratoryItem::MENU_LINK, LaboratoryGroup::MENU_LINK, ClinicalExamination::MENU_LINK]));

        Route::middleware('menu:'.LaboratoryGroup::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['laboratory_group' => '[0-9]+'])->group(function () {
                Route::patch('laboratory-groups/{laboratory_group}/status', [LaboratoryGroupController::class, 'status'])
                    ->name('laboratory-groups.status');
                Route::apiResource('laboratory-groups', LaboratoryGroupController::class);
            });
        });

        Route::get('lookups/laboratory-groups', LaboratoryGroupOptionsController::class)
            ->name('lookups.laboratory-groups')
            ->middleware('menu:'.implode(',', [LaboratoryGroup::MENU_LINK, ClinicalExamination::MENU_LINK]));

        Route::middleware('menu:'.RadiologyCategory::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['radiology_category' => '[0-9]+'])->group(function () {
                Route::patch('radiology-categories/{radiology_category}/status', [RadiologyCategoryController::class, 'status'])
                    ->name('radiology-categories.status');
                Route::apiResource('radiology-categories', RadiologyCategoryController::class);
            });
        });

        Route::get('lookups/radiology-categories', RadiologyCategoryOptionsController::class)
            ->name('lookups.radiology-categories')
            ->middleware('menu:'.implode(',', [RadiologyCategory::MENU_LINK, RadiologyGroup::MENU_LINK]));

        Route::middleware('menu:'.RadiologyType::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['radiology_type' => '[0-9]+'])->group(function () {
                Route::patch('radiology-types/{radiology_type}/status', [RadiologyTypeController::class, 'status'])
                    ->name('radiology-types.status');
                Route::apiResource('radiology-types', RadiologyTypeController::class);
            });
        });

        Route::get('lookups/radiology-types', RadiologyTypeOptionsController::class)
            ->name('lookups.radiology-types')
            ->middleware('menu:'.implode(',', [RadiologyType::MENU_LINK, RadiologyGroup::MENU_LINK]));

        Route::middleware('menu:'.RadiologyItemGroup::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['radiology_item_group' => '[0-9]+'])->group(function () {
                Route::patch('radiology-item-groups/{radiology_item_group}/status', [RadiologyItemGroupController::class, 'status'])
                    ->name('radiology-item-groups.status');
                Route::apiResource('radiology-item-groups', RadiologyItemGroupController::class);
            });
        });

        Route::get('lookups/radiology-item-groups', RadiologyItemGroupOptionsController::class)
            ->name('lookups.radiology-item-groups')
            ->middleware('menu:'.implode(',', [RadiologyItemGroup::MENU_LINK, RadiologyItem::MENU_LINK, RadiologyGroup::MENU_LINK]));

        Route::middleware('menu:'.RadiologyItem::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['radiology_item' => '[0-9]+'])->group(function () {
                Route::patch('radiology-items/{radiology_item}/status', [RadiologyItemController::class, 'status'])
                    ->name('radiology-items.status');
                Route::apiResource('radiology-items', RadiologyItemController::class);
            });
        });

        Route::get('lookups/radiology-items', RadiologyItemOptionsController::class)
            ->name('lookups.radiology-items')
            ->middleware('menu:'.implode(',', [RadiologyItem::MENU_LINK, ClinicalExamination::MENU_LINK]));

        Route::middleware('menu:'.RadiologyGroup::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['radiology_group' => '[0-9]+'])->group(function () {
                Route::patch('radiology-groups/{radiology_group}/status', [RadiologyGroupController::class, 'status'])
                    ->name('radiology-groups.status');
                Route::apiResource('radiology-groups', RadiologyGroupController::class);
            });
        });

        Route::get('lookups/radiology-groups', RadiologyGroupOptionsController::class)
            ->name('lookups.radiology-groups')
            ->middleware('menu:'.implode(',', [RadiologyGroup::MENU_LINK, ClinicalExamination::MENU_LINK]));

        Route::middleware('menu:'.MedicineCategory::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['medicine_category' => '[0-9]+'])->group(function () {
                Route::patch('medicine-categories/{medicine_category}/status', [MedicineCategoryController::class, 'status'])
                    ->name('medicine-categories.status');
                Route::apiResource('medicine-categories', MedicineCategoryController::class);
            });
        });

        Route::get('lookups/medicine-categories', MedicineCategoryOptionsController::class)
            ->name('lookups.medicine-categories')
            ->middleware('menu:'.implode(',', [MedicineCategory::MENU_LINK, 'masterdata/obat/']));

        Route::middleware('menu:'.MedicineUnit::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['medicine_unit' => '[0-9]+'])->group(function () {
                Route::patch('medicine-units/{medicine_unit}/status', [MedicineUnitController::class, 'status'])
                    ->name('medicine-units.status');
                Route::apiResource('medicine-units', MedicineUnitController::class);
            });
        });

        Route::get('lookups/medicine-units', MedicineUnitOptionsController::class)
            ->name('lookups.medicine-units')
            ->middleware('menu:'.implode(',', [MedicineUnit::MENU_LINK, 'masterdata/obat/', PrescriptionOrder::MENU_LINK]));

        Route::middleware('menu:'.Medicine::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['medicine' => '[0-9]+', 'generic_medicine' => '[0-9]+'])->group(function () {
                Route::patch('medicines/{medicine}/status', [MedicineController::class, 'status'])
                    ->name('medicines.status');
                Route::apiResource('medicines', MedicineController::class);

                Route::apiResource('generic-medicines', GenericMedicineController::class)
                    ->only(['index', 'show', 'store']);
            });

            Route::get('lookups/medicine-classifications', MedicineClassificationOptionsController::class)->name('lookups.medicine-classifications');
            Route::get('lookups/generic-medicines', GenericMedicineOptionsController::class)->name('lookups.generic-medicines');
        });

        Route::get('lookups/medicines', MedicineOptionsController::class)
            ->name('lookups.medicines')
            ->middleware('menu:'.implode(',', [Medicine::MENU_LINK, MedicinePackage::MENU_LINK, Invoice::MENU_LINK, ClinicalExamination::MENU_LINK, PrescriptionOrder::MENU_LINK]));

        Route::middleware('menu:'.MedicineRoute::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['medicine_route' => '[0-9]+'])->group(function () {
                Route::patch('medicine-routes/{medicine_route}/status', [MedicineRouteController::class, 'status'])
                    ->name('medicine-routes.status');
                Route::apiResource('medicine-routes', MedicineRouteController::class);
            });
        });

        Route::get('lookups/medicine-routes', MedicineRouteOptionsController::class)
            ->name('lookups.medicine-routes')
            ->middleware('menu:'.implode(',', [MedicineRoute::MENU_LINK, Medicine::MENU_LINK]));

        Route::middleware('menu:'.Supplier::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['supplier' => '[0-9]+'])->group(function () {
                Route::patch('suppliers/{supplier}/status', [SupplierController::class, 'status'])
                    ->name('suppliers.status');
                Route::apiResource('suppliers', SupplierController::class);
            });
        });

        Route::get('lookups/suppliers', SupplierOptionsController::class)
            ->name('lookups.suppliers')
            ->middleware('menu:'.implode(',', [Supplier::MENU_LINK, Invoice::MENU_LINK]));

        Route::middleware('menu:'.Warehouse::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['warehouse' => '[0-9]+'])->group(function () {
                Route::patch('warehouses/{warehouse}/status', [WarehouseController::class, 'status'])
                    ->name('warehouses.status');
                Route::apiResource('warehouses', WarehouseController::class);
            });
        });

        Route::get('lookups/warehouses', WarehouseOptionsController::class)
            ->name('lookups.warehouses')
            ->middleware('menu:'.implode(',', [Warehouse::MENU_LINK, Polyclinic::MENU_LINK, Invoice::MENU_LINK, StockMutation::MENU_LINK, StockLog::OPNAME_MENU_LINK, GoodsIssue::MENU_LINK, GoodsIssue::POS_SALE_MENU_LINK, ClinicalExamination::MENU_LINK, PrescriptionOrder::MENU_LINK]));

        Route::middleware('menu:'.MedicationSigna::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['medication_signa' => '[0-9]+'])->group(function () {
                Route::patch('medication-signas/{medication_signa}/status', [MedicationSignaController::class, 'status'])
                    ->name('medication-signas.status');
                Route::apiResource('medication-signas', MedicationSignaController::class);
            });
        });

        Route::get('lookups/medication-signas', MedicationSignaOptionsController::class)
            ->name('lookups.medication-signas')
            ->middleware('menu:'.implode(',', [MedicationSigna::MENU_LINK, ClinicalExamination::MENU_LINK, PrescriptionOrder::MENU_LINK]));

        Route::middleware('menu:'.MedicinePackage::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['medicine_package' => '[0-9]+'])->group(function () {
                Route::patch('medicine-packages/{medicine_package}/status', [MedicinePackageController::class, 'status'])
                    ->name('medicine-packages.status');
                Route::apiResource('medicine-packages', MedicinePackageController::class);
            });
        });

        Route::get('lookups/medicine-packages', MedicinePackageOptionsController::class)
            ->name('lookups.medicine-packages')
            ->middleware('menu:'.implode(',', [MedicinePackage::MENU_LINK, ClinicalExamination::MENU_LINK]));

        Route::middleware('menu:'.Building::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['building' => '[0-9]+'])->group(function () {
                Route::patch('buildings/{building}/status', [BuildingController::class, 'status'])
                    ->name('buildings.status');
                Route::apiResource('buildings', BuildingController::class);
            });
        });

        Route::get('lookups/buildings', BuildingOptionsController::class)
            ->name('lookups.buildings')
            ->middleware('menu:'.implode(',', [Building::MENU_LINK, Floor::MENU_LINK, Ward::MENU_LINK, Room::MENU_LINK]));

        Route::middleware('menu:'.Floor::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['floor' => '[0-9]+'])->group(function () {
                Route::patch('floors/{floor}/status', [FloorController::class, 'status'])
                    ->name('floors.status');
                Route::apiResource('floors', FloorController::class);
            });
        });

        Route::get('lookups/floors', FloorOptionsController::class)
            ->name('lookups.floors')
            ->middleware('menu:'.implode(',', [Floor::MENU_LINK, Ward::MENU_LINK, Room::MENU_LINK]));

        Route::middleware('menu:'.Ward::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['ward' => '[0-9]+'])->group(function () {
                Route::patch('wards/{ward}/status', [WardController::class, 'status'])
                    ->name('wards.status');
                Route::apiResource('wards', WardController::class);
            });
        });

        Route::get('lookups/wards', WardOptionsController::class)
            ->name('lookups.wards')
            ->middleware('menu:'.implode(',', [Ward::MENU_LINK, Room::MENU_LINK]));

        Route::middleware('menu:'.implode(',', [RoomClass::MENU_LINK, Room::MENU_LINK]))->group(function () {
            Route::get('lookups/room-classes', RoomClassOptionsController::class)->name('lookups.room-classes');
            Route::prefix('master-data')->name('master-data.')->group(function () {
                Route::get('room-classes/options', RoomClassOptionsController::class)->name('room-classes.options');
                Route::post('room-classes', [RoomClassController::class, 'store'])->name('room-classes.store');
            });
        });

        Route::middleware('menu:'.RoomClass::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['room_class' => '[0-9]+'])->group(function () {
                Route::patch('room-classes/{room_class}/status', [RoomClassController::class, 'status'])
                    ->name('room-classes.status');
                Route::apiResource('room-classes', RoomClassController::class)->except(['store']);
            });
        });

        Route::middleware('menu:'.Room::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['room' => '[0-9]+'])->group(function () {
                Route::patch('rooms/{room}/status', [RoomController::class, 'status'])
                    ->name('rooms.status');
                Route::apiResource('rooms', RoomController::class);
            });
        });

        Route::get('lookups/rooms', RoomOptionsController::class)
            ->name('lookups.rooms')
            ->middleware('menu:'.implode(',', [Room::MENU_LINK, Bed::MENU_LINK]));

        Route::middleware('menu:'.Bed::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['bed' => '[0-9]+'])->group(function () {
                Route::patch('beds/{bed}/status', [BedController::class, 'status'])
                    ->name('beds.status');
                Route::apiResource('beds', BedController::class);
            });
        });

        Route::get('lookups/beds', BedOptionsController::class)
            ->name('lookups.beds')
            ->middleware('menu:'.implode(',', [Bed::MENU_LINK, ClinicalExamination::MENU_LINK]));

        Route::middleware('menu:'.Icd10Code::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['icd10' => '[0-9]+'])->group(function () {
                Route::patch('icd10/{icd10}/status', [Icd10CodeController::class, 'status'])
                    ->name('icd10.status');
                Route::apiResource('icd10', Icd10CodeController::class);
            });
        });

        Route::get('lookups/icd10-codes', Icd10CodeOptionsController::class)
            ->name('lookups.icd10-codes')
            ->middleware('menu:'.implode(',', [Icd10Code::MENU_LINK, ClinicalExamination::MENU_LINK]));

        Route::middleware('menu:'.FollowUpHandling::MENU_LINK)->group(function () {
            Route::prefix('master-data')->name('master-data.')->where(['follow_up_handling' => '[0-9]+'])->group(function () {
                Route::patch('follow-up-handlings/{follow_up_handling}/status', [FollowUpHandlingController::class, 'status'])
                    ->name('follow-up-handlings.status');
                Route::apiResource('follow-up-handlings', FollowUpHandlingController::class);
            });
        });

        Route::get('lookups/follow-up-handlings', FollowUpHandlingOptionsController::class)
            ->name('lookups.follow-up-handlings')
            ->middleware('menu:'.implode(',', [FollowUpHandling::MENU_LINK, ClinicalExamination::MENU_LINK]));

        Route::middleware('menu:'.Invoice::MENU_LINK)->group(function () {
            Route::prefix('logistics')->name('logistics.')->where(['invoice' => '[0-9]+'])->group(function () {
                Route::get('invoices/summary', [InvoiceController::class, 'summary'])->name('invoices.summary');
                Route::get('invoices/export', [InvoiceController::class, 'export'])->name('invoices.export');
                Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
                Route::post('invoices', [InvoiceController::class, 'store'])->name('invoices.store');
                Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
                Route::put('invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
                Route::patch('invoices/{invoice}/payment', [InvoiceController::class, 'updatePayment'])->name('invoices.payment');
                Route::delete('invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');
            });
        });

        Route::get('logistics/warehouse-stocks', WarehouseStockController::class)
            ->name('logistics.warehouse-stocks')
            ->middleware('menu:'.implode(',', [StockMutation::MENU_LINK, GoodsIssue::MENU_LINK, GoodsIssue::POS_SALE_MENU_LINK, ClinicalExamination::MENU_LINK, PrescriptionOrder::MENU_LINK]));

        Route::middleware('menu:'.StockMutation::MENU_LINK)->group(function () {
            Route::prefix('logistics')->name('logistics.')->where(['mutation' => '[0-9]+'])->group(function () {
                Route::get('mutations/summary', [StockMutationController::class, 'summary'])->name('mutations.summary');
                Route::get('mutations/export', [StockMutationController::class, 'export'])->name('mutations.export');
                Route::get('mutations', [StockMutationController::class, 'index'])->name('mutations.index');
                Route::post('mutations', [StockMutationController::class, 'store'])->name('mutations.store');
                Route::get('mutations/{mutation}', [StockMutationController::class, 'show'])->name('mutations.show');
                Route::put('mutations/{mutation}', [StockMutationController::class, 'update'])->name('mutations.update');
                Route::delete('mutations/{mutation}', [StockMutationController::class, 'destroy'])->name('mutations.destroy');
                Route::post('mutations/{mutation}/submit', [StockMutationController::class, 'submit'])->name('mutations.submit');
                Route::post('mutations/{mutation}/approve', [StockMutationController::class, 'approve'])->name('mutations.approve');
                Route::post('mutations/{mutation}/reject', [StockMutationController::class, 'reject'])->name('mutations.reject');
                Route::post('mutations/{mutation}/ship', [StockMutationController::class, 'ship'])->name('mutations.ship');
                Route::post('mutations/{mutation}/receive', [StockMutationController::class, 'receive'])->name('mutations.receive');
                Route::post('mutations/{mutation}/cancel', [StockMutationController::class, 'cancel'])->name('mutations.cancel');
                Route::post('mutations/{mutation}/reverse', [StockMutationController::class, 'reverse'])->name('mutations.reverse');
            });
        });

        Route::middleware('menu:'.StockLog::OPNAME_MENU_LINK)->group(function () {
            Route::prefix('logistics')->name('logistics.')->where(['stock_opname' => '[0-9]+'])->group(function () {
                Route::get('stock-opnames/export', [StockOpnameController::class, 'export'])->name('stock-opnames.export');
                Route::get('stock-opnames', [StockOpnameController::class, 'index'])->name('stock-opnames.index');
                Route::get('stock-opnames/{stock_opname}', [StockOpnameController::class, 'show'])->name('stock-opnames.show');

                Route::prefix('stock-opnames/counts')->name('stock-opnames.counts.')->where(['count' => '[0-9]+'])->group(function () {
                    Route::get('/', [StockOpnameCountController::class, 'index'])->name('index');
                    Route::post('/', [StockOpnameCountController::class, 'store'])->name('store');
                    Route::get('{count}', [StockOpnameCountController::class, 'show'])->name('show');
                    Route::put('{count}', [StockOpnameCountController::class, 'update'])->name('update');
                    Route::post('{count}/apply', [StockOpnameCountController::class, 'apply'])->name('apply');
                    Route::delete('{count}', [StockOpnameCountController::class, 'destroy'])->name('destroy');
                });
            });
        });

        Route::middleware('menu:'.GoodsIssue::MENU_LINK)->group(function () {
            Route::prefix('logistics')->name('logistics.')->where(['goods_issue' => '[0-9]+', 'item' => '[0-9]+'])->group(function () {
                Route::get('goods-issues/summary', [GoodsIssueController::class, 'summary'])->name('goods-issues.summary');
                Route::get('goods-issues/export', [GoodsIssueController::class, 'export'])->name('goods-issues.export');
                Route::get('goods-issues', [GoodsIssueController::class, 'index'])->name('goods-issues.index');
                Route::post('goods-issues', [GoodsIssueController::class, 'store'])->name('goods-issues.store');
                Route::get('goods-issues/{goods_issue}', [GoodsIssueController::class, 'show'])->name('goods-issues.show');
                Route::put('goods-issues/{goods_issue}', [GoodsIssueController::class, 'update'])->name('goods-issues.update');
                Route::delete('goods-issues/{goods_issue}', [GoodsIssueController::class, 'destroy'])->name('goods-issues.destroy');
                Route::post('goods-issues/{goods_issue}/finalize', [GoodsIssueController::class, 'finalize'])->name('goods-issues.finalize');
                Route::post('goods-issues/{goods_issue}/cancel', [GoodsIssueController::class, 'cancel'])->name('goods-issues.cancel');
                Route::post('goods-issues/{goods_issue}/items', [GoodsIssueController::class, 'addItem'])->name('goods-issues.items.store');
                Route::put('goods-issues/{goods_issue}/items/{item}', [GoodsIssueController::class, 'updateItem'])->name('goods-issues.items.update');
                Route::delete('goods-issues/{goods_issue}/items/{item}', [GoodsIssueController::class, 'deleteItem'])->name('goods-issues.items.destroy');
            });
        });

        Route::middleware('menu:'.GoodsIssue::POS_SALE_MENU_LINK)->group(function () {
            Route::prefix('logistics')->name('logistics.')->where(['pos_sale' => '[0-9]+', 'item' => '[0-9]+'])->group(function () {
                Route::get('pos-sales/summary', [PosSaleController::class, 'summary'])->name('pos-sales.summary');
                Route::get('pos-sales/export', [PosSaleController::class, 'export'])->name('pos-sales.export');
                Route::get('pos-sales', [PosSaleController::class, 'index'])->name('pos-sales.index');
                Route::post('pos-sales', [PosSaleController::class, 'store'])->name('pos-sales.store');
                Route::get('pos-sales/{pos_sale}', [PosSaleController::class, 'show'])->name('pos-sales.show');
                Route::put('pos-sales/{pos_sale}', [PosSaleController::class, 'update'])->name('pos-sales.update');
                Route::delete('pos-sales/{pos_sale}', [PosSaleController::class, 'destroy'])->name('pos-sales.destroy');
                Route::post('pos-sales/{pos_sale}/finalize', [PosSaleController::class, 'finalize'])->name('pos-sales.finalize');
                Route::post('pos-sales/{pos_sale}/cancel', [PosSaleController::class, 'cancel'])->name('pos-sales.cancel');
                Route::post('pos-sales/{pos_sale}/items', [PosSaleController::class, 'addItem'])->name('pos-sales.items.store');
                Route::put('pos-sales/{pos_sale}/items/{item}', [PosSaleController::class, 'updateItem'])->name('pos-sales.items.update');
                Route::delete('pos-sales/{pos_sale}/items/{item}', [PosSaleController::class, 'deleteItem'])->name('pos-sales.items.destroy');
            });
        });
    });
});
