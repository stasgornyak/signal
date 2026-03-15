<?php

use App\Models\Message;
use App\Models\User;

it('redirects guests to login', function () {
    $this->get(route('users.index'))
        ->assertRedirect(route('login'));
});

it('shows users list to authenticated user', function () {
    $user = User::factory()->create();
    $otherUsers = User::factory(3)->create();

    $this->actingAs($user)
        ->get(route('users.index'))
        ->assertSuccessful()
        ->assertViewHas('users')
        ->assertSee($otherUsers[0]->name)
        ->assertSee($otherUsers[1]->name)
        ->assertSee($otherUsers[2]->name);
});

it('does not show the authenticated user in the list', function () {
    $user = User::factory()->create();
    User::factory(2)->create();

    $response = $this->actingAs($user)
        ->get(route('users.index'));

    $response->assertSuccessful();

    $users = $response->viewData('users');

    expect($users->pluck('id'))->not->toContain($user->id);
});

it('shows unread message count from each user', function () {
    $user = User::factory()->create();
    $sender = User::factory()->create();

    Message::factory(3)->create([
        'sender_id' => $sender->id,
        'receiver_id' => $user->id,
        'read_at' => null,
    ]);

    $this->actingAs($user)
        ->get(route('users.index'))
        ->assertSuccessful()
        ->assertSee('3');
});

it('does not count read messages in unread count', function () {
    $user = User::factory()->create();
    $sender = User::factory()->create();

    Message::factory(2)->read()->create([
        'sender_id' => $sender->id,
        'receiver_id' => $user->id,
    ]);

    Message::factory(1)->create([
        'sender_id' => $sender->id,
        'receiver_id' => $user->id,
        'read_at' => null,
    ]);

    $response = $this->actingAs($user)
        ->get(route('users.index'));

    $users = $response->viewData('users');
    $senderInList = $users->firstWhere('id', $sender->id);

    expect($senderInList->unread_messages_count)->toBe(1);
});
