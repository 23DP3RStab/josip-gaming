<?php

namespace App\Http\Controllers;

use App\Models\UserWarning;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WarningController extends Controller
{
    public function acknowledge(Request $request, UserWarning $warning): RedirectResponse
    {
        abort_unless($warning->user_id === $request->user()->id, 403);

        if ($warning->acknowledged_at === null) {
            $warning->update(['acknowledged_at' => now()]);
        }

        return back();
    }
}
