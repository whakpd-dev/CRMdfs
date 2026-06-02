<?php

use App\Http\Controllers\RoleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\SubdivisionController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\TelegramBindingController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\NotificationSettingsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\EditorImageUploadController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\Api\FileUploadController;
use App\Http\Controllers\WorkScheduleController;
use App\Http\Controllers\TelegramMiniAppController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TaskLabelController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/


Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [LoginController::class, 'login'])->name('loginPost');
Route::post('logout', [LoginController::class, 'logout'])->name('logout');

// Telegram webhook route - no auth required
Route::post('telegram/webhook', [TelegramWebhookController::class, 'handleWebhook'])->name('telegram.webhook');
// Telegram binding token validation - no auth required
Route::post('telegram/validate-token', [TelegramBindingController::class, 'validateToken'])->name('telegram.validate-token');


// Telegram Mini App routes
Route::prefix('tma')->group(function () {
    Route::post('auth', [TelegramMiniAppController::class, 'auth'])->name('tma.auth');
    Route::get('/', [TelegramMiniAppController::class, 'entry'])->name('tma.entry');
    Route::middleware(['telegram.miniapp'])->group(function () {
        Route::get('dashboard', [TelegramMiniAppController::class, 'dashboard'])->name('tma.dashboard');
        Route::get('tasks', [TelegramMiniAppController::class, 'tasks'])->name('tma.tasks');
    });
});

