<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ActivityController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        return Inertia::render('Activity/Index', [
            'activities' => $this->query($filters)->paginate(50)->withQueryString(),
            'filters' => $filters,
            'users' => User::orderBy('name')->get(['id', 'name']),
            'actions' => ActivityLog::query()->select('action')->distinct()->orderBy('action')->pluck('action'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $activities = $this->query($this->filters($request))->limit(10000)->get();

        return response()->streamDownload(function () use ($activities): void {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Vaqt', 'Foydalanuvchi', 'Amal', 'Obyekt', 'ID', 'IP', 'Ma’lumotlar']);
            foreach ($activities as $activity) {
                fputcsv($output, [$activity->created_at?->toISOString(), $activity->user?->name ?? 'Tizim', $activity->action, $activity->subject_type, $activity->subject_id, $activity->ip, json_encode($activity->properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
            }
            fclose($output);
        }, 'netaegis-faoliyat-jurnali.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{user_id:?string,action:?string,from:?string,to:?string} */
    private function filters(Request $request): array
    {
        return $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'], 'action' => ['nullable', 'string', 'max:120'],
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
    }

    /** @param array{user_id?:?string,action?:?string,from?:?string,to?:?string} $filters */
    private function query(array $filters): Builder
    {
        return ActivityLog::with('user:id,name')
            ->when($filters['user_id'] ?? null, fn (Builder $query, string $userId) => $query->where('user_id', $userId))
            ->when($filters['action'] ?? null, fn (Builder $query, string $action) => $query->where('action', $action))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('created_at', '<=', $to))
            ->latest('created_at');
    }
}
