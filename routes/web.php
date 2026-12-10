<?php

use App\Http\Controllers\PresenceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShellCaptureController;
use App\Livewire\Admin\AnnouncementEditor;
use App\Livewire\Admin\ErrorLog;
use App\Livewire\Admin\HelpEditor;
use App\Livewire\Admin\SupportQueue;
use App\Livewire\CraftIdeas;
use App\Livewire\DayPreview;
use App\Livewire\Help;
use App\Livewire\Onboarding;
use App\Livewire\Planner;
use App\Livewire\Progress;
use App\Livewire\PublicHelp;
use App\Livewire\Settings;
use App\Livewire\Shell\ApiDocs as ShellApiDocs;
use App\Livewire\Shell\Board as ShellBoard;
use App\Livewire\Shell\GroupPage as ShellGroupPage;
use App\Livewire\Shell\Ideas as ShellIdeas;
use App\Livewire\Shell\ProjectPage as ShellProjectPage;
use App\Livewire\Shell\Projects as ShellProjects;
use App\Livewire\Shell\Review as ShellReview;
use App\Livewire\Shell\Settings as ShellSettings;
use App\Livewire\Shell\Week as ShellWeek;
use App\Livewire\SupportCenter;
use App\Livewire\TaskBoard;
use App\Mcp\McpServer;
use App\Models\HelpArticle;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route(auth()->user()->defaultLandingRouteName())
        : view('welcome');
})->name('home');

// Only "/" is public (everything else sits behind auth), so both files are
// generated rather than static — that keeps them correct for whatever
// APP_URL the app is actually deployed under, with no hardcoded domain.
Route::get('/robots.txt', function () {
    return response(
        "User-agent: *\nDisallow: /app\nDisallow: /profile\nDisallow: /docs\n\nSitemap: ".url('/sitemap.xml')."\n"
    )->header('Content-Type', 'text/plain');
})->name('robots');

Route::get('/sitemap.xml', function () {
    $entries = [
        ['loc' => url('/'), 'changefreq' => 'monthly', 'priority' => '1.0'],
        ['loc' => url('/hilfe'), 'changefreq' => 'weekly', 'priority' => '0.7'],
        ['loc' => url('/impressum'), 'changefreq' => 'yearly', 'priority' => '0.3'],
        ['loc' => url('/datenschutz'), 'changefreq' => 'yearly', 'priority' => '0.3'],
    ];

    // Every published Hilfe-Center article gets its own entry — this is the
    // whole reason the public Hilfe-Center route exists (see App\Livewire\
    // PublicHelp): real, indexable content beyond the single landing page.
    // A row somehow missing a slug (shouldn't happen — see HelpArticle::
    // generateSlug()) is skipped rather than emitting a broken /hilfe/ URL.
    foreach (HelpArticle::published()->whereNotNull('slug')->get() as $article) {
        $entries[] = [
            'loc' => url('/hilfe/'.$article->slug),
            'changefreq' => 'weekly',
            'priority' => '0.6',
            'lastmod' => $article->updated_at->toDateString(),
        ];
    }

    $urls = collect($entries)->map(function ($entry) {
        $lastmod = isset($entry['lastmod']) ? "\n            <lastmod>{$entry['lastmod']}</lastmod>" : '';

        return <<<XML
            <url>
                <loc>{$entry['loc']}</loc>{$lastmod}
                <changefreq>{$entry['changefreq']}</changefreq>
                <priority>{$entry['priority']}</priority>
            </url>
        XML;
    })->implode("\n");

    $xml = <<<XML
    <?xml version="1.0" encoding="UTF-8"?>
    <urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    {$urls}
    </urlset>
    XML;

    return response($xml)->header('Content-Type', 'application/xml');
})->name('sitemap');

// The new app of the refactor (phase 2 on): Werkbank on desktop, Stapel on mobile. It lives
// beside the old screens until the switch (step 5.4) makes it the only one.
Route::get('/board', ShellBoard::class)
    ->middleware('auth')
    ->name('shell.board');

// Step 3.4: "Ideen", the browse view of Later (the old Bastelideen).
Route::get('/board/ideas', ShellIdeas::class)
    ->middleware('auth')
    ->name('shell.ideas');

// Step 4.3: projects (stages, next two on the board) and groups.
Route::get('/board/projects', ShellProjects::class)
    ->middleware('auth')
    ->name('shell.projects');

Route::get('/board/projects/{project}', ShellProjectPage::class)
    ->middleware('auth')
    ->whereNumber('project')
    ->name('shell.project');

Route::get('/board/groups/{group}', ShellGroupPage::class)
    ->middleware('auth')
    ->whereNumber('group')
    ->name('shell.group');

// Step 4.4: the quiet Sunday review (reached from a line on the board on Sunday and Monday).
Route::get('/board/review', ShellReview::class)
    ->middleware('auth')
    ->name('shell.review');

Route::get('/board/settings', ShellSettings::class)
    ->middleware('auth')
    ->name('shell.settings');

// Step 4.1: the week plan editor. Zeitplan at /board/week (?w=Monday, ?pause=1 opens the pause sheet),
// Wochenplan at /board/week/plan. The old /app/schedule and /app/weekplan redirect here (see below).
Route::get('/board/week/{view?}', ShellWeek::class)
    ->middleware('auth')
    ->whereIn('view', ['plan'])
    ->name('shell.week');

