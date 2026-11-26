<?php

namespace App\Http\Controllers;

use App\Http\Requests\JoinQueueRequest;
use App\Services\MatchmakingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MatchmakingController extends Controller
{
    public function __construct(
        private readonly MatchmakingService $matchmakingService
    ) {}

    public function status(Request $request): JsonResponse
    {
        return response()->json(
            $this->matchmakingService->getStatus($request->user())
        );
    }

    public function join(JoinQueueRequest $request): RedirectResponse
    {
        $lobby = $this->matchmakingService->joinQueue(
            $request->user(),
            $request->validated()
        );

        if ($lobby) {
            return redirect()->route('chat.show', $lobby);
        }

        return back();
    }

    public function leave(Request $request): RedirectResponse
    {
        $this->matchmakingService->leaveQueue($request->user());

        return back();
    }
}
