<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Feedback;
use App\Models\FeedbackHistory;
use App\Models\Project;
use App\Models\Status;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Access;
use Illuminate\Support\Facades\DB;

class FeedbackService
{
    public static function create(Project $project, ?User $user, array $data, array $files = []): Feedback
    {
        Uploads::check($files);
        $team = Access::can($user, $project, 'feedback.moderate');

        $feedback = DB::transaction(function () use ($project, $user, $data, $team) {
            $locked = Project::whereKey($project->id)->lockForUpdate()->first();
            $number = $locked->feedback_sequence + 1;
            $locked->update(['feedback_sequence' => $number]);
            $status = $project->statuses()->where('active', true)->orderByDesc('is_default')->firstOrFail();

            return Feedback::create([
                'project_id' => $project->id,
                'number' => $number,
                'board_id' => $data['board_id'],
                'category_id' => $data['category_id'] ?? null,
                'status_id' => $status->id,
                'user_id' => $user?->id,
                'type' => $data['type'] ?? 'feature',
                'title' => $data['title'],
                'body' => $data['body'],
                'approved' => $team || ! $project->setting('moderate_feedback') && $user !== null,
                'last_activity_at' => now(),
            ]);
        });
        $feedback->setRelation('project', $project);

        foreach ($files as $file) {
            Uploads::store($file, $project->id, ['feedback_id' => $feedback->id]);
        }
        self::history($feedback, 'created', null, null, null, true);
        if ($user) {
            self::subscribe($feedback, $user);
            if ($project->setting('voting_enabled')) {
                Votes::add($feedback, $user);
            }
        }
        Notifier::feedbackCreated($feedback);
        if ($feedback->approved) {
            Webhooks::dispatch($project, 'feedback.created', Webhooks::feedback($feedback->fresh()->setRelation('project', $project)));
        }

        return $feedback->fresh()->setRelation('project', $project);
    }

    public static function history(Feedback $feedback, string $field, ?string $old, ?string $new, ?string $reason = null, bool $public = false): void
    {
        FeedbackHistory::create(['feedback_id' => $feedback->id, 'user_id' => auth()->id(), 'field' => $field,
            'old_value' => $old, 'new_value' => $new, 'reason' => $reason, 'public' => $public]);
    }

    public static function subscribe(Feedback $feedback, User $user): void
    {
        Subscription::firstOrCreate(['project_id' => $feedback->project_id, 'feedback_id' => $feedback->id, 'user_id' => $user->id]);
    }

    public static function changeStatus(Feedback $feedback, Status $status, ?string $reason = null): void
    {
        abort_unless($status->project_id === $feedback->project_id, 404);
        if ($feedback->status_id === $status->id) {
            return;
        }
        $old = $feedback->status?->name;
        $feedback->update(['status_id' => $status->id, 'completed_at' => $status->is_done ? now() : null, 'last_activity_at' => now()]);
        $feedback->setRelation('status', $status);
        self::history($feedback, 'status', $old, $status->name, $reason, true);
        Notifier::statusChanged($feedback);
        if ($feedback->approved) {
            Webhooks::dispatch($feedback->project, 'feedback.status_changed', Webhooks::feedback($feedback) + ['previous_status' => $old]);
        }
    }

    public static function approve(Feedback $feedback): void
    {
        if ($feedback->approved) {
            return;
        }
        $feedback->update(['approved' => true]);
        self::history($feedback, 'approved', null, null);
        Webhooks::dispatch($feedback->project, 'feedback.created', Webhooks::feedback($feedback));
    }

    /** Verschiebt Stimmen, Abonnements und Kommentare in den Zielbeitrag. */
    public static function merge(Feedback $source, Feedback $target): void
    {
        abort_if($source->id === $target->id || $source->project_id !== $target->project_id || $target->merged_into_id, 422);
        DB::transaction(function () use ($source, $target) {
            $users = $target->votes()->whereNotNull('user_id')->pluck('user_id');
            $hashes = $target->votes()->whereNotNull('voter_hash')->pluck('voter_hash');
            $source->votes()->whereIn('user_id', $users)->delete();
            $source->votes()->whereIn('voter_hash', $hashes)->delete();
            $source->votes()->update(['feedback_id' => $target->id]);
            Comment::withTrashed()->where('feedback_id', $source->id)->update(['feedback_id' => $target->id]);
            foreach (Subscription::where('feedback_id', $source->id)->get() as $sub) {
                Subscription::firstOrCreate(['project_id' => $target->project_id, 'feedback_id' => $target->id, 'user_id' => $sub->user_id]);
                $sub->delete();
            }
            $target->roadmapItems()->syncWithoutDetaching($source->roadmapItems()->pluck('roadmap_items.id'));
            $source->update(['merged_into_id' => $target->id, 'archived_at' => now(), 'votes_count' => 0, 'comments_count' => 0]);
            self::recount($target);
            self::history($source, 'merged', null, '#'.$target->number, null, true);
            self::history($target, 'merged_from', null, '#'.$source->number);
        });
    }

    public static function recount(Feedback $feedback): void
    {
        Feedback::withTrashed()->whereKey($feedback->id)->update([
            'votes_count' => $feedback->votes()->count(),
            'comments_count' => $feedback->comments()->where('is_internal', false)->whereNull('hidden_at')->count(),
        ]);
    }
}
