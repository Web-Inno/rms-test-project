<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

Broadcast::channel('admin.orders', function ($user) {
    return $user && method_exists($user, 'isAdmin') && $user->isAdmin();
});

Broadcast::channel('admin.reservations', function ($user) {
    return $user && method_exists($user, 'isAdmin') && $user->isAdmin();
});

Broadcast::channel('kitchen.orders', function ($user) {
    // This application currently has one staff role. Keep the kitchen stream staff-only.
    return $user && method_exists($user, 'isAdmin') && $user->isAdmin();
});

Broadcast::channel('admin.notifications', function ($user) {
    return $user && method_exists($user, 'isAdmin') && $user->isAdmin();
});
