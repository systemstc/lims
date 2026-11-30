<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChemicalStockTransaction extends Model
{
    public $timestamps = false;
    protected $table = 'tr16_chemical_stock_transactions';
    protected $primaryKey = 'tr16_tx_id';

    protected $fillable = [
        'tr15_stock_lot_id',
        'm04_ro_id',
        'tr16_tx_type',
        'tr16_quantity',
        'tr16_balance_after',
        'tr04_reference_id',
        'm12_test_number',
        'm06_user_id',
        'm06_authorized_by',
        'tr16_purpose',
        'tr16_remarks',
        'created_at',
    ];

    protected $casts = [
        'tr16_quantity'      => 'decimal:4',
        'tr16_balance_after' => 'decimal:4',
        'created_at'         => 'datetime',
    ];

    public function stockLot(): BelongsTo
    {
        return $this->belongsTo(ChemicalStockLot::class, 'tr15_stock_lot_id', 'tr15_stock_lot_id');
    }

    public function ro(): BelongsTo
    {
        return $this->belongsTo(Ro::class, 'm04_ro_id', 'm04_ro_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'm06_user_id', 'm06_employee_id');
    }
}
