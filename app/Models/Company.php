<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;
    protected $table = "companies";
    protected $fillable = [
        'name',
        'address',
        'admin_id',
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
    public function drug(): HasMany
    {return $this->hasMany('drugs');}

    public function supplier_bill(): HasMany
    {return $this->hasMany('supplier_bills');}

    public function back_bill(): HasMany
    {return $this->hasMany('back_bills');}

}
