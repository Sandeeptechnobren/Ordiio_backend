<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Laravel\Cashier\Billable;
class OrdiioUser extends Model
{
    use HasApiTokens, HasFactory, Notifiable,Billable;
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'is_subscriber',
        'company_type',
        'valid_from',
        'valid_to',
        'type',
        'status',
        'verification_token',
        'workos_id',
        'address',
        'city',
        'state',
        'postal_code',
        'country'
    ];
    protected $hidden = [
        'password',
        'remember_token',
    ];
}
