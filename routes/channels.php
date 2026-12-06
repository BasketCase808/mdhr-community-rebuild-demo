<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

// Resident DJ portal — only the owning DJ (or staff) may subscribe.
Broadcast::channel('dj-portal.{userId}', function ($user, int $userId) {
    return (int) $user->id === $userId || in_array($user->role, ['admin', 'moderator'], true);
});
