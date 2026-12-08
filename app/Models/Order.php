<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = ['request_id', 'request_hash', 'details'];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }
}
