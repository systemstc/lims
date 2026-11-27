<?php

namespace App\Http\Controllers;

use App\Models\ChemicalSolutionPreparation;
use App\Models\ChemicalStockLot;
use App\Models\ChemicalStockTransaction;
use App\Models\Ro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SolutionController extends Controller
{
    /**
     * Display list of prepared solutions.
     */
    public function index(Request $request)
    {
        $userRoId = Session::get('ro_id');
        $userRole = Session::get('role');
        $isRoScoped = ($userRoId && $userRole !== 'ADMIN');

        $query = ChemicalSolutionPreparation::with(['parentLots.chemical', 'ro', 'preparer']);

        if ($isRoScoped) {
            $query->where('m04_ro_id', $userRoId);
        } elseif ($request->filled('ro_id')) {
            $query->where('m04_ro_id', $request->ro_id);
        }

        if ($request->filled('status')) {
            $query->where('tr17_status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('tr17_prep_code', 'like', "%{$search}%")
                  ->orWhere('tr17_solution_name', 'like', "%{$search}%")
                  ->orWhere('tr17_sop_reference', 'like', "%{$search}%");
            });
        }

        $solutions = $query->orderByDesc('tr17_prep_id')->paginate(15)->withQueryString();

        // Active parent stock lots available for preparation in this lab
        $stockLotsQuery = ChemicalStockLot::with('chemical')
            ->where('tr15_acceptance_status', 'ACCEPTED')
            ->where('tr15_current_quantity', '>', 0)
            ->where('tr15_expiry_date', '>=', now());

        if ($isRoScoped) {
            $stockLotsQuery->where('m04_ro_id', $userRoId);
        }
        $availableLots = $stockLotsQuery->orderBy('tr15_expiry_date')->get();
        $ros = Ro::where('m04_status', 'ACTIVE')->orderBy('m04_name')->get();

        return view('chemicals.solutions.index', compact('solutions', 'availableLots', 'ros', 'isRoScoped'));
    }

    /**
     * Store a newly prepared solution and deduct parent chemical quantities via ledger.
     */
    public function store(Request $request)
    {
        $userRoId = Session::get('ro_id');
        $userRole = Session::get('role');
        $targetRoId = ($userRoId && $userRole !== 'ADMIN') ? $userRoId : $request->m04_ro_id;

        $request->validate([
            'tr17_solution_name'            => 'required|string|max:255',
            'tr17_concentration_normality'  => 'nullable|string|max:100',
            'tr17_sop_reference'            => 'nullable|string|max:100',
            'tr17_prepared_date'            => 'required|date|before_or_equal:today',
            'tr17_expiry_date'              => 'required|date|after:tr17_prepared_date',
            'tr17_total_volume'             => 'required|numeric|min:0.0001',
            'tr17_uom'                      => 'required|string|max:20',
            'parent_lots'                   => 'required|array|min:1',
            'parent_lots.*.stock_lot_id'    => 'required|integer|exists:tr15_chemical_receipt_lots,tr15_stock_lot_id',
            'parent_lots.*.quantity_used'   => 'required|numeric|min:0.0001',
        ]);

        try {
            DB::beginTransaction();

            $prepCode = ChemicalSolutionPreparation::generatePrepCode($targetRoId);

            $solution = ChemicalSolutionPreparation::create([
                'tr17_prep_code'               => $prepCode,
                'm04_ro_id'                    => $targetRoId,
                'tr17_solution_name'           => trim($request->tr17_solution_name),
                'tr17_sop_reference'           => $request->tr17_sop_reference,
                'tr17_concentration_normality' => $request->tr17_concentration_normality,
                'tr17_prepared_date'           => $request->tr17_prepared_date,
                'tr17_expiry_date'             => $request->tr17_expiry_date,
                'tr17_storage_conditions'      => $request->tr17_storage_conditions,
                'tr17_total_volume'            => $request->tr17_total_volume,
                'tr17_available_volume'        => $request->tr17_total_volume,
                'tr17_uom'                     => trim($request->tr17_uom),
                'm06_prepared_by'              => Session::get('user_id'),
                'm06_verified_by'              => Session::get('user_id'),
                'tr17_status'                  => 'ACTIVE',
                'tr17_notes'                   => $request->tr17_notes,
            ]);

            // Attach parent lots and deduct inventory with ledger entry
            foreach ($request->parent_lots as $pItem) {
                $lot = ChemicalStockLot::findOrFail($pItem['stock_lot_id']);
                $qty = (float) $pItem['quantity_used'];

                if ($qty > $lot->tr15_current_quantity) {
                    throw new \Exception("Quantity {$qty} exceeds available stock in parent lot {$lot->tr15_lot_number}.");
                }

                $newBalance = $lot->tr15_current_quantity - $qty;
                $lot->update(['tr15_current_quantity' => $newBalance]);

                $solution->parentLots()->attach($lot->tr15_stock_lot_id, [
                    'quantity_used' => $qty,
                    'uom'           => $lot->tr15_uom,
                ]);

                // Immutable Stock Ledger: Log CONSUMPTION
                ChemicalStockTransaction::create([
                    'tr15_stock_lot_id'   => $lot->tr15_stock_lot_id,
                    'm04_ro_id'           => $targetRoId,
                    'tr16_tx_type'        => 'CONSUMPTION',
                    'tr16_quantity'       => -$qty,
                    'tr16_balance_after'  => $newBalance,
                    'm06_user_id'         => Session::get('user_id'),
                    'tr16_purpose'        => "Preparation of {$prepCode} ({$solution->tr17_solution_name})",
                    'tr16_remarks'        => "Parent chemical consumed for prepared solution",
                    'created_at'          => now(),
                ]);
            }

            DB::commit();

            Session::flash('type', 'success');
            Session::flash('message', "Prepared Solution {$prepCode} created successfully.");
            return redirect()->route('solutions.index');
        } catch (\Throwable $e) {
            DB::rollBack();
            Session::flash('type', 'error');
            Session::flash('message', 'Failed to prepare solution: ' . $e->getMessage());
            return back()->withInput();
        }
    }
}
