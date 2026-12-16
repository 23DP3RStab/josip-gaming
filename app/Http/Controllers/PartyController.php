<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreatePartyFromChatRequest;
use App\Http\Requests\InviteToPartyRequest;
use App\Http\Requests\UpdatePartyAccountRequest;
use App\Http\Requests\UpdatePartyFiltersRequest;
use App\Models\Conversation;
use App\Models\MatchParty;
use App\Models\User;
use App\Services\PartyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PartyController extends Controller
{
    public function __construct(
        private readonly PartyService $partyService
    ) {}

    public function searchPlayers(Request $request): JsonResponse
    {
        return response()->json(
            $this->partyService->searchInviteCandidates(
                $request->user(),
                (string) $request->query('query', '')
            )
        );
    }

    public function invite(InviteToPartyRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $invitee = User::findOrFail($validated['user_id']);

        $this->partyService->invitePlayer($request->user(), $invitee, $validated);

        return back()->with('success', "Invited {$invitee->name} to your matchmaking party.");
    }

    public function createFromChat(CreatePartyFromChatRequest $request, Conversation $conversation): RedirectResponse
    {
        $result = $this->partyService->createFromConversation(
            $request->user(),
            $conversation,
            $request->validated()
        );

        $count = $result['invited_count'];
        $message = $count === 1
            ? 'Matchmaking party created — invited 1 teammate from chat.'
            : "Matchmaking party created — invited {$count} teammates from chat.";

        if (count($result['skipped_names']) > 0) {
            $skipped = implode(', ', $result['skipped_names']);
            $message .= " Unavailable: {$skipped}.";
        }

        return back()->with('success', $message);
    }

    public function accept(Request $request, MatchParty $party): RedirectResponse
    {
        $this->partyService->acceptInvite($request->user(), $party);

        return back()->with('success', 'Joined matchmaking party.');
    }

    public function decline(Request $request, MatchParty $party): RedirectResponse
    {
        $this->partyService->declineInvite($request->user(), $party);

        return back();
    }

    public function updateFilters(UpdatePartyFiltersRequest $request): RedirectResponse
    {
        $this->partyService->updateFilters($request->user(), $request->validated());

        return back();
    }

    public function updateAccount(UpdatePartyAccountRequest $request): RedirectResponse
    {
        $this->partyService->updateMemberAccount(
            $request->user(),
            $request->integer('game_account_id')
        );

        return back();
    }

    public function toggleReady(Request $request): RedirectResponse
    {
        $this->partyService->toggleReady($request->user());

        return back();
    }

    public function kick(Request $request, User $user): RedirectResponse
    {
        $this->partyService->kickMember($request->user(), $user);

        return back();
    }

    public function leave(Request $request): RedirectResponse
    {
        $this->partyService->leaveParty($request->user());

        return back();
    }

    public function startSearch(Request $request): RedirectResponse
    {
        $lobby = $this->partyService->startSearch($request->user());

        if ($lobby) {
            return redirect()->route('chat.show', $lobby);
        }

        return back();
    }
}
