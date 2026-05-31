<?php

use App\Modules\Compliance\Http\Controllers\AuditLogController;
use App\Modules\Compliance\Http\Controllers\ComplianceDashboardController;
use App\Modules\Compliance\Http\Controllers\DigitalSignatureController;
use App\Modules\Compliance\Http\Controllers\SignedDocumentController;
use Illuminate\Support\Facades\Route;

// Compliance routes will support LGPD, auditability, regulatory controls, consent, and traceability workflows.
Route::get('/', ComplianceDashboardController::class)
    ->middleware('permission:compliance.dashboard.view')
    ->name('index');

Route::get('audit-logs/export', [AuditLogController::class, 'export'])
    ->middleware('permission:audit.export')
    ->name('audit-logs.export');

Route::get('audit-logs', [AuditLogController::class, 'index'])
    ->middleware('permission:audit.view')
    ->name('audit-logs.index');

Route::get('audit-logs/{auditLog}', [AuditLogController::class, 'show'])
    ->middleware('permission:audit.view')
    ->name('audit-logs.show');

Route::prefix('digital-signatures')->name('digital-signatures.')->group(function (): void {
    Route::get('/', [DigitalSignatureController::class, 'index'])->middleware('permission:digital_signatures.view')->name('index');
    Route::get('/create', [DigitalSignatureController::class, 'create'])->middleware('permission:digital_signatures.prepare')->name('create');
    Route::post('/', [DigitalSignatureController::class, 'store'])->middleware('permission:digital_signatures.prepare')->name('store');
    Route::get('/{digitalSignature}', [DigitalSignatureController::class, 'show'])->middleware('permission:digital_signatures.view')->name('show')->whereNumber('digitalSignature');
    Route::patch('/{digitalSignature}/sign', [DigitalSignatureController::class, 'sign'])->middleware('permission:digital_signatures.sign')->name('sign')->whereNumber('digitalSignature');
    Route::patch('/{digitalSignature}/reject', [DigitalSignatureController::class, 'reject'])->middleware('permission:digital_signatures.reject')->name('reject')->whereNumber('digitalSignature');
    Route::patch('/{digitalSignature}/cancel', [DigitalSignatureController::class, 'cancel'])->middleware('permission:digital_signatures.cancel')->name('cancel')->whereNumber('digitalSignature');
});

Route::prefix('signed-documents')->name('signed-documents.')->group(function (): void {
    Route::get('/{signedDocument}/download', [SignedDocumentController::class, 'download'])->middleware('permission:signed_documents.download')->name('download')->whereNumber('signedDocument');
    Route::get('/{signedDocument}/manifest', [SignedDocumentController::class, 'manifest'])->middleware('permission:signed_documents.download')->name('manifest')->whereNumber('signedDocument');
    Route::patch('/{signedDocument}/validate', [SignedDocumentController::class, 'validateDocument'])->middleware('permission:signed_documents.validate')->name('validate')->whereNumber('signedDocument');
});
