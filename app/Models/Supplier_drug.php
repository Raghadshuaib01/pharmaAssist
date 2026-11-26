<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier_drug extends Model
{
    use HasFactory;
    protected $table = "supplier_drugs";
    protected $fillable = [
        'supplier_bill_id',
        'drug_id',
        'amount'
    ];


    /*
        FK
        مين عندي id
     */
    public function supplier_bill(): BelongsTo
    {return $this->belongsTo('supplier_bills');}

    public function drug(): BelongsTo
    {return $this->belongsTo('drugs');}


    /*
       PK
       مين اخد ال id تبعي
    */

}
