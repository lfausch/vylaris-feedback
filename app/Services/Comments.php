<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\CommentRevision;
use App\Models\Feedback;
use App\Models\User;
use App\Support\Access;

class Comments
{
    public static function create(Feedback $feedback, User $user, string $body, ?int $parentId = null, bool $internal = false): Comment
    {
        $project = $feedback->project;
        $internal = $internal && Access::can($user, $project, 'internal.view');
        if ($parentId) {
            $parent = $feedback->comments()->findOrFail($parentId);
            $internal = $internal || $parent->is_internal;
            abort_if($parent->is_internal && ! Access::can($user, $project, 'internal.view'), 404);
            $parentId = $parent->parent_id ?? $parent->id;
        }
        $comment = Comment::create([
            'feedback_id' => $feedback->id, 'user_id' => $user->id, 'parent_id' => $parentId, 'body' => $body,
            'is_internal' => $internal, 'is_official' => ! $internal && Access::manages($user, $project),
        ]);
        $comment->setRelation('feedback', $feedback)->setRelation('user', $user);
        FeedbackService::recount($feedback);
        if (! $internal) {
            Feedback::whereKey($feedback->id)->update(['last_activity_at' => now()]);
            FeedbackService::subscribe($feedback, $user);
            if ($feedback->approved) {
                Webhooks::dispatch($project, 'comment.created', Webhooks::comment($comment));
            }
        }
        Notifier::commented($comment);

        return $comment;
    }

    public static function update(Comment $comment, string $body): void
    {
        if ($comment->body === $body) {
            return;
        }
        CommentRevision::create(['comment_id' => $comment->id, 'user_id' => auth()->id(), 'body' => $comment->body]);
        $comment->update(['body' => $body, 'edited_at' => now()]);
    }
}
