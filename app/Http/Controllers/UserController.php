<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $authUser = $request->user();

        $users = User::query()
            ->where('id', '!=', $authUser->id)
            ->withCount(['sentMessages as unread_messages_count' => function ($query) use ($authUser) {
                $query->where('receiver_id', $authUser->id)
                    ->whereNull('read_at');
            }])
            ->get();

        return view('users.index', [
            'users' => $users,
        ]);
    }
}
