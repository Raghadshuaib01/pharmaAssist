<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Passport\HasApiTokens;

class Admin extends Authenticatable
{
    use HasApiTokens,HasFactory;
    protected $table = "admins";
    protected $fillable = [
        'name',
        'phone',
        'email',
        'password',
        'address',
    ];
    protected $hidden =[
        'password',
        ];

    /*
        FK
        مين عندي id
     */


    /*
       PK
       مين اخد ال id تبعي
    */
    public function company(): HasMany
    {return $this->hasMany('companies');}

    public function pharmacy(): HasMany
    {return $this->hasMany('pharmacies');}

}
