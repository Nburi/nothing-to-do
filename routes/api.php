<?php

use App\Http\Controllers\Api\AreaController;
use App\Http\Controllers\Api\BoardController;
use App\Http\Controllers\Api\ArrivalController;
use App\Http\Controllers\Api\CaptureController;
use App\Http\Controllers\Api\EventCategoryController;
use App\Http\Controllers\Api\EventTemplateController;
use App\Http\Controllers\Api\McpController;
use App\Http\Controllers\Api\MeController;
use App\Http\Controllers\Api\NoteController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\StepController;
use App\Http\Controllers\Api\TaskGroupController;
use App\Http\Controllers\Api\PlanningController;
use App\Http\Controllers\Api\ScheduleEventController;
use App\Http\Controllers\Api\ReminderController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Middleware\RejectNarrowTokens;
use App\Http\Controllers\Api\TaskSplitController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Token-authenticated JSON API for third-party integrations (Apple
| Shortcuts, etc.). Every route below requires a Sanctum personal access
| token (Settings → Shortcuts & API) and is scoped to that token's user —
| see the in-app API docs page (/docs/api) for the full reference.
|
| /mcp is a separate concern living in the same auth:sanctum group: a
| single JSON-RPC (Model Context Protocol) endpoint for AI assistants —
| see App\Http\Controllers\Api\McpController and /docs/mcp.
|
| Single-purpose phone tokens (App\Support\NarrowAbility) only reach their
| own route; RejectNarrowTokens keeps them out of everything else.
|
*/

// Refactor spike 0.1: the "arrived at home" Shortcut (location; Wi-Fi as a fallback) reports an arrival.
// The evening rules decide whether it gets a Web Push (one per evening, see ArrivalController).
Route::middleware(['auth:sanctum', 'throttle:6,1'])->post('/arrival', ArrivalController::class);

// Refactor step 1.5: one line into the Inbox, from the capture Shortcut (narrow token) or any full token.
Route::middleware(['auth:sanctum', 'throttle:30,1'])->post('/capture', CaptureController::class);

