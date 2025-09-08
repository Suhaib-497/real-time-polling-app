<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('votes.{voteId}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
