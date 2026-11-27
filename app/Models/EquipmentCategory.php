<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentCategory extends Model
{
    protected $table = 'm25_equipment_categories';
    protected $primaryKey = 'm25_category_id';

    protected $fillable = [
        'm25_name',
        'm25_description',
        'm25_status',
    ];

    public function equipment(): HasMany
    {
        return $this->hasMany(EquipmentMaster::class, 'm25_category_id', 'm25_category_id');
    }
}
