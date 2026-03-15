<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('messages.{id}', function (User $user, int $id): bool {
    return $user->id === $id;
});
