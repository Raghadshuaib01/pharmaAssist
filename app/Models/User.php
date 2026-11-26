<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $table = "users";
    protected $fillable = [
        'name',
        'email',
        'password',
        'address',
        'phone',
        'photo',
        'is_admin',
        'pharmacy_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];
    /*
       FK
       مين عندي id
    */


    public function pharmacy(): BelongsTo
    {return $this->belongsTo('pharmacies');}

    /*
      PK
      مين اخد ال id تبعي
   */
    public function supplier_bill(): HasMany
    {return $this->hasMany('supplier_bills');}

    public function back_bill(): HasMany
    {return $this->hasMany('back_bills');}

    public function customer_bill(): HasMany
    {return $this->hasMany('customer_bills');}
}
