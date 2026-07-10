<?php

use App\Http\Controllers\Admin\Clinical\ClinicalNoteController;
use App\Http\Controllers\Admin\Clinical\ExamController;
use App\Http\Controllers\Admin\Clinical\MedicalRecordController;
use App\Http\Controllers\Admin\Clinical\PatientDocumentController as LegacyPatientDocumentController;
use App\Http\Controllers\Admin\Clinical\PrescriptionController;
use App\Modules\Clinical\Http\Controllers\DiagnosticCodeSearchController;
use App\Modules\Clinical\Http\Controllers\ExamCatalogSearchController;
use App\Modules\Clinical\Http\Controllers\ExamRequestController;
use App\Modules\Clinical\Http\Controllers\ExamRequestItemController;
use App\Modules\Clinical\Http\Controllers\ExamResultAttachmentController;
use App\Modules\Clinical\Http\Controllers\ExamResultController;
use App\Modules\Clinical\Http\Controllers\MedicalPrescriptionController;
use App\Modules\Clinical\Http\Controllers\MedicalPrescriptionItemController;
use App\Modules\Clinical\Http\Controllers\MedicalSoapNoteController;
use App\Modules\Clinical\Http\Controllers\MultidisciplinaryNoteController;
use App\Modules\Clinical\Http\Controllers\PatientAllergyController;
use App\Modules\Clinical\Http\Controllers\PatientClinicalConditionController;
use App\Modules\Clinical\Http\Controllers\PatientContactController;
use App\Modules\Clinical\Http\Controllers\PatientController;
use App\Modules\Clinical\Http\Controllers\PatientDiagnosisController;
use App\Modules\Clinical\Http\Controllers\PatientDocumentCategoryController;
use App\Modules\Clinical\Http\Controllers\PatientDocumentController;
use App\Modules\Clinical\Http\Controllers\PatientPortalAccountController;
use App\Modules\Clinical\Http\Controllers\PatientRiskFactorController;
use App\Modules\Clinical\Http\Controllers\PatientTimelineController;
use App\Modules\MedicalAppointments\Http\Controllers\MedicalAppointmentAvailabilityController;
use App\Modules\MedicalAppointments\Http\Controllers\MedicalAppointmentBlockController;
use App\Modules\MedicalAppointments\Http\Controllers\MedicalAppointmentCalendarController;
use App\Modules\MedicalAppointments\Http\Controllers\MedicalAppointmentController;
use App\Modules\MedicalAppointments\Http\Controllers\MedicalAppointmentScheduleController;
use App\Modules\NursingChecklists\Http\Controllers\NursingChecklistRunController;
use App\Modules\NursingChecklists\Http\Controllers\NursingChecklistTemplateController;
use Illuminate\Support\Facades\Route;

