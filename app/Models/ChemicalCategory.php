<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChemicalCategory extends Model
{
    protected $table = 'm28_chemical_categories';
    protected $primaryKey = 'm28_category_id';

    protected $fillable = [
        'm28_name',
        'm28_description',
        'm28_status',
    ];

    public function chemicals(): HasMany
    {
        return $this->hasMany(ChemicalMaster::class, 'm28_category_id', 'm28_category_id');
    }
}
