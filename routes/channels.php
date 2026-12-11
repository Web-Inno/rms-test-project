<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

Broadcast::channel('admin.orders', function ($user) {
    return $user && method_exists($user, 'isAdmin') && $user->isAdmin();
});