// Clinical routes are reserved for patients, medical records, exams, prescriptions, notes, alerts, and evolutions.
Route::prefix('patients')->name('patients.')->group(function () {
    Route::get('/', [PatientController::class, 'index'])->middleware('permission:patients.view')->name('index');
    Route::get('/create', [PatientController::class, 'create'])->middleware('permission:patients.create')->name('create');
    Route::post('/', [PatientController::class, 'store'])->middleware('permission:patients.create')->name('store');
    Route::get('/{patient}', [PatientController::class, 'show'])->middleware('permission:patients.view')->name('show')->whereNumber('patient');
    Route::get('/{patient}/edit', [PatientController::class, 'edit'])->middleware('permission:patients.update')->name('edit')->whereNumber('patient');
    Route::put('/{patient}', [PatientController::class, 'update'])->middleware('permission:patients.update')->name('update')->whereNumber('patient');
    Route::patch('/{patient}/activate', [PatientController::class, 'activate'])->middleware('permission:patients.activate')->name('activate')->whereNumber('patient');
    Route::patch('/{patient}/deactivate', [PatientController::class, 'deactivate'])->middleware(['permission:patients.deactivate', 'sensitive.confirmed'])->name('deactivate')->whereNumber('patient');
    Route::patch('/{patient}/transfer', [PatientController::class, 'transfer'])->middleware(['permission:patients.transfer', 'sensitive.confirmed'])->name('transfer')->whereNumber('patient');
    Route::patch('/{patient}/mark-deceased', [PatientController::class, 'markDeceased'])->middleware(['permission:patients.mark_deceased', 'sensitive.confirmed'])->name('mark-deceased')->whereNumber('patient');

    Route::prefix('/{patient}/contacts')->name('contacts.')->whereNumber('patient')->group(function () {
        Route::get('/', [PatientContactController::class, 'index'])->middleware('permission:patient_contacts.view')->name('index');
        Route::get('/create', [PatientContactController::class, 'create'])->middleware('permission:patient_contacts.create')->name('create');
        Route::post('/', [PatientContactController::class, 'store'])->middleware('permission:patient_contacts.create')->name('store');
        Route::get('/{contact}', [PatientContactController::class, 'show'])->middleware('permission:patient_contacts.view')->name('show')->whereNumber('contact');
        Route::get('/{contact}/edit', [PatientContactController::class, 'edit'])->middleware('permission:patient_contacts.update')->name('edit')->whereNumber('contact');
        Route::put('/{contact}', [PatientContactController::class, 'update'])->middleware('permission:patient_contacts.update')->name('update')->whereNumber('contact');
        Route::patch('/{contact}/activate', [PatientContactController::class, 'activate'])->middleware('permission:patient_contacts.activate')->name('activate')->whereNumber('contact');
        Route::patch('/{contact}/deactivate', [PatientContactController::class, 'deactivate'])->middleware('permission:patient_contacts.deactivate')->name('deactivate')->whereNumber('contact');
        Route::patch('/{contact}/set-primary', [PatientContactController::class, 'setPrimary'])->middleware('permission:patient_contacts.set_primary')->name('set-primary')->whereNumber('contact');
    });

    Route::prefix('/{patient}/portal-account')->name('portal-account.')->whereNumber('patient')->group(function () {
        Route::post('/', [PatientPortalAccountController::class, 'store'])->middleware('permission:patient_portal.create_account')->name('store');
        Route::post('/invite', [PatientPortalAccountController::class, 'invite'])->middleware('permission:patient_portal.send_invite')->name('invite');
        Route::patch('/deactivate', [PatientPortalAccountController::class, 'deactivate'])->middleware('permission:patient_portal.deactivate')->name('deactivate');
        Route::patch('/reactivate', [PatientPortalAccountController::class, 'reactivate'])->middleware('permission:patient_portal.deactivate')->name('reactivate');
        Route::post('/reset-password', [PatientPortalAccountController::class, 'resetPassword'])->middleware('permission:patient_portal.reset_access')->name('reset-password');
    });

    Route::prefix('/{patient}/conditions')->name('conditions.')->whereNumber('patient')->group(function () {
        Route::get('/', [PatientClinicalConditionController::class, 'index'])->middleware('permission:clinical_conditions.view')->name('index');
        Route::get('/create', [PatientClinicalConditionController::class, 'create'])->middleware('permission:clinical_conditions.create')->name('create');
        Route::post('/', [PatientClinicalConditionController::class, 'store'])->middleware('permission:clinical_conditions.create')->name('store');
        Route::get('/{condition}', [PatientClinicalConditionController::class, 'show'])->middleware('permission:clinical_conditions.view')->name('show')->whereNumber('condition');
        Route::get('/{condition}/edit', [PatientClinicalConditionController::class, 'edit'])->middleware('permission:clinical_conditions.update')->name('edit')->whereNumber('condition');
        Route::put('/{condition}', [PatientClinicalConditionController::class, 'update'])->middleware('permission:clinical_conditions.update')->name('update')->whereNumber('condition');
        Route::patch('/{condition}/resolve', [PatientClinicalConditionController::class, 'resolve'])->middleware('permission:clinical_conditions.resolve')->name('resolve')->whereNumber('condition');
        Route::patch('/{condition}/deactivate', [PatientClinicalConditionController::class, 'deactivate'])->middleware('permission:clinical_conditions.update')->name('deactivate')->whereNumber('condition');
    });

    Route::prefix('/{patient}/allergies')->name('allergies.')->whereNumber('patient')->group(function () {
        Route::get('/', [PatientAllergyController::class, 'index'])->middleware('permission:patient_allergies.view')->name('index');
        Route::get('/create', [PatientAllergyController::class, 'create'])->middleware('permission:patient_allergies.create')->name('create');
        Route::post('/', [PatientAllergyController::class, 'store'])->middleware('permission:patient_allergies.create')->name('store');
        Route::get('/{allergy}', [PatientAllergyController::class, 'show'])->middleware('permission:patient_allergies.view')->name('show')->whereNumber('allergy');
        Route::get('/{allergy}/edit', [PatientAllergyController::class, 'edit'])->middleware('permission:patient_allergies.update')->name('edit')->whereNumber('allergy');
        Route::put('/{allergy}', [PatientAllergyController::class, 'update'])->middleware('permission:patient_allergies.update')->name('update')->whereNumber('allergy');
        Route::patch('/{allergy}/deactivate', [PatientAllergyController::class, 'deactivate'])->middleware('permission:patient_allergies.update')->name('deactivate')->whereNumber('allergy');
    });

    Route::prefix('/{patient}/risk-factors')->name('risk-factors.')->whereNumber('patient')->group(function () {
        Route::get('/', [PatientRiskFactorController::class, 'index'])->middleware('permission:patient_risk_factors.view')->name('index');
        Route::get('/create', [PatientRiskFactorController::class, 'create'])->middleware('permission:patient_risk_factors.create')->name('create');
        Route::post('/', [PatientRiskFactorController::class, 'store'])->middleware('permission:patient_risk_factors.create')->name('store');
        Route::get('/{riskFactor}', [PatientRiskFactorController::class, 'show'])->middleware('permission:patient_risk_factors.view')->name('show')->whereNumber('riskFactor');
        Route::get('/{riskFactor}/edit', [PatientRiskFactorController::class, 'edit'])->middleware('permission:patient_risk_factors.update')->name('edit')->whereNumber('riskFactor');
        Route::put('/{riskFactor}', [PatientRiskFactorController::class, 'update'])->middleware('permission:patient_risk_factors.update')->name('update')->whereNumber('riskFactor');
        Route::patch('/{riskFactor}/deactivate', [PatientRiskFactorController::class, 'deactivate'])->middleware('permission:patient_risk_factors.update')->name('deactivate')->whereNumber('riskFactor');
    });

    Route::prefix('/{patient}/medical-record/soap-notes')->name('medical-record.soap-notes.')->whereNumber('patient')->group(function () {
        Route::get('/', [MedicalSoapNoteController::class, 'index'])->middleware('permission:soap_notes.view')->name('index');
        Route::get('/create', [MedicalSoapNoteController::class, 'create'])->middleware('permission:soap_notes.create')->name('create');
        Route::post('/', [MedicalSoapNoteController::class, 'store'])->middleware('permission:soap_notes.create')->name('store');
        Route::get('/{soapNote}', [MedicalSoapNoteController::class, 'show'])->middleware('permission:soap_notes.view')->name('show')->whereNumber('soapNote');
        Route::get('/{soapNote}/edit', [MedicalSoapNoteController::class, 'edit'])->middleware('permission:soap_notes.update')->name('edit')->whereNumber('soapNote');
        Route::put('/{soapNote}', [MedicalSoapNoteController::class, 'update'])->middleware('permission:soap_notes.update')->name('update')->whereNumber('soapNote');
        Route::patch('/{soapNote}/finalize', [MedicalSoapNoteController::class, 'finalize'])->middleware('permission:soap_notes.finalize')->name('finalize')->whereNumber('soapNote');
        Route::get('/{soapNote}/correct', [MedicalSoapNoteController::class, 'correct'])->middleware('permission:soap_notes.correct')->name('correct')->whereNumber('soapNote');
        Route::post('/{soapNote}/correct', [MedicalSoapNoteController::class, 'storeCorrection'])->middleware('permission:soap_notes.correct')->name('correct.store')->whereNumber('soapNote');
        Route::patch('/{soapNote}/cancel', [MedicalSoapNoteController::class, 'cancel'])->middleware('permission:soap_notes.cancel')->name('cancel')->whereNumber('soapNote');
    });

    Route::prefix('/{patient}/medical-record/multidisciplinary-notes')->name('medical-record.multidisciplinary-notes.')->whereNumber('patient')->group(function () {
        Route::get('/', [MultidisciplinaryNoteController::class, 'index'])->middleware('permission:multidisciplinary_notes.view')->name('index');
        Route::get('/create', [MultidisciplinaryNoteController::class, 'create'])->middleware('permission:multidisciplinary_notes.create')->name('create');
        Route::post('/', [MultidisciplinaryNoteController::class, 'store'])->middleware('permission:multidisciplinary_notes.create')->name('store');
        Route::get('/{note}', [MultidisciplinaryNoteController::class, 'show'])->middleware('permission:multidisciplinary_notes.view')->name('show')->whereNumber('note');
        Route::get('/{note}/edit', [MultidisciplinaryNoteController::class, 'edit'])->middleware('permission:multidisciplinary_notes.update')->name('edit')->whereNumber('note');
        Route::put('/{note}', [MultidisciplinaryNoteController::class, 'update'])->middleware('permission:multidisciplinary_notes.update')->name('update')->whereNumber('note');
        Route::patch('/{note}/finalize', [MultidisciplinaryNoteController::class, 'finalize'])->middleware('permission:multidisciplinary_notes.finalize')->name('finalize')->whereNumber('note');
        Route::get('/{note}/correct', [MultidisciplinaryNoteController::class, 'correct'])->middleware('permission:multidisciplinary_notes.correct')->name('correct')->whereNumber('note');
        Route::post('/{note}/correct', [MultidisciplinaryNoteController::class, 'storeCorrection'])->middleware('permission:multidisciplinary_notes.correct')->name('correct.store')->whereNumber('note');
        Route::patch('/{note}/cancel', [MultidisciplinaryNoteController::class, 'cancel'])->middleware('permission:multidisciplinary_notes.cancel')->name('cancel')->whereNumber('note');
    });

    Route::prefix('/{patient}/medical-record/prescriptions')->name('medical-record.prescriptions.')->whereNumber('patient')->group(function () {
        Route::get('/', [MedicalPrescriptionController::class, 'index'])->middleware('permission:medical_prescriptions.view')->name('index');
        Route::get('/create', [MedicalPrescriptionController::class, 'create'])->middleware('permission:medical_prescriptions.create')->name('create');
        Route::post('/', [MedicalPrescriptionController::class, 'store'])->middleware('permission:medical_prescriptions.create')->name('store');
        Route::get('/{prescription}', [MedicalPrescriptionController::class, 'show'])->middleware('permission:medical_prescriptions.view')->name('show')->whereNumber('prescription');
        Route::get('/{prescription}/edit', [MedicalPrescriptionController::class, 'edit'])->middleware('permission:medical_prescriptions.update')->name('edit')->whereNumber('prescription');
        Route::put('/{prescription}', [MedicalPrescriptionController::class, 'update'])->middleware('permission:medical_prescriptions.update')->name('update')->whereNumber('prescription');
        Route::patch('/{prescription}/finalize', [MedicalPrescriptionController::class, 'finalize'])->middleware('permission:medical_prescriptions.finalize')->name('finalize')->whereNumber('prescription');
        Route::patch('/{prescription}/cancel', [MedicalPrescriptionController::class, 'cancel'])->middleware('permission:medical_prescriptions.cancel')->name('cancel')->whereNumber('prescription');
        Route::patch('/{prescription}/suspend', [MedicalPrescriptionController::class, 'suspend'])->middleware('permission:medical_prescriptions.suspend')->name('suspend')->whereNumber('prescription');
        Route::post('/{prescription}/items', [MedicalPrescriptionItemController::class, 'store'])->middleware('permission:medical_prescription_items.manage')->name('items.store')->whereNumber('prescription');
        Route::put('/{prescription}/items/{item}', [MedicalPrescriptionItemController::class, 'update'])->middleware('permission:medical_prescription_items.manage')->name('items.update')->whereNumber('prescription')->whereNumber('item');
        Route::patch('/{prescription}/items/{item}/suspend', [MedicalPrescriptionItemController::class, 'suspend'])->middleware('permission:medical_prescription_items.manage')->name('items.suspend')->whereNumber('prescription')->whereNumber('item');
        Route::patch('/{prescription}/items/{item}/cancel', [MedicalPrescriptionItemController::class, 'cancel'])->middleware('permission:medical_prescription_items.manage')->name('items.cancel')->whereNumber('prescription')->whereNumber('item');
    });

    Route::prefix('/{patient}/medical-record/exams')->name('medical-record.exams.')->whereNumber('patient')->group(function () {
        Route::get('/', [ExamRequestController::class, 'index'])->middleware('permission:exam_requests.view')->name('index');
        Route::get('/create', [ExamRequestController::class, 'create'])->middleware('permission:exam_requests.create')->name('create');
        Route::post('/', [ExamRequestController::class, 'store'])->middleware('permission:exam_requests.create')->name('store');
        Route::get('/{examRequest}', [ExamRequestController::class, 'show'])->middleware('permission:exam_requests.view')->name('show')->whereNumber('examRequest');
        Route::get('/{examRequest}/edit', [ExamRequestController::class, 'edit'])->middleware('permission:exam_requests.update')->name('edit')->whereNumber('examRequest');
        Route::put('/{examRequest}', [ExamRequestController::class, 'update'])->middleware('permission:exam_requests.update')->name('update')->whereNumber('examRequest');
        Route::patch('/{examRequest}/submit', [ExamRequestController::class, 'submit'])->middleware('permission:exam_requests.submit')->name('submit')->whereNumber('examRequest');
        Route::patch('/{examRequest}/cancel', [ExamRequestController::class, 'cancel'])->middleware('permission:exam_requests.cancel')->name('cancel')->whereNumber('examRequest');
        Route::post('/{examRequest}/items', [ExamRequestItemController::class, 'store'])->middleware('permission:exam_requests.update')->name('items.store')->whereNumber('examRequest');
        Route::put('/{examRequest}/items/{item}', [ExamRequestItemController::class, 'update'])->middleware('permission:exam_requests.update')->name('items.update')->whereNumber('examRequest')->whereNumber('item');
        Route::post('/{examRequest}/items/{item}/result', [ExamResultController::class, 'store'])->middleware('permission:exam_results.create')->name('items.result')->whereNumber('examRequest')->whereNumber('item');
        Route::patch('/{examRequest}/items/{item}/review', [ExamResultController::class, 'review'])->middleware('permission:exam_results.review')->name('items.review')->whereNumber('examRequest')->whereNumber('item');
        Route::post('/{examRequest}/attachments', [ExamResultAttachmentController::class, 'store'])->middleware('permission:exam_attachments.upload')->name('attachments.store')->whereNumber('examRequest');
        Route::get('/{examRequest}/attachments/{attachment}/download', [ExamResultAttachmentController::class, 'download'])->middleware('permission:exam_attachments.download')->name('attachments.download')->whereNumber('examRequest')->whereNumber('attachment');
    });

    Route::prefix('/{patient}/diagnoses')->name('diagnoses.')->whereNumber('patient')->group(function () {
        Route::get('/', [PatientDiagnosisController::class, 'index'])->middleware('permission:diagnoses.view')->name('index');
        Route::get('/create', [PatientDiagnosisController::class, 'create'])->middleware('permission:diagnoses.create')->name('create');
        Route::post('/', [PatientDiagnosisController::class, 'store'])->middleware('permission:diagnoses.create')->name('store');
        Route::get('/{diagnosis}', [PatientDiagnosisController::class, 'show'])->middleware('permission:diagnoses.view')->name('show')->whereNumber('diagnosis');
        Route::get('/{diagnosis}/edit', [PatientDiagnosisController::class, 'edit'])->middleware('permission:diagnoses.update')->name('edit')->whereNumber('diagnosis');
        Route::put('/{diagnosis}', [PatientDiagnosisController::class, 'update'])->middleware('permission:diagnoses.update')->name('update')->whereNumber('diagnosis');
        Route::patch('/{diagnosis}/confirm', [PatientDiagnosisController::class, 'confirm'])->middleware('permission:diagnoses.confirm')->name('confirm')->whereNumber('diagnosis');
        Route::patch('/{diagnosis}/rule-out', [PatientDiagnosisController::class, 'ruleOut'])->middleware('permission:diagnoses.rule_out')->name('rule-out')->whereNumber('diagnosis');
        Route::patch('/{diagnosis}/resolve', [PatientDiagnosisController::class, 'resolve'])->middleware('permission:diagnoses.resolve')->name('resolve')->whereNumber('diagnosis');
        Route::patch('/{diagnosis}/set-primary', [PatientDiagnosisController::class, 'setPrimary'])->middleware('permission:diagnoses.set_primary')->name('set-primary')->whereNumber('diagnosis');
    });

    Route::prefix('/{patient}/documents')->name('documents.')->whereNumber('patient')->group(function () {
        Route::get('/', [PatientDocumentController::class, 'index'])->middleware('permission:patient_documents.view')->name('index');
        Route::get('/create', [PatientDocumentController::class, 'create'])->middleware('permission:patient_documents.upload')->name('create');
        Route::post('/', [PatientDocumentController::class, 'store'])->middleware('permission:patient_documents.upload')->name('store');
        Route::get('/{document}', [PatientDocumentController::class, 'show'])->middleware('permission:patient_documents.view')->name('show')->whereNumber('document');
        Route::get('/{document}/edit', [PatientDocumentController::class, 'edit'])->middleware('permission:patient_documents.update')->name('edit')->whereNumber('document');
        Route::put('/{document}', [PatientDocumentController::class, 'update'])->middleware('permission:patient_documents.update')->name('update')->whereNumber('document');
        Route::post('/{document}/versions', [PatientDocumentController::class, 'uploadVersion'])->middleware('permission:patient_documents.upload')->name('versions.store')->whereNumber('document');
        Route::get('/{document}/download', [PatientDocumentController::class, 'download'])->middleware('permission:patient_documents.download')->name('download')->whereNumber('document');
        Route::get('/{document}/versions/{version}/download', [PatientDocumentController::class, 'downloadVersion'])->middleware('permission:patient_documents.download')->name('versions.download')->whereNumber('document')->whereNumber('version');
        Route::patch('/{document}/approve', [PatientDocumentController::class, 'approve'])->middleware('permission:patient_documents.approve')->name('approve')->whereNumber('document');
        Route::patch('/{document}/reject', [PatientDocumentController::class, 'reject'])->middleware('permission:patient_documents.reject')->name('reject')->whereNumber('document');
        Route::patch('/{document}/archive', [PatientDocumentController::class, 'archive'])->middleware('permission:patient_documents.archive')->name('archive')->whereNumber('document');
        Route::patch('/{document}/portal-visibility', [PatientDocumentController::class, 'portalVisibility'])->middleware('permission:patient_portal.manage_visibility')->name('portal-visibility')->whereNumber('document');
    });

    Route::prefix('/{patient}/timeline')->name('timeline.')->whereNumber('patient')->group(function () {
        Route::get('/', [PatientTimelineController::class, 'index'])->middleware('permission:patient_timeline.view')->name('index');
        Route::get('/create', [PatientTimelineController::class, 'create'])->middleware('permission:patient_timeline.create')->name('create');
        Route::post('/', [PatientTimelineController::class, 'store'])->middleware('permission:patient_timeline.create')->name('store');
        Route::get('/export', [PatientTimelineController::class, 'export'])->middleware('permission:patient_timeline.export')->name('export');
        Route::get('/print', [PatientTimelineController::class, 'print'])->middleware('permission:patient_timeline.print')->name('print');
        Route::get('/{event}', [PatientTimelineController::class, 'show'])->middleware('permission:patient_timeline.view')->name('show')->whereNumber('event');
        Route::get('/{event}/edit', [PatientTimelineController::class, 'edit'])->middleware('permission:patient_timeline.update')->name('edit')->whereNumber('event');
        Route::put('/{event}', [PatientTimelineController::class, 'update'])->middleware('permission:patient_timeline.update')->name('update')->whereNumber('event');
        Route::patch('/{event}/pin', [PatientTimelineController::class, 'pin'])->middleware('permission:patient_timeline.pin')->name('pin')->whereNumber('event');
        Route::patch('/{event}/unpin', [PatientTimelineController::class, 'unpin'])->middleware('permission:patient_timeline.pin')->name('unpin')->whereNumber('event');
        Route::patch('/{event}/mark-reviewed', [PatientTimelineController::class, 'markReviewed'])->middleware('permission:patient_timeline.review')->name('mark-reviewed')->whereNumber('event');
        Route::patch('/{event}/require-attention', [PatientTimelineController::class, 'requireAttention'])->middleware('permission:patient_timeline.require_attention')->name('require-attention')->whereNumber('event');
        Route::patch('/{event}/clear-attention', [PatientTimelineController::class, 'clearAttention'])->middleware('permission:patient_timeline.require_attention')->name('clear-attention')->whereNumber('event');
        Route::patch('/{event}/make-patient-visible', [PatientTimelineController::class, 'makePatientVisible'])->middleware('permission:patient_timeline.manage_patient_visibility')->name('make-patient-visible')->whereNumber('event');
        Route::patch('/{event}/hide-from-patient', [PatientTimelineController::class, 'hideFromPatient'])->middleware('permission:patient_timeline.manage_patient_visibility')->name('hide-from-patient')->whereNumber('event');
        Route::patch('/{event}/portal-visibility', [PatientTimelineController::class, 'portalVisibility'])->middleware('permission:patient_portal.manage_visibility')->name('portal-visibility')->whereNumber('event');
        Route::delete('/{event}', [PatientTimelineController::class, 'destroy'])->middleware('permission:patient_timeline.delete')->name('destroy')->whereNumber('event');
    });
});

