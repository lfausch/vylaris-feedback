<?php

use App\Http\Controllers as C;
use App\Http\Controllers\Admin as A;
use Illuminate\Support\Facades\Route;

Route::get('/', [C\PortalController::class, 'home'])->name('home');
Route::get('/search', [C\PortalController::class, 'search'])->middleware('throttle:60,1')->name('search');
Route::get('/media/{path}', [C\PortalController::class, 'media'])->where('path', '(logos|avatars|branding)/[A-Za-z0-9]+\.(png|jpg|jpeg|gif|webp)')->name('media');
Route::get('/locale/{locale}', [C\AccountController::class, 'locale'])->name('locale');
Route::match(['get', 'post'], '/cron/{token}', C\CronController::class)->middleware('throttle:12,1')->name('cron');
Route::post('/hooks/github/{project}', C\GitHubHookController::class)->middleware('throttle:120,1')->name('hooks.github');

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
    Route::post('/account/notifications', [C\AccountController::class, 'preferences'])->name('account.preferences');
    Route::get('/account/export', [C\AccountController::class, 'export'])->name('account.export');
    Route::delete('/account', [C\AccountController::class, 'destroy'])->name('account.destroy');
    Route::get('/notifications', [C\AccountController::class, 'notifications'])->name('notifications');
    Route::post('/notifications/read', [C\AccountController::class, 'readAll'])->name('notifications.read');
    Route::get('/notifications/{id}', [C\AccountController::class, 'open'])->name('notifications.open');
});

// Öffentliches Portal
Route::prefix('p/{project}')->middleware('project:view')->name('portal.')->group(function () {
    Route::get('/', [C\PortalController::class, 'board'])->name('board');
    Route::get('/new', [C\PortalController::class, 'create'])->name('feedback.create');
    Route::post('/new', [C\PortalController::class, 'store'])->middleware('throttle:write')->name('feedback.store');
    Route::get('/similar', [C\PortalController::class, 'similar'])->middleware('throttle:60,1')->name('similar');
    Route::get('/f/{number}', [C\PortalController::class, 'show'])->whereNumber('number')->name('feedback.show');
    Route::post('/f/{number}/vote', [C\PortalController::class, 'vote'])->middleware('throttle:vote')->name('feedback.vote');
    Route::middleware('auth')->group(function () {
        Route::post('/f/{number}/subscribe', [C\PortalController::class, 'subscribe'])->name('feedback.subscribe');
        Route::post('/f/{number}/comments', [C\PortalController::class, 'comment'])->middleware('throttle:write')->name('comment.store');
        Route::put('/comments/{comment}', [C\PortalController::class, 'updateComment'])->middleware('throttle:write')->name('comment.update');
        Route::delete('/comments/{comment}', [C\PortalController::class, 'destroyComment'])->name('comment.destroy');
        Route::post('/f/{number}/report', [C\PortalController::class, 'report'])->middleware('throttle:write')->name('feedback.report');
        Route::post('/follow', [C\PortalController::class, 'follow'])->name('follow');
    });
    Route::get('/roadmap', [C\PortalController::class, 'roadmap'])->name('roadmap');
    Route::get('/changelog', [C\PortalController::class, 'changelog'])->name('changelog');
    Route::get('/changelog.rss', [C\PortalController::class, 'rss'])->name('rss');
    Route::get('/changelog/{entry}', [C\PortalController::class, 'changelogShow'])->whereNumber('entry')->name('changelog.show');
    Route::get('/attachments/{attachment}', [C\PortalController::class, 'attachment'])->whereNumber('attachment')->name('attachment');
});

// Einbettungen
Route::prefix('embed/{project}')->name('embed.')->group(function () {
    Route::get('/feedback', [C\EmbedController::class, 'feedback'])->name('feedback');
    Route::get('/roadmap', [C\EmbedController::class, 'roadmap'])->name('roadmap');
    Route::get('/changelog', [C\EmbedController::class, 'changelog'])->name('changelog');
    Route::prefix('api')->group(function () {
        Route::get('/items', [C\EmbedController::class, 'items'])->middleware('throttle:api')->name('api.items');
        Route::get('/items/{number}', [C\EmbedController::class, 'show'])->whereNumber('number')->middleware('throttle:api')->name('api.item');
        Route::post('/login', [C\EmbedController::class, 'login'])->middleware('throttle:login')->name('api.login');
        Route::post('/verify', [C\EmbedController::class, 'verify'])->middleware('throttle:login')->name('api.verify');
        Route::post('/items', [C\EmbedController::class, 'store'])->middleware('throttle:write')->name('api.store');
        Route::post('/items/{number}/vote', [C\EmbedController::class, 'vote'])->whereNumber('number')->middleware('throttle:vote')->name('api.vote');
    });
});