Route::middleware(['auth'])
    ->group(function () {
        Route::view('/', 'dashboard')->name('index');

        // Events calendar widget
        Route::get('/events/dashboard-widget', [EventController::class, 'dashboardWidget'])->name('events.dashboard-widget');

        // Analytics
        Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('analytics/data', [AnalyticsController::class, 'data'])->name('analytics.data');

        // Telegram binding
        Route::get('telegram/status', [TelegramBindingController::class, 'status'])->name('telegram.status');
        Route::post('telegram/generate-link', [TelegramBindingController::class, 'generateLink'])->name('telegram.generate-link');

        // Users
        // Users routes - accessible to all authenticated users
        Route::get('users/list', [UserController::class, 'list'])->name('users.list');
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->withTrashed()->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->withTrashed()->name('users.update');
        // per-user notification save
        Route::post('users/{user}/notifications', [\App\Http\Controllers\UserNotificationController::class, 'save'])->name('users.notifications.save');
        
        // Admin-only user routes
        Route::middleware(['role:Super-Admin|Администратор'])->group(function () {
            Route::get('users/create', [UserController::class, 'create'])->name('users.create');
            Route::post('users', [UserController::class, 'store'])->name('users.store');
            Route::delete('users/{user}', [UserController::class, 'destroy'])->withTrashed()->name('users.destroy');
            Route::get('users/{user}/departments', [UserController::class, 'getDepartments'])->name('users.departments');
        });
        // Positions
        Route::middleware(['role:Super-Admin|Администратор'])->group(function () {
            Route::get('positions', [PositionController::class, 'index'])->name('positions.index');
            Route::get('positions/list', [PositionController::class, 'list'])->name('positions.list');
            Route::get('positions/json', [PositionController::class, 'jsonList'])->name('positions.json');
            Route::post('positions', [PositionController::class, 'store'])->name('positions.store');
            Route::put('positions/{position}', [PositionController::class, 'update'])->name('positions.update');
            Route::delete('positions/{position}', [PositionController::class, 'destroy'])->name('positions.destroy');
        });

        // Task Labels
        Route::middleware(['role:Super-Admin|Администратор'])->group(function () {
            Route::get('task-labels', [TaskLabelController::class, 'index'])->name('task-labels.index');
            Route::get('task-labels/list', [TaskLabelController::class, 'list'])->name('task-labels.list');
            Route::post('task-labels', [TaskLabelController::class, 'store'])->name('task-labels.store');
            Route::put('task-labels/{taskLabel}', [TaskLabelController::class, 'update'])->name('task-labels.update');
            Route::delete('task-labels/{taskLabel}', [TaskLabelController::class, 'destroy'])->name('task-labels.destroy');
        });
        Route::get('task-labels/json', [TaskLabelController::class, 'jsonList'])->name('task-labels.json');

        // Roles
        Route::get('roles/list', [RoleController::class, 'list'])->name('roles.list');
        Route::resource('roles', RoleController::class);

        // departments
        Route::get('departments/custom-uploader-settings', [DepartmentController::class, 'getCustomUploaderSettings'])->name('departments.custom-uploader-settings');
        Route::get('departments/dropdown/data', [DepartmentController::class, 'getForDropdown'])->name('departments.dropdown.data');
        Route::post('departments/{department}/move', [DepartmentController::class, 'move'])->name('departments.move');
        Route::resource('departments', DepartmentController::class);

        // subdivisions
        Route::get('subdivisions/export-pdf', [SubdivisionController::class, 'exportPdf'])->name('subdivisions.export-pdf');
        Route::resource('subdivisions', SubdivisionController::class);
        Route::post('subdivisions/{subdivision}/move', [SubdivisionController::class, 'move'])->name('subdivisions.move');
        Route::post('subdivisions/{subdivision}/assign-head', [SubdivisionController::class, 'assignHead'])->name('subdivisions.assign-head');
        Route::post('subdivisions/{subdivision}/fire-user', [SubdivisionController::class, 'fireUser'])->name('subdivisions.fire-user');
        Route::get('subdivisions/tree/data', [SubdivisionController::class, 'getTreeData'])->name('subdivisions.tree.data');
        Route::get('subdivisions/dropdown/data', [SubdivisionController::class, 'getForDropdown'])->name('subdivisions.dropdown.data');

        // tasks
        Route::get('tasks/list', [TaskController::class, 'list'])->name('tasks.list');
        Route::get('tasks/users-by-departments', [TaskController::class, 'getUsersByDepartments'])->name('tasks.users-by-departments');
        Route::post('tasks/complete/{task}', [TaskController::class, 'complete'])->name('tasks.complete');
        Route::get('tasks/get-tasks', [TaskController::class, 'getTasks'])->name('tasks.get-tasks');
        Route::post('tasks/update-status', [TaskController::class, 'updateStatus'])->name('tasks.update-status');
        Route::get('tasks/cycling', [TaskController::class, 'cycling'])->name('tasks.cycling');
        Route::get('tasks/cycling/{task}/detail', [TaskController::class, 'showCyclingDetail'])->name('tasks.cycling.detail');
        Route::get('tasks/cycling/{task}/summary', [TaskController::class, 'cyclingTaskSummary'])->name('tasks.cycling.summary');
        Route::get('tasks/get-cycling-tasks', [TaskController::class, 'getCyclingTasks'])->name('tasks.get-cycling-tasks');
        Route::delete('tasks/schedule/{scheduleId}', [TaskController::class, 'deleteSchedule'])->name('tasks.schedule.delete');
        Route::get('tasks/{task}/files', [TaskController::class, 'getTaskFiles'])->name('tasks.files');
        Route::get('tasks/{task}/custom-files', [TaskController::class, 'getCustomDepartmentFiles'])->name('tasks.custom-files');
        Route::get('tasks/{task}/department-users', [TaskController::class, 'getDepartmentUsers'])->name('tasks.department-users');
        Route::post('tasks/{task}/delegate', [TaskController::class, 'delegate'])->name('tasks.delegate');
        Route::resource('tasks', TaskController::class);

        // TinyMCE Editor uploads
        Route::post('editor/images/upload', [EditorImageUploadController::class, 'store'])->name('editor.images.upload');

        // File uploads (Dropzone)
        Route::post('files/upload', [FileUploadController::class, 'upload'])->name('files.upload');
        Route::get('files/{id}', [FileUploadController::class, 'show'])->name('files.show');
        Route::delete('files/{id}', [FileUploadController::class, 'destroy'])->name('files.destroy');

        // subtasks
        Route::patch('subtasks/{subtask}', [\App\Http\Controllers\SubtaskController::class, 'update'])->name('subtasks.update');

        // comments
        Route::post('comments', [\App\Http\Controllers\CommentController::class, 'store'])->name('comments.store');
        Route::get('comments/task/{taskId}', [\App\Http\Controllers\CommentController::class, 'getTaskComments'])->name('comments.task');
        Route::get('comments/subtask/{subtaskId}', [\App\Http\Controllers\CommentController::class, 'getSubtaskComments'])->name('comments.subtask');
        Route::put('comments/{comment}', [\App\Http\Controllers\CommentController::class, 'update'])->name('comments.update');
        Route::delete('comments/{comment}', [\App\Http\Controllers\CommentController::class, 'destroy'])->name('comments.destroy');
        Route::delete('comments/{commentId}/media/{mediaId}', [\App\Http\Controllers\CommentController::class, 'deleteMedia'])->name('comments.media.destroy');

        // delete media
        Route::delete('media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

        // Notification settings
        Route::middleware(['role:Super-Admin|Администратор'])->group(function () {
            Route::get('notifications/settings', [NotificationSettingsController::class, 'index'])->name('notifications.settings');
            Route::post('notifications/reminder', [NotificationSettingsController::class, 'saveReminder'])->name('notifications.reminder.save');
            Route::post('notifications/toggle', [NotificationSettingsController::class, 'toggleRoleSetting'])->name('notifications.role.toggle');
            Route::get('notifications/role/{roleId}', [NotificationSettingsController::class, 'getRoleSettings'])->name('notifications.role.settings');

            // Access settings
            Route::get('access/settings', [\App\Http\Controllers\AccessSettingsController::class, 'index'])->name('access.settings');
            Route::post('access/toggle', [\App\Http\Controllers\AccessSettingsController::class, 'toggleRoleSetting'])->name('access.role.toggle');
            Route::get('access/role/{roleId}', [\App\Http\Controllers\AccessSettingsController::class, 'getRoleSettings'])->name('access.role.settings');
        });
        Route::get('notifications/roles-list', [NotificationSettingsController::class, 'getRolesList'])->name('notifications.roles.list');

        // Internal notifications
        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('notifications/list', [NotificationController::class, 'list'])->name('notifications.list');
        Route::get('notifications/dropdown', [NotificationController::class, 'dropdown'])->name('notifications.dropdown');
        Route::get('notifications/dashboard', [NotificationController::class, 'dashboard'])->name('notifications.dashboard');
        Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read_all');
        Route::get('access/roles-list', [\App\Http\Controllers\AccessSettingsController::class, 'getRolesList'])->name('access.roles.list');

        // Profile settings
        Route::get('profile/settings', [ProfileController::class, 'edit'])->name('profile.settings');
        Route::post('profile/settings', [ProfileController::class, 'update'])->name('profile.update');

        // Work schedule
        Route::get('/schedule', [WorkScheduleController::class, 'index'])->name('schedule.index');
        Route::get('/schedule/export', [WorkScheduleController::class, 'export'])->name('schedule.export');
        Route::get('/schedule/calendar-data', [WorkScheduleController::class, 'calendarData'])->name('schedule.calendar-data');
        Route::get('/schedule/day-details', [WorkScheduleController::class, 'dayDetails'])->name('schedule.day-details');

        // 1C Mappings
        Route::post('/schedule/mark', [WorkScheduleController::class, 'storeMark'])->name('schedule.mark.store');
        Route::delete('/schedule/mark', [WorkScheduleController::class, 'deleteMark'])->name('schedule.mark.delete');

        Route::get('/schedule/mappings', [WorkScheduleController::class, 'mappings'])->name('schedule.mappings');
        Route::post('/schedule/mappings', [WorkScheduleController::class, 'storeMapping'])->name('schedule.mappings.store');
        Route::delete('/schedule/mappings/{mapping}', [WorkScheduleController::class, 'destroyMapping'])->name('schedule.mappings.destroy');
    });
