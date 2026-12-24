<?php

/*
|--------------------------------------------------------------------------
| Dashboard routes
|--------------------------------------------------------------------------
|
| Every page needs a signed-in user whose role grants `dashboard.access`;
| each route then names the permission it needs (config/permissions.php).
| Records are always limited to the factory the user is working in
| (App\Support\Tenancy\FactoryContext). URLs and route names are used by the
| page scripts in resources/js, so keep them stable.
|
*/

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Administration\RoleController;
use App\Http\Controllers\Content\AttendanceExportController;
use App\Http\Controllers\Content\NoticeController;
use App\Http\Controllers\Content\QuizController;
use App\Http\Controllers\Content\QuizQuestionController;
use App\Http\Controllers\Content\SatisfactionSurveyController;
use App\Http\Controllers\Content\SurveyQuestionController;
use App\Http\Controllers\Content\SurveyReportController;
use App\Http\Controllers\Content\TipController;
use App\Http\Controllers\Content\TrainingController;
use App\Http\Controllers\Dashboard\AnalyticsController;
use App\Http\Controllers\Grievance\GrievanceChatController;
use App\Http\Controllers\Grievance\GrievanceController;
use App\Http\Controllers\Grievance\GrievanceSendController;
use App\Http\Controllers\Organisation\DepartmentController;
use App\Http\Controllers\Organisation\FactoryController;
use App\Http\Controllers\Organisation\FactorySwitchController;
use App\Http\Controllers\Organisation\SectionController;
use App\Http\Controllers\People\BrandController;
use App\Http\Controllers\People\EmployeeController;
use App\Http\Controllers\People\FactoryAdminController;
use App\Http\Controllers\People\UserController;
use App\Http\Controllers\Tools\BackgroundTaskController;
use App\Http\Controllers\Tools\QrCodeController;
use App\Http\Controllers\Tools\RichTextImageController;
use App\Http\Controllers\Tools\SystemHealthController;
use App\Http\Controllers\Tools\TutorialController;
use App\Http\Controllers\Tools\TutorialVideoController;
use Illuminate\Support\Facades\Route;

// The root address: the dashboard when signed in, the sign-in page otherwise. Redirecting (instead of serving the
// page here) gives the dashboard a single address, so the sidebar's "Dashboard" item is marked active.
Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard-analytics' : 'login'));

// Public: signed-in users see it inside the dashboard, visitors get a standalone branded page.
Route::get('/tutorial', TutorialController::class)->name('tutorial');

