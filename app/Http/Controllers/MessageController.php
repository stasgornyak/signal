<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Http\Requests\StoreMessageRequest;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request, User $user): JsonResponse
    {
        $authUser = $request->user();

        Message::query()
            ->where('sender_id', $user->id)
            ->where('receiver_id', $authUser->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = Message::query()
            ->where(function ($query) use ($authUser, $user) {
                $query
                    ->where(function ($query) use ($authUser, $user) {
                        $query->where('sender_id', $authUser->id)
                            ->where('receiver_id', $user->id);
                    })
                    ->orWhere(function ($query) use ($authUser, $user) {
                        $query->where('sender_id', $user->id)
                            ->where('receiver_id', $authUser->id);
                    });
            })
            ->with('sender:id,name')
            ->orderBy('created_at')
            ->get();

        return response()->json($messages);
    }

    public function store(StoreMessageRequest $request): JsonResponse
    {
        $message = Message::query()->create([
            'sender_id' => $request->user()->id,
            'receiver_id' => $request->validated('receiver_id'),
            'text' => $request->validated('text'),
        ]);

        $message->load('sender:id,name');

        MessageSent::dispatch($message);

        return response()->json($message, 201);
    }
}
