<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserWebauthnCredential extends Model
{
    protected $table = 'user_webauthn_credentials';
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';
    protected $fillable = [
        'ciinfper',
        'credential_id',
        'public_key',
        'algorithm',
        'device_name',
        'device_id',
        'app',
        'counter',
        'last_used_at',
    ];

}