<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer_bill extends Model
{
    use HasFactory;
    protected $table = "customer_bills";
    protected $fillable = [
        'user_id',
        'total_price'
    ];

    /*
        FK
        مين عندي id
     */
    public function user(): BelongsTo
    {return $this->belongsTo('users');}

    /*
       PK
       مين اخد ال id تبعي
    */
    public function customer_drug(): HasMany
    {return $this->hasMany('customer_drugs');}

}