// Verwaltung
Route::prefix('admin')->middleware('auth')->name('admin.')->group(function () {
    Route::get('/', [A\OverviewController::class, 'dashboard'])->name('dashboard');
    Route::get('/organizations', [A\OverviewController::class, 'organizations'])->name('organizations');
    Route::post('/organizations', [A\OverviewController::class, 'storeOrganization'])->name('organizations.store');
    Route::get('/organizations/{organization}', [A\OverviewController::class, 'organization'])->name('organization');
    Route::put('/organizations/{organization}', [A\OverviewController::class, 'updateOrganization'])->name('organization.update');
    Route::delete('/organizations/{organization}', [A\OverviewController::class, 'destroyOrganization'])->name('organization.destroy');
    Route::post('/organizations/{organization}/members', [A\OverviewController::class, 'addMember'])->name('organization.members');
    Route::delete('/organizations/{organization}/members/{member}', [A\OverviewController::class, 'removeMember'])->name('organization.members.destroy');
    Route::post('/organizations/{organization}/projects', [A\OverviewController::class, 'storeProject'])->name('organization.projects');

    Route::prefix('p/{project}')->middleware('project:manage')->group(function () {
        Route::get('/', [A\ProjectController::class, 'dashboard'])->name('project');
        Route::get('/stats', [A\ProjectController::class, 'stats'])->name('stats');
        Route::get('/audit', [A\ProjectController::class, 'audit'])->name('audit');

        Route::get('/feedback', [A\FeedbackController::class, 'index'])->name('feedback');
        Route::get('/feedback/{number}', [A\FeedbackController::class, 'show'])->name('feedback.show');
        Route::put('/feedback/{number}', [A\FeedbackController::class, 'update'])->name('feedback.update');
        Route::post('/feedback/bulk', [A\FeedbackController::class, 'bulk'])->name('feedback.bulk');
        Route::post('/feedback/{number}/{action}', [A\FeedbackController::class, 'action'])->whereIn('action', ['approve', 'archive', 'merge', 'github', 'vote-remove', 'restore'])->name('feedback.action');
        Route::delete('/feedback/{number}', [A\FeedbackController::class, 'destroy'])->name('feedback.destroy');
        Route::get('/moderation', [A\FeedbackController::class, 'moderation'])->name('moderation');
        Route::post('/reports/{report}', [A\FeedbackController::class, 'resolveReport'])->name('report.resolve');
        Route::post('/comments/{comment}/visibility', [A\FeedbackController::class, 'toggleComment'])->name('comment.visibility');

        Route::get('/roadmap', [A\RoadmapController::class, 'index'])->name('roadmap');
        Route::get('/roadmap/create', [A\RoadmapController::class, 'create'])->name('roadmap.create');
        Route::post('/roadmap', [A\RoadmapController::class, 'store'])->name('roadmap.store');
        Route::get('/roadmap/{item}', [A\RoadmapController::class, 'edit'])->whereNumber('item')->name('roadmap.edit');
        Route::put('/roadmap/{item}', [A\RoadmapController::class, 'update'])->whereNumber('item')->name('roadmap.update');
        Route::post('/roadmap/{item}/move', [A\RoadmapController::class, 'move'])->whereNumber('item')->name('roadmap.move');
        Route::delete('/roadmap/{item}', [A\RoadmapController::class, 'destroy'])->whereNumber('item')->name('roadmap.destroy');

        Route::get('/changelog', [A\ChangelogController::class, 'index'])->name('changelog');
        Route::get('/changelog/create', [A\ChangelogController::class, 'create'])->name('changelog.create');
        Route::post('/changelog', [A\ChangelogController::class, 'store'])->name('changelog.store');
        Route::post('/changelog/import', [A\ChangelogController::class, 'import'])->name('changelog.import');
        Route::get('/changelog/{entry}', [A\ChangelogController::class, 'edit'])->whereNumber('entry')->name('changelog.edit');
        Route::put('/changelog/{entry}', [A\ChangelogController::class, 'update'])->whereNumber('entry')->name('changelog.update');
        Route::delete('/changelog/{entry}', [A\ChangelogController::class, 'destroy'])->whereNumber('entry')->name('changelog.destroy');

        Route::get('/settings', [A\SettingsController::class, 'general'])->name('settings');
        Route::put('/settings', [A\SettingsController::class, 'updateGeneral'])->name('settings.update');
        Route::delete('/settings', [A\SettingsController::class, 'destroy'])->name('settings.destroy');
        Route::get('/taxonomy', [A\SettingsController::class, 'taxonomy'])->name('taxonomy');
        Route::post('/taxonomy/{kind}', [A\SettingsController::class, 'storeTerm'])->whereIn('kind', ['statuses', 'categories', 'boards', 'columns', 'tags'])->name('term.store');
        Route::put('/taxonomy/{kind}/{id}', [A\SettingsController::class, 'updateTerm'])->whereIn('kind', ['statuses', 'categories', 'boards', 'columns', 'tags'])->name('term.update');
        Route::delete('/taxonomy/{kind}/{id}', [A\SettingsController::class, 'destroyTerm'])->whereIn('kind', ['statuses', 'categories', 'boards', 'columns', 'tags'])->name('term.destroy');
        Route::get('/members', [A\SettingsController::class, 'members'])->name('members');
        Route::post('/members', [A\SettingsController::class, 'addMember'])->name('members.store');
        Route::delete('/members/{member}', [A\SettingsController::class, 'removeMember'])->name('members.destroy');
        Route::put('/permissions', [A\SettingsController::class, 'permissions'])->name('permissions.update');

        Route::get('/integrations', [A\IntegrationController::class, 'index'])->name('integrations');
        Route::post('/webhooks', [A\IntegrationController::class, 'storeWebhook'])->name('webhooks.store');
        Route::put('/webhooks/{webhook}', [A\IntegrationController::class, 'updateWebhook'])->name('webhooks.update');
        Route::post('/webhooks/{webhook}/test', [A\IntegrationController::class, 'testWebhook'])->name('webhooks.test');
        Route::delete('/webhooks/{webhook}', [A\IntegrationController::class, 'destroyWebhook'])->name('webhooks.destroy');
        Route::put('/github', [A\IntegrationController::class, 'github'])->name('github');
        Route::delete('/github', [A\IntegrationController::class, 'removeGithub'])->name('github.destroy');
        Route::post('/tokens', [A\IntegrationController::class, 'storeToken'])->name('tokens.store');
        Route::delete('/tokens/{token}', [A\IntegrationController::class, 'destroyToken'])->name('tokens.destroy');
        Route::get('/surveys', [A\SurveyController::class, 'index'])->name('surveys');
        Route::post('/surveys', [A\SurveyController::class, 'store'])->name('surveys.store');
        Route::prefix('surveys/{survey}')->whereNumber(['survey', 'question', 'invitation', 'response'])->name('surveys.')->group(function () {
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
        Route::get('/widgets', [A\IntegrationController::class, 'widgets'])->name('widgets');
    });

    Route::prefix('system')->middleware('can:superadmin')->name('system.')->group(function () {
        Route::get('/', [A\SystemController::class, 'status'])->name('status');
        Route::get('/users', [A\SystemController::class, 'users'])->name('users');
        Route::post('/users/{user}/{action}', [A\SystemController::class, 'userAction'])->whereIn('action', ['block', 'superadmin', 'anonymize', 'export'])->name('users.action');
        Route::get('/settings', [A\SystemController::class, 'settings'])->name('settings');
        Route::put('/settings/{section}', [A\SystemController::class, 'saveSettings'])->whereIn('section', ['general', 'uploads', 'mail', 'oidc', 'privacy'])->name('settings.save');
        Route::post('/mail-test', [A\SystemController::class, 'testMail'])->middleware('throttle:5,1')->name('mail.test');
        Route::get('/files', [A\SystemController::class, 'files'])->name('files');
        Route::delete('/files/{attachment}', [A\SystemController::class, 'destroyFile'])->name('files.destroy');
        Route::get('/audit', [A\SystemController::class, 'audit'])->name('audit');
        Route::get('/updates', [A\SystemController::class, 'updates'])->name('updates');
        Route::post('/updates/{action}', [A\SystemController::class, 'update'])->whereIn('action', ['settings', 'check', 'install', 'migrate'])->name('updates.run');
    });
});
