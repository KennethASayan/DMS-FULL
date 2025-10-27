<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

/**
 * A private channel for the chat. This ensures only the authenticated user 
 * can subscribe to their own chat messages.
 */
Broadcast::channel('chat.{userId}', function ($user, $userId) {
    // Check if the authenticated user's ID matches the ID in the channel name.
    return (int) $user->user_id === (int) $userId;
});
