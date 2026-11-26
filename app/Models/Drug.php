<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Drug extends Model
{
    use HasFactory;
    protected $table = "drugs";
    protected $fillable = [
        'name',
        'photo',
        'description',
        'price',
        'sale_price',
        'prescription',
        'drug_category_id',
        'company_id',
    ];


    /*
        FK
        مين عندي id
     */
    public function company(): BelongsTo
    {return $this->belongsTo('companies');}

    public function drug_category(): BelongsTo
    {return $this->belongsTo('drug_categories');}


    /*
       PK
       مين اخد ال id تبعي
    */

    public function pharmacy_drug(): HasMany
    {return $this->hasMany('pharmacy_drugs');}

    public function supplier_drug(): HasMany
    {return $this->hasMany('supplier_drugs');}

    public function customer_drug(): HasMany
    {return $this->hasMany('customer_drugs');}

    public function back_drug(): HasMany
    {return $this->hasMany('back_drugs');}

}
