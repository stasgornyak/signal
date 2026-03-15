<?php

use App\Events\MessageSent;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\Event;

// --- GET /messages/{user} ---

it('redirects guests when fetching messages', function () {
    $user = User::factory()->create();

    $this->getJson(route('messages.index', $user))
        ->assertUnauthorized();
});

it('returns conversation between two users in chronological order', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $first = Message::factory()->create([
        'sender_id' => $userA->id,
        'receiver_id' => $userB->id,
        'created_at' => now()->subMinutes(2),
    ]);

    $second = Message::factory()->create([
        'sender_id' => $userB->id,
        'receiver_id' => $userA->id,
        'created_at' => now()->subMinute(),
    ]);

    $third = Message::factory()->create([
        'sender_id' => $userA->id,
        'receiver_id' => $userB->id,
        'created_at' => now(),
    ]);

    $response = $this->actingAs($userA)
        ->getJson(route('messages.index', $userB))
        ->assertSuccessful();

    $ids = collect($response->json())->pluck('id')->all();

    expect($ids)->toBe([$first->id, $second->id, $third->id]);
});

it('does not include messages from other conversations', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $userC = User::factory()->create();

    Message::factory()->create([
        'sender_id' => $userA->id,
        'receiver_id' => $userB->id,
    ]);

    $unrelatedMessage = Message::factory()->create([
        'sender_id' => $userC->id,
        'receiver_id' => $userA->id,
    ]);

    $response = $this->actingAs($userA)
        ->getJson(route('messages.index', $userB))
        ->assertSuccessful();

    $ids = collect($response->json())->pluck('id')->all();

    expect($ids)->not->toContain($unrelatedMessage->id);
});

it('marks received messages as read when fetching conversation', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $message = Message::factory()->create([
        'sender_id' => $userB->id,
        'receiver_id' => $userA->id,
        'read_at' => null,
    ]);

    $this->actingAs($userA)
        ->getJson(route('messages.index', $userB))
        ->assertSuccessful();

    expect($message->fresh()->read_at)->not->toBeNull();
});

// --- POST /messages ---

it('redirects guests when sending a message', function () {
    $this->postJson(route('messages.store'), [
        'receiver_id' => 1,
        'text' => 'Hello',
    ])->assertUnauthorized();
});

it('allows a user to send a message to another user', function () {
    Event::fake([MessageSent::class]);

    $sender = User::factory()->create();
    $receiver = User::factory()->create();

    $this->actingAs($sender)
        ->postJson(route('messages.store'), [
            'receiver_id' => $receiver->id,
            'text' => 'Hello there!',
        ])
        ->assertCreated()
        ->assertJsonFragment(['text' => 'Hello there!']);

    $this->assertDatabaseHas('messages', [
        'sender_id' => $sender->id,
        'receiver_id' => $receiver->id,
        'text' => 'Hello there!',
    ]);
});

it('prevents a user from sending a message to themselves', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('messages.store'), [
            'receiver_id' => $user->id,
            'text' => 'Talking to myself',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('receiver_id');
});

it('requires text to send a message', function () {
    $sender = User::factory()->create();
    $receiver = User::factory()->create();

    $this->actingAs($sender)
        ->postJson(route('messages.store'), [
            'receiver_id' => $receiver->id,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('text');
});

it('rejects a message to a nonexistent user', function () {
    $sender = User::factory()->create();

    $this->actingAs($sender)
        ->postJson(route('messages.store'), [
            'receiver_id' => 99999,
            'text' => 'Hello ghost',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('receiver_id');
});

it('stores message with correct attributes', function () {
    Event::fake([MessageSent::class]);

    $sender = User::factory()->create();
    $receiver = User::factory()->create();

    $this->freezeTime();

    $this->actingAs($sender)
        ->postJson(route('messages.store'), [
            'receiver_id' => $receiver->id,
            'text' => 'Test message',
        ])
        ->assertCreated();

    $message = Message::query()->latest('id')->first();

    expect($message->sender_id)->toBe($sender->id)
        ->and($message->receiver_id)->toBe($receiver->id)
        ->and($message->text)->toBe('Test message')
        ->and($message->read_at)->toBeNull()
        ->and($message->created_at)->not->toBeNull();
});
