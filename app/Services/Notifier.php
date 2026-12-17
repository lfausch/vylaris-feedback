<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Feedback;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\ProjectNotification;
use App\Support\Access;
use App\Support\Visibility;
use Illuminate\Support\Collection;

class Notifier
{
    public const EVENTS = ['feedback_new', 'comment_new', 'comment_reply', 'mention', 'status_changed', 'changelog_published', 'roadmap_updated', 'member_added', 'moderation'];

    public static function eventLabels(): array
    {
        return [
            'feedback_new' => __('Neues Feedback'), 'comment_new' => __('Neuer Kommentar'), 'comment_reply' => __('Antwort auf eigenen Kommentar'),
            'mention' => __('Erwähnung'), 'status_changed' => __('Statusänderung'), 'changelog_published' => __('Neuer Changelog-Eintrag'),
            'roadmap_updated' => __('Änderung an der Roadmap'), 'member_added' => __('Neues Projektmitglied'), 'moderation' => __('Moderation'),
        ];
    }

    private static function team(Project $project, array $roles): Collection
    {
        return User::whereIn('id', ProjectMember::where('project_id', $project->id)->whereIn('role', $roles)->select('user_id'))->get();
    }

    private static function subscribers(Feedback $feedback): Collection
    {
        return User::whereIn('id', Subscription::where('feedback_id', $feedback->id)->select('user_id'))->get();
    }

    private static function send(Collection $users, string $event, Project $project, string $subject, string $url, array &$done): void
    {
        foreach ($users as $user) {
            if ($user->id === auth()->id() || isset($done[$user->id]) || $user->blocked_at || $user->anonymized_at) {
                continue;
            }
            $done[$user->id] = true;
            if ($user->wants($event, 'app') || $user->wants($event, 'mail')) {
                $user->notify(new ProjectNotification($event, $project->name, $subject, $url));
            }
        }
    }

    private static function url(Feedback $feedback): string
    {
        return route('portal.feedback.show', [$feedback->project, $feedback->number]);
    }

    public static function feedbackCreated(Feedback $feedback): void
    {
        $done = [];
        if ($feedback->project->setting('notify_team_new_feedback')) {
            $event = $feedback->approved ? 'feedback_new' : 'moderation';
            self::send(self::team($feedback->project, ['admin', 'manager', 'moderator']), $event, $feedback->project, $feedback->title, self::url($feedback), $done);
        }
    }

    public static function commented(Comment $comment): void
    {
        $feedback = $comment->feedback;
        $project = $feedback->project;
        $allowed = fn (User $u) => Visibility::canSee($feedback, $u) && (! $comment->is_internal || Access::can($u, $project, 'internal.view'));
        $done = [];
        $url = self::url($feedback).'#comment-'.$comment->id;

        if ($comment->parent_id && ($parent = Comment::find($comment->parent_id)) && $parent->user) {
            self::send(collect([$parent->user])->filter($allowed), 'comment_reply', $project, $feedback->title, $url, $done);
        }
        preg_match_all('/(?<![\w.])@([a-zA-Z0-9]{2,40})\b/', $comment->body, $m);
        if ($m[1]) {
            $mentioned = User::whereIn('username', array_slice(array_unique($m[1]), 0, 10))->get();
            self::send($mentioned->filter($allowed), 'mention', $project, $feedback->title, $url, $done);
        }
        $recipients = $comment->is_internal ? self::team($project, Access::TEAM) : self::subscribers($feedback);
        self::send($recipients->filter($allowed), 'comment_new', $project, $feedback->title, $url, $done);
    }

    public static function statusChanged(Feedback $feedback): void
    {
        $done = [];
        self::send(self::subscribers($feedback)->filter(fn ($u) => Visibility::canSee($feedback, $u)), 'status_changed', $feedback->project,
            $feedback->title.' → '.$feedback->status->name, self::url($feedback), $done);
    }

    public static function roadmapChanged(\App\Models\RoadmapItem $item, Project $project): void
    {
        if ($item->visibility !== 'public') {
            return;
        }
        $done = [];
        foreach ($item->feedback as $feedback) {
            self::send(self::subscribers($feedback)->filter(fn ($u) => Visibility::canSee($feedback, $u)), 'roadmap_updated', $project, $item->title, route('portal.roadmap', $project), $done);
        }
    }

    public static function changelogPublished(\App\Models\ChangelogEntry $entry): void
    {
        $project = $entry->project;
        $ids = Subscription::where('project_id', $project->id)->where(fn ($q) => $q->whereNull('feedback_id')
            ->orWhereIn('feedback_id', $entry->feedback()->pluck('feedback.id')))->pluck('user_id');
        $done = [];
        self::send(User::whereIn('id', $ids)->get()->filter(fn ($u) => Access::view($u, $project)), 'changelog_published', $project, $entry->title, route('portal.changelog.show', [$project, $entry->id]), $done);
    }

    public static function memberAdded(Project $project, User $member): void
    {
        $done = [];
        self::send(collect([$member])->merge(self::team($project, ['admin'])), 'member_added', $project, $member->name, route('portal.board', $project), $done);
    }
}
