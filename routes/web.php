<?php

use App\Http\Controllers as C;
use App\Http\Controllers\Admin as A;
use Illuminate\Support\Facades\Route;

Route::get('/', C\HomeController::class)->name('home');
Route::get('/media/{path}', [C\HomeController::class, 'media'])->where('path', '(logos|avatars|branding)/[A-Za-z0-9]+\.(png|jpg|jpeg|gif|webp)')->name('media');
Route::get('/locale/{locale}', [C\AccountController::class, 'locale'])->name('locale');
Route::match(['get', 'post'], '/cron/{token}', C\CronController::class)->middleware('throttle:12,1')->name('cron');

// Umfragen
Route::get('/s/{token}', [C\SurveyController::class, 'show'])->middleware('throttle:60,1')->name('survey.show');
Route::post('/s/{token}', [C\SurveyController::class, 'store'])->middleware('throttle:write')->name('survey.submit');
Route::get('/u/{token}', [C\SurveyController::class, 'invited'])->middleware('throttle:60,1')->name('survey.invited');
Route::post('/u/{token}', [C\SurveyController::class, 'storeInvited'])->middleware('throttle:write')->name('survey.invited.submit');
Route::get('/u/{token}/abmelden', [C\SurveyController::class, 'optout'])->middleware('throttle:60,1')->name('survey.optout');
Route::post('/u/{token}/abmelden', [C\SurveyController::class, 'storeOptout'])->middleware('throttle:write')->name('survey.optout.store');

// Anmeldung
Route::middleware('guest')->group(function () {
    Route::get('/login', [C\AuthController::class, 'show'])->name('login');
    Route::post('/login', [C\AuthController::class, 'send'])->middleware('throttle:login')->name('login.send');
    Route::post('/login/password', [C\AuthController::class, 'password'])->middleware('throttle:login')->name('login.password');
    Route::get('/login/code', [C\AuthController::class, 'codeForm'])->name('login.code');
    Route::post('/login/code', [C\AuthController::class, 'code'])->middleware('throttle:login')->name('login.code.check');
    Route::get('/auth/oidc', [C\AuthController::class, 'oidcRedirect'])->name('oidc.redirect');
    Route::get('/auth/oidc/callback', [C\AuthController::class, 'oidcCallback'])->name('oidc.callback');
});
Route::get('/login/link/{token}', [C\AuthController::class, 'link'])->name('login.link');
Route::post('/login/link/{token}', [C\AuthController::class, 'consume'])->middleware('throttle:20,1')->name('login.consume');
Route::post('/logout', [C\AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/account', [C\AccountController::class, 'show'])->name('account');
    Route::post('/account', [C\AccountController::class, 'update'])->name('account.update');
    Route::post('/account/password', [C\AccountController::class, 'password'])->name('account.password');
    Route::get('/account/export', [C\AccountController::class, 'export'])->name('account.export');
    Route::delete('/account', [C\AccountController::class, 'destroy'])->name('account.destroy');
});

