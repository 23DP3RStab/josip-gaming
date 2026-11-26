<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\GameAccount;
use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminStatsService
{
    /**
     * @return array<string, mixed>
     */
    public function getDashboardStats(): array
    {
        $totalAccounts = GameAccount::count();

        $distribution = GameAccount::query()
            ->select('game_id', DB::raw('count(*) as total'))
            ->with('game:id,name')
            ->groupBy('game_id')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($item) => [
                'game_id' => $item->game_id,
                'game_name' => $item->game?->name ?? 'Unknown',
                'total' => (int) $item->total,
                'percentage' => $totalAccounts > 0
                    ? round(($item->total / $totalAccounts) * 100, 1)
                    : 0,
            ])
            ->values();

        return [
            'total_users' => User::count(),
            'total_matches' => Conversation::where('type', Conversation::TYPE_LOBBY)->count(),
            'total_groups' => Conversation::where('type', Conversation::TYPE_GROUP)->count(),
            'total_messages' => Message::count(),
            'pending_reports' => Report::where('status', Report::STATUS_PENDING)->count(),
            'total_accounts' => $totalAccounts,
            'game_distribution' => $distribution,
        ];
    }

    public function streamCsvReport(): StreamedResponse
    {
        $filename = 'system_report_'.now()->format('Y-m-d').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function (): void {
            $file = fopen('php://output', 'w');

            fputcsv($file, ['SYSTEM TOTALS']);
            fputcsv($file, ['Total Users', User::count()]);
            fputcsv($file, ['Total Lobbies', Conversation::where('type', Conversation::TYPE_LOBBY)->count()]);
            fputcsv($file, ['Total Group Chats', Conversation::where('type', Conversation::TYPE_GROUP)->count()]);
            fputcsv($file, ['Total Messages', Message::count()]);
            fputcsv($file, ['Total Reports', Report::count()]);
            fputcsv($file, []);

            fputcsv($file, ['GAME POPULARITY']);
            fputcsv($file, ['Game', 'Active Profiles']);

            $distribution = GameAccount::query()
                ->select('game_id', DB::raw('count(*) as total'))
                ->with('game:id,name')
                ->groupBy('game_id')
                ->get();

            foreach ($distribution as $item) {
                fputcsv($file, [
                    $this->sanitizeCsvCell($item->game?->name ?? 'Unknown'),
                    $item->total,
                ]);
            }

            fputcsv($file, []);
            fputcsv($file, ['USER SUMMARY']);
            fputcsv($file, ['ID', 'Name', 'Email', 'Role', 'Status', 'Joined At']);

            foreach (User::query()->orderBy('id')->cursor() as $user) {
                fputcsv($file, [
                    $user->id,
                    $this->sanitizeCsvCell($user->name),
                    $this->sanitizeCsvCell($user->email),
                    $user->role,
                    $user->isBanned() ? 'Banned' : 'Active',
                    $user->created_at?->toDateString() ?? '',
                ]);
            }

            fclose($file);
        }, 200, $headers);
    }

    /**
     * Neutralize spreadsheet formula injection characters.
     */
    private function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
