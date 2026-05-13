<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'reported_id' => 'required|exists:users,id',
            'conversation_id' => 'nullable|exists:conversations,id',
            'reason' => 'required|string|max:255',
        ]);

        Report::create([
            'reporter_id' => Auth::id(),
            'reported_id' => $request->reported_id,
            'conversation_id' => $request->conversation_id,
            'reason' => $request->reason,
            'status' => 'pending'
        ]);

        return back()->with('message', 'Report submitted successfully.');
    }
}
