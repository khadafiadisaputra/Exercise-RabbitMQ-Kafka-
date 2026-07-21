<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SensorLog extends Model
{
    protected $table = 'sensor_logs';
    protected $fillable = ['ph', 'suhu', 'recorded_at'];
}