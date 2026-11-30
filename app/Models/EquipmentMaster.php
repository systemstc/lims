<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentMaster extends Model
{
    protected $table = 'm26_equipment_master';
    protected $primaryKey = 'm26_equipment_id';

    protected $fillable = [
        'm26_equipment_code',
        'm04_ro_id',
        'm25_category_id',
        'm26_name',
        'm26_manufacturer',
        'm26_model',
        'm26_serial_number',
        'm26_purchase_date',
        'm26_purchase_value',
        'm26_po_reference',
        'm26_installation_date',
        'm26_commissioning_date',
        'm26_location_room',
        'm06_custodian_id',
        'm26_technical_specs',
        'm26_is_calibration_required',
        'm26_calibration_interval_days',
        'm26_next_calibration_due',
        'm26_last_calibrated_at',
        'm26_is_pm_required',
        'm26_pm_interval_days',
        'm26_next_pm_due',
        'm26_last_pm_at',
        'm26_warranty_expiry',
        'm26_amc_details',
        'm26_operating_manual_path',
        'm26_sop_document_path',
        'm26_photo_path',
        'm26_qr_code_path',
        'm26_equipment_type',
        'm26_status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'm26_purchase_date'       => 'date',
        'm26_installation_date'   => 'date',
        'm26_commissioning_date'  => 'date',
        'm26_next_calibration_due'=> 'date',
        'm26_last_calibrated_at'  => 'date',
        'm26_next_pm_due'         => 'date',
        'm26_last_pm_at'          => 'date',
        'm26_warranty_expiry'     => 'date',
        'm26_purchase_value'      => 'decimal:2',
    ];

    public function ro(): BelongsTo
    {
        return $this->belongsTo(Ro::class, 'm04_ro_id', 'm04_ro_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'm25_category_id', 'm25_category_id');
    }

    public function custodian(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'm06_custodian_id', 'm06_employee_id');
    }

    public function calibrations(): HasMany
    {
        return $this->hasMany(EquipmentCalibration::class, 'm26_equipment_id', 'm26_equipment_id')
            ->orderByDesc('tr12_calibration_date');
    }

    public function isCalibrationOverdue(): bool
    {
        if ($this->m26_is_calibration_required !== 'YES' || !$this->m26_next_calibration_due) {
            return false;
        }
        return $this->m26_next_calibration_due->isPast();
    }

    public function isEligibleForTesting(): bool
    {
        if ($this->m26_status !== 'ACTIVE') {
            return false;
        }
        if ($this->m26_is_calibration_required === 'YES' && $this->isCalibrationOverdue()) {
            return false;
        }
        return true;
    }

    public static function generateCode($roId): string
    {
        $ro = Ro::find($roId);
        $roCode = $ro ? strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $ro->m04_name), 0, 3)) : 'LAB';
        $count = self::where('m04_ro_id', $roId)->count() + 1;
        return sprintf('EQP-%s-%04d', $roCode, $count);
    }
}
