<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Drug_category extends Model
{
    use HasFactory;
    protected $table = "drug_categories";
    protected $fillable = [
        'name',
        'photo'
    ];

    /*
        FK
        مين عندي id
     */

    /*
       PK
       مين اخد ال id تبعي
    */
    public function drug(): HasMany
    {return $this->hasMany('drugs');}


}
