<?php

namespace App\Http\Controllers;

use App\Models\EquipmentCalibration;
use App\Models\EquipmentMaster;
use App\Models\Ro;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CalibrationController extends Controller
{
    /**
     * Display calibration schedules and records.
     */
    public function index(Request $request)
    {
        $userRoId = Session::get('ro_id');
        $userRole = Session::get('role');
        $isRoScoped = ($userRoId && $userRole !== 'ADMIN');

        $query = EquipmentCalibration::with(['equipment.category', 'ro', 'reviewer', 'approver']);

        if ($isRoScoped) {
            $query->where('m04_ro_id', $userRoId);
        } elseif ($request->filled('ro_id')) {
            $query->where('m04_ro_id', $request->ro_id);
        }

        if ($request->filled('status')) {
            $query->where('tr12_approval_status', $request->status);
        }

        if ($request->filled('result')) {
            $query->where('tr12_overall_result', $request->result);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('tr12_certificate_number', 'like', "%{$search}%")
                  ->orWhere('tr12_agency_name', 'like', "%{$search}%")
                  ->orWhereHas('equipment', function ($eq) use ($search) {
                      $eq->where('m26_name', 'like', "%{$search}%")
                         ->orWhere('m26_equipment_code', 'like', "%{$search}%");
                  });
            });
        }

        $calibrations = $query->orderByDesc('tr12_calibration_date')->paginate(15)->withQueryString();

        // Overdue and upcoming calibration equipment queries
        $equipmentDueQuery = EquipmentMaster::with(['category', 'ro', 'custodian'])
            ->where('m26_is_calibration_required', 'YES')
            ->whereNotNull('m26_next_calibration_due');

        if ($isRoScoped) {
            $equipmentDueQuery->where('m04_ro_id', $userRoId);
        } elseif ($request->filled('ro_id')) {
            $equipmentDueQuery->where('m04_ro_id', $request->ro_id);
        }

        $upcomingList = (clone $equipmentDueQuery)
            ->whereBetween('m26_next_calibration_due', [now(), now()->addDays(30)])
            ->orderBy('m26_next_calibration_due')
            ->get();

        $overdueList = (clone $equipmentDueQuery)
            ->where('m26_next_calibration_due', '<', now())
            ->orderBy('m26_next_calibration_due')
            ->get();

        $ros = Ro::where('m04_status', 'ACTIVE')->orderBy('m04_name')->get();

        // Equipment list for the "Log Calibration" modal
        $equipQuery = EquipmentMaster::where('m26_status', '!=', 'RETIRED')
            ->where('m26_is_calibration_required', 'YES');
        if ($isRoScoped) {
            $equipQuery->where('m04_ro_id', $userRoId);
        }
        $equipments = $equipQuery->orderBy('m26_name')->get();

        return view('equipment.calibration.index', compact('calibrations', 'upcomingList', 'overdueList', 'ros', 'equipments', 'isRoScoped'));
    }

    /**
     * Store a newly recorded calibration event.
     */
    public function store(Request $request)
    {
        $request->validate([
            'm26_equipment_id'          => 'required|integer|exists:m26_equipment_master,m26_equipment_id',
            'tr12_calibration_type'     => 'required|in:INTERNAL,EXTERNAL',
            'tr12_agency_name'          => 'required|string|max:200',
            'tr12_agency_nabl_accr_no'  => 'nullable|string|max:100',
            'tr12_certificate_number'   => 'required|string|max:100',
            'tr12_calibration_date'     => 'required|date|before_or_equal:today',
            'tr12_valid_upto'           => 'required|date|after:tr12_calibration_date',
            'tr12_overall_result'       => 'required|in:WITHIN_LIMITS,OUTSIDE_LIMITS,REQUIRES_TECHNICAL_REVIEW,CALIBRATION_INCOMPLETE,NOT_APPLICABLE',
            'certificate_file'          => 'nullable|file|mimes:pdf|max:15360',
            'tr12_method_standard'      => 'nullable|string|max:200',
            'tr12_measurement_range'    => 'nullable|string|max:200',
            'tr12_uncertainty'          => 'nullable|string|max:200',
            'tr12_acceptance_criteria'  => 'nullable|string',
            'tr12_adjustments_done'     => 'nullable|string',
        ]);

        $equipment = EquipmentMaster::findOrFail($request->m26_equipment_id);
        $userRoId = Session::get('ro_id') ?? $equipment->m04_ro_id;

        try {
            DB::beginTransaction();

            $certPath = null;
            if ($request->hasFile('certificate_file')) {
                $certPath = $request->file('certificate_file')->store('equipment/calibration_certificates', 'public');
            }

            $calibration = EquipmentCalibration::create([
                'm26_equipment_id'          => $equipment->m26_equipment_id,
                'm04_ro_id'                 => $equipment->m04_ro_id,
                'tr12_calibration_type'     => $request->tr12_calibration_type,
                'tr12_agency_name'          => trim($request->tr12_agency_name),
                'tr12_agency_nabl_accr_no'  => $request->tr12_agency_nabl_accr_no ? trim($request->tr12_agency_nabl_accr_no) : null,
                'tr12_certificate_number'   => trim($request->tr12_certificate_number),
                'tr12_calibration_date'     => $request->tr12_calibration_date,
                'tr12_valid_upto'           => $request->tr12_valid_upto,
                'tr12_method_standard'      => $request->tr12_method_standard,
                'tr12_measurement_range'    => $request->tr12_measurement_range,
                'tr12_uncertainty'          => $request->tr12_uncertainty,
                'tr12_acceptance_criteria'  => $request->tr12_acceptance_criteria,
                'tr12_overall_result'       => $request->tr12_overall_result,
                'tr12_certificate_file'     => $certPath,
                'tr12_adjustments_done'     => $request->tr12_adjustments_done,
                'tr12_approval_status'      => 'APPROVED', // Default to approved on entry unless flagged
                'created_by'                => Session::get('user_id'),
            ]);

            // Synchronize Equipment Master status and next calibration date
            if ($request->tr12_overall_result === 'WITHIN_LIMITS') {
                $equipment->update([
                    'm26_last_calibrated_at'   => $request->tr12_calibration_date,
                    'm26_next_calibration_due' => $request->tr12_valid_upto,
                    'm26_status'               => 'ACTIVE',
                    'updated_by'               => Session::get('user_id'),
                ]);
            } elseif ($request->tr12_overall_result === 'OUTSIDE_LIMITS') {
                // Out of tolerance: Flag equipment as QUARANTINED (ISO 17025 requirement)
                $equipment->update([
                    'm26_last_calibrated_at'   => $request->tr12_calibration_date,
                    'm26_status'               => 'QUARANTINED',
                    'updated_by'               => Session::get('user_id'),
                ]);
            }

            DB::commit();

            Session::flash('type', 'success');
            Session::flash('message', "Calibration certificate {$calibration->tr12_certificate_number} recorded successfully for {$equipment->m26_equipment_code}.");
            return redirect()->route('calibration.index');
        } catch (\Throwable $e) {
            DB::rollBack();
            Session::flash('type', 'error');
            Session::flash('message', 'Failed to record calibration: ' . $e->getMessage());
            return back()->withInput();
        }
    }

    /**
     * Review or approve a calibration record.
     */
    public function review(Request $request, $id)
    {
        $calibration = EquipmentCalibration::with('equipment')->findOrFail($id);

        $request->validate([
            'tr12_approval_status'  => 'required|in:APPROVED,REJECTED',
            'tr12_approval_remarks' => 'nullable|string',
        ]);

        $userId = Session::get('user_id');

        $calibration->update([
            'tr12_approval_status'  => $request->tr12_approval_status,
            'tr12_approval_remarks' => $request->tr12_approval_remarks,
            'm06_reviewed_by'       => $userId,
            'm06_approved_by'       => $userId,
        ]);

        // If approved and within limits, ensure equipment is active
        if ($request->tr12_approval_status === 'APPROVED' && $calibration->tr12_overall_result === 'WITHIN_LIMITS') {
            $calibration->equipment->update([
                'm26_status'               => 'ACTIVE',
                'm26_next_calibration_due' => $calibration->tr12_valid_upto,
            ]);
        }

        Session::flash('type', 'success');
        Session::flash('message', "Calibration record {$calibration->tr12_certificate_number} status updated to {$request->tr12_approval_status}.");
        return redirect()->back();
    }
}
