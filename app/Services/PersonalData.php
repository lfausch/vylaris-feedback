<?php

namespace App\Services;

use App\Models\ApiToken;
use App\Models\AuditLog;
use App\Models\Comment;
use App\Models\CommentRevision;
use App\Models\Feedback;
use App\Models\FeedbackVote;
use App\Models\LoginToken;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Auskunft und Löschung nach DSGVO und DSG. */
class PersonalData
{
    public static function export(User $user): array
    {
        return [
            'account' => $user->only('name', 'username', 'email', 'locale', 'notification_prefs', 'email_verified_at', 'created_at'),
            'organizations' => $user->organizationMemberships()->with('organization:id,name')->get()->map(fn ($m) => ['name' => $m->organization->name, 'role' => $m->role]),
            'projects' => $user->projectMemberships()->with('project:id,name')->get()->map(fn ($m) => ['name' => $m->project->name, 'role' => $m->role]),
            'feedback' => Feedback::withTrashed()->where('user_id', $user->id)->get(['project_id', 'number', 'title', 'body', 'created_at']),
            'comments' => Comment::withTrashed()->where('user_id', $user->id)->get(['feedback_id', 'body', 'created_at']),
            'votes' => FeedbackVote::where('user_id', $user->id)->get(['feedback_id', 'created_at']),
            'subscriptions' => Subscription::where('user_id', $user->id)->get(['project_id', 'feedback_id', 'created_at']),
        ];
    }

    /** Beiträge bleiben anonym erhalten, alle Angaben zur Person werden entfernt. */
    public static function anonymize(User $user): void
    {
        DB::transaction(function () use ($user) {
            LoginToken::where('email', $user->email)->delete();
            Subscription::where('user_id', $user->id)->delete();
            ApiToken::where('user_id', $user->id)->delete();
            CommentRevision::where('user_id', $user->id)->delete();
            $user->organizationMemberships()->delete();
            $user->projectMemberships()->delete();
            $user->notifications()->delete();
            AuditLog::where('user_id', $user->id)->update(['meta' => null]);
            DB::table('sessions')->where('user_id', $user->id)->delete();
            if ($user->avatar_path) {
                Storage::disk('local')->delete($user->avatar_path);
            }
            $user->forceFill([
                'name' => __('Gelöschter Benutzer'), 'username' => 'deleted'.$user->id, 'email' => "deleted{$user->id}@invalid.local",
                'password' => null, 'avatar_path' => null, 'oidc_sub' => null, 'notification_prefs' => null, 'remember_token' => Str::random(60),
                'is_superadmin' => false, 'anonymized_at' => now(), 'blocked_at' => now(),
            ])->save();
        });
    }
}
