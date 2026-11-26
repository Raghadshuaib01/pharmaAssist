<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Back_bill extends Model
{
    use HasFactory;
    protected $table = "back_bills";
    protected $fillable = [
        'company_id',
        'supplier_id',
        'user_id',
        'total_price'
    ];

    /*
        FK
        مين عندي id
     */
    public function company(): BelongsTo
    {return $this->belongsTo('companies');}

    public function supplier(): BelongsTo
    {return $this->belongsTo('suppliers');}

    public function user(): BelongsTo
    {return $this->belongsTo('users');}

    /*
       PK
       مين اخد ال id تبعي
    */
    public function supplier_drug(): HasMany
    {return $this->hasMany('supplier_drugs');}

}
