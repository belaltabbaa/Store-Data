<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'action' => ['nullable', Rule::in(array_keys(Activity::ACTIONS))],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);
        $activities = Activity::with(['user', 'detail'])
            ->when(! empty($filters['action']), fn ($q) => $q->where('action', $filters['action']))
            ->when(! empty($filters['user_id']), fn ($q) => $q->where('user_id', $filters['user_id']))
            ->latest('id')->paginate(25)->withQueryString();
        $users = User::orderBy('name')->get(['id', 'name']);

        return view('activities.index', compact('activities', 'users'));
    }
}
