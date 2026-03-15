<?php

use App\Models\Message;
use App\Models\User;

it('returns offline messages when conversation is fetched', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $messages = Message::factory(3)->create([
        'sender_id' => $userB->id,
        'receiver_id' => $userA->id,
        'read_at' => null,
    ]);

    $response = $this->actingAs($userA)
        ->getJson(route('messages.index', $userB))
        ->assertSuccessful();

    $returnedIds = collect($response->json())->pluck('id')->all();

    expect($returnedIds)->toContain(...$messages->pluck('id')->all());
});

it('has null read_at for unseen messages', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $message = Message::factory()->create([
        'sender_id' => $userB->id,
        'receiver_id' => $userA->id,
    ]);

    expect($message->read_at)->toBeNull();
});

it('sets read_at after conversation is opened', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $messages = Message::factory(3)->create([
        'sender_id' => $userB->id,
        'receiver_id' => $userA->id,
        'read_at' => null,
    ]);

    $this->actingAs($userA)
        ->getJson(route('messages.index', $userB))
        ->assertSuccessful();

    foreach ($messages as $message) {
        expect($message->fresh()->read_at)->not->toBeNull();
    }
});

it('only counts messages with null read_at in unread count', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    Message::factory(2)->create([
        'sender_id' => $userB->id,
        'receiver_id' => $userA->id,
        'read_at' => null,
    ]);

    Message::factory(3)->read()->create([
        'sender_id' => $userB->id,
        'receiver_id' => $userA->id,
    ]);

    $response = $this->actingAs($userA)
        ->get(route('users.index'))
        ->assertSuccessful();

    $users = $response->viewData('users');
    $userBInList = $users->firstWhere('id', $userB->id);

    expect($userBInList->unread_messages_count)->toBe(2);
});

it('does not alter read_at of previously read messages', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $readTime = now()->subHour();

    $message = Message::factory()->read()->create([
        'sender_id' => $userB->id,
        'receiver_id' => $userA->id,
        'read_at' => $readTime,
    ]);

    $this->actingAs($userA)
        ->getJson(route('messages.index', $userB))
        ->assertSuccessful();

    expect($message->fresh()->read_at->toDateTimeString())
        ->toBe($readTime->toDateTimeString());
});
