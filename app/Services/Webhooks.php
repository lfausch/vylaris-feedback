<?php

namespace App\Services;

use App\Jobs\DeliverWebhook;
use App\Models\ChangelogEntry;
use App\Models\Comment;
use App\Models\Feedback;
use App\Models\Project;
use App\Models\RoadmapItem;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use App\Support\SafeUrl;
use App\Support\Settings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class Webhooks
{
    public const EVENTS = ['feedback.created', 'feedback.updated', 'feedback.voted', 'feedback.status_changed', 'comment.created', 'roadmap.created', 'roadmap.updated', 'changelog.published'];

    public const MAX_ATTEMPTS = 5;

    private const BACKOFF = [1 => 60, 2 => 300, 3 => 1800, 4 => 7200];

    public static function feedback(Feedback $f): array
    {
        $f->loadMissing('status', 'category', 'board');

        return [
            'id' => $f->number, 'type' => $f->type, 'title' => $f->title, 'body' => $f->body,
            'status' => $f->status?->name, 'category' => $f->category?->name, 'board' => $f->board?->slug,
            'votes' => $f->votes_count, 'comments' => $f->comments_count, 'created_at' => $f->created_at?->toIso8601String(),
            'url' => route('portal.feedback.show', [$f->project, $f->number]),
        ];
    }

    public static function comment(Comment $c): array
    {
        return ['id' => $c->id, 'feedback_id' => $c->feedback->number, 'parent_id' => $c->parent_id, 'body' => $c->body,
            'author' => $c->user?->name, 'official' => $c->is_official, 'created_at' => $c->created_at->toIso8601String()];
    }

    public static function roadmap(RoadmapItem $i): array
    {
        return ['id' => $i->id, 'title' => $i->title, 'description' => $i->description, 'column' => $i->column?->name,
            'start_date' => $i->start_date?->toDateString(), 'end_date' => $i->end_date?->toDateString(), 'visibility' => $i->visibility];
    }

    public static function changelog(ChangelogEntry $e): array
    {
        return ['id' => $e->id, 'title' => $e->title, 'body' => $e->body, 'version' => $e->version, 'category' => $e->category,
            'published_at' => $e->published_at?->toIso8601String(), 'url' => route('portal.changelog.show', [$e->project, $e->id])];
    }

    public static function dispatch(Project $project, string $event, array $data): void
    {
        foreach (Webhook::where('project_id', $project->id)->where('active', true)->get() as $hook) {
            if (! in_array($event, $hook->events ?? [], true)) {
                continue;
            }
            $delivery = WebhookDelivery::create([
                'webhook_id' => $hook->id,
                'uuid' => (string) Str::uuid(),
                'event' => $event,
                'payload' => json_encode(['event' => $event, 'project' => $project->slug, 'created_at' => now()->toIso8601String(), 'data' => $data], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'next_attempt_at' => now(),
            ]);
            DeliverWebhook::dispatch($delivery->id);
        }
    }

    public static function signature(string $payload, string $secret, int $timestamp): string
    {
        return 'sha256='.hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
    }

    /** Ein Zustellversuch. */
    public static function deliver(WebhookDelivery $delivery): void
    {
        // Atomar reservieren, damit Queue und Wiederholungslauf nicht doppelt senden.
        $claimed = WebhookDelivery::whereKey($delivery->id)->where('status', 'pending')->where('attempts', $delivery->attempts)
            ->update(['attempts' => $delivery->attempts + 1, 'next_attempt_at' => now()->addMinutes(5)]);
        if (! $claimed) {
            return;
        }
        $delivery->refresh();
        $hook = $delivery->webhook;
        $code = null;
        $body = null;
        $allowPrivate = Settings::get('webhooks.allow_private') === '1';
        $target = SafeUrl::resolve($hook->url, $allowPrivate);

        if (! $target) {
            $body = __('Zieladresse ist nicht erlaubt.');
        } else {
            $timestamp = now()->getTimestamp();
            try {
                [$host, $port, $ip] = $target;
                $response = Http::withOptions(['allow_redirects' => false, 'curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"]]])
                    ->timeout(8)->connectTimeout(5)
                    ->withHeaders([
                        'User-Agent' => 'VylarisFeedback-Webhook',
                        'X-VF-Event' => $delivery->event,
                        'X-VF-Delivery' => $delivery->uuid,
                        'X-VF-Timestamp' => (string) $timestamp,
                        'X-VF-Signature' => self::signature($delivery->payload, $hook->secret, $timestamp),
                    ])
                    ->withBody($delivery->payload, 'application/json')
                    ->post($hook->url);
                $code = $response->status();
                $body = mb_substr(mb_scrub($response->body()), 0, 1000);
            } catch (Throwable $e) {
                $body = mb_substr($e->getMessage(), 0, 1000);
            }
        }

        $ok = $code !== null && $code >= 200 && $code < 300;
        $final = $ok || $delivery->attempts >= self::MAX_ATTEMPTS;
        $delivery->update([
            'status' => $ok ? 'ok' : ($final ? 'failed' : 'pending'),
            'response_code' => $code,
            'response' => $body,
            'next_attempt_at' => $final ? null : now()->addSeconds(self::BACKOFF[$delivery->attempts] ?? 7200),
        ]);
    }
}
