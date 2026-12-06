<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegacyRedirect extends Model
{
    protected $fillable = ['old_path', 'new_path', 'status_code'];
}
