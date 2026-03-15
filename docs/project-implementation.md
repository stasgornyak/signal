# Project Implementation Plan

## Overview

Real-time messaging system built on Laravel 12 with Blade + Alpine.js frontend.
WebSocket broadcasting via Laravel Reverb, backed by Redis.

---

## Phase 1 — Database & Models

Set up the `messages` table and `Message` model with relationships.

### Tasks

1. **Create `messages` migration** with columns: `id`, `sender_id` (foreign → users), `receiver_id` (foreign → users), `text` (text), `read_at` (nullable timestamp), `timestamps`.
2. **Create `Message` model** with `sender()` and `receiver()` BelongsTo relationships. Add `fillable`, casts (`read_at` → datetime).
3. **Create `MessageFactory`** for test data generation.
4. **Add relationships on `User` model**: `sentMessages()` and `receivedMessages()` HasMany relationships.
5. **Create `DatabaseSeeder` additions** (optional) — seed a few users and messages for manual testing.

### Feature Tests

- `test_messages_table_has_expected_columns` — verify migration creates all expected columns and foreign keys.
- `test_message_belongs_to_sender` — create a message via factory, assert `$message->sender` returns correct User.
- `test_message_belongs_to_receiver` — create a message via factory, assert `$message->receiver` returns correct User.
- `test_user_has_sent_messages_relationship` — assert `$user->sentMessages` returns messages where user is sender.
- `test_user_has_received_messages_relationship` — assert `$user->receivedMessages` returns messages where user is receiver.

---

## Phase 2 — Users List Page

Display all registered users (except the authenticated user) with unread message count badges.

### Tasks

1. **Create `UserController@index`** — fetch all users except auth user, with a count of unread messages from each.
2. **Update `users/index.blade.php`** — render user list with name, unread count badge, and a "Send message" button that opens the inline chat panel.
3. **Add route** — `GET /users` → `UserController@index` (already exists, just wire controller).

### Feature Tests

- `test_guest_cannot_access_users_list` — unauthenticated user is redirected to login.
- `test_authenticated_user_can_see_users_list` — logged-in user gets 200, sees other users' names.
- `test_authenticated_user_does_not_see_self_in_list` — the current user's name is absent from the response.
- `test_users_list_shows_unread_message_count` — create unread messages from user B to user A, assert user A sees the correct count badge next to user B.
- `test_users_list_does_not_count_read_messages` — messages with `read_at` set should not appear in the unread count.

---

## Phase 3 — Sending & Displaying Messages (HTTP)

Allow users to send messages and view full conversation history via an inline chat panel.

### Tasks

1. **Create `MessageController`** with:
   - `index($user)` — return messages between auth user and the given user (ordered by `created_at`). Mark unread messages from that user as read (`read_at = now()`). Return JSON.
   - `store(Request $request)` — validate and save a new message. Return the created message as JSON.
2. **Create `StoreMessageRequest`** form request with validation rules for `receiver_id` (exists in users, not self) and `text` (required, string, max length).
3. **Add routes**:
   - `GET /messages/{user}` → `MessageController@index`
   - `POST /messages` → `MessageController@store`
4. **Build inline chat panel** (Alpine.js component in `users/index.blade.php`):
   - Click user → fetch conversation via `GET /messages/{user}` → display messages.
   - Send form → `POST /messages` → append to chat.
   - Messages display with sender name, text, and timestamp.

### Feature Tests

- `test_guest_cannot_fetch_messages` — unauthenticated request to `GET /messages/{user}` returns redirect.
- `test_user_can_fetch_conversation_with_another_user` — returns messages between the two users in chronological order.
- `test_fetching_conversation_does_not_include_other_users_messages` — messages from/to unrelated users are excluded.
- `test_fetching_conversation_marks_received_messages_as_read` — after GET, incoming messages have `read_at` set.
- `test_guest_cannot_send_message` — unauthenticated POST returns redirect.
- `test_user_can_send_message_to_another_user` — POST with valid data creates a message in the database and returns 201.
- `test_user_cannot_send_message_to_self` — POST with `receiver_id` = auth user returns validation error.
- `test_user_cannot_send_message_without_text` — POST without `text` returns validation error.
- `test_user_cannot_send_message_to_nonexistent_user` — POST with invalid `receiver_id` returns validation error.
- `test_sent_message_has_correct_attributes` — verify sender_id, receiver_id, text, and timestamps are stored correctly.

