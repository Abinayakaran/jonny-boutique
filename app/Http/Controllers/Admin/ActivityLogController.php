<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'user' => ['nullable', 'integer'],
            'event' => ['nullable', 'string', 'max:40'],
            'type' => ['nullable', 'string', 'max:40', 'alpha'],
        ]);

        $logs = ActivityLog::with('user:id,name')
            ->when($filters['user'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['event'] ?? null, fn ($q, $e) => $q->where('event', $e))
            ->when($filters['type'] ?? null, fn ($q, $t) => $q->where('subject_type', 'App\\Models\\'.$t))
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        return view('admin.activity', [
            'logs' => $logs,
            'filters' => $filters,
            'users' => User::orderBy('name')->get(['id', 'name']),
            'events' => ActivityLog::distinct()->orderBy('event')->pluck('event'),
        ]);
    }
}
