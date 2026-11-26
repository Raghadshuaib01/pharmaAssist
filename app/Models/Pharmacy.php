<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pharmacy extends Model
{
    use HasFactory;
    protected $table = "pharmacies";
    protected $fillable = [
        'name',
        'address',
        'admin_id'
    ];


    /*
        FK
        مين عندي id
     */
    public function admin(): BelongsTo
    {return $this->belongsTo('admins');}


    /*
       PK
       مين اخد ال id تبعي
    */
    public function pharmacy_drug(): HasMany
    {return $this->hasMany('pharmacy_drugs');}

    public function user(): HasMany
    {return $this->hasMany('users');}

}
