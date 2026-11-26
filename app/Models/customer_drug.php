<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer_drug extends Model
{
    use HasFactory;
    protected $table = "customer_drugs";
    protected $fillable = [
        'customer_bill_id',
        'drug_id',
        'amount',
    ];

    /*
        FK
        مين عندي id
     */
    public function customer_bill(): BelongsTo
    {return $this->belongsTo('customer_bills');}

    public function drug(): BelongsTo
    {return $this->belongsTo('drugs');}


    /*
       PK
       مين اخد ال id تبعي
    */

}
