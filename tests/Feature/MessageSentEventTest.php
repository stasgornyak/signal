<?php

use App\Events\MessageSent;
use App\Models\Message;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Event;

it('dispatches MessageSent event when a message is stored', function () {
    Event::fake([MessageSent::class]);

    $sender = User::factory()->create();
    $receiver = User::factory()->create();

    $this->actingAs($sender)
        ->postJson(route('messages.store'), [
            'receiver_id' => $receiver->id,
            'text' => 'Hello!',
        ])
        ->assertCreated();

    Event::assertDispatched(MessageSent::class, function (MessageSent $event) use ($sender, $receiver) {
        return $event->message->sender_id === $sender->id
            && $event->message->receiver_id === $receiver->id
            && $event->message->text === 'Hello!';
    });
});

it('broadcasts on the correct private channel', function () {
    $receiver = User::factory()->create();

    $message = Message::factory()->create([
        'receiver_id' => $receiver->id,
    ]);

    $event = new MessageSent($message);
    $channels = $event->broadcastOn();

    expect($channels)->toHaveCount(1)
        ->and($channels[0])->toBeInstanceOf(PrivateChannel::class)
        ->and($channels[0]->name)->toBe('private-messages.'.$receiver->id);
});

it('broadcasts with correct message data', function () {
    $sender = User::factory()->create();
    $receiver = User::factory()->create();

    $message = Message::factory()->create([
        'sender_id' => $sender->id,
        'receiver_id' => $receiver->id,
        'text' => 'Test broadcast',
    ]);
    $message->load('sender');

    $event = new MessageSent($message);
    $data = $event->broadcastWith();

    expect($data)
        ->toHaveKeys(['id', 'sender_id', 'receiver_id', 'text', 'created_at', 'sender'])
        ->and($data['sender_id'])->toBe($sender->id)
        ->and($data['text'])->toBe('Test broadcast')
        ->and($data['sender']['id'])->toBe($sender->id)
        ->and($data['sender']['name'])->toBe($sender->name);
});

it('allows a user to join their own messages channel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/broadcasting/auth', [
            'channel_name' => 'private-messages.'.$user->id,
            'socket_id' => '123456.789',
        ])
        ->assertSuccessful();
});

it('denies a user from joining another users messages channel', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $this->actingAs($user)
        ->post('/broadcasting/auth', [
            'channel_name' => 'private-messages.'.$otherUser->id,
            'socket_id' => '123456.789',
        ])
        ->assertForbidden();
});