Route::middleware(['auth:sanctum', RejectNarrowTokens::class])->group(function () {
    Route::post('/mcp', McpController::class);

    Route::get('/me', [MeController::class, 'show']);
    Route::patch('/me', [MeController::class, 'update']);

    Route::get('/tasks', [TaskController::class, 'index']);
    Route::post('/tasks', [TaskController::class, 'store']);
    Route::post('/tasks/reorder', [TaskController::class, 'reorder']);
    Route::get('/tasks/{task}', [TaskController::class, 'show']);
    Route::patch('/tasks/{task}', [TaskController::class, 'update']);
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy']);
    Route::put('/tasks/{task}/split', [TaskSplitController::class, 'update']);
    Route::delete('/tasks/{task}/split', [TaskSplitController::class, 'destroy']);
    Route::patch('/task-sessions/{session}', [TaskSplitController::class, 'part']);

    // Refactor step 4.3: projects (stages, steps), task groups, note cards and where a step sits.
    Route::put('/tasks/{task}/place', [StepController::class, 'place']);
    Route::put('/tasks/{task}/bundle', [StepController::class, 'bundle']);
    Route::put('/tasks/{task}/waits-on', [StepController::class, 'waitsOn']);

    Route::get('/projects', [ProjectController::class, 'index']);
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::get('/projects/{project}', [ProjectController::class, 'show']);
    Route::patch('/projects/{project}', [ProjectController::class, 'update']);
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);
    Route::post('/projects/{project}/stages', [ProjectController::class, 'storeStage']);
    Route::post('/projects/{project}/steps', [ProjectController::class, 'storeStep']);
    Route::post('/projects/{project}/notes', [NoteController::class, 'storeForProject']);
    Route::patch('/stages/{stage}', [ProjectController::class, 'updateStage']);
    Route::delete('/stages/{stage}', [ProjectController::class, 'destroyStage']);

    Route::get('/task-groups', [TaskGroupController::class, 'index']);
    Route::post('/task-groups', [TaskGroupController::class, 'store']);
    Route::get('/task-groups/{group}', [TaskGroupController::class, 'show']);
    Route::patch('/task-groups/{group}', [TaskGroupController::class, 'update']);
    Route::delete('/task-groups/{group}', [TaskGroupController::class, 'destroy']);
    Route::post('/task-groups/{group}/steps', [TaskGroupController::class, 'storeStep']);
    Route::post('/task-groups/{group}/notes', [NoteController::class, 'storeForGroup']);

    Route::patch('/notes/{note}', [NoteController::class, 'update']);
    Route::delete('/notes/{note}', [NoteController::class, 'destroy']);

    Route::get('/reminders', [ReminderController::class, 'index']);
    Route::post('/reminders', [ReminderController::class, 'store']);
    Route::get('/reminders/{reminder}', [ReminderController::class, 'show']);
    Route::patch('/reminders/{reminder}', [ReminderController::class, 'update']);
    Route::delete('/reminders/{reminder}', [ReminderController::class, 'destroy']);

    Route::get('/schedule-events/focus', [ScheduleEventController::class, 'focus']);
    Route::get('/schedule-events', [ScheduleEventController::class, 'index']);
    Route::post('/schedule-events', [ScheduleEventController::class, 'store']);
    Route::get('/schedule-events/{event}', [ScheduleEventController::class, 'show']);
    Route::patch('/schedule-events/{event}', [ScheduleEventController::class, 'update']);
    Route::delete('/schedule-events/{event}', [ScheduleEventController::class, 'destroy']);
    Route::post('/schedule-events/{event}/start-focus', [ScheduleEventController::class, 'startFocus']);
    Route::post('/schedule-events/{event}/stop-focus', [ScheduleEventController::class, 'stopFocus']);
    Route::post('/schedule-events/{event}/continue-focus', [ScheduleEventController::class, 'continueFocus']);
    Route::post('/schedule-events/{event}/skip-focus-break', [ScheduleEventController::class, 'skipFocusBreak']);

    // Refactor step 1.5: the planning engines (suggestion, battery, session, forecast, crunch decisions) and areas.
    Route::get('/suggestion', [PlanningController::class, 'suggestion']);
    Route::post('/suggestion/another', [PlanningController::class, 'another']);
    Route::put('/evening/battery', [PlanningController::class, 'battery']);
    Route::get('/session', [PlanningController::class, 'session']);
    Route::post('/session/{action}', [PlanningController::class, 'sessionAction'])->whereIn('action', ['start', 'done', 'pause', 'resume', 'stop']);
    // Step focus-flex: the plan of the running work session, its length (free mode), reasons, "Demnächst fällig".
    Route::post('/session/plan', [PlanningController::class, 'planAdd']);
    Route::patch('/session/plan/{task}', [PlanningController::class, 'planUpdate'])->whereNumber('task');
    Route::post('/session/plan/{task}/remove', [PlanningController::class, 'planRemove'])->whereNumber('task');
    Route::post('/session/plan/{task}/now', [PlanningController::class, 'planNow'])->whereNumber('task');
    Route::put('/session/length', [PlanningController::class, 'sessionLength']);
    Route::get('/due-soon', [PlanningController::class, 'dueSoon']);
    Route::post('/tasks/{task}/set-aside', [PlanningController::class, 'setAside'])->whereNumber('task');
    Route::delete('/tasks/{task}/set-aside', [PlanningController::class, 'clearSetAside'])->whereNumber('task');
    Route::get('/forecast', [PlanningController::class, 'forecast']);
    Route::post('/tasks/{task}/drop', [PlanningController::class, 'drop']);
    Route::post('/tasks/{task}/shrink', [PlanningController::class, 'shrink']);
    Route::post('/tasks/{task}/move', [PlanningController::class, 'move']);
    Route::post('/forecast/more-time', [PlanningController::class, 'moreTime']);

    Route::post('/board/order', [BoardController::class, 'order']);
    Route::post('/board/top', [BoardController::class, 'top']);

    Route::get('/areas', [AreaController::class, 'index']);
    Route::post('/areas', [AreaController::class, 'store']);
    Route::patch('/areas/{area}', [AreaController::class, 'update']);
    Route::delete('/areas/{area}', [AreaController::class, 'destroy']);

    Route::get('/event-categories', [EventCategoryController::class, 'index']);
    Route::post('/event-categories', [EventCategoryController::class, 'store']);
    Route::patch('/event-categories/{category}', [EventCategoryController::class, 'update']);
    Route::delete('/event-categories/{category}', [EventCategoryController::class, 'destroy']);
    Route::put('/event-categories/{category}/task-link', [EventCategoryController::class, 'setTaskLink']);
    Route::delete('/event-categories/{category}/task-link', [EventCategoryController::class, 'clearTaskLink']);

    Route::get('/event-templates', [EventTemplateController::class, 'index']);
    Route::post('/event-templates/{template}/apply', [EventTemplateController::class, 'apply']);
    Route::delete('/event-templates/{template}', [EventTemplateController::class, 'destroy']);
});

/*
| Step family: the nothing-to-do hub calls these (not a browser), on behalf of one person (docs/family.md 6).
| RequireHubUserToken lets only the hub's per-user JWT through: the SDK's `hub` middleware would also take the
| level-2 API token and act as "the first account", wrong for an app with many accounts. The sink is checked by
| its signature (HUB_WEBHOOK_SECRET) and needs the person's `hubuser` (App\Hub\InboxSink).
*/
Route::middleware([\App\Http\Middleware\RequireHubUserToken::class, 'hub', 'throttle:120,1'])->prefix('hub')->group(function () {
    Route::get('widgets/deadlines', [\App\Http\Controllers\Api\HubWidgetController::class, 'deadlines']);
    Route::get('widgets/today', [\App\Http\Controllers\Api\HubWidgetController::class, 'today']);
    Route::get('widgets/open', [\App\Http\Controllers\Api\HubWidgetController::class, 'open']);
    Route::put('widgets/open/{task}/done', [\App\Http\Controllers\Api\HubWidgetController::class, 'toggle'])->whereNumber('task');
    Route::put('widgets/today/{task}/done', [\App\Http\Controllers\Api\HubWidgetController::class, 'toggle'])->whereNumber('task');
    Route::post('widgets/capture', [\App\Http\Controllers\Api\HubWidgetController::class, 'capture']);
    Route::get('resources/{resource}', [\App\Http\Controllers\Api\HubWidgetController::class, 'resource'])->whereIn('resource', ['deadline', 'block']);
});
Route::hubSink('hub/sinks/inbox', \App\Hub\InboxSink::class);
Route::hubSink('hub/sinks/appointments', \App\Hub\AppointmentsSink::class);
