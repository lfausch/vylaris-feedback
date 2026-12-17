<?php

namespace App\Services;

use App\Models\Feedback;
use App\Models\FeedbackVote;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

class Votes
{
    /** Kennung anonymer Besucher; es wird keine IP-Adresse gespeichert. */
    public static function anonymousHash(string $ip, string $userAgent): string
    {
        return hash_hmac('sha256', $ip.'|'.$userAgent, (string) config('app.key'));
    }

    public static function has(Feedback $feedback, ?User $user, ?string $hash = null): bool
    {
        if (! $user && ! $hash) {
            return false;
        }

        return $feedback->votes()->where($user ? ['user_id' => $user->id] : ['voter_hash' => $hash])->exists();
    }

    public static function add(Feedback $feedback, ?User $user, ?string $hash = null): void
    {
        try {
            FeedbackVote::create(['feedback_id' => $feedback->id, 'user_id' => $user?->id, 'voter_hash' => $user ? null : $hash]);
        } catch (UniqueConstraintViolationException) {
            return;
        }
        self::sync($feedback);
    }

    public static function toggle(Feedback $feedback, ?User $user, ?string $hash = null): bool
    {
        if (self::has($feedback, $user, $hash)) {
            $feedback->votes()->where($user ? ['user_id' => $user->id] : ['voter_hash' => $hash])->delete();
            self::sync($feedback);
            $voted = false;
        } else {
            self::add($feedback, $user, $hash);
            if ($user) {
                FeedbackService::subscribe($feedback, $user);
            }
            $voted = true;
        }
        if ($feedback->approved) {
            Webhooks::dispatch($feedback->project, 'feedback.voted', Webhooks::feedback($feedback->refresh()) + ['voted' => $voted]);
        }

        return $voted;
    }

    private static function sync(Feedback $feedback): void
    {
        $count = $feedback->votes()->count();
        Feedback::whereKey($feedback->id)->update(['votes_count' => $count]);
        $feedback->votes_count = $count;
    }
}
