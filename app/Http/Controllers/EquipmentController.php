<?php

namespace App\Http\Controllers;

use App\Models\EquipmentMaster;
use App\Models\EquipmentCategory;
use App\Models\Ro;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class EquipmentController extends Controller
{
    /**
     * Display a listing of equipment with multi-lab filtering and status counts.
     */
    public function index(Request $request)
    {
        $userRoId = Session::get('ro_id');
        $userRole = Session::get('role');
        $isRoScoped = ($userRoId && $userRole !== 'ADMIN');

        $query = EquipmentMaster::with(['category', 'ro', 'custodian']);

        if ($isRoScoped) {
            $query->where('m04_ro_id', $userRoId);
        } elseif ($request->filled('ro_id')) {
            $query->where('m04_ro_id', $request->ro_id);
        }

        if ($request->filled('category_id')) {
            $query->where('m25_category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('m26_status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('m26_name', 'like', "%{$search}%")
                  ->orWhere('m26_equipment_code', 'like', "%{$search}%")
                  ->orWhere('m26_manufacturer', 'like', "%{$search}%")
                  ->orWhere('m26_serial_number', 'like', "%{$search}%")
                  ->orWhere('m26_location_room', 'like', "%{$search}%");
            });
        }

        // Stats calculation
        $baseStatsQuery = EquipmentMaster::query();
        if ($isRoScoped) {
            $baseStatsQuery->where('m04_ro_id', $userRoId);
        } elseif ($request->filled('ro_id')) {
            $baseStatsQuery->where('m04_ro_id', $request->ro_id);
        }

        $stats = [
            'total'           => (clone $baseStatsQuery)->count(),
            'active'          => (clone $baseStatsQuery)->where('m26_status', 'ACTIVE')->count(),
            'calibration_due' => (clone $baseStatsQuery)->where('m26_status', 'CALIBRATION_DUE')
                                    ->orWhere(function ($q) {
                                        $q->where('m26_is_calibration_required', 'YES')
                                          ->whereNotNull('m26_next_calibration_due')
                                          ->where('m26_next_calibration_due', '<=', now()->addDays(30));
                                    })->count(),
            'breakdown'       => (clone $baseStatsQuery)->whereIn('m26_status', ['BREAKDOWN', 'UNDER_MAINTENANCE'])->count(),
        ];

        $equipmentList = $query->orderBy('m26_name')->paginate(15)->withQueryString();
        $categories = EquipmentCategory::where('m25_status', 'ACTIVE')->orderBy('m25_name')->get();
        $ros = Ro::where('m04_status', 'ACTIVE')->orderBy('m04_name')->get();
        $custodians = Employee::where('m06_status', 'ACTIVE');
        if ($isRoScoped) {
            $custodians->where('m04_ro_id', $userRoId);
        }
        $custodians = $custodians->orderBy('m06_name')->get();

        return view('equipment.index', compact('equipmentList', 'categories', 'ros', 'custodians', 'stats', 'isRoScoped'));
    }

    /**
     * Store a newly created equipment record.
     */
    public function store(Request $request)
    {
        $userRoId = Session::get('ro_id');
        $userRole = Session::get('role');
        $targetRoId = ($userRoId && $userRole !== 'ADMIN') ? $userRoId : $request->m04_ro_id;

        $request->validate([
            'm26_name'                  => 'required|string|max:255',
            'm25_category_id'           => 'required|integer|exists:m25_equipment_categories,m25_category_id',
            'm26_manufacturer'          => 'required|string|max:150',
            'm26_model'                 => 'required|string|max:100',
            'm26_serial_number'         => 'required|string|max:100',
            'm26_location_room'         => 'required|string|max:100',
            'm26_is_calibration_required'=> 'required|in:YES,NO',
            'm26_calibration_interval_days' => 'nullable|integer|min:1',
            'm26_last_calibrated_at'    => 'nullable|date',
            'm26_is_pm_required'        => 'required|in:YES,NO',
            'm26_pm_interval_days'      => 'nullable|integer|min:1',
            'm26_equipment_type'        => 'required|in:TESTING,SUPPORTING,UTILITY',
            'operating_manual'          => 'nullable|file|mimes:pdf|max:10240',
            'photo'                     => 'nullable|image|max:5120',
        ]);

        try {
            DB::beginTransaction();

            $calInterval = $request->m26_calibration_interval_days ?? 365;
            $nextCalDue = null;
            if ($request->m26_is_calibration_required === 'YES') {
                $lastCal = $request->m26_last_calibrated_at ? Carbon::parse($request->m26_last_calibrated_at) : Carbon::today();
                $nextCalDue = $lastCal->copy()->addDays($calInterval);
            }

            $pmInterval = $request->m26_pm_interval_days ?? 90;
            $nextPmDue = null;
            if ($request->m26_is_pm_required === 'YES') {
                $nextPmDue = Carbon::today()->addDays($pmInterval);
            }

            $manualPath = null;
            if ($request->hasFile('operating_manual')) {
                $manualPath = $request->file('operating_manual')->store('equipment/manuals', 'public');
            }

            $photoPath = null;
            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')->store('equipment/photos', 'public');
            }

            $equipmentCode = EquipmentMaster::generateCode($targetRoId);

            $equipment = EquipmentMaster::create([
                'm26_equipment_code'            => $equipmentCode,
                'm04_ro_id'                     => $targetRoId,
                'm25_category_id'               => $request->m25_category_id,
                'm26_name'                      => trim($request->m26_name),
                'm26_manufacturer'              => trim($request->m26_manufacturer),
                'm26_model'                     => trim($request->m26_model),
                'm26_serial_number'             => trim($request->m26_serial_number),
                'm26_purchase_date'             => $request->m26_purchase_date,
                'm26_purchase_value'            => $request->m26_purchase_value,
                'm26_po_reference'              => $request->m26_po_reference,
                'm26_installation_date'         => $request->m26_installation_date,
                'm26_commissioning_date'        => $request->m26_commissioning_date,
                'm26_location_room'             => trim($request->m26_location_room),
                'm06_custodian_id'              => $request->m06_custodian_id,
                'm26_technical_specs'           => $request->m26_technical_specs,
                'm26_is_calibration_required'   => $request->m26_is_calibration_required,
                'm26_calibration_interval_days' => $calInterval,
                'm26_next_calibration_due'      => $nextCalDue,
                'm26_last_calibrated_at'        => $request->m26_last_calibrated_at,
                'm26_is_pm_required'            => $request->m26_is_pm_required,
                'm26_pm_interval_days'          => $pmInterval,
                'm26_next_pm_due'               => $nextPmDue,
                'm26_warranty_expiry'           => $request->m26_warranty_expiry,
                'm26_amc_details'               => $request->m26_amc_details,
                'm26_operating_manual_path'     => $manualPath,
                'm26_photo_path'                => $photoPath,
                'm26_equipment_type'            => $request->m26_equipment_type,
                'm26_status'                    => 'ACTIVE',
                'created_by'                    => Session::get('user_id'),
            ]);

            DB::commit();

            Session::flash('type', 'success');
            Session::flash('message', "Equipment {$equipmentCode} ({$equipment->m26_name}) registered successfully.");
            return redirect()->route('equipment.index');
        } catch (\Throwable $e) {
            DB::rollBack();
            Session::flash('type', 'error');
            Session::flash('message', 'Failed to register equipment: ' . $e->getMessage());
            return back()->withInput();
        }
    }

    /**
     * Display equipment lifecycle detail card and calibration logs.
     */
    public function show($id)
    {
        $equipment = EquipmentMaster::with(['category', 'ro', 'custodian', 'calibrations.reviewer', 'calibrations.approver'])
            ->findOrFail($id);

        return view('equipment.show', compact('equipment'));
    }

    /**
     * Update equipment attributes and custodian.
     */
    public function update(Request $request, $id)
    {
        $equipment = EquipmentMaster::findOrFail($id);

        $request->validate([
            'm26_name'                  => 'required|string|max:255',
            'm25_category_id'           => 'required|integer',
            'm26_manufacturer'          => 'required|string|max:150',
            'm26_model'                 => 'required|string|max:100',
            'm26_serial_number'         => 'required|string|max:100',
            'm26_location_room'         => 'required|string|max:100',
            'm26_status'                => 'required|string',
            'm06_custodian_id'          => 'nullable|integer',
            'operating_manual'          => 'nullable|file|mimes:pdf|max:10240',
            'photo'                     => 'nullable|image|max:5120',
        ]);

        $updateData = [
            'm26_name'          => trim($request->m26_name),
            'm25_category_id'   => $request->m25_category_id,
            'm26_manufacturer'  => trim($request->m26_manufacturer),
            'm26_model'         => trim($request->m26_model),
            'm26_serial_number' => trim($request->m26_serial_number),
            'm26_location_room' => trim($request->m26_location_room),
            'm26_status'        => $request->m26_status,
            'm06_custodian_id'  => $request->m06_custodian_id,
            'm26_technical_specs'=> $request->m26_technical_specs,
            'm26_amc_details'   => $request->m26_amc_details,
            'updated_by'        => Session::get('user_id'),
        ];

        if ($request->hasFile('operating_manual')) {
            $updateData['m26_operating_manual_path'] = $request->file('operating_manual')->store('equipment/manuals', 'public');
        }

        if ($request->hasFile('photo')) {
            $updateData['m26_photo_path'] = $request->file('photo')->store('equipment/photos', 'public');
        }

        $equipment->update($updateData);

        Session::flash('type', 'success');
        Session::flash('message', "Equipment {$equipment->m26_equipment_code} updated successfully.");
        return redirect()->route('equipment.show', $equipment->m26_equipment_id);
    }
}
