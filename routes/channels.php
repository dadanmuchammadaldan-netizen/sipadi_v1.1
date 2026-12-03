<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('sipadi.user.{id}', function ($user, $id) {
    return (int) ($user->id_karyawan ?? $user->getAuthIdentifier()) === (int) $id;
});