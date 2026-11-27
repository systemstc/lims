<?php

namespace App\Http\Controllers;

use App\Models\ChemicalStockLot;
use App\Models\ChemicalStockTransaction;
use App\Models\ChemicalMaster;
use App\Models\Ro;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ChemicalInventoryController extends Controller
{
    /**
     * Display batch-wise chemical stock lots (FEFO view).
     */
    public function index(Request $request)
    {
        $userRoId = Session::get('ro_id');
        $userRole = Session::get('role');
        $isRoScoped = ($userRoId && $userRole !== 'ADMIN');

        $query = ChemicalStockLot::with(['chemical.category', 'ro', 'receiver']);

        if ($isRoScoped) {
            $query->where('m04_ro_id', $userRoId);
        } elseif ($request->filled('ro_id')) {
            $query->where('m04_ro_id', $request->ro_id);
        }

        if ($request->filled('status')) {
            $query->where('tr15_acceptance_status', $request->status);
        }

        if ($request->filled('chemical_id')) {
            $query->where('m27_chemical_id', $request->chemical_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('tr15_lot_number', 'like', "%{$search}%")
                  ->orWhere('tr15_mfg_batch_no', 'like', "%{$search}%")
                  ->orWhere('tr15_storage_location', 'like', "%{$search}%")
                  ->orWhereHas('chemical', function ($ch) use ($search) {
                      $ch->where('m27_name', 'like', "%{$search}%")
                         ->orWhere('m27_chemical_code', 'like', "%{$search}%")
                         ->orWhere('m27_cas_number', 'like', "%{$search}%");
                  });
            });
        }

        // Stats queries
        $baseQuery = ChemicalStockLot::query();
        if ($isRoScoped) {
            $baseQuery->where('m04_ro_id', $userRoId);
        } elseif ($request->filled('ro_id')) {
            $baseQuery->where('m04_ro_id', $request->ro_id);
        }

        $stats = [
            'total_lots'     => (clone $baseQuery)->count(),
            'active_lots'    => (clone $baseQuery)->where('tr15_acceptance_status', 'ACCEPTED')->where('tr15_current_quantity', '>', 0)->count(),
            'expiring_soon'  => (clone $baseQuery)->where('tr15_acceptance_status', 'ACCEPTED')
                                    ->where('tr15_current_quantity', '>', 0)
                                    ->whereBetween('tr15_expiry_date', [now(), now()->addDays(30)])->count(),
            'expired_lots'   => (clone $baseQuery)->where('tr15_current_quantity', '>', 0)
                                    ->where('tr15_expiry_date', '<', now())->count(),
        ];

        // FEFO order: Earliest expiring first
        $stockLots = $query->orderBy('tr15_expiry_date', 'asc')->paginate(15)->withQueryString();

        $chemicals = ChemicalMaster::where('m27_status', 'ACTIVE')->orderBy('m27_name')->get();
        $ros = Ro::where('m04_status', 'ACTIVE')->orderBy('m04_name')->get();

        return view('chemicals.inventory.index', compact('stockLots', 'chemicals', 'ros', 'stats', 'isRoScoped'));
    }

    /**
     * Store inward chemical goods receipt and record initial ledger transaction.
     */
    public function storeReceipt(Request $request)
    {
        $userRoId = Session::get('ro_id');
        $userRole = Session::get('role');
        $targetRoId = ($userRoId && $userRole !== 'ADMIN') ? $userRoId : $request->m04_ro_id;

        $request->validate([
            'm27_chemical_id'         => 'required|integer|exists:m27_chemical_master,m27_chemical_id',
            'tr15_supplier_name'      => 'required|string|max:150',
            'tr15_manufacturer'       => 'required|string|max:150',
            'tr15_mfg_batch_no'       => 'required|string|max:100',
            'tr15_quantity_received'  => 'required|numeric|min:0.0001',
            'tr15_uom'                => 'required|string|max:20',
            'tr15_receipt_date'       => 'required|date|before_or_equal:today',
            'tr15_expiry_date'        => 'required|date|after:tr15_receipt_date',
            'tr15_storage_location'   => 'required|string|max:150',
            'coa_file'                => 'nullable|file|mimes:pdf|max:10240',
        ]);

        try {
            DB::beginTransaction();

            $coaPath = null;
            if ($request->hasFile('coa_file')) {
                $coaPath = $request->file('coa_file')->store('chemicals/coa', 'public');
            }

            $lotNumber = ChemicalStockLot::generateLotNumber($targetRoId);

            $lot = ChemicalStockLot::create([
                'tr15_lot_number'         => $lotNumber,
                'm27_chemical_id'         => $request->m27_chemical_id,
                'm04_ro_id'               => $targetRoId,
                'tr15_supplier_name'      => trim($request->tr15_supplier_name),
                'tr15_manufacturer'       => trim($request->tr15_manufacturer),
                'tr15_mfg_batch_no'       => trim($request->tr15_mfg_batch_no),
                'tr15_po_reference'       => $request->tr15_po_reference,
                'tr15_invoice_reference'  => $request->tr15_invoice_reference,
                'tr15_quantity_received'  => $request->tr15_quantity_received,
                'tr15_current_quantity'   => $request->tr15_quantity_received,
                'tr15_uom'                => trim($request->tr15_uom),
                'tr15_receipt_date'       => $request->tr15_receipt_date,
                'tr15_mfg_date'           => $request->tr15_mfg_date,
                'tr15_expiry_date'        => $request->tr15_expiry_date,
                'tr15_storage_location'   => trim($request->tr15_storage_location),
                'tr15_coa_file_path'      => $coaPath,
                'tr15_acceptance_status'  => 'ACCEPTED', // Accepted directly or Quarantined
                'm06_received_by'         => Session::get('user_id'),
                'm06_accepted_by'         => Session::get('user_id'),
            ]);

            // Immutable Stock Ledger: Log RECEIPT
            ChemicalStockTransaction::create([
                'tr15_stock_lot_id'   => $lot->tr15_stock_lot_id,
                'm04_ro_id'           => $targetRoId,
                'tr16_tx_type'        => 'RECEIPT',
                'tr16_quantity'       => $lot->tr15_quantity_received,
                'tr16_balance_after'  => $lot->tr15_current_quantity,
                'm06_user_id'         => Session::get('user_id'),
                'tr16_purpose'        => 'Initial Goods Receipt',
                'tr16_remarks'        => "Batch #{$lot->tr15_mfg_batch_no} from {$lot->tr15_supplier_name}",
                'created_at'          => now(),
            ]);

            DB::commit();

            Session::flash('type', 'success');
            Session::flash('message', "Stock Lot {$lotNumber} received and registered successfully.");
            return redirect()->route('chemical-inventory.index');
        } catch (\Throwable $e) {
            DB::rollBack();
            Session::flash('type', 'error');
            Session::flash('message', 'Failed to register stock lot: ' . $e->getMessage());
            return back()->withInput();
        }
    }

    /**
     * Issue chemical quantity for sample testing or laboratory activity (Enforcing FEFO).
     */
    public function storeIssue(Request $request)
    {
        $request->validate([
            'tr15_stock_lot_id' => 'required|integer|exists:tr15_chemical_receipt_lots,tr15_stock_lot_id',
            'quantity_issued'   => 'required|numeric|min:0.0001',
            'purpose'           => 'required|string|max:255',
            'tr04_reference_id' => 'nullable|string|max:100',
        ]);

        $lot = ChemicalStockLot::with('chemical')->findOrFail($request->tr15_stock_lot_id);

        if (!$lot->isAvailable()) {
            Session::flash('type', 'error');
            Session::flash('message', "Cannot issue from Lot {$lot->tr15_lot_number}: The lot is either expired, quarantined, or depleted.");
            return back();
        }

        if ($request->quantity_issued > $lot->tr15_current_quantity) {
            Session::flash('type', 'error');
            Session::flash('message', "Requested quantity ({$request->quantity_issued} {$lot->tr15_uom}) exceeds available balance ({$lot->tr15_current_quantity} {$lot->tr15_uom}).");
            return back();
        }

        try {
            DB::beginTransaction();

            $newBalance = $lot->tr15_current_quantity - $request->quantity_issued;
            $lot->update(['tr15_current_quantity' => $newBalance]);

            // Immutable Stock Ledger: Log ISSUE
            ChemicalStockTransaction::create([
                'tr15_stock_lot_id'   => $lot->tr15_stock_lot_id,
                'm04_ro_id'           => $lot->m04_ro_id,
                'tr16_tx_type'        => 'ISSUE',
                'tr16_quantity'       => -$request->quantity_issued,
                'tr16_balance_after'  => $newBalance,
                'tr04_reference_id'   => $request->tr04_reference_id ? trim($request->tr04_reference_id) : null,
                'm06_user_id'         => Session::get('user_id'),
                'tr16_purpose'        => $request->purpose,
                'tr16_remarks'        => $request->remarks,
                'created_at'          => now(),
            ]);

            DB::commit();

            Session::flash('type', 'success');
            Session::flash('message', "Issued {$request->quantity_issued} {$lot->tr15_uom} from Lot {$lot->tr15_lot_number}. Remaining: {$newBalance} {$lot->tr15_uom}.");
            return redirect()->back();
        } catch (\Throwable $e) {
            DB::rollBack();
            Session::flash('type', 'error');
            Session::flash('message', 'Failed to issue chemical: ' . $e->getMessage());
            return back();
        }
    }

    /**
     * Display the immutable stock transaction ledger for auditing.
     */
    public function transactions(Request $request)
    {
        $userRoId = Session::get('ro_id');
        $userRole = Session::get('role');
        $isRoScoped = ($userRoId && $userRole !== 'ADMIN');

        $query = ChemicalStockTransaction::with(['stockLot.chemical', 'ro', 'user']);

        if ($isRoScoped) {
            $query->where('m04_ro_id', $userRoId);
        } elseif ($request->filled('ro_id')) {
            $query->where('m04_ro_id', $request->ro_id);
        }

        if ($request->filled('tx_type')) {
            $query->where('tr16_tx_type', $request->tx_type);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('tr04_reference_id', 'like', "%{$search}%")
                  ->orWhere('tr16_purpose', 'like', "%{$search}%")
                  ->orWhereHas('stockLot', function ($sl) use ($search) {
                      $sl->where('tr15_lot_number', 'like', "%{$search}%")
                         ->orWhere('tr15_mfg_batch_no', 'like', "%{$search}%");
                  });
            });
        }

        $transactions = $query->orderByDesc('tr16_tx_id')->paginate(20)->withQueryString();
        $ros = Ro::where('m04_status', 'ACTIVE')->orderBy('m04_name')->get();

        return view('chemicals.transactions.index', compact('transactions', 'ros', 'isRoScoped'));
    }
}
