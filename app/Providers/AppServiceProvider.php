<?php

namespace App\Providers;

use App\Services\Planning\WeekPlanJournal;
use App\Services\PushNotifier;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use Minishlink\WebPush\WebPush;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Set in register(), not boot(): Passport registers its routes from
        // its own boot(), and by then this flag decides whether the
        // /oauth/device/* routes exist at all. Claude never uses the device
        // grant — it is a browser-redirect client — so those routes would
        // only be unreviewed surface area.
        Passport::$deviceCodeGrantEnabled = false;

        // Without VAPID keys the library throws while it is being built, which would break every
        // class that takes a PushNotifier. PushNotifier::isConfigured() then keeps it from sending.
        $this->app->singleton(WebPush::class, fn () => new WebPush(PushNotifier::isConfigured() ? [
            'VAPID' => [
                'subject' => config('webpush.vapid.subject'),
                'publicKey' => config('webpush.vapid.public_key'),
                'privateKey' => config('webpush.vapid.private_key'),
            ],
        ] : []));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureFamily();

        // Every id in a URL is a database id. Without this, "/api/tasks/abc" reached
        // controllers whose action takes `int $id` and died with a TypeError - a 500
        // (and an error-level log line) for what is simply "no such task". A
        // non-numeric segment now fails route matching itself: a plain 404.
        foreach (['task', 'project', 'group', 'stage', 'note', 'entry', 'event', 'category', 'template'] as $param) {
            Route::pattern($param, '[0-9]+');
        }

        // Step 4.1: the week plan editor's "Rückgängig" journal listens to week plan model events.
        WeekPlanJournal::boot();

        // Production sits behind a reverse proxy that terminates TLS — `trustProxies(at: '*')`
        // in bootstrap/app.php already makes Laravel trust its X-Forwarded-Proto header, so
        // url()/route() generation *should* already come out https without this. Forcing the
        // scheme here is the belt-and-suspenders guarantee: every generated URL (the MCP docs
        // page's endpoint URL included — see resources/views/docs/mcp.blade.php) is https
        // regardless of whether the proxy header ever gets misconfigured or dropped, which is
        // exactly the kind of thing that's invisible from inside the app until a client refuses
        // an http:// MCP endpoint outright. Gated on the environment so local http dev is untouched.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        $this->configureMcpOAuth();
    }

    /**
     * Passport exists in this app for exactly one reason: claude.ai and
     * Claude Desktop can only authenticate a custom MCP connector via OAuth
     * (see routes/ai.php). Everything about it is therefore narrowed down to
     * that job — no self-service client-management API, and a consent screen
     * that looks like the rest of the product instead of Passport's stock one.
     */
    private function configureMcpOAuth(): void
    {
        // Passport ships JSON routes under /oauth/* for managing clients,
        // scopes and personal access tokens from a first-party SPA. This app
        // has no such SPA — token management lives in Settings and goes
        // through Sanctum — so leaving them registered would be unreviewed
        // surface area for no gain.
        Passport::$registersJsonApiRoutes = false;

        // Claude refreshes reactively on a 401 and keeps a connection alive
        // for a long time, so a short access token plus a long refresh token
        // is the shape that fits: revoking a connection takes effect within
        // the hour instead of whenever a long-lived token happens to expire.
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addMonths(6));

        Passport::authorizationView(fn (array $parameters) => view('mcp.authorize', $parameters));

        // The throttle:mcp middleware Mcp::web() is given in routes/ai.php.
        // Generous enough that a model working through a list of tasks never
        // trips it, low enough to bound a runaway agent loop.
        RateLimiter::for('mcp', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->getAuthIdentifier() ?: $request->ip()));
    }

    /**
     * Step family (docs/steps/family.md, the hub's docs/family.md): nothing-to-do in the app family. Without any HUB_*
     * value all of this stays silent (the SDK checks), so the app runs on its own (K2).
     */
    private function configureFamily(): void
    {
        // The hub creates this app's OpenID client from the manifest's redirect URI, so it must be in the manifest
        // before there is a HUB_CLIENT_ID (the SDK adds it only after). Built from the request's origin.
        $callback = (string) config('hub-client.redirect');
        config(['hub-client.manifest.auth' => [
            'redirect_uris' => [str_starts_with($callback, 'http') ? $callback : url($callback)],
            'post_logout_redirect_uris' => [rtrim(url('/'), '/').'/'],
        ]]);

        // A hub login without an account here: the SDK's default makes one (name and email from the hub, a random
        // password nobody knows, `hub_password_unset`, the address verified when the hub vouches for it). An address
        // that already has an account here is refused, case-insensitively, never linked (docs/family.md 3.2).

        // K4: what becomes of every report (HubDeliveryTracker).
        // Hub family run: an account the hub just created gets the browser's zone (or Europe/Zurich), not UTC.
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, fn (\Illuminate\Auth\Events\Login $e) => $e->user instanceof \App\Models\User
            ? \App\Support\TimezoneDefaults::applyToNewAccount($e->user, request())
            : null);
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Http\Client\Events\ResponseReceived::class, [\App\Hub\HubDeliveryTracker::class, 'responseReceived']);
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Http\Client\Events\ConnectionFailed::class, [\App\Hub\HubDeliveryTracker::class, 'connectionFailed']);
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Queue\Events\JobFailed::class, [\App\Hub\HubDeliveryTracker::class, 'jobFailed']);

        // Emitters: a task's deadline, the week plan's blocks. Cheap without a hub: HubReporter asks Hub::reportsFor() first.
        $task = fn (\App\Models\Task $t) => app(\App\Hub\HubReporter::class)->task($t);
        \App\Models\Task::saved($task);
        \App\Models\Task::deleted($task);
        \App\Models\Task::restored($task);

        $blocks = function ($model) {
            if (! \NothingToDo\HubClient\Facades\Hub::configured()) {
                return;
            }
            $user = \App\Models\User::find($model->user_id);
            if (\App\Hub\HubReporter::reportsFor($user)) {
                app(\App\Hub\HubReporter::class)->blocks($user);
            }
        };
        foreach ([\App\Models\EventTemplate::class, \App\Models\ScheduleEvent::class, \App\Models\SchedulePause::class, \App\Models\EventCategory::class] as $model) {
            $model::saved($blocks);
            $model::deleted($blocks);
        }
    }
}