Route::get('diagnostic-codes/search', DiagnosticCodeSearchController::class)->middleware('permission:diagnostic_codes.search')->name('diagnostic-codes.search');
Route::get('exam-catalog/search', ExamCatalogSearchController::class)->middleware('permission:exam_catalog.view')->name('exam-catalog.search');

Route::prefix('appointments')->name('appointments.')->group(function (): void {
    Route::get('/', [MedicalAppointmentController::class, 'index'])->middleware('permission:medical_appointments.view')->name('index');
    Route::get('calendar', MedicalAppointmentCalendarController::class)->middleware('permission:medical_appointments.view')->name('calendar');
    Route::get('availability', MedicalAppointmentAvailabilityController::class)->middleware('permission:medical_appointments.view')->name('availability');
    Route::get('create', [MedicalAppointmentController::class, 'create'])->middleware('permission:medical_appointments.create')->name('create');
    Route::post('/', [MedicalAppointmentController::class, 'store'])->middleware('permission:medical_appointments.create')->name('store');
    Route::get('{appointment}', [MedicalAppointmentController::class, 'show'])->middleware('permission:medical_appointments.view')->name('show')->whereNumber('appointment');
    Route::get('{appointment}/edit', [MedicalAppointmentController::class, 'edit'])->middleware('permission:medical_appointments.update')->name('edit')->whereNumber('appointment');
    Route::put('{appointment}', [MedicalAppointmentController::class, 'update'])->middleware('permission:medical_appointments.update')->name('update')->whereNumber('appointment');
    Route::patch('{appointment}/confirm', [MedicalAppointmentController::class, 'confirm'])->middleware('permission:medical_appointments.confirm')->name('confirm')->whereNumber('appointment');
    Route::patch('{appointment}/check-in', [MedicalAppointmentController::class, 'checkIn'])->middleware('permission:medical_appointments.check_in')->name('check-in')->whereNumber('appointment');
    Route::patch('{appointment}/start', [MedicalAppointmentController::class, 'start'])->middleware('permission:medical_appointments.start')->name('start')->whereNumber('appointment');
    Route::patch('{appointment}/finish', [MedicalAppointmentController::class, 'finish'])->middleware('permission:medical_appointments.finish')->name('finish')->whereNumber('appointment');
    Route::patch('{appointment}/cancel', [MedicalAppointmentController::class, 'cancel'])->middleware('permission:medical_appointments.cancel')->name('cancel')->whereNumber('appointment');
    Route::patch('{appointment}/no-show', [MedicalAppointmentController::class, 'noShow'])->middleware('permission:medical_appointments.no_show')->name('no-show')->whereNumber('appointment');
    Route::post('{appointment}/reschedule', [MedicalAppointmentController::class, 'reschedule'])->middleware('permission:medical_appointments.reschedule')->name('reschedule')->whereNumber('appointment');
});

