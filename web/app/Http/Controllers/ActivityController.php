<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ActivityController extends Controller
{
    public function markRead(Request $request, ActivityLog $activityLog): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $canView = ActivityLog::visibleTo($user)
            ->whereKey($activityLog->id)
            ->exists();

        if (! $canView) {
            abort(403, 'Anda tidak memiliki akses ke aktivitas ini.');
        }

        $isRead = $request->has('is_read')
            ? $request->boolean('is_read')
            : true;

        DB::table('activity_log_reads')->updateOrInsert(
            [
                'user_id' => $user->id,
                'activity_log_id' => $activityLog->id,
            ],
            [
                'is_read' => $isRead,
                'read_at' => $isRead ? now() : null,
            ]
        );

        $unreadCount = ActivityLog::unreadFor($user)->count();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'id' => $activityLog->id,
                'is_read' => $isRead,
                'unread_count' => $unreadCount,
            ]);
        }

        return back()->with('status', $isRead ? 'Aktivitas ditandai telah dibaca.' : 'Aktivitas ditandai belum dibaca.');
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $now = now();

        DB::transaction(function () use ($user, $now) {
            $user->forceFill(['activities_read_before' => $now])->save();

            // Watermark baru mencakup semua aktivitas hingga saat ini, sehingga seluruh override lama dapat dibersihkan.
            DB::table('activity_log_reads')
                ->where('user_id', $user->id)
                ->delete();
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('status', 'Semua aktivitas telah ditandai dibaca.');
    }
}
