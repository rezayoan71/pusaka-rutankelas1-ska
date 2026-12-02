<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Division;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $keyword = trim((string) $request->input('q', ''));
        $like = '%' . addcslashes($keyword, '%_\\') . '%';

        $logs = ActivityLog::with(['user', 'division'])
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->input('dari')))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->input('sampai')))
            ->when($request->filled('division'), fn ($q) => $q->where('division_id', $request->integer('division')))
            ->when($request->filled('user'), fn ($q) => $q->where('user_id', $request->integer('user')))
            ->when($request->filled('aksi'), fn ($q) => $q->where('aksi', $request->input('aksi')))
            ->when($keyword !== '', fn ($q) => $q->where('deskripsi', 'like', $like))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.logs.index', [
            'logs' => $logs,
            'divisions' => Division::orderBy('nama')->get(),
            'users' => User::orderBy('name')->get(['id', 'name']),
            'aksiList' => ActivityLog::query()->select('aksi')->distinct()->orderBy('aksi')->pluck('aksi'),
        ]);
    }
}
