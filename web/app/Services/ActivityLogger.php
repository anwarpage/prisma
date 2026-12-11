<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public static function record(
        string $category,
        string $action,
        string $title,
        ?string $description = null,
        ?int $internId = null,
        ?int $mentorId = null,
        ?string $targetTab = null,
        ?string $targetUrl = null,
        ?User $actor = null,
    ): ActivityLog {
        $resolvedActor = $actor ?? Auth::user();

        return ActivityLog::create([
            'actor_id' => $resolvedActor?->id,
            'intern_id' => $internId,
            'mentor_id' => $mentorId,
            'category' => $category,
            'action' => $action,
            'title' => $title,
            'description' => $description,
            'target_tab' => $targetTab,
            'target_url' => $targetUrl,
            'created_at' => now(),
        ]);
    }
}
