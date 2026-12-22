<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\View\View;

/** Admin: users, READ-ONLY. Only safe columns are loaded — never passwords or tokens. */
class UserController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.users', [
            'users' => User::query()
                ->select(['id', 'name', 'email', 'created_at', 'is_admin'])
                ->withCount('trips')
                ->latest()
                ->get(),
        ]);
    }
}
