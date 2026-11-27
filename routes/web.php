<?php

use App\Http\Controllers\CvsaeApplicationController;
use App\Http\Controllers\StudentAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('student.login'));
Route::get('/login', [StudentAuthController::class, 'showLogin'])->name('student.login');
Route::post('/login', [StudentAuthController::class, 'login'])->middleware('throttle:5,1')->name('student.login.submit');
Route::get('/downloads/cvsae-applicant-guide.pdf', fn () => response()->download(
    public_path('downloads/cvsae-applicant-guide.pdf'),
    'cvsae-applicant-guide.pdf',
    ['Content-Type' => 'application/pdf'],
))->name('student.guide.download');

Route::middleware('auth:student')->group(function (): void {
    Route::get('/portal', [StudentAuthController::class, 'portal'])->name('student.portal');
    Route::post('/logout', [StudentAuthController::class, 'logout'])->name('student.logout');
    Route::post('/password', [StudentAuthController::class, 'changePassword'])->middleware('throttle:5,1')->name('student.password.update');
    Route::get('/application', [CvsaeApplicationController::class, 'edit'])->name('student.application.edit');
    Route::post('/application', [CvsaeApplicationController::class, 'submit'])->middleware('throttle:10,1')->name('student.application.submit');
    Route::post('/waitlist/{entry}/accept', [CvsaeApplicationController::class, 'acceptOffer'])->name('student.waitlist.accept');
    Route::post('/waitlist/{entry}/decline', [CvsaeApplicationController::class, 'declineOffer'])->name('student.waitlist.decline');
    Route::get('/applications/{application}/print', [CvsaeApplicationController::class, 'printForm'])->name('student.application.print');
    Route::get('/applications/{application}/passport', [CvsaeApplicationController::class, 'passportPhoto'])->name('student.application.passport');
    Route::get('/applications/{application}/correction', [CvsaeApplicationController::class, 'correctionForm'])->name('student.application.correction');
    Route::post('/applications/{application}/correction', [CvsaeApplicationController::class, 'requestCorrection'])->middleware('throttle:5,1')->name('student.application.correction.submit');
});
