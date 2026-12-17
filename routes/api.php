<?php

use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ChatbotController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\GradeController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ScheduleController;
use App\Http\Controllers\Api\V1\StudentController;
use App\Http\Middleware\EnsureCanRsvp;
use App\Http\Middleware\EnsureIsAdmin;
use App\Http\Middleware\EnsureIsFaculty;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', function () {
        return response()->json([
            'success' => true,
            'message' => 'CampusConnect API is running.',
            'version' => '1.0.0',
            'timestamp' => now()->toDateTimeString(),
        ]);
    });

    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware('ability:auth:logout');
        Route::post('/auth/logout-all', [AuthController::class, 'logoutAll'])->middleware('ability:auth:logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->middleware('ability:auth:profile');
        Route::put('/auth/profile', [AuthController::class, 'updateProfile'])->middleware('ability:auth:profile');

        Route::post('/admin/users', [AdminController::class, 'createUser'])
            ->middleware([EnsureIsAdmin::class, 'ability:admin:users:create']);
        Route::patch('/admin/students/{student}', [AdminController::class, 'updateStudent'])
            ->middleware([EnsureIsAdmin::class, 'ability:admin:students:update']);
        Route::middleware(EnsureIsAdmin::class)->prefix('admin/students')->group(function (): void {
            Route::get('/', [StudentController::class, 'index'])->middleware('ability:admin:students:read');
            Route::post('/', [StudentController::class, 'store'])->middleware('ability:admin:users:create');
            Route::get('/{student}', [StudentController::class, 'show'])->middleware('ability:admin:students:read');
            Route::put('/{student}', [StudentController::class, 'update'])->middleware('ability:admin:students:update');
            Route::delete('/{student}', [StudentController::class, 'destroy'])->middleware('ability:admin:students:delete');
        });

        Route::get('/announcements', [AnnouncementController::class, 'index'])->middleware('ability:announcements:read');
        Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])->middleware('ability:announcements:read');
        Route::middleware([EnsureIsAdmin::class, 'ability:announcements:write'])->group(function (): void {
            Route::post('/announcements', [AnnouncementController::class, 'store']);
            Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update']);
            Route::patch('/announcements/{announcement}', [AnnouncementController::class, 'update']);
            Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy']);
        });

        Route::get('/events', [EventController::class, 'index'])->middleware('ability:events:read');
        Route::get('/events/{event}', [EventController::class, 'show'])->middleware('ability:events:read');
        Route::middleware([EnsureIsFaculty::class, 'ability:events:write'])->group(function (): void {
            Route::post('/events', [EventController::class, 'store']);
            Route::put('/events/{event}', [EventController::class, 'update']);
            Route::patch('/events/{event}', [EventController::class, 'update']);
            Route::delete('/events/{event}', [EventController::class, 'destroy']);
        });
        Route::post('/events/{event}/rsvp', [EventController::class, 'rsvp'])
            ->middleware([EnsureCanRsvp::class, 'ability:events:rsvp']);

        Route::get('/schedules', [ScheduleController::class, 'index'])
            ->middleware('ability:schedule:read');
        Route::get('/notifications', [NotificationController::class, 'index'])->middleware('ability:notifications:read');
        Route::get('/notifications/unread', [NotificationController::class, 'unread'])->middleware('ability:notifications:read');
        Route::get('/notifications/{notification}', [NotificationController::class, 'show'])->middleware('ability:notifications:read');
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
            ->middleware('ability:notifications:write');
        Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])
            ->middleware('ability:notifications:write');
        Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])
            ->middleware('ability:notifications:write');
        Route::get('/grades', [GradeController::class, 'index'])->middleware('ability:grades:read');
        Route::get('/grades/{grade}', [GradeController::class, 'show'])->middleware('ability:grades:read');
        Route::post('/chatbot', [ChatbotController::class, 'chat'])->middleware('ability:chatbot:use');
        Route::get('/chatbot/history', [ChatbotController::class, 'history'])->middleware('ability:chatbot:use');
        Route::get('/chatbot/messages', [ChatbotController::class, 'index'])->middleware('ability:chatbot:use');
        Route::post('/chatbot/messages', [ChatbotController::class, 'store'])->middleware('ability:chatbot:use');
    });
});