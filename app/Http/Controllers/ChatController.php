<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ChatController extends Controller
{
    public function show(Conversation $conversation)
    {
        if (!$conversation->users->contains(Auth::id())) {
            abort(403);
        }

        if ($conversation->type === 'lobby' && !$conversation->expires_at) {
            $conversation->update(['expires_at' => Carbon::now()->addHours(12)]);
        }

        return Inertia::render('Chat/Show', [
            'conversation' => $conversation->load('users'),
            'messages' => $conversation->messages()->with('user')->get(),
            'votes' => DB::table('votes')->where('conversation_id', $conversation->id)->get(),
        ]);
    }

    public function startPrivateChat(User $user)
    {
        $conversation = Auth::user()->conversations()
            ->where('type', 'private')
            ->whereHas('users', function ($query) use ($user) {
                $query->where('users.id', $user->id);
            })
            ->first();

        if (!$conversation) {
            DB::transaction(function () use (&$conversation, $user) {
                $conversation = Conversation::create([
                    'type' => 'private',
                    'status' => 'active'
                ]);
                $conversation->users()->attach([Auth::id(), $user->id]);
            });
        }

        return redirect()->route('chat.show', $conversation->id);
    }

    public function storeMessage(Request $request, Conversation $conversation)
    {
        if (!$conversation->users->contains(Auth::id())) abort(403);

        $request->validate(['message_text' => 'required|string|max:1000']);

        $conversation->messages()->create([
            'user_id' => Auth::id(),
            'message_text' => $request->message_text,
        ]);

        return back();
    }

    public function leave(Conversation $conversation)
    {
        $conversation->users()->detach(Auth::id());

        if ($conversation->users()->count() === 0) {
            $conversation->delete();
        }

        return redirect()->route('dashboard');
    }

    public function voteToStay(Conversation $conversation)
    {
        DB::table('votes')->updateOrInsert(
            ['conversation_id' => $conversation->id, 'user_id' => Auth::id(), 'type' => 'stay'],
            ['created_at' => now()]
        );

        $userCount = $conversation->users()->count();
        $voteCount = DB::table('votes')
            ->where('conversation_id', $conversation->id)
            ->where('type', 'stay')
            ->count();

        if ($voteCount >= $userCount) {
            $conversation->update([
                'type' => 'group',
                'expires_at' => null
            ]);
            DB::table('votes')->where('conversation_id', $conversation->id)->where('type', 'stay')->delete();
        }

        return back();
    }

    public function update(Request $request, Conversation $conversation)
    {
        $request->validate(['name' => 'required|string|max:255']);
        $conversation->update(['game_name' => $request->name]);
        return back();
    }

    public function markAsRead(Conversation $conversation)
    {
        $conversation->users()->updateExistingPivot(Auth::id(), [
            'last_read_at' => now()
        ]);
        return response()->json(['success' => true]);
    }
}