Route::middleware(['auth', 'dashboard'])->group(function () {

    // Home: analytics, or the factory chooser while picking a factory.
    Route::middleware('can:analytics.view')->group(function () {
        Route::get('/dashboard/analytics', [AnalyticsController::class, 'index'])->name('dashboard-analytics');
        Route::get('/get-graph-data', [AnalyticsController::class, 'graphData'])->name('graph-data');
    });

    // Switching factory (super admins, group admins, brands).
    Route::get('/choose-factory', [FactorySwitchController::class, 'chooser'])->name('choose-factory');
    Route::get('/brand-factory/{factory}', [FactorySwitchController::class, 'enter'])->name('brand.setFactoryId');
    Route::get('/super-admin', [FactorySwitchController::class, 'platform'])->name('super.admin');

    // The signed-in user's own account.
    Route::get('/pages/account-settings-account', [AccountController::class, 'profile'])->name('pages-account-settings-account');
    Route::get('/pages/account-settings-security', [AccountController::class, 'security'])->name('pages-account-settings-security');
    Route::post('/edit-profile', [AccountController::class, 'updateProfile'])->name('edit-profile');
    Route::post('/edit-profile-picture', [AccountController::class, 'updatePicture'])->name('edit-profile-picture');
    Route::post('/change-profile-password', [AccountController::class, 'updatePassword'])->name('change-profile-password');

    // Factories.
    Route::get('/factory-management', [FactoryController::class, 'page'])->middleware('can:factories.view')->name('factory-management');
    Route::get('/factory-list', [FactoryController::class, 'index'])->middleware('can:factories.view')->name('factory-list.index');
    Route::middleware('can:factories.manage')->group(function () {
        Route::post('/factory-list', [FactoryController::class, 'store'])->name('factory-list.store');
        Route::get('/factory-list/{id}/edit', [FactoryController::class, 'edit'])->name('factory-list.edit');
        Route::delete('/factory-list/{id}', [FactoryController::class, 'destroy'])->name('factory-list.destroy');
        Route::post('/factory-list/bulk-delete', [FactoryController::class, 'destroyMany'])->name('factory-list.bulk-destroy');
        Route::post('/suspand-factory/{id}', [FactoryController::class, 'suspend'])->name('suspand-factory');
        Route::post('/unsuspand-factory/{id}', [FactoryController::class, 'unsuspend'])->name('unsuspand-factory');
    });
    Route::post('/confirm-delete', [FactoryController::class, 'sendDeletionCode'])
        ->middleware('permission:factories.manage,brands.manage')->name('confirm-delete');

    // Departments and sections.
    Route::middleware('can:departments.view')->group(function () {
        Route::get('/departments-management', [DepartmentController::class, 'page'])->name('department-management');
        Route::get('/show-departments/{factory}', [DepartmentController::class, 'pageForFactory'])->name('show-departments');
        Route::get('/department-list', [DepartmentController::class, 'index'])->name('department-list.index');
        Route::get('/department-list/{factory}', [DepartmentController::class, 'show'])->name('department-list.show');
        Route::get('/department-list/{id}/edit', [DepartmentController::class, 'edit'])->name('department-list.edit');

        Route::get('/show-sections/{department}', [SectionController::class, 'page'])->name('show-sections');
        Route::get('/section-list', [SectionController::class, 'index'])->name('section-list.index');
        Route::get('/section-list/{department}', [SectionController::class, 'show'])->name('section-list.show');
        Route::get('/section-list/{id}/edit', [SectionController::class, 'edit'])->name('section-list.edit');
    });
    Route::middleware('can:departments.manage')->group(function () {
        Route::post('/department-list', [DepartmentController::class, 'store'])->name('department-list.store');
        Route::delete('/department-list/{id}', [DepartmentController::class, 'destroy'])->name('department-list.destroy');
        Route::post('/department-list/bulk-delete', [DepartmentController::class, 'destroyMany'])->name('department-list.bulk-destroy');
        Route::post('/section-list', [SectionController::class, 'store'])->name('section-list.store');
        Route::delete('/section-list/{id}', [SectionController::class, 'destroy'])->name('section-list.destroy');
        Route::post('/section-list/bulk-delete', [SectionController::class, 'destroyMany'])->name('section-list.bulk-destroy');
    });

    // Factory admins.
    Route::middleware('can:admins.view')->group(function () {
        Route::get('/show-admins/{factory}', [FactoryAdminController::class, 'page'])->name('laravel-example-show-admins');
        Route::get('/show-all-admins/{factory}', [FactoryAdminController::class, 'index'])->name('laravel-example-all-show-admins');
    });
    Route::post('/store-admin/{factory}', [FactoryAdminController::class, 'store'])->middleware('can:admins.manage')->name('laravel-example-all-store-admins');

    // Employees.
    Route::middleware('can:employees.view')->group(function () {
        Route::get('/show-employee', [EmployeeController::class, 'page'])->name('laravel-example-show-employee');
        Route::get('/show-all-employee/{factory}', [EmployeeController::class, 'index'])->name('laravel-example-all-show-employee');
    });
    Route::middleware('can:employees.manage')->group(function () {
        Route::post('/store-employee/{factory}', [EmployeeController::class, 'store'])->name('laravel-example-all-store-employees');
        Route::post('/export-employees', [EmployeeController::class, 'import'])->name('export-employees'); // name kept: it imports
        Route::post('/delete-employees', [EmployeeController::class, 'deleteFromFile'])->name('delete-employees');
        Route::post('/change-employee-password', [EmployeeController::class, 'changePassword'])->name('change-employee-password');
    });
    Route::middleware('can:employees.export')->group(function () {
        Route::get('/export-users', [EmployeeController::class, 'export'])->name('export-users');
        Route::get('/download-user-excel', [EmployeeController::class, 'downloadTemplate'])->name('download.file');
    });

    // People of any accessible factory (edit/delete from the admin and employee lists).
    Route::get('/user-list/{id}/edit', [UserController::class, 'edit'])->middleware('permission:admins.view,employees.view')->name('user-list.edit');
    Route::delete('/user-list/{id}', [UserController::class, 'destroy'])->middleware('permission:admins.manage,employees.manage')->name('user-list.destroy');
    Route::post('/user-list/bulk-delete', [UserController::class, 'destroyMany'])->middleware('permission:admins.manage,employees.manage')->name('user-list.bulk-destroy');
    Route::middleware('can:users.view-all')->group(function () {
        Route::get('/laravel/user-management', [UserController::class, 'page'])->name('laravel-example-user-management');
        Route::get('/user-list', [UserController::class, 'index'])->name('user-list.index');
        Route::get('/user-export', [UserController::class, 'export'])->name('user-export');
        Route::post('/user-list', [UserController::class, 'store'])->middleware('can:employees.manage')->name('user-list.store');
    });

    // Brands.
    Route::middleware('can:brands.view')->group(function () {
        Route::get('/brand-management', [BrandController::class, 'page'])->name('brand-management');
        Route::get('/brand-list', [BrandController::class, 'index'])->name('brand-list.index');
    });
    Route::middleware('can:brands.manage')->group(function () {
        Route::post('/brand-list', [BrandController::class, 'store'])->name('brand-list.store');
        Route::get('/brand-list/{id}/edit', [BrandController::class, 'edit'])->name('brand-list.edit');
        Route::delete('/brand-list/{id}', [BrandController::class, 'destroy'])->name('brand-list.destroy');
        Route::post('/brand-list/bulk-delete', [BrandController::class, 'destroyMany'])->name('brand-list.bulk-destroy');
    });

    // Published content: notices, tips, trainings, quizzes, satisfaction surveys.
    $content = [
        'notice' => [NoticeController::class, 'notices'],
        'tips' => [TipController::class, 'tips'],
        'training' => [TrainingController::class, 'trainings'],
        'survey' => [QuizController::class, 'quizzes'],
        'happiness' => [SatisfactionSurveyController::class, 'surveys'],
    ];
    foreach ($content as $module => [$controller, $permission]) {
        Route::middleware("can:{$permission}.view")->group(function () use ($module, $controller) {
            Route::get("/{$module}-management", [$controller, 'page'])->name("{$module}-management");
            Route::get("/{$module}-list", [$controller, 'index'])->name("{$module}-list.index");
            Route::get("/{$module}-list/{id}/edit", [$controller, 'edit'])->name("{$module}-list.edit");
            Route::get("/{$module}-export", [$controller, 'export'])->name("{$module}-export");
        });
        Route::middleware("can:{$permission}.manage")->group(function () use ($module, $controller) {
            Route::post("/{$module}-list", [$controller, 'store'])->name("{$module}-list.store");
            Route::delete("/{$module}-list/{id}", [$controller, 'destroy'])->name("{$module}-list.destroy");
            Route::post("/{$module}-list/bulk-delete", [$controller, 'destroyMany'])->name("{$module}-list.bulk-destroy");
            if (in_array($module, ['survey', 'happiness'], true)) {
                Route::post("/{$module}-list/{id}/publish", [$controller, 'publish'])->name("{$module}-list.publish");
            }
        });
    }
    Route::get('/download-summary/{id}/{type}/{heading}/{fileName}', AttendanceExportController::class)->name('download-summary');

    // Quiz questions.
    Route::middleware('can:quizzes.view')->group(function () {
        Route::get('/question-management/{survey}', [QuizQuestionController::class, 'page'])->name('question-management');
        Route::get('/question-management-other/{survey}', [QuizQuestionController::class, 'page'])->name('question-other');
        Route::get('/question-list/{survey}', [QuizQuestionController::class, 'show'])->name('question-list.show');
        Route::get('/question-list/{id}/edit', [QuizQuestionController::class, 'edit'])->name('question-list.edit');
    });
    Route::middleware('can:quizzes.manage')->group(function () {
        Route::post('/question-list', [QuizQuestionController::class, 'store'])->name('question-list.store');
        Route::post('/question-list/batch', [QuizQuestionController::class, 'storeMany'])->name('question-list.store-many');
        Route::delete('/question-list/{id}', [QuizQuestionController::class, 'destroy'])->name('question-list.destroy');
        Route::post('/question-list/bulk-delete', [QuizQuestionController::class, 'destroyMany'])->name('question-list.bulk-destroy');
    });

    // Satisfaction survey questions and report.
    Route::middleware('can:surveys.view')->group(function () {
        Route::get('/happy-question-management/{survey}', [SurveyQuestionController::class, 'page'])->name('happy-question-management');
        Route::get('/happy-question-list/{survey}', [SurveyQuestionController::class, 'show'])->name('happy-question-list.show');
        Route::get('/happy-question-list/{id}/edit', [SurveyQuestionController::class, 'edit'])->name('happy-question-list.edit');
        Route::get('/survey-report/{id}', [SurveyReportController::class, 'index'])->name('survey-report');
        Route::get('/survey-report-data/{id}', [SurveyReportController::class, 'data'])->name('survey-report-data');
        Route::get('/survey-report/export/{id}', [SurveyReportController::class, 'export'])->name('survey.export');
        Route::get('/survey-report/{id}/print', [SurveyReportController::class, 'print'])->name('survey-report.print');
    });
    Route::middleware('can:surveys.manage')->group(function () {
        Route::post('/happy-question-list', [SurveyQuestionController::class, 'store'])->name('happy-question-list.store');
        Route::post('/happy-question-list/batch', [SurveyQuestionController::class, 'storeMany'])->name('happy-question-list.store-many');
        Route::delete('/happy-question-list/{id}', [SurveyQuestionController::class, 'destroy'])->name('happy-question-list.destroy');
        Route::post('/happy-question-list/bulk-delete', [SurveyQuestionController::class, 'destroyMany'])->name('happy-question-list.bulk-destroy');
    });

    // Grievances and their conversations.
    Route::middleware(['grievances', 'can:grievances.view'])->group(function () {
        Route::get('/ticket-management', [GrievanceController::class, 'page'])->name('ticket-management');
        Route::get('/ticket-list', [GrievanceController::class, 'index'])->name('ticket-list.index');
        Route::get('/ticket-list/{id}/edit', [GrievanceController::class, 'edit'])->name('ticket-list.edit');
        Route::get('/export-grievances', [GrievanceController::class, 'export'])->name('export-grievances');
        Route::get('/app/chat/{ticket}', [GrievanceChatController::class, 'index'])->name('app-chat');
        Route::get('/app/chat/{ticket}/messages', [GrievanceChatController::class, 'messages'])->name('app-chat.messages');
    });
    Route::middleware(['grievances', 'can:grievances.respond'])->group(function () {
        Route::post('/ticket-list', [GrievanceController::class, 'store'])->name('ticket-list.store');
        // A super admin opens a grievance with chosen workers.
        Route::middleware('can:factories.access-all')->group(function () {
            Route::get('/grievance-recipients', [GrievanceSendController::class, 'recipients'])->name('grievance-recipients');
            Route::post('/ticket-list/send', [GrievanceSendController::class, 'send'])->name('ticket-list.send');
        });
        Route::post('/app/chat/store-chat', [GrievanceChatController::class, 'store'])->name('store-chat');
        Route::post('/app/chat/update-chat', [GrievanceChatController::class, 'update'])->name('update-chat');
        Route::post('/app/chat/delete-chat', [GrievanceChatController::class, 'destroy'])->name('delete-chat');
        Route::post('/app/chat/close-ticket', [GrievanceChatController::class, 'close'])->name('close-ticket');
    });
    Route::delete('/ticket-list/{id}', [GrievanceController::class, 'destroy'])->middleware(['grievances', 'can:grievances.delete'])->name('ticket-list.destroy');
    Route::post('/ticket-list/bulk-delete', [GrievanceController::class, 'destroyMany'])->middleware(['grievances', 'can:grievances.delete'])->name('ticket-list.bulk-destroy');

    // Tools.
    Route::middleware('can:tutorials.manage')->prefix('tutorial/videos')->name('tutorial.videos.')->group(function () {
        Route::post('/', [TutorialVideoController::class, 'store'])->name('store');
        Route::patch('/', [TutorialVideoController::class, 'rename'])->name('rename');
        Route::delete('/', [TutorialVideoController::class, 'destroy'])->name('destroy');
    });
    // Pictures placed inside formatted text (notices, tips, trainings, grievance details).
    Route::post('/rich-text/images', [RichTextImageController::class, 'store'])
        ->middleware('permission:notices.manage,tips.manage,trainings.manage,grievances.respond')->name('rich-text.images');
    Route::get('/qr-code', QrCodeController::class)->middleware('can:qr-code.view')->name('qr-code');

    // The progress panel: this person's Excel downloads and uploads that run in the background.
    Route::prefix('background-tasks')->name('background-tasks.')->group(function () {
        Route::get('/', [BackgroundTaskController::class, 'index'])->name('index');
        Route::get('/{task}', [BackgroundTaskController::class, 'show'])->name('show');
        Route::get('/{task}/download', [BackgroundTaskController::class, 'download'])->name('download');
        Route::post('/{task}/dismiss', [BackgroundTaskController::class, 'dismiss'])->name('dismiss');
    });

    // Roles & permissions.
    Route::resource('roles', RoleController::class)->except('show')->middleware('can:roles.manage');

    // System health: server usage, service checks, errors and failed background jobs. Viewing needs system.monitor;
    // resolving errors and retrying or deleting failed jobs also needs system.manage (both set per role).
    Route::middleware('can:system.monitor')->prefix('system-health')->group(function () {
        Route::get('/', [SystemHealthController::class, 'page'])->name('system-health');
        Route::name('system-health.')->group(function () {
            Route::get('/live', [SystemHealthController::class, 'live'])->name('live');
            Route::get('/history', [SystemHealthController::class, 'history'])->name('history');
            Route::get('/errors', [SystemHealthController::class, 'errors'])->name('errors');
            Route::get('/errors/{id}', [SystemHealthController::class, 'error'])->whereNumber('id')->name('errors.show');
            Route::get('/failed-jobs', [SystemHealthController::class, 'failedJobs'])->name('failed-jobs');

            // Acting on errors and failed jobs is a separate permission from looking at them.
            Route::middleware('can:system.manage')->group(function () {
                Route::post('/errors/resolve-all', [SystemHealthController::class, 'resolveAll'])->name('errors.resolve-all');
                Route::post('/errors/{id}/resolve', [SystemHealthController::class, 'resolve'])->whereNumber('id')->name('errors.resolve');
                Route::post('/errors/{id}/reopen', [SystemHealthController::class, 'reopen'])->whereNumber('id')->name('errors.reopen');
                Route::post('/failed-jobs/flush', [SystemHealthController::class, 'flushJobs'])->name('failed-jobs.flush');
                Route::post('/failed-jobs/{uuid}/retry', [SystemHealthController::class, 'retryJob'])->name('failed-jobs.retry');
                Route::delete('/failed-jobs/{uuid}', [SystemHealthController::class, 'forgetJob'])->name('failed-jobs.forget');
            });
        });
    });
});

require __DIR__.'/auth.php';
