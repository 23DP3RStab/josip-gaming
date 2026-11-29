<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserHistoryService;
use Inertia\Inertia;
use Inertia\Response;

class UserHistoryController extends Controller
{
    public function __construct(
        private readonly UserHistoryService $userHistoryService
    ) {}

    public function show(User $user): Response
    {
        return Inertia::render(
            'Admin/UserHistory',
            $this->userHistoryService->getUserHistory($user)
        );
    }
}