// The capture line (step 2.3): JSON, so a dropped connection keeps the typed text.
Route::post('/board/capture', [ShellCaptureController::class, 'store'])
    ->middleware(['auth', 'throttle:60,1'])
    ->name('shell.capture');

Route::delete('/board/capture/{task}', [ShellCaptureController::class, 'destroy'])
    ->middleware(['auth', 'throttle:60,1'])
    ->whereNumber('task')
    ->name('shell.capture.undo');

// Undo for a reminder made by the capture line (TEST_NOTES item 6). Signed: only the one just made.
Route::delete('/board/capture/reminder/{reminder}', [ShellCaptureController::class, 'destroyReminder'])
    ->middleware(['auth', 'signed:relative', 'throttle:60,1'])
    ->whereNumber('reminder')
    ->name('shell.capture.undo_reminder');

// Public, guest-readable mirror of the Hilfe-Center — see App\Livewire\
// PublicHelp for why this is a separate route/component from /app/help
// rather than that one made guest-safe. Deliberately outside /app, so
// robots.txt's blanket "Disallow: /app" doesn't also block this.
Route::get('/hilfe/{slug?}', PublicHelp::class)
    ->name('help.public');

// Static legal pages — no auth, no Livewire needed (plain content), reachable
// from the footer of every legal/public page and from the login/register
// screens. See resources/views/components/legal-layout.blade.php.
Route::view('/impressum', 'legal.impressum')->name('impressum');
Route::view('/datenschutz', 'legal.datenschutz')->name('datenschutz');

Route::get('/app', TaskBoard::class)
    ->middleware('auth')
    ->name('app');

// Retired at the switch (step 5.4): the shell's week editor replaced both screens. The route names
// stay (users' default landing page, module visits, old links and pushes use them); 302 on purpose,
// so a rollback brings the old screens back without browsers remembering the detour.
Route::redirect('/app/schedule', '/board/week')
    ->middleware('auth')
    ->name('schedule');

Route::redirect('/app/weekplan', '/board/week/plan')
    ->middleware('auth')
    ->name('weekplan');

Route::get('/app/planner', Planner::class)
    ->middleware('auth')
    ->name('planner');

Route::get('/app/settings', Settings::class)
    ->middleware('auth')
    ->name('settings');

Route::get('/app/onboarding', Onboarding::class)
    ->middleware('auth')
    ->name('onboarding');

// Admin-only — gated in AnnouncementEditor::mount(), not middleware (see its
// docblock for why this app keeps that boundary at the component level).
Route::get('/app/admin/announcements', AnnouncementEditor::class)
    ->middleware('auth')
    ->name('admin.announcements');

// Admin-only — gated in HelpEditor::mount(), same convention as above.
Route::get('/app/admin/help', HelpEditor::class)
    ->middleware('auth')
    ->name('admin.help');

// Admin-only — gated in SupportQueue::mount().
Route::get('/app/admin/support', SupportQueue::class)
    ->middleware('auth')
    ->name('admin.support');

// Admin-only — gated in ErrorLog::mount().
Route::get('/app/admin/errors', ErrorLog::class)
    ->middleware('auth')
    ->name('admin.errors');

Route::get('/app/help/support', SupportCenter::class)
    ->middleware('auth')
    ->name('support');

// {article?} is optional — /app/help alone shows just the sidebar with
// nothing selected, /app/help/{id} additionally opens that article.
Route::get('/app/help/{article?}', Help::class)
    ->middleware('auth')
    ->name('help');

Route::get('/app/crafts', CraftIdeas::class)
    ->middleware('auth')
    ->name('crafts');

Route::get('/app/progress', Progress::class)
    ->middleware('auth')
    ->name('progress');

// Wochenrückblick — part of the Fortschritt module. Retired at the switch (step 5.4): the quiet
// Sunday review at /board/review replaced it; the MCP tool get_week_review still answers from WeekReview.
Route::redirect('/app/review', '/board/review')
    ->middleware('auth')
    ->name('review');

// Tagesüberblick — deliberately not in AppModules::CATALOG (see the model docblocks
// on DayPreview/User::hasSeenDayPreviewToday()): a silent header dot is the only
// entry point, never a hideable nav link.
Route::get('/app/today', DayPreview::class)
    ->middleware('auth')
    ->name('today');

// Presence heartbeat — see PresenceController and the heartbeat block in app.js.
Route::post('/app/heartbeat', PresenceController::class)
    ->middleware('auth')
    ->name('presence.heartbeat');

Route::get('/docs/api', ShellApiDocs::class)
    ->middleware('auth')
    ->name('docs.api');

Route::get('/docs/mcp', function () {
    return view('docs.mcp', [
        'mcpUrl' => url('/mcp'),
        'mcpTokenUrl' => url('/api/mcp'),
        'tools' => app(McpServer::class)->allToolDefinitions(),
    ]);
})->middleware('auth')->name('docs.mcp');

// Breeze posts login/registration through to route('dashboard'); send it to
// whichever page the user has chosen as their default landing page (see
// User::defaultLandingRouteName() / App\Services\AppModules), falling back to
// the board for a guest hitting this URL directly (matches the previous
// static redirect's behavior — /app itself bounces a guest on to login).
Route::get('/dashboard', function () {
    return redirect()->route(auth()->check() ? auth()->user()->defaultLandingRouteName() : 'app');
})->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    // Throttled: building the file reads every table the user has rows in.
    Route::get('/profile/export', [ProfileController::class, 'export'])->middleware('throttle:6,1')->name('profile.export');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
