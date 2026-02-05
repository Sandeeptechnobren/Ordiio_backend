<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ordiio_usage_events extends Model
{
    use SoftDeletes;
    protected $table='ordiio_usage_events';
    protected $fillable=['track_id','user_id','event_type','plan_type','project_id'];
}
