<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserDeviceVerification extends Model
{
    protected $table = 'user_device_verifications';
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;
    protected $fillable = [
        'ciinfper',
        'device_id',
        'device_name',
        'ip_address',
        'user_agent',
        'app',
        'method',
        'verified_date',
        'verified_at',
    ];

}