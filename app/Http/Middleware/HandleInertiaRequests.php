<?php

namespace App\Http\Middleware;

use App\Models\Conversation;
use App\Models\Friendship;
use App\Models\Game;
use App\Models\User;
use App\Services\ConversationService;
use App\Services\FeedbackService;
use App\Services\PartyService;
use App\Services\SessionService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(
        private readonly ConversationService $conversationService,
        private readonly SessionService $sessionService,
        private readonly FeedbackService $feedbackService,
        private readonly PartyService $partyService
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        if (! $user) {
            return [
                ...parent::share($request),
                'auth' => [
                    'user' => null,
                ],
                'flash' => [
                    'success' => fn () => $request->session()->get('success'),
                    'error' => fn () => $request->session()->get('error'),
                    'status' => fn () => $request->session()->get('status'),
                ],
            ];
        }

        $routeConversation = $request->route('conversation');
        $currentChatId = $routeConversation instanceof Conversation
            ? $routeConversation->id
            : (is_numeric($routeConversation) ? (int) $routeConversation : null);

        $sidebar = $this->conversationService->getSidebarConversations($user, $currentChatId);
        $activeQueue = $user->matchQueue()->with(['game:id,name', 'rank:id,name'])->first();
        $partyData = $this->partyService->getSidebarPartyData($user);
        $blockedRelationIds = $user->blockedRelationUserIds();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => [
                    ...$user->only(['id', 'name', 'email', 'role', 'status']),
                    'effective_status' => $user->effectiveStatus(),
                    'reputation_score' => (int) ($user->reputation_score ?? User::REPUTATION_DEFAULT),
                    'reputation_tier' => $user->reputationTier(),
                ],
                'role' => $user->role,
                'activeSessionsCount' => $this->sessionService->countActiveSessions($user),
                'blockedUserIds' => $user->blocks()->pluck('blocked_id')->values(),
                'mute' => $user->isMuted() ? [
                    'until' => $user->muted_until?->toIso8601String(),
                    'reason' => $user->mute_reason,
                ] : null,
                'reportBan' => $user->isReportBanned() ? [
                    'until' => $user->report_banned_until?->toIso8601String(),
                    'reason' => $user->report_ban_reason,
                ] : null,
                'unacknowledgedWarnings' => $user->warnings()
                    ->unacknowledged()
                    ->latest()
                    ->get(['id', 'reason', 'report_id', 'created_at']),
                'pendingFeedbackPrompt' => $user->status === User::STATUS_DND
                    ? null
                    : $this->feedbackService->getPendingPromptForUser($user),
                'games' => fn () => Game::with('ranks')->orderBy('name')->get(),
                'gameAccounts' => $user->gameAccounts()->with(['game.ranks', 'rank'])->get(),
                'activeLobby' => $sidebar['activeLobby'],
                'conversations' => $sidebar['conversations'],
                'reportChats' => $sidebar['reportChats'],
                'reportChatsTotal' => $sidebar['reportChatsTotal'],
                'activeQueue' => $activeQueue ? [
                    'id' => $activeQueue->id,
                    'party_id' => $activeQueue->party_id,
                    'game_account_id' => $activeQueue->game_account_id,
                    'game_name' => $activeQueue->game?->name,
                    'rank_name' => $activeQueue->rank?->name,
                    'mood' => $activeQueue->mood,
                    'language' => $activeQueue->language,
                    'lobby_size' => $activeQueue->lobby_size,
                    'mic_required' => $activeQueue->mic_required,
                    'reputation_pool' => $activeQueue->reputation_pool,
                    'strict_rank' => (bool) $activeQueue->strict_rank,
                    'created_at' => $activeQueue->created_at?->toIso8601String(),
                ] : null,
                'activeParty' => $partyData['activeParty'],
                'partyInvites' => $partyData['partyInvites'],
                'friends' => $user->getFriendsList(),
                'pendingRequests' => $user->receivedFriendships()
                    ->where('status', Friendship::STATUS_PENDING)
                    ->when(
                        count($blockedRelationIds) > 0,
                        fn ($q) => $q->whereNotIn('user_id', $blockedRelationIds)
                    )
                    ->with('user:id,name')
                    ->get()
                    ->map(fn (Friendship $req) => [
                        'id' => $req->id,
                        'user' => $req->user?->only(['id', 'name']),
                    ]),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
            ],
        ];
    }
}