Route::prefix('appointment-schedules')->name('appointment-schedules.')->group(function (): void {
    Route::get('/', [MedicalAppointmentScheduleController::class, 'index'])->middleware('permission:medical_appointment_schedules.view')->name('index');
    Route::post('/', [MedicalAppointmentScheduleController::class, 'store'])->middleware('permission:medical_appointment_schedules.manage')->name('store');
    Route::put('{schedule}', [MedicalAppointmentScheduleController::class, 'update'])->middleware('permission:medical_appointment_schedules.manage')->name('update')->whereNumber('schedule');
});

Route::prefix('appointment-blocks')->name('appointment-blocks.')->group(function (): void {
    Route::get('/', [MedicalAppointmentBlockController::class, 'index'])->middleware('permission:medical_appointment_blocks.view')->name('index');
    Route::post('/', [MedicalAppointmentBlockController::class, 'store'])->middleware('permission:medical_appointment_blocks.manage')->name('store');
    Route::put('{block}', [MedicalAppointmentBlockController::class, 'update'])->middleware('permission:medical_appointment_blocks.manage')->name('update')->whereNumber('block');
});

Route::prefix('nursing/checklists')->name('nursing.checklists.')->group(function (): void {
    Route::get('templates', [NursingChecklistTemplateController::class, 'index'])->middleware('permission:nursing_checklist_templates.view')->name('templates.index');
    Route::get('templates/create', [NursingChecklistTemplateController::class, 'create'])->middleware('permission:nursing_checklist_templates.create')->name('templates.create');
    Route::post('templates', [NursingChecklistTemplateController::class, 'store'])->middleware('permission:nursing_checklist_templates.create')->name('templates.store');
    Route::get('templates/{template}', [NursingChecklistTemplateController::class, 'show'])->middleware('permission:nursing_checklist_templates.view')->name('templates.show')->whereNumber('template');
    Route::get('templates/{template}/edit', [NursingChecklistTemplateController::class, 'edit'])->middleware('permission:nursing_checklist_templates.update')->name('templates.edit')->whereNumber('template');
    Route::put('templates/{template}', [NursingChecklistTemplateController::class, 'update'])->middleware('permission:nursing_checklist_templates.update')->name('templates.update')->whereNumber('template');
    Route::post('templates/{template}/items', [NursingChecklistTemplateController::class, 'storeItem'])->middleware('permission:nursing_checklist_templates.manage_items')->name('templates.items.store')->whereNumber('template');
    Route::put('templates/{template}/items/{item}', [NursingChecklistTemplateController::class, 'updateItem'])->middleware('permission:nursing_checklist_templates.manage_items')->name('templates.items.update')->whereNumber('template')->whereNumber('item');

    Route::get('runs', [NursingChecklistRunController::class, 'index'])->middleware('permission:nursing_checklists.view')->name('runs.index');
    Route::post('runs', [NursingChecklistRunController::class, 'store'])->middleware('permission:nursing_checklists.run')->name('runs.store');
    Route::get('runs/{run}', [NursingChecklistRunController::class, 'show'])->middleware('permission:nursing_checklists.view')->name('runs.show')->whereNumber('run');
    Route::put('runs/{run}/items/{item}', [NursingChecklistRunController::class, 'updateItem'])->middleware('permission:nursing_checklists.run')->name('runs.items.update')->whereNumber('run')->whereNumber('item');
    Route::patch('runs/{run}/complete', [NursingChecklistRunController::class, 'complete'])->middleware('permission:nursing_checklists.complete')->name('runs.complete')->whereNumber('run');
    Route::patch('runs/{run}/cancel', [NursingChecklistRunController::class, 'cancel'])->middleware('permission:nursing_checklists.cancel')->name('runs.cancel')->whereNumber('run');
    Route::patch('runs/{run}/sign', [NursingChecklistRunController::class, 'sign'])->middleware('permission:nursing_checklists.sign')->name('runs.sign')->whereNumber('run');
});

Route::prefix('document-categories')->name('document-categories.')->middleware('permission:patient_documents.manage_categories')->group(function () {
    Route::get('/', [PatientDocumentCategoryController::class, 'index'])->name('index');
    Route::post('/', [PatientDocumentCategoryController::class, 'store'])->name('store');
    Route::put('/{category}', [PatientDocumentCategoryController::class, 'update'])->name('update')->whereNumber('category');
});

Route::prefix('clinical')->name('clinical.')->middleware('permission:clinical_records.view')->group(function () {
    Route::get('medical-records', [MedicalRecordController::class, 'index'])->name('medical-records.index');
    Route::get('clinical-notes', [ClinicalNoteController::class, 'index'])->name('clinical-notes.index');
    Route::get('prescriptions', [PrescriptionController::class, 'index'])->name('prescriptions.index');
    Route::get('exams', [ExamController::class, 'index'])->name('exams.index');
    Route::get('patient-documents', [LegacyPatientDocumentController::class, 'index'])->name('patient-documents.index');
});
