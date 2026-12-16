<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\ModerationAction;
use App\Models\Report;
use App\Models\ReputationEvent;
use App\Models\User;
use App\Models\UserWarning;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReportService
{
    public function __construct(
        private readonly ReputationService $reputationService
    ) {}

    private const OUTCOME_LABELS = [
        Report::ACTION_DISMISSED => 'Dismissed (no action taken)',
        Report::ACTION_FAKE_REPORT => 'Dismissed (false report)',
        Report::ACTION_WARNING => 'Warning issued',
        Report::ACTION_MUTE => 'Chat muted',
        Report::ACTION_TEMP_BAN => 'Temporary ban issued',
        Report::ACTION_PERM_BAN => 'Permanent ban issued',
    ];

    /**
     * Create a report, capture an immutable evidence snapshot, and open a numbered support chat.
     *
     * @param  array{
     *     reported_id: int,
     *     conversation_id?: ?int,
     *     reported_message_id?: ?int,
     *     reason: string,
     *     details?: ?string
     * }  $validated
     */
    public function createReportWithChat(User $reporter, array $validated): Report
    {
        return DB::transaction(function () use ($reporter, $validated): Report {
            $reportedMessageId = $validated['reported_message_id'] ?? null;
            $conversationId = $validated['conversation_id'] ?? null;
            $reportedMessage = null;

            if ($reportedMessageId !== null) {
                $reportedMessage = Message::find($reportedMessageId);
                if ($reportedMessage && $conversationId === null) {
                    $conversationId = $reportedMessage->conversation_id;
                }
            }

            $evidenceSnapshot = $this->captureEvidenceSnapshot($conversationId, $reportedMessageId);

            $report = Report::create([
                'reporter_id' => $reporter->id,
                'reported_id' => $validated['reported_id'],
                'conversation_id' => $conversationId,
                'reported_message_id' => $reportedMessageId,
                'reason' => $validated['reason'],
                'details' => $validated['details'] ?? null,
                'evidence_snapshot' => $evidenceSnapshot,
                'status' => Report::STATUS_PENDING,
            ]);

            $reported = User::findOrFail($validated['reported_id']);

            $conversation = Conversation::create([
                'type' => Conversation::TYPE_REPORT,
                'game_name' => "Report #{$report->id}",
                'status' => Conversation::STATUS_ACTIVE,
            ]);

            $report->update([
                'report_conversation_id' => $conversation->id,
            ]);

            $conversation->users()->attach($reporter->id, [
                'last_read_at' => now(),
            ]);

            $summaryLines = [
                "Report #{$report->id} opened regarding {$reported->name}.",
                "Reason: {$report->reason}",
            ];

            if ($reportedMessage) {
                $excerpt = Str::limit($reportedMessage->message_text, 160);
                $summaryLines[] = "Reported message: \"{$excerpt}\"";
            }

            if (! empty($report->details)) {
                $summaryLines[] = "Details: {$report->details}";
            }

            $conversation->messages()->create([
                'user_id' => $reporter->id,
                'message_text' => implode("\n", $summaryLines),
                'is_system' => true,
            ]);

            return $report->load('reportConversation');
        });
    }

    /**
     * Resolve a report, execute punishment + audit log, and lock its support chat.
     *
     * @param  array{
     *     action: string,
     *     duration_hours?: ?int,
     *     duration_days?: ?int,
     *     punishment_reason?: ?string,
     *     resolution_note?: ?string,
     *     reporter_message?: ?string
     * }  $validated
     */
    public function resolveReport(Report $report, User $admin, array $validated): Report
    {
        if ($report->status === Report::STATUS_RESOLVED) {
            return $report;
        }

        $action = $validated['action'];
        $reported = $report->reported;
        $isPunishment = in_array($action, Report::PENALTY_ACTIONS, true);

        if ($isPunishment && $reported) {
            if ($reported->id === $admin->id || $reported->isAdmin()) {
                throw ValidationException::withMessages([
                    'action' => 'Punishment actions cannot be applied to administrator accounts.',
                ]);
            }
        }

        return DB::transaction(function () use ($report, $admin, $reported, $action, $validated): Report {
            $punishmentReason = trim((string) ($validated['punishment_reason'] ?? '')) ?: $report->reason;

            if ($reported) {
                match ($action) {
                    Report::ACTION_WARNING => $this->issueWarning($reported, $admin, $report, $punishmentReason),
                    Report::ACTION_MUTE => $this->issueMute(
                        $reported,
                        $admin,
                        $report,
                        (int) ($validated['duration_hours'] ?? 24),
                        $punishmentReason
                    ),
                    Report::ACTION_TEMP_BAN => $this->issueTempBan(
                        $reported,
                        $admin,
                        $report,
                        (int) ($validated['duration_days'] ?? 7),
                        $punishmentReason
                    ),
                    Report::ACTION_PERM_BAN => $this->issuePermBan($reported, $admin, $report, $punishmentReason),
                    default => null,
                };
            }

            $reporterMessage = isset($validated['reporter_message']) && trim((string) $validated['reporter_message']) !== ''
                ? trim((string) $validated['reporter_message'])
                : null;

            $resolutionNote = isset($validated['resolution_note']) && trim((string) $validated['resolution_note']) !== ''
                ? trim((string) $validated['resolution_note'])
                : null;

            $report->update([
                'status' => Report::STATUS_RESOLVED,
                'resolution_action' => $action,
                'resolution_note' => $resolutionNote,
                'reporter_message' => $reporterMessage,
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ]);

            $reporter = $report->reporter;
            if ($reporter) {
                if (in_array($action, Report::PENALTY_ACTIONS, true)) {
                    $this->reputationService->adjust(
                        $reporter,
                        ReputationService::DELTA_REPORT_UPHELD,
                        ReputationEvent::TYPE_REPORT_UPHELD,
                        $admin,
                        $report,
                        "Upheld report #{$report->id}"
                    );
                } elseif ($action === Report::ACTION_FAKE_REPORT) {
                    $this->reputationService->adjust(
                        $reporter,
                        ReputationService::DELTA_FAKE_REPORT,
                        ReputationEvent::TYPE_FAKE_REPORT,
                        $admin,
                        $report,
                        "False report #{$report->id}"
                    );

                    $manualReportBanDays = isset($validated['report_ban_days'])
                        ? (int) $validated['report_ban_days']
                        : null;

                    if ($manualReportBanDays !== null && $manualReportBanDays > 0 && ! $reporter->isAdmin()) {
                        $banReason = $reporterMessage ?: "False report #{$report->id}";
                        $this->reputationService->applyReportBan(
                            $reporter,
                            $manualReportBanDays,
                            $banReason,
                            $admin,
                            $report
                        );
                    } else {
                        $this->reputationService->applyAutoReportBanIfNeeded($reporter, $admin, $report);
                    }
                }
            }

            $conversation = $report->reportConversation;
            if ($conversation) {
                $conversation->users()->syncWithoutDetaching([
                    $admin->id => ['last_read_at' => now()],
                ]);

                $outcomeLabel = self::OUTCOME_LABELS[$action] ?? 'Resolved';
                $lines = ["Report #{$report->id} resolved — Outcome: {$outcomeLabel}."];

                if ($reporterMessage !== null) {
                    $lines[] = "Admin note: {$reporterMessage}";
                }

                $conversation->messages()->create([
                    'user_id' => $admin->id,
                    'message_text' => implode("\n", $lines),
                    'is_system' => true,
                ]);

                $conversation->update([
                    'status' => Conversation::STATUS_CLOSED,
                ]);
            }

            return $report->refresh();
        });
    }

    /**
     * Capture an immutable message snapshot for admin review (survives lobby deletion).
     *
     * @return ?array<string, mixed>
     */
    private function captureEvidenceSnapshot(?int $conversationId, ?int $reportedMessageId): ?array
    {
        if ($conversationId === null) {
            return null;
        }

        $conversation = Conversation::find($conversationId);
        if (! $conversation) {
            return null;
        }

        if ($reportedMessageId !== null) {
            $before = $conversation->messages()
                ->where('id', '<', $reportedMessageId)
                ->with('user:id,name,role')
                ->orderByDesc('id')
                ->limit(5)
                ->get()
                ->reverse()
                ->values();

            $pinned = $conversation->messages()
                ->where('id', $reportedMessageId)
                ->with('user:id,name,role')
                ->get();

            $after = $conversation->messages()
                ->where('id', '>', $reportedMessageId)
                ->with('user:id,name,role')
                ->orderBy('id')
                ->limit(5)
                ->get();

            $messages = $before->concat($pinned)->concat($after);
        } else {
            $messages = $conversation->messages()
                ->with('user:id,name,role')
                ->orderByDesc('id')
                ->limit(15)
                ->get()
                ->reverse()
                ->values();
        }

        return [
            'conversation_type' => $conversation->type,
            'conversation_name' => $conversation->game_name,
            'captured_at' => now()->toIso8601String(),
            'reported_message_id' => $reportedMessageId,
            'messages' => $messages->map(fn (Message $m) => [
                'id' => $m->id,
                'user_id' => $m->user_id,
                'user_name' => $m->user?->name ?? 'Unknown',
                'message_text' => $m->message_text,
                'is_system' => (bool) $m->is_system,
                'is_reported' => $reportedMessageId !== null && $m->id === $reportedMessageId,
                'created_at' => $m->created_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }

    private function issueWarning(User $reported, User $admin, Report $report, string $reason): void
    {
        UserWarning::create([
            'user_id' => $reported->id,
            'issued_by' => $admin->id,
            'report_id' => $report->id,
            'reason' => $reason,
        ]);

        ModerationAction::create([
            'user_id' => $reported->id,
            'admin_id' => $admin->id,
            'report_id' => $report->id,
            'action' => ModerationAction::ACTION_WARNING,
            'reason' => $reason,
        ]);

        $this->reputationService->adjust(
            $reported,
            ReputationService::DELTA_WARNING,
            ReputationEvent::TYPE_PENALTY_WARNING,
            $admin,
            $report,
            $reason
        );
    }

    private function issueMute(User $reported, User $admin, Report $report, int $hours, string $reason): void
    {
        $reported->mute($hours, $reason);

        ModerationAction::create([
            'user_id' => $reported->id,
            'admin_id' => $admin->id,
            'report_id' => $report->id,
            'action' => ModerationAction::ACTION_MUTE,
            'duration_hours' => $hours,
            'reason' => $reason,
        ]);

        $this->reputationService->adjust(
            $reported,
            ReputationService::DELTA_MUTE,
            ReputationEvent::TYPE_PENALTY_MUTE,
            $admin,
            $report,
            $reason
        );
    }

    private function issueTempBan(User $reported, User $admin, Report $report, int $days, string $reason): void
    {
        $reported->ban($days, $reason);

        ModerationAction::create([
            'user_id' => $reported->id,
            'admin_id' => $admin->id,
            'report_id' => $report->id,
            'action' => ModerationAction::ACTION_TEMP_BAN,
            'duration_days' => $days,
            'reason' => $reason,
        ]);

        $this->reputationService->adjust(
            $reported,
            ReputationService::DELTA_TEMP_BAN,
            ReputationEvent::TYPE_PENALTY_TEMP_BAN,
            $admin,
            $report,
            $reason
        );
    }

    private function issuePermBan(User $reported, User $admin, Report $report, string $reason): void
    {
        $reported->permanentBan($reason);

        ModerationAction::create([
            'user_id' => $reported->id,
            'admin_id' => $admin->id,
            'report_id' => $report->id,
            'action' => ModerationAction::ACTION_PERM_BAN,
            'reason' => $reason,
        ]);

        $this->reputationService->dropToZero(
            $reported,
            ReputationEvent::TYPE_PENALTY_PERM_BAN,
            $admin,
            $report,
            $reason
        );
    }
}
