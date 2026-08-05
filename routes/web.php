<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\HouseController;
use App\Http\Controllers\PointController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\DormitoryController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\BedController;
use App\Http\Controllers\DormStatusController;
use App\Http\Controllers\AIAssistantController;

// Default welcome page
Route::get('/', function () {
    return view('auth.login');
});

// Routes that require authentication
Route::middleware(['auth'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('verified')->name('dashboard');

    Route::resource('users', UserController::class);
    Route::resource('classrooms', ClassroomController::class);
    Route::resource('houses', HouseController::class);
    Route::resource('points', PointController::class);
    Route::resource('reports', ReportController::class);

    // Profile routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // List of all students
    Route::get('/students', [UserController::class, 'studentList'])->name('students.index');

    // Individual student behaviour report
    Route::get('/students/{id}/report', [UserController::class, 'studentReport'])
        ->name('students.report');

    // Individual student report export (Excel & PDF)
    Route::get('/students/{id}/report/excel', [UserController::class, 'exportStudentExcel'])
        ->name('reports.export.student.excel');

    Route::get('/students/{id}/report/pdf', [UserController::class, 'exportStudentPDF'])
        ->name('reports.export.student.pdf');

    // Optional: If you need general exports for all students, you can keep these
    Route::get('/reports/export/excel', [ReportExportController::class, 'exportExcel'])->name('reports.export.excel');
    Route::get('/reports/export/pdf', [ReportExportController::class, 'exportPDF'])->name('reports.export.pdf');

    // AI behaviour assistant
    Route::prefix('ai-assistant')->name('ai-assistant.')->middleware('can:useAiAssistant')->group(function () {
        Route::get('/', [AIAssistantController::class, 'index'])->name('index');
        Route::post('/send', [AIAssistantController::class, 'sendMessage'])->name('send');
        Route::get('/conversation/{id}', [AIAssistantController::class, 'getConversation'])->name('conversation');
        Route::delete('/conversation/{id}', [AIAssistantController::class, 'deleteConversation'])->name('conversation.delete');
    });

});

require __DIR__.'/auth.php';
