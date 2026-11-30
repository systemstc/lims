<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChemicalStockLot extends Model
{
    protected $table = 'tr15_chemical_receipt_lots';
    protected $primaryKey = 'tr15_stock_lot_id';

    protected $fillable = [
        'tr15_lot_number',
        'm27_chemical_id',
        'm04_ro_id',
        'tr15_supplier_name',
        'tr15_manufacturer',
        'tr15_mfg_batch_no',
        'tr15_po_reference',
        'tr15_invoice_reference',
        'tr15_quantity_received',
        'tr15_current_quantity',
        'tr15_uom',
        'tr15_receipt_date',
        'tr15_mfg_date',
        'tr15_expiry_date',
        'tr15_retest_date',
        'tr15_container_opened_date',
        'tr15_in_use_expiry_date',
        'tr15_storage_location',
        'tr15_coa_file_path',
        'tr15_acceptance_status',
        'tr15_rejection_reason',
        'm06_received_by',
        'm06_accepted_by',
    ];

    protected $casts = [
        'tr15_receipt_date'           => 'date',
        'tr15_mfg_date'               => 'date',
        'tr15_expiry_date'            => 'date',
        'tr15_retest_date'            => 'date',
        'tr15_container_opened_date'  => 'date',
        'tr15_in_use_expiry_date'     => 'date',
        'tr15_quantity_received'      => 'decimal:4',
        'tr15_current_quantity'       => 'decimal:4',
    ];

    public function chemical(): BelongsTo
    {
        return $this->belongsTo(ChemicalMaster::class, 'm27_chemical_id', 'm27_chemical_id');
    }

    public function ro(): BelongsTo
    {
        return $this->belongsTo(Ro::class, 'm04_ro_id', 'm04_ro_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'm06_received_by', 'm06_employee_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(ChemicalStockTransaction::class, 'tr15_stock_lot_id', 'tr15_stock_lot_id')
            ->orderByDesc('tr16_tx_id');
    }

    public function isExpired(): bool
    {
        return $this->tr15_expiry_date->isPast();
    }

    public function isAvailable(): bool
    {
        return $this->tr15_acceptance_status === 'ACCEPTED' 
            && $this->tr15_current_quantity > 0 
            && !$this->isExpired();
    }

    public static function generateLotNumber($roId): string
    {
        $ro = Ro::find($roId);
        $roCode = $ro ? strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $ro->m04_name), 0, 3)) : 'LAB';
        $year = date('Y');
        $count = self::where('m04_ro_id', $roId)->whereYear('created_at', $year)->count() + 1;
        return sprintf('LOT-%s-%s-%04d', $roCode, $year, $count);
    }
}
