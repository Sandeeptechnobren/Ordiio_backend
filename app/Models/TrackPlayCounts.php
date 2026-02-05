<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrackPlayCounts extends Model
{
    protected $table='OrdiioTrackPlayCount';
    protected $fillable = [
        'track_id','play_count'
    ];
}
