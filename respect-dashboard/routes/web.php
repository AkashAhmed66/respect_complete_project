<?php

use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\dashboard\Analytics;
use App\Http\Controllers\department\DepartmentManagement;
use App\Http\Controllers\section\SectionManagement;
use App\Http\Controllers\laravel_example\UserManagement;
use App\Http\Controllers\NotificationCountController;
use App\Http\Controllers\pages\AccountSettingsAccount;
use App\Http\Controllers\pages\AccountSettingsSecurity;
use App\Http\Controllers\ticket\TicketManagement;
use App\Http\Controllers\training\TrainingManagement;
use App\Http\Middleware\PreventPostForBrands;
use App\Http\Middleware\SuperAdminOnly;
use GuzzleHttp\Middleware;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\happiness\HappinessManagement;
use App\Http\Controllers\happy_question\HappyQuestionManagement;
use App\Http\Controllers\SurveyReportController;
use App\Http\Controllers\question\QuestionManagement;
use App\Http\Controllers\survey\SurveyManagement;
use App\Http\Controllers\factory\FactoryManagement;
use App\Http\Controllers\tips\TipsManagement;

Route::get('/tutorial', function(){
  return view('tutorial');
})->name('turotial');

Route::middleware('auth')->group(function () {
  Route::get('/', [Analytics::class, 'index'])->name('dashboard-analytics');
  Route::get('/dashboard/analytics', [Analytics::class, 'index'])->name('dashboard-analytics');
  Route::get('/get-graph-data', [Analytics::class, 'graphData'])->name('graph-data');
  Route::get('/get-graph-data-php', [Analytics::class, 'graphDataPhp'])->name('graph-data-php');

  // account setting
  Route::get('/pages/account-settings-account', [AccountSettingsAccount::class, 'index'])->name('pages-account-settings-account');
  Route::get('/pages/account-settings-security', [AccountSettingsSecurity::class, 'index'])->name('pages-account-settings-security');
  Route::post('/change-profile-password', [UserManagement::class, 'changeProfilePassword'])->name(
    'change-profile-password'
  );
  Route::get('/laravel/user-management', [UserManagement::class, 'UserManagement'])->middleware(SuperAdminOnly::class)->name(
    'laravel-example-user-management'
  );
  Route::get('/get-single-user/{id}', [UserManagement::class, 'getSingleUser'])->name(
    'get-single-user'
  );
  Route::post('/edit-profile', [UserManagement::class, 'editProfile'])->name('edit-profile');
  Route::post('/edit-profile-picture', [UserManagement::class, 'editProfilePicture'])->name('edit-profile-picture');

  Route::middleware(PreventPostForBrands::class)->group(function(){
    //departments
    Route::get('/departments-management', [DepartmentManagement::class, 'DepartmentManagement'])->name(
      'department-management'
    );
    Route::get('/show-departments/{factoryId}', [DepartmentManagement::class, 'ShowDepartments'])->name(
      'show-departments'
    );
    Route::get('/suspand-factory/{factoryId}',[\App\Http\Controllers\factory\FactoryManagement::class, 'suspand'])->middleware(SuperAdminOnly::class)->name(
      'suspand-factory'
    );
    Route::get('/unsuspand-factory/{factoryId}',[\App\Http\Controllers\factory\FactoryManagement::class, 'unsuspand'])->middleware(SuperAdminOnly::class)->name(
      'unsuspand-factory'
    );
    Route::resource('/department-list', DepartmentManagement::class);
  
    //sections
    Route::get('/show-sections/{departmentId}', [SectionManagement::class, 'ShowDepartments'])->name(
      'show-sections'
    );
    Route::resource('/section-list', SectionManagement::class);
  
    // admins
    Route::get('/show-admins/{id}', [UserManagement::class, 'ShowAdmins'])->name(
      'laravel-example-show-admins'
    );
    Route::get('/show-all-admins/{id}', [UserManagement::class, 'show'])->name(
      'laravel-example-all-show-admins'
    );
    Route::post('/store-admin/{factoryId}', [UserManagement::class, 'storeAdmin'])->name(
      'laravel-example-all-store-admins'
    );
    Route::get('/super-admin', [UserManagement::class, 'SuperAdmin'])->name(
      'super.admin'
    );
  
    // employee
    Route::get('/show-employee', [UserManagement::class, 'ShowUsers'])->name(
      'laravel-example-show-employee'
    );
    Route::get('/show-all-employee/{id}', [UserManagement::class, 'ShowAllUsers'])->name(
      'laravel-example-all-show-employee'
    );
    Route::post('/store-employee/{factoryId}', [UserManagement::class, 'storeEmployee'])->name(
      'laravel-example-all-store-employees'
    );
    Route::post('/export-employees', [UserManagement::class, 'import'])->name(
      'export-employees'
    );
    Route::post('/delete-employees', [UserManagement::class, 'deleteUsingExcel'])->name(
      'delete-employees'
    );
    Route::post('/change-employee-password', [UserManagement::class, 'chnagePassword'])->name(
      'change-employee-password'
    );
  
    // listing every user across factories is for super admins only
    Route::get('/user-list', [UserManagement::class, 'index'])->middleware(SuperAdminOnly::class)->name('user-list.index');
    Route::resource('/user-list', UserManagement::class)->except('index');
  
    // notice
    Route::get('/notice-management', [\App\Http\Controllers\notice\NoticeManagement::class, 'NoticeManagement'])->name(
      'notice-management'
    );
    Route::resource('/notice-list', \App\Http\Controllers\notice\NoticeManagement::class);
  
    // training
    Route::get('/training-management', [\App\Http\Controllers\training\TrainingManagement::class, 'TrainingManagement'])->name(
      'training-management'
    );
    Route::resource('/training-list', \App\Http\Controllers\training\TrainingManagement::class);
  
    // tips
    Route::get('/tips-management', [\App\Http\Controllers\tips\TipsManagement::class, 'TipsManagement'])->name(
      'tips-management'
    );
    Route::resource('/tips-list', \App\Http\Controllers\tips\TipsManagement::class);
  
    // happiness
    Route::get(
      '/happiness-management',
      [\App\Http\Controllers\happiness\HappinessManagement::class, 'HappinessManagement']
    )->name('happiness-management');
    Route::resource('/happiness-list', \App\Http\Controllers\happiness\HappinessManagement::class);
    
    // ticket
    Route::get('/ticket-management', [\App\Http\Controllers\ticket\TicketManagement::class, 'TicketManagement'])->name(
      'ticket-management'
    );
    Route::resource('/ticket-list', \App\Http\Controllers\ticket\TicketManagement::class);
  
    // survey
    Route::get('/survey-management', [SurveyManagement::class, 'SurveyManagement'])->name('survey-management');
    Route::resource('/survey-list', SurveyManagement::class);
  
    Route::middleware(SuperAdminOnly::class)->group(function () {
      // factory
      Route::get('/factory-management', [\App\Http\Controllers\factory\FactoryManagement::class, 'FactoryManagement'])->name(
        'factory-management'
      );
      Route::resource('/factory-list', \App\Http\Controllers\factory\FactoryManagement::class);
      Route::post('/confirm-delete', [\App\Http\Controllers\factory\FactoryManagement::class, 'MailToSendCode'])->name(
        'confirm-delete'
      );

      // brands
      Route::get('/brand-management', [\App\Http\Controllers\brand\BrandManagement::class, 'BrandManagement'])->name(
        'brand-management'
      );
      Route::resource('/brand-list', \App\Http\Controllers\brand\BrandManagement::class);
    });
    Route::get('/brand-factory/{id}', [\App\Http\Controllers\brand\BrandManagement::class, 'SetFactoryId'])->name('brand.setFactoryId');
    Route::get('/factory-brand-management', [\App\Http\Controllers\brand\BrandManagement::class, 'GoToFactoryList'])->name(
      'factory-brand-management'
    );
  
    // question
    Route::get('/question-management', [\App\Http\Controllers\question\QuestionManagement::class, 'QuestionManagement']
    )->name('question-management');
  
    // happy question
    Route::resource('/happy-question-list', \App\Http\Controllers\happy_question\HappyQuestionManagement::class);
    Route::get('/happy-question-management/{id}', [\App\Http\Controllers\happy_question\HappyQuestionManagement::class, 'other']
    )->name('happy-question-management');
  
    //chat
    Route::get('/app/chat/{ticket_id}', [\App\Http\Controllers\apps\Chat::class, 'index'])->name('app-chat');
    Route::post('/app/chat/store-chat', [\App\Http\Controllers\apps\Chat::class, 'store'])->name('store-chat');
    Route::post('/app/chat/close-ticket', [\App\Http\Controllers\apps\Chat::class, 'close'])->name('close-ticket');
    Route::post('/app/chat/update-chat', [\App\Http\Controllers\apps\Chat::class, 'update'])->name('update-chat');
    Route::post('/app/chat/delete-chat', [\App\Http\Controllers\apps\Chat::class, 'destroy'])->name('delete-chat');
  
    Route::resource('/question-list', \App\Http\Controllers\question\QuestionManagement::class);
    Route::get('/question-management-other/{id}', [\App\Http\Controllers\question\QuestionManagement::class, 'other'])->name('question-other');
  
    //download
    Route::get('/download-user-excel', [UserManagement::class, 'downloadExcel'])->name('download.file');
  
    //exports
    Route::get('/export-users', [UserManagement::class, 'export']);
    Route::get('/export-grievances', [TicketManagement::class, 'export']);
    Route::get('/download-summary/{id}/{type}/{heading}/{fileName}', [TrainingManagement::class, 'export']);

    //notice counts
    Route::post('/notification-count', [NotificationCountController::class, 'store'])->name('notification-count');
    Route::post('/notification-count-decrease', [NotificationCountController::class, 'delete'])->name('notification-count-decrease');

    //qr coode 
    Route::get('/qr-code', [NotificationCountController::class, 'generateQRCode'])->name('qr-code');

    Route::get('/survey-report/{id}', [SurveyReportController::class, 'index'])->name('survey-report');
    Route::get('/survey-report-data/{id}', [SurveyReportController::class, 'getReportData']);
    Route::get('/survey-report/export/{id}', [SurveyReportController::class, 'export'])->name('survey.export');

    Route::get('/question-management/{id}', [QuestionManagement::class, 'other'])->name('question-management');
    Route::resource('/question-list', QuestionManagement::class);
  });
});


require __DIR__ . '/auth.php';
