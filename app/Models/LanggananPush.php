<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'endpoint', 'endpoint_hash', 'p256dh', 'auth'])]
class LanggananPush extends Model
{
    protected $table = 'langganan_push';
}
