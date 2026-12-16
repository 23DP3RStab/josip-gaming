<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\ReputationEvent;
use App\Models\User;
use App\Models\UserFeedback;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FeedbackService
{
    public function __construct(
        private readonly ReputationService $reputationService
    ) {}

    /**
     * Create or update match-gated feedback from $giver to $recipient within $conversation.
     *
     * @param  list<string>  $tags
     * @return array{feedback: UserFeedback, updated: bool}
     */
    public function submit(
        User $giver,
        User $recipient,
        Conversation $conversation,
        int $rating,
        array $tags = [],
        ?string $comment = null
    ): array {
        $normalizedTags = array_values(array_unique(array_slice($tags, 0, 3)));
        $cleanComment = $comment !== null && trim($comment) !== '' ? trim($comment) : null;

        return DB::transaction(function () use (
            $giver,
            $recipient,
            $conversation,
            $rating,
            $normalizedTags,
            $cleanComment
        ): array {
            $magnitude = $giver->feedbackWeight($rating);

            if ($magnitude <= 0) {
                throw ValidationException::withMessages([
                    'rating' => 'Players in Low Trust standing cannot submit negative feedback.',
                ]);
            }

            $signedWeight = $rating > 0 ? $magnitude : -$magnitude;

            $existing = UserFeedback::query()
                ->where('giver_id', $giver->id)
                ->where('recipient_id', $recipient->id)
                ->where('conversation_id', $conversation->id)
                ->lockForUpdate()
                ->first();

            $reason = $this->formatReason($normalizedTags);

            if ($existing) {
                $previousWeight = (int) $existing->weight;
                $netDelta = $signedWeight - $previousWeight;

                $existing->update([
                    'rating' => $rating,
                    'weight' => $signedWeight,
                    'tags' => $normalizedTags,
                    'comment' => $cleanComment,
                ]);

                if ($netDelta !== 0) {
                    $this->reputationService->adjust(
                        $recipient,
                        $netDelta,
                        ReputationEvent::TYPE_FEEDBACK_UPDATED,
                        $giver,
                        null,
                        $reason
                    );
                }

                return [
                    'feedback' => $existing->refresh(),
                    'updated' => true,
                ];
            }

            // Enforce 7-day per-target cooldown across other conversations
            $recentOther = UserFeedback::query()
                ->where('giver_id', $giver->id)
                ->where('recipient_id', $recipient->id)
                ->where('created_at', '>=', now()->subDays(UserFeedback::COOLDOWN_DAYS))
                ->latest('created_at')
                ->first();

            if ($recentOther) {
                $availableAt = Carbon::parse($recentOther->created_at)
                    ->addDays(UserFeedback::COOLDOWN_DAYS)
                    ->format('Y-m-d');

                throw ValidationException::withMessages([
                    'recipient_id' => "You have already rated this player recently. You can rate them again in a new match after {$availableAt}.",
                ]);
            }

            $feedback = UserFeedback::create([
                'giver_id' => $giver->id,
                'recipient_id' => $recipient->id,
                'conversation_id' => $conversation->id,
                'rating' => $rating,
                'weight' => $signedWeight,
                'tags' => $normalizedTags,
                'comment' => $cleanComment,
            ]);

            $this->reputationService->adjust(
                $recipient,
                $signedWeight,
                $rating > 0 ? ReputationEvent::TYPE_FEEDBACK_POSITIVE : ReputationEvent::TYPE_FEEDBACK_NEGATIVE,
                $giver,
                null,
                $reason
            );

            return [
                'feedback' => $feedback,
                'updated' => false,
            ];
        });
    }

    /**
     * Submit feedback for one or more teammates in a single conversation transactionally,
     * and mark the post-match prompt as completed for the giver.
     *
     * @param  list<array{recipient_id: int, rating: int, tags?: list<string>, comment?: ?string}>  $ratings
     */
    public function submitBatch(User $giver, Conversation $conversation, array $ratings): int
    {
        return DB::transaction(function () use ($giver, $conversation, $ratings): int {
            $seenRecipients = [];
            $submittedCount = 0;

            foreach ($ratings as $entry) {
                $recipientId = (int) $entry['recipient_id'];
                if (isset($seenRecipients[$recipientId])) {
                    continue;
                }
                $seenRecipients[$recipientId] = true;

                $recipient = User::findOrFail($recipientId);

                $this->submit(
                    $giver,
                    $recipient,
                    $conversation,
                    (int) $entry['rating'],
                    $entry['tags'] ?? [],
                    $entry['comment'] ?? null
                );

                $submittedCount++;
            }

            $this->dismissPrompt($giver, $conversation);

            return $submittedCount;
        });
    }

    public function dismissPrompt(User $user, Conversation $conversation): void
    {
        $conversation->users()->updateExistingPivot($user->id, [
            'feedback_prompt_dismissed_at' => now(),
            'feedback_prompt_snoozed_until' => null,
        ]);
    }

    public function snoozePrompt(User $user, Conversation $conversation): void
    {
        $conversation->users()->updateExistingPivot($user->id, [
            'feedback_prompt_snoozed_until' => now()->addMinutes(UserFeedback::PROMPT_SNOOZE_MINUTES),
        ]);
    }

    /**
     * Return the single most recent lobby or promoted group conversation ready
     * for an automatic post-match teammate feedback prompt, or null if none qualify.
     *
     * @return ?array{
     *     conversation_id: int,
     *     game_name: ?string,
     *     type: string,
     *     is_expired: bool,
     *     created_at: ?string,
     *     teammates: list<array{id: int, name: string, reputation_score: int, reputation_tier: string}>
     * }
     */
    public function getPendingPromptForUser(User $user): ?array
    {
        $now = now();
        $delayCutoff = $now->copy()->subMinutes(UserFeedback::PROMPT_DELAY_MINUTES);
        $maxAgeCutoff = $now->copy()->subHours(UserFeedback::PROMPT_MAX_AGE_HOURS);

        $candidates = $user->conversations()
            ->whereIn('conversations.type', [Conversation::TYPE_LOBBY, Conversation::TYPE_GROUP])
            ->wherePivotNull('feedback_prompt_dismissed_at')
            ->where(function ($query) use ($now): void {
                $query->whereNull('conversation_user.feedback_prompt_snoozed_until')
                    ->orWhere('conversation_user.feedback_prompt_snoozed_until', '<=', $now);
            })
            ->where('conversations.created_at', '<=', $delayCutoff)
            ->where('conversations.created_at', '>=', $maxAgeCutoff)
            ->orderByDesc('conversations.created_at')
            ->with(['users:id,name,reputation_score'])
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        $candidateIds = $candidates->pluck('id')->all();
        $cooldownCutoff = $now->copy()->subDays(UserFeedback::COOLDOWN_DAYS);

        $existingFeedback = UserFeedback::query()
            ->where('giver_id', $user->id)
            ->where(function ($query) use ($candidateIds, $cooldownCutoff): void {
                $query->whereIn('conversation_id', $candidateIds)
                    ->orWhere('created_at', '>=', $cooldownCutoff);
            })
            ->get(['recipient_id', 'conversation_id', 'created_at']);

        $ratedInConversation = [];
        $onCooldownRecipients = [];

        foreach ($existingFeedback as $row) {
            if ($row->conversation_id !== null) {
                $ratedInConversation[(int) $row->conversation_id][(int) $row->recipient_id] = true;
            }
            if ($row->created_at !== null && Carbon::parse($row->created_at)->gte($cooldownCutoff)) {
                $onCooldownRecipients[(int) $row->recipient_id] = true;
            }
        }

        foreach ($candidates as $conversation) {
            $eligibleTeammates = $conversation->users
                ->filter(function (User $participant) use ($user, $conversation, $ratedInConversation, $onCooldownRecipients): bool {
                    if ($participant->id === $user->id) {
                        return false;
                    }

                    if (isset($ratedInConversation[$conversation->id][$participant->id])) {
                        return false;
                    }

                    return ! isset($onCooldownRecipients[$participant->id]);
                })
                ->map(fn (User $participant): array => [
                    'id' => $participant->id,
                    'name' => $participant->name,
                    'reputation_score' => (int) ($participant->reputation_score ?? User::REPUTATION_DEFAULT),
                    'reputation_tier' => $participant->reputationTier(),
                ])
                ->values()
                ->all();

            if (count($eligibleTeammates) > 0) {
                return [
                    'conversation_id' => $conversation->id,
                    'game_name' => $conversation->game_name,
                    'type' => $conversation->type,
                    'is_expired' => $conversation->isExpired(),
                    'created_at' => $conversation->created_at?->toIso8601String(),
                    'teammates' => $eligibleTeammates,
                ];
            }
        }

        return null;
    }

    /**
     * Build anonymized aggregate feedback summary for a player (or admin view).
     *
     * @return array{
     *     positive_count: int,
     *     negative_count: int,
     *     total_count: int,
     *     positive_rate: ?float,
     *     top_tags: list<array{tag: string, count: int, sentiment: string}>
     * }
     */
    public function getSummaryForUser(User $user): array
    {
        $rows = $user->feedbackReceived()->get(['rating', 'tags']);

        $positive = $rows->where('rating', UserFeedback::RATING_POSITIVE)->count();
        $negative = $rows->where('rating', UserFeedback::RATING_NEGATIVE)->count();
        $total = $positive + $negative;

        /** @var array<string, int> $tagCounts */
        $tagCounts = [];
        foreach ($rows as $row) {
            foreach ((array) ($row->tags ?? []) as $tag) {
                if (is_string($tag) && $tag !== '') {
                    $tagCounts[$tag] = ($tagCounts[$tag] ?? 0) + 1;
                }
            }
        }

        arsort($tagCounts);
        $topTags = [];
        foreach (array_slice($tagCounts, 0, 6, true) as $tag => $count) {
            $topTags[] = [
                'tag' => $tag,
                'count' => $count,
                'sentiment' => in_array($tag, UserFeedback::POSITIVE_TAGS, true) ? 'positive' : 'negative',
            ];
        }

        return [
            'positive_count' => $positive,
            'negative_count' => $negative,
            'total_count' => $total,
            'positive_rate' => $total > 0 ? round(($positive / $total) * 100, 1) : null,
            'top_tags' => $topTags,
        ];
    }

    /**
     * @param  list<string>  $tags
     */
    private function formatReason(array $tags): ?string
    {
        if (count($tags) === 0) {
            return null;
        }

        $labels = array_map(
            static fn (string $tag): string => ucwords(str_replace('_', ' ', $tag)),
            $tags
        );

        return implode(', ', $labels);
    }
}
