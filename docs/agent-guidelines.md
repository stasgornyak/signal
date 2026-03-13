# Agent Guidelines

## Project Overview

This project is a simple real-time messaging system between registered users.

Users can:
- see a list of all registered users
- send messages to other users
- receive messages in real time via WebSockets
- see messages that were sent while they were offline

The project focuses on clean Laravel architecture and correct usage of Events and Broadcasting.

Authentication, layouts, and navigation are already provided by a starter kit and should not be implemented by the agent.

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

---

## Development Principles

The AI agent must follow these principles.

### Follow Laravel conventions

Use Laravel built-in features whenever possible:
- Eloquent models
- Events
- Broadcasting
- Middleware
- Blade templates

Avoid reinventing Laravel mechanisms.

### Keep architecture simple

The project is intentionally small.

Do NOT introduce unnecessary complexity such as:
- CQRS
- Domain-driven design layers
- repositories for simple queries
- service containers for trivial logic
- microservice patterns

Keep the architecture pragmatic.

### Thin controllers

Controllers should only:
- validate request
- call application logic
- return response

Business logic must not grow inside controllers.

### Business logic in services

Use small service classes for core logic.

Example:
```php
class MessageService
```

Responsibilities:
- create messages
- dispatch events

### Keep the frontend simple

Frontend must:
- connect to WebSocket
- subscribe to the private channel
- listen to events
- update UI dynamically

Avoid building a complex chat UI.

### Security rules

The system must enforce:
- authenticated access only
- users cannot send messages to themselves
- broadcast channels must be authorized

### Code quality

Generated code must follow:
- PSR-12
- strict typing
- typed properties
- small methods
- clear naming

Avoid duplicated code.