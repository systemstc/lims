<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChemicalMaster extends Model
{
    protected $table = 'm27_chemical_master';
    protected $primaryKey = 'm27_chemical_id';

    protected $fillable = [
        'm27_chemical_code',
        'm28_category_id',
        'm27_name',
        'm27_common_name',
        'm27_synonyms',
        'm27_cas_number',
        'm27_formula',
        'm27_molecular_weight',
        'm27_grade',
        'm27_purity_percent',
        'm27_physical_state',
        'm27_uom',
        'm27_ghs_hazard_symbols',
        'm27_hazard_classification',
        'm27_storage_condition',
        'm27_incompatibility_notes',
        'm27_min_stock_level',
        'm27_max_stock_level',
        'm27_preferred_supplier',
        'm27_sds_file_path',
        'm27_sds_version',
        'm27_status',
        'created_by',
    ];

    protected $casts = [
        'm27_ghs_hazard_symbols' => 'array',
        'm27_min_stock_level'    => 'decimal:4',
        'm27_max_stock_level'    => 'decimal:4',
        'm27_molecular_weight'   => 'decimal:4',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ChemicalCategory::class, 'm28_category_id', 'm28_category_id');
    }

    public function stockLots(): HasMany
    {
        return $this->hasMany(ChemicalStockLot::class, 'm27_chemical_id', 'm27_chemical_id');
    }

    public function getAvailableStock($roId = null): float
    {
        $query = $this->stockLots()->where('tr15_acceptance_status', 'ACCEPTED');
        if ($roId) {
            $query->where('m04_ro_id', $roId);
        }
        return (float) $query->sum('tr15_current_quantity');
    }

    public static function generateCode(): string
    {
        $count = self::count() + 1;
        return sprintf('CHM-%05d', $count);
    }
}
