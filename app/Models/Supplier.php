<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;
    protected $table = "suppliers";
    protected $fillable = [
        'name',
        'phone',
        'address',
        'email',
        'photo',
        'company_id',
    ];
    /*
       FK
       مين عندي id
    */

    public function company(): BelongsTo
    {return $this->belongsTo('companies');}


    /*
       PK
       مين اخد ال id تبعي
    */
    public function supplier_bill(): HasMany
    {return $this->hasMany('supplier_bills');}

    public function back_bill(): HasMany
    {return $this->hasMany('back_bills');}

}
