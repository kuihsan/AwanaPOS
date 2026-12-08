<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TableRegistration extends Model
{
    protected $fillable = ['table_number', 'name', 'phone'];
}
