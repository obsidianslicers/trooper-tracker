<?php

declare(strict_types=1);

use App\Enums\EventTrooperStatus;
use App\Enums\ShiftAttendanceOutcome;
use App\Http\Middleware\TrooperSetupRequiredMiddleware;
use App\Messages\Events\Commands\ConfirmShiftAttendance;
use App\Messages\Events\Queries\GetTroopsToConfirm;
use App\Models\EventTrooper;
use App\Models\MobileDevice;
use App\Models\Trooper;
use App\Models\TrooperNotification;
use App\Notifications\Events\EventShiftCompletedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::post('/fcm/register', function (Request $request)
{
    $validated = $request->validate(['token' => 'required|string']);
    MobileDevice::updateOrCreate(
        [MobileDevice::FCM_TOKEN => $validated['token']],
        [MobileDevice::TROOPER_ID => Auth::id()],
    );

    return response()->json(['ok' => true]);
})
    ->middleware('auth')
    // The app registers its device on the first page it loads, which for a new
    // trooper is the setup page. Without this, the setup redirect swallows it.
    ->defaults(TrooperSetupRequiredMiddleware::ALLOWED, true)
    ->name('fcm.register');

// FCM-token-authenticated endpoints for the Flutter notifications screen.
$fcmTrooper = function (Request $request): ?int
{
    $token = $request->header('FCM-Token');
    if (!$token)
    {
        return null;
    }

    return MobileDevice::where(MobileDevice::FCM_TOKEN, $token)
        ->value(MobileDevice::TROOPER_ID);
};

Route::get('/api/push-notifications', function (Request $request) use ($fcmTrooper): JsonResponse
{
    $trooperId = $fcmTrooper($request);
    if (!$trooperId)
    {
        return response()->json([], 401);
    }

    $trooper = Trooper::find($trooperId);
    if (!$trooper)
    {
        return response()->json([], 401);
    }

    $notifications = $trooper->notifications()->latest()->get()
        ->map(fn ($n) => [
            'id' => $n->id,
            'title' => $n->title,
            'body' => $n->body,
            'url' => $n->url,
            'read_at' => $n->read_at?->toIso8601String(),
            'created_at' => $n->created_at->toIso8601String(),
            //  the app lists these troops with their answers instead (troops-to-confirm below)
            'is_attendance_reminder' => $n->type === EventShiftCompletedNotification::class,
        ]);

    return response()->json($notifications);
})->name('api.push-notifications.index');

// "Did you make it?" in the app's inbox, as on the web notifications page: the troops still
// waiting for an answer, and the answer itself.
Route::get('/api/push-notifications/troops-to-confirm', function (Request $request) use ($fcmTrooper): JsonResponse
{
    $trooper = Trooper::find($fcmTrooper($request));
    if (!$trooper)
    {
        return response()->json([], 401);
    }

    $troops = GetTroopsToConfirm::call(trooper: $trooper)
        ->map(fn (EventTrooper $event_trooper) => [
            'id' => $event_trooper->id,
            'event_name' => $event_trooper->event_shift->event->name,
            'shift_time' => $event_trooper->event_shift->time_display,
            'url' => route('events.display', ['event' => $event_trooper->event_shift->event_id], false)
                .'#shift-'.$event_trooper->event_shift_id,
        ]);

    return response()->json($troops);
})->name('api.push-notifications.troops-to-confirm');

Route::post('/api/push-notifications/troops-to-confirm/{event_trooper}', function (Request $request, EventTrooper $event_trooper) use ($fcmTrooper): JsonResponse
{
    $trooper = Trooper::find($fcmTrooper($request));
    if (!$trooper)
    {
        return response()->json([], 401);
    }

    if (!$event_trooper->canMarkAttendance($trooper))
    {
        return response()->json([], 403);
    }

    $validated = $request->validate([
        'status' => ['required', Rule::in([EventTrooperStatus::ATTENDED->value, EventTrooperStatus::UNABLE_TO_ATTEND->value])],
    ]);
    $answer = EventTrooperStatus::from($validated['status']);

    $outcome = ConfirmShiftAttendance::call(event_trooper: $event_trooper, status: $answer);

    //  a costume that can credit more than one club: the app opens the club choice page
    $url = null;
    if ($outcome === ShiftAttendanceOutcome::CHOOSE_CLUB)
    {
        $parts = parse_url($event_trooper->getAttendanceUrl($answer));
        $url = $parts['path'].(isset($parts['query']) ? '?'.$parts['query'] : '');
    }

    return response()->json([
        'outcome' => $outcome->value,
        'message' => $outcome->message($answer),
        'url' => $url,
    ]);
})->name('api.push-notifications.confirm-attendance');

Route::post('/api/push-notifications/{id}/read', function (Request $request, string $id) use ($fcmTrooper): JsonResponse
{
    $trooperId = $fcmTrooper($request);
    if (!$trooperId)
    {
        return response()->json([], 401);
    }

    $notification = TrooperNotification::find($id);
    if (!$notification || (int) $notification->notifiable_id !== $trooperId)
    {
        return response()->json([], 404);
    }

    $notification->markAsRead();

    return response()->json(['ok' => true]);
})->name('api.push-notifications.read');

Route::delete('/api/push-notifications', function (Request $request) use ($fcmTrooper): JsonResponse
{
    $trooperId = $fcmTrooper($request);
    if (!$trooperId)
    {
        return response()->json([], 401);
    }

    $trooper = Trooper::find($trooperId);
    if (!$trooper)
    {
        return response()->json([], 401);
    }

    $trooper->notifications()->delete();

    return response()->json(['ok' => true]);
})->name('api.push-notifications.clear');
