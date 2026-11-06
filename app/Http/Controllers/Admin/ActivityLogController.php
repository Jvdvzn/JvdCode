<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', AdminActivityLog::class);

        $query = AdminActivityLog::query()->with('user');

        if ($request->filled('user')) {
            $query->where('user_id', $request->integer('user'));
        }

        if ($request->filled('action')) {
            $query->where('action', 'like', $request->string('action').'%');
        }

        return view('admin.activity.index', [
            'logs' => $query->latest()->paginate(50)->withQueryString(),
            'staff' => User::query()->whereNotNull('role')->where('role', '!=', 'customer')->orderBy('name')->get(),
            'filters' => $request->only(['user', 'action']),
        ]);
    }
}
