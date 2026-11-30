<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentCalibration extends Model
{
    protected $table = 'tr12_equipment_calibrations';
    protected $primaryKey = 'tr12_calibration_id';

    protected $fillable = [
        'm26_equipment_id',
        'm04_ro_id',
        'tr12_calibration_type',
        'tr12_agency_name',
        'tr12_agency_nabl_accr_no',
        'tr12_certificate_number',
        'tr12_calibration_date',
        'tr12_valid_upto',
        'tr12_method_standard',
        'tr12_measurement_range',
        'tr12_uncertainty',
        'tr12_acceptance_criteria',
        'tr12_overall_result',
        'tr12_certificate_file',
        'tr12_adjustments_done',
        'm06_reviewed_by',
        'm06_approved_by',
        'tr12_approval_status',
        'tr12_approval_remarks',
        'created_by',
    ];

    protected $casts = [
        'tr12_calibration_date' => 'date',
        'tr12_valid_upto'       => 'date',
    ];

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(EquipmentMaster::class, 'm26_equipment_id', 'm26_equipment_id');
    }

    public function ro(): BelongsTo
    {
        return $this->belongsTo(Ro::class, 'm04_ro_id', 'm04_ro_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'm06_reviewed_by', 'm06_employee_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'm06_approved_by', 'm06_employee_id');
    }
}