---

## Phase 4 — Real-Time Broadcasting (WebSockets)

Broadcast new messages to recipients in real time via Laravel Reverb.

### Tasks

1. **Install and configure Laravel Reverb** — run `php artisan install:broadcasting`, configure `.env` with Reverb credentials.
2. **Configure Redis** as the broadcast driver in `.env` (`BROADCAST_CONNECTION=reverb`).
3. **Create `MessageSent` event** — implements `ShouldBroadcast`. Broadcasts on a private channel `messages.{receiverId}`. Payload includes the full message data.
4. **Define private channel authorization** in `routes/channels.php` — `Broadcast::channel('messages.{id}', fn (User $user, int $id) => $user->id === $id)`.
5. **Dispatch `MessageSent` event** from `MessageController@store` after saving the message.
6. **Set up Laravel Echo on frontend** — install `laravel-echo` and `pusher-js` npm packages, configure in `resources/js/bootstrap.js`.
7. **Listen for events in Alpine.js chat panel** — subscribe to `messages.{authUserId}` channel, append incoming messages to the chat in real time.

### Feature Tests

- `test_message_sent_event_is_dispatched_on_store` — use `Event::fake()`, send a message, assert `MessageSent` was dispatched with correct data.
- `test_message_sent_event_broadcasts_on_correct_channel` — assert the event's `broadcastOn()` returns `PrivateChannel('messages.{receiverId}')`.
- `test_message_sent_event_contains_message_data` — assert the event's `broadcastWith()` includes sender, text, and timestamp.
- `test_private_channel_authorization_allows_correct_user` — authenticated user can join their own `messages.{id}` channel.
- `test_private_channel_authorization_denies_other_user` — user cannot join another user's `messages.{id}` channel.

---

## Phase 5 — Offline Messages & Read Status

Ensure messages sent while the recipient is offline are visible upon login, and read status is properly tracked.

### Tasks

1. **Verify offline flow** — messages are already stored in DB (Phase 3), so they appear when the user opens a conversation. No extra backend work needed.
2. **Update users list to refresh unread counts** — when a real-time message arrives, increment the unread badge on the users list via Alpine.js (listen on the same private channel).
3. **Update unread count on conversation open** — when the chat panel opens, after marking messages as read (already in Phase 3), decrement/reset the badge for that user.
4. **Visual indicator for new messages while in another conversation** — if user is chatting with user A and a message from user B arrives, user B's badge updates in the sidebar.

### Feature Tests

- `test_offline_messages_are_returned_on_conversation_fetch` — send messages while recipient has no active session, then fetch conversation and assert all messages are present.
- `test_read_at_is_null_for_unseen_messages` — messages that have not been fetched have `read_at = null`.
- `test_read_at_is_set_after_conversation_is_opened` — after fetching conversation, all received messages have `read_at` set.
- `test_unread_count_only_includes_messages_with_null_read_at` — verify the users list query correctly counts only unread messages.
- `test_already_read_messages_remain_read` — re-fetching a conversation does not alter `read_at` of previously read messages.

---

## Summary

| Phase | Focus                        | New Files                                               |
|-------|------------------------------|---------------------------------------------------------|
| 1     | Database & Models            | Migration, Message model, MessageFactory                |
| 2     | Users List                   | UserController, updated index view                      |
| 3     | Sending & Displaying (HTTP)  | MessageController, StoreMessageRequest, Alpine chat UI  |
| 4     | Real-Time Broadcasting       | MessageSent event, channels.php, Echo setup             |
| 5     | Offline Messages & Read      | Alpine.js badge updates, refinements                    |
