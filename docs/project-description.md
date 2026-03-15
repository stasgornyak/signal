# Agent Guidelines

## Project Overview

This project is a simple real-time messaging system between registered users.

User can:
- see a list of all registered users
- send messages to other users
- receive messages in real time via WebSockets
- see messages that were sent while he/she was offline

The project focuses on clean Laravel architecture and correct usage of Events and Broadcasting.

Authentication is already provided by a starter kit and should not be implemented by the agent.

---

## Core Features

The system must implement the following functionality:

### Users list

After login, the user sees a page with all registered users except himself.

Each user should be able to send a message.

### Sending messages

A user can send a message to another user.

Each message must contain:
- sender
- receiver
- message text
- creation timestamp

Messages must be stored in the database.

### Real-time notifications

After login, each user connects to WebSocket.

When a message is sent:
1.	the message is stored in the database
2.	server dispatches an event
3.	event is broadcast via WebSocket
4.	the recipient receives it instantly in the browser

Messages must appear without a page reload.

### Offline messages

If a user was offline:
- messages are still saved in the database
- when the user logs in again, he must see missed messages

---

## Technology Stack

Backend:
- PHP 8.4
- Laravel 12
- MySQL 8+

Real-time:
- Redis for broadcasting
- Laravel Reverb for WebSocket server

Frontend:
- Blade templates
- Alpine.js for small interactive behavior
- No SPA frameworks

The frontend should remain simple and minimal.
