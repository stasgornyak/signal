<?php

use App\Models\Message;
use App\Models\User;

it('has expected columns in messages table', function () {
    $message = Message::factory()->create();

    expect($message->id)->toBeInt()
        ->and($message->sender_id)->toBeInt()
        ->and($message->receiver_id)->toBeInt()
        ->and($message->text)->toBeString()
        ->and($message->read_at)->toBeNull()
        ->and($message->created_at)->not->toBeNull()
        ->and($message->updated_at)->not->toBeNull();
});

it('belongs to a sender', function () {
    $message = Message::factory()->create();

    expect($message->sender)
        ->toBeInstanceOf(User::class)
        ->and($message->sender->id)->toBe($message->sender_id);
});

it('belongs to a receiver', function () {
    $message = Message::factory()->create();

    expect($message->receiver)
        ->toBeInstanceOf(User::class)
        ->and($message->receiver->id)->toBe($message->receiver_id);
});

it('has sent messages relationship on user', function () {
    $user = User::factory()->create();
    Message::factory(3)->create(['sender_id' => $user->id]);
    Message::factory(2)->create(['receiver_id' => $user->id]);

    expect($user->sentMessages)->toHaveCount(3)
        ->each->toBeInstanceOf(Message::class);
});

it('has received messages relationship on user', function () {
    $user = User::factory()->create();
    Message::factory(2)->create(['sender_id' => $user->id]);
    Message::factory(3)->create(['receiver_id' => $user->id]);

    expect($user->receivedMessages)->toHaveCount(3)
        ->each->toBeInstanceOf(Message::class);
});
