<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ChemicalSolutionPreparation extends Model
{
    protected $table = 'tr17_chemical_solution_preparations';
    protected $primaryKey = 'tr17_prep_id';

    protected $fillable = [
        'tr17_prep_code',
        'm04_ro_id',
        'tr17_solution_name',
        'tr17_sop_reference',
        'tr17_concentration_normality',
        'tr17_prepared_date',
        'tr17_expiry_date',
        'tr17_storage_conditions',
        'tr17_total_volume',
        'tr17_available_volume',
        'tr17_uom',
        'm06_prepared_by',
        'm06_verified_by',
        'tr17_status',
        'tr17_notes',
    ];

    protected $casts = [
        'tr17_prepared_date'    => 'date',
        'tr17_expiry_date'      => 'date',
        'tr17_total_volume'     => 'decimal:4',
        'tr17_available_volume' => 'decimal:4',
    ];

    public function ro(): BelongsTo
    {
        return $this->belongsTo(Ro::class, 'm04_ro_id', 'm04_ro_id');
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'm06_prepared_by', 'm06_employee_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'm06_verified_by', 'm06_employee_id');
    }

    public function parentLots(): BelongsToMany
    {
        return $this->belongsToMany(ChemicalStockLot::class, 'tr17_solution_parent_lots', 'tr17_prep_id', 'tr15_stock_lot_id')
            ->withPivot('quantity_used', 'uom')
            ->withTimestamps();
    }

    public static function generatePrepCode($roId): string
    {
        $ro = Ro::find($roId);
        $roCode = $ro ? strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $ro->m04_name), 0, 3)) : 'LAB';
        $year = date('Y');
        $count = self::where('m04_ro_id', $roId)->whereYear('created_at', $year)->count() + 1;
        return sprintf('SOL-%s-%s-%04d', $roCode, $year, $count);
    }
}
