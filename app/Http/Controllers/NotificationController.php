<?php

namespace App\Http\Controllers;

use App\Models\UserNotificationPreference;
use App\Services\StaffNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            StaffNotificationService::recentForUser($request->user())
        );
    }

    public function markRead(Request $request, int $id): JsonResponse
    {
        StaffNotificationService::markRead($request->user(), $id);

        return response()->json([
            'ok' => true,
            'unread_count' => StaffNotificationService::recentForUser($request->user())['unread_count'],
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        StaffNotificationService::markAllRead($request->user());

        return response()->json([
            'ok' => true,
            'unread_count' => 0,
        ]);
    }

    public function updatePreferences(Request $request): JsonResponse|RedirectResponse
    {
        $soundKeys = array_keys(UserNotificationPreference::availableSounds());

        $data = $request->validate([
            'sound_mode' => ['required', 'in:default,enabled,disabled'],
            'sound_key' => ['required', Rule::in(array_merge(['default'], $soundKeys))],
            'volume' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $soundEnabled = match ($data['sound_mode']) {
            'enabled' => true,
            'disabled' => false,
            default => null,
        };

        $soundKey = $data['sound_key'] === 'default' ? null : $data['sound_key'];

        UserNotificationPreference::updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'sound_enabled' => $soundEnabled,
                'sound_key' => $soundKey,
                'volume' => (int) $data['volume'],
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'sound' => StaffNotificationService::resolveSoundPreferences($request->user()),
            ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Your personal notification sound preferences have been saved.');
    }
}
