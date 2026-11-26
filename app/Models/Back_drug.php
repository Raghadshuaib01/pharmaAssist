<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Back_drug extends Model
{
    use HasFactory;
    protected $table = "back_drugs";
    protected $fillable = [
        'back_bill_id',
        'drug_id',
        'amount',
    ];
    /*
       FK
       مين عندي id
    */
    public function back_bill(): BelongsTo
    {return $this->belongsTo('companies');}

    public function drug(): BelongsTo
    {return $this->belongsTo('drugs');}


    /*
       PK
       مين اخد ال id تبعي
    */

}
