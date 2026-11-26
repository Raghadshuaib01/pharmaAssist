<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pharmacy_drug extends Model
{
    use HasFactory;
    protected $table = "pharmacy_drugs";
    protected $fillable = [
        'pharmacy_id',
        'drug_id',
        'amount',
        'exp_date'
    ];
    /*
       FK
       مين عندي id
    */
    public function pharmacy(): BelongsTo
    {return $this->belongsTo('pharmacies');}

    public function drug(): BelongsTo
    {return $this->belongsTo('drugs');}


    /*
       PK
       مين اخد ال id تبعي
    */

}
