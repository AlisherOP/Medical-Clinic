<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class MaintenanceNoticeController extends Controller
{
    public const CACHE_KEY = 'qms_scheduled_maintenance_notice';

    public function store(Request $request)
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'starts_at' => ['required', 'date'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:1440'],
            'message' => ['nullable', 'string', 'max:220'],
        ]);

        $startsAt = Carbon::parse($validated['starts_at']);
        $duration = (int) ($validated['duration_minutes'] ?? 30);
        $message = trim((string) ($validated['message'] ?? ''));

        if ($message === '') {
            $message = 'Scheduled system maintenance & updates will begin soon. Please save your work.';
        }

        Cache::forever(self::CACHE_KEY, [
            'starts_at' => $startsAt->toIso8601String(),
            'starts_at_formatted' => $startsAt->format('M d, Y H:i'),
            'duration_minutes' => $duration,
            'message' => $message,
            'scheduled_by' => $request->user()?->full_name ?? $request->user()?->name ?? 'Admin',
        ]);

        return back()->with('status', 'Maintenance countdown banner has been scheduled across all pages.');
    }

    public function destroy(Request $request)
    {
        $this->ensureAdmin($request);

        Cache::forget(self::CACHE_KEY);

        return back()->with('status', 'Scheduled maintenance banner cleared.');
    }

    private function ensureAdmin(Request $request): void
    {
        $user = $request->user();
        $role = strtolower(trim((string) ($user?->role ?? '')));
        $isAdmin = $user && (
            $role === 'admin'
            || (method_exists($user, 'isAdmin') && $user->isAdmin())
        );

        if (! $isAdmin) {
            abort(403, 'Only administrators can manage maintenance notices.');
        }
    }
}
