<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserTwoFactorSecret extends Model
{
    protected $table = 'user_two_factor_secrets';
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;
    protected $fillable = [
        'ciinfper',
        'totp_secret',
        'app',
        'backup_codes',
        'is_confirmed',
    ];
    protected $casts = [
        'backup_codes' => 'array',
        'is_confirmed' => 'boolean',
    ];

}