// Verwaltung
Route::prefix('admin')->middleware('auth')->name('admin.')->group(function () {
    Route::get('/', [A\OverviewController::class, 'dashboard'])->name('dashboard');
    Route::post('/surveys', [A\OverviewController::class, 'quickStore'])->name('quick-survey');
    Route::get('/organizations', [A\OverviewController::class, 'organizations'])->name('organizations');
    Route::post('/organizations', [A\OverviewController::class, 'storeOrganization'])->name('organizations.store');
    Route::get('/organizations/{organization}', [A\OverviewController::class, 'organization'])->name('organization');
    Route::put('/organizations/{organization}', [A\OverviewController::class, 'updateOrganization'])->name('organization.update');
    Route::delete('/organizations/{organization}', [A\OverviewController::class, 'destroyOrganization'])->name('organization.destroy');
    Route::post('/organizations/{organization}/members', [A\OverviewController::class, 'addMember'])->name('organization.members');
    Route::delete('/organizations/{organization}/members/{member}', [A\OverviewController::class, 'removeMember'])->name('organization.members.destroy');
    Route::post('/organizations/{organization}/projects', [A\OverviewController::class, 'storeProject'])->name('organization.projects');

    Route::prefix('p/{project}')->middleware('project')->group(function () {
        Route::get('/', [A\ProjectController::class, 'show'])->name('project');
        Route::get('/audit', [A\ProjectController::class, 'audit'])->name('audit');

        Route::get('/settings', [A\SettingsController::class, 'general'])->name('settings');
        Route::put('/settings', [A\SettingsController::class, 'updateGeneral'])->name('settings.update');
        Route::delete('/settings', [A\SettingsController::class, 'destroy'])->name('settings.destroy');
        Route::get('/members', [A\SettingsController::class, 'members'])->name('members');
        Route::post('/members', [A\SettingsController::class, 'addMember'])->name('members.store');
        Route::delete('/members/{member}', [A\SettingsController::class, 'removeMember'])->name('members.destroy');
        Route::put('/permissions', [A\SettingsController::class, 'permissions'])->name('permissions.update');

        Route::get('/integrations', [A\IntegrationController::class, 'index'])->name('integrations');
        Route::post('/webhooks', [A\IntegrationController::class, 'storeWebhook'])->name('webhooks.store');
        Route::put('/webhooks/{webhook}', [A\IntegrationController::class, 'updateWebhook'])->name('webhooks.update');
        Route::post('/webhooks/{webhook}/test', [A\IntegrationController::class, 'testWebhook'])->name('webhooks.test');
        Route::delete('/webhooks/{webhook}', [A\IntegrationController::class, 'destroyWebhook'])->name('webhooks.destroy');
        Route::post('/tokens', [A\IntegrationController::class, 'storeToken'])->name('tokens.store');
        Route::delete('/tokens/{token}', [A\IntegrationController::class, 'destroyToken'])->name('tokens.destroy');

        Route::get('/surveys', [A\OverviewController::class, 'projectSurveys'])->name('surveys');
        Route::post('/surveys', [A\SurveyController::class, 'store'])->name('surveys.store');
        Route::prefix('surveys/{survey}')->whereNumber(['survey', 'question', 'invitation', 'response'])->name('surveys.')->group(function () {
            Route::get('/preview', [A\SurveyController::class, 'preview'])->name('preview');
            Route::post('/status', [A\SurveyController::class, 'status'])->name('status');
            Route::post('/test-mail', [A\SurveyController::class, 'testMail'])->middleware('throttle:write')->name('test-mail');
            Route::post('/invitations/{invitation}/resend', [A\SurveyController::class, 'resend'])->name('invitations.resend');
            Route::post('/questions/{question}/duplicate', [A\SurveyController::class, 'duplicateQuestion'])->name('questions.duplicate');
            Route::get('/', [A\SurveyController::class, 'edit'])->name('edit');
            Route::put('/', [A\SurveyController::class, 'update'])->name('update');
            Route::delete('/', [A\SurveyController::class, 'destroy'])->name('destroy');
            Route::post('/questions', [A\SurveyController::class, 'storeQuestion'])->name('questions.store');
            Route::put('/questions/{question}', [A\SurveyController::class, 'updateQuestion'])->name('questions.update');
            Route::post('/questions/{question}/move', [A\SurveyController::class, 'moveQuestion'])->name('questions.move');
            Route::delete('/questions/{question}', [A\SurveyController::class, 'destroyQuestion'])->name('questions.destroy');
            Route::get('/invitations', [A\SurveyController::class, 'invitations'])->name('invitations');
            Route::post('/invitations', [A\SurveyController::class, 'invite'])->name('invite');
            Route::delete('/invitations/{invitation}', [A\SurveyController::class, 'destroyInvitation'])->name('invitations.destroy');
            Route::get('/results', [A\SurveyController::class, 'results'])->name('results');
            Route::get('/export/{format}', [A\SurveyController::class, 'export'])->whereIn('format', ['csv', 'xlsx'])->name('export');
            Route::delete('/responses/{response}', [A\SurveyController::class, 'destroyResponse'])->name('responses.destroy');
        });
    });

    Route::prefix('system')->middleware('can:superadmin')->name('system.')->group(function () {
        Route::get('/', [A\SystemController::class, 'status'])->name('status');
        Route::get('/users', [A\SystemController::class, 'users'])->name('users');
        Route::post('/users/{user}/{action}', [A\SystemController::class, 'userAction'])->whereIn('action', ['block', 'superadmin', 'anonymize', 'export'])->name('users.action');
        Route::get('/settings', [A\SystemController::class, 'settings'])->name('settings');
        Route::put('/settings/{section}', [A\SystemController::class, 'saveSettings'])->whereIn('section', ['general', 'mail', 'oidc', 'privacy'])->name('settings.save');
        Route::post('/mail-test', [A\SystemController::class, 'testMail'])->middleware('throttle:5,1')->name('mail.test');
        Route::get('/audit', [A\SystemController::class, 'audit'])->name('audit');
        Route::get('/updates', [A\SystemController::class, 'updates'])->name('updates');
        Route::post('/updates/{action}', [A\SystemController::class, 'update'])->whereIn('action', ['settings', 'check', 'install', 'migrate'])->name('updates.run');
    });
});
