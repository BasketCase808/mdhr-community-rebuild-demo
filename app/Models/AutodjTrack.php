<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AutodjTrack extends Model
{
    protected $fillable = ['title', 'artist', 'file_path', 'duration', 'playlist_tag'];
}
