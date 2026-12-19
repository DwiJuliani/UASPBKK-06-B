<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $logs = ActivityLog::query()
            ->with('user')
            ->when($q !== '', function ($query) use ($q) {
                $keyword = '%'.$q.'%';
                $query->where(function ($sub) use ($keyword) {
                    $sub->where('description', 'like', $keyword)
                        ->orWhere('action', 'like', $keyword)
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', $keyword));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.activity.index', compact('logs', 'q'));
    }
}
