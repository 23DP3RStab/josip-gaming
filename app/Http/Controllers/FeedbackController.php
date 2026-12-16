<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBatchFeedbackRequest;
use App\Http\Requests\StoreFeedbackRequest;
use App\Models\Conversation;
use App\Models\User;
use App\Services\ConversationService;
use App\Services\FeedbackService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FeedbackController extends Controller
{
    public function __construct(
        private readonly FeedbackService $feedbackService,
        private readonly ConversationService $conversationService
    ) {}

    public function store(StoreFeedbackRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $recipient = User::findOrFail($validated['recipient_id']);
        $conversation = Conversation::findOrFail($validated['conversation_id']);

        $result = $this->feedbackService->submit(
            $request->user(),
            $recipient,
            $conversation,
            (int) $validated['rating'],
            $validated['tags'] ?? [],
            $validated['comment'] ?? null
        );

        $message = $result['updated']
            ? "Updated feedback for {$recipient->name}."
            : "Feedback submitted for {$recipient->name}.";

        return back()->with('success', $message);
    }

    public function storeBatch(StoreBatchFeedbackRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $conversation = Conversation::findOrFail($validated['conversation_id']);
        $leaveAfter = $request->boolean('leave_after');

        if ($leaveAfter) {
            Gate::authorize('leave', $conversation);
        }

        $count = $this->feedbackService->submitBatch(
            $request->user(),
            $conversation,
            $validated['ratings']
        );

        if ($leaveAfter) {
            $this->conversationService->leave($conversation, $request->user());

            $message = $count === 1
                ? 'Feedback submitted for 1 teammate.'
                : "Feedback submitted for {$count} teammates.";

            return redirect()->route('dashboard')->with('success', $message);
        }

        $message = $count === 1
            ? 'Feedback submitted for 1 teammate.'
            : "Feedback submitted for {$count} teammates.";

        return back()->with('success', $message);
    }

    public function dismissPrompt(Request $request, Conversation $conversation): RedirectResponse
    {
        abort_unless(
            in_array($conversation->type, [Conversation::TYPE_LOBBY, Conversation::TYPE_GROUP], true)
                && $conversation->hasParticipant($request->user()),
            403
        );

        $this->feedbackService->dismissPrompt($request->user(), $conversation);

        return back();
    }

    public function snoozePrompt(Request $request, Conversation $conversation): RedirectResponse
    {
        abort_unless(
            in_array($conversation->type, [Conversation::TYPE_LOBBY, Conversation::TYPE_GROUP], true)
                && $conversation->hasParticipant($request->user()),
            403
        );

        $this->feedbackService->snoozePrompt($request->user(), $conversation);

        return back();
    }
}
