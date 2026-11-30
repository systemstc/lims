<?php

namespace App\Http\Controllers;

use App\Models\ChemicalMaster;
use App\Models\ChemicalCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;

class ChemicalController extends Controller
{
    /**
     * Display central chemical master catalog.
     */
    public function index(Request $request)
    {
        $userRoId = Session::get('ro_id');
        $userRole = Session::get('role');

        $query = ChemicalMaster::with(['category']);

        if ($request->filled('category_id')) {
            $query->where('m28_category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('m27_status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('m27_name', 'like', "%{$search}%")
                  ->orWhere('m27_chemical_code', 'like', "%{$search}%")
                  ->orWhere('m27_cas_number', 'like', "%{$search}%")
                  ->orWhere('m27_common_name', 'like', "%{$search}%");
            });
        }

        $chemicals = $query->orderBy('m27_name')->paginate(15)->withQueryString();
        $categories = ChemicalCategory::where('m28_status', 'ACTIVE')->orderBy('m28_name')->get();

        return view('chemicals.index', compact('chemicals', 'categories', 'userRoId'));
    }

    /**
     * Store a newly created chemical in master catalog.
     */
    public function store(Request $request)
    {
        $request->validate([
            'm27_name'              => 'required|string|max:255',
            'm28_category_id'       => 'required|integer|exists:m28_chemical_categories,m28_category_id',
            'm27_common_name'       => 'nullable|string|max:255',
            'm27_cas_number'        => 'nullable|string|max:50',
            'm27_formula'           => 'nullable|string|max:100',
            'm27_grade'             => 'nullable|string|max:100',
            'm27_physical_state'    => 'required|in:SOLID,LIQUID,GAS',
            'm27_uom'               => 'required|string|max:20',
            'm27_storage_condition' => 'nullable|string|max:150',
            'm27_min_stock_level'   => 'nullable|numeric|min:0',
            'm27_max_stock_level'   => 'nullable|numeric|min:0',
            'sds_file'              => 'nullable|file|mimes:pdf|max:10240',
        ]);

        try {
            DB::beginTransaction();

            $sdsPath = null;
            if ($request->hasFile('sds_file')) {
                $sdsPath = $request->file('sds_file')->store('chemicals/sds', 'public');
            }

            $code = ChemicalMaster::generateCode();

            $chemical = ChemicalMaster::create([
                'm27_chemical_code'        => $code,
                'm28_category_id'          => $request->m28_category_id,
                'm27_name'                 => trim($request->m27_name),
                'm27_common_name'          => $request->m27_common_name ? trim($request->m27_common_name) : null,
                'm27_synonyms'             => $request->m27_synonyms,
                'm27_cas_number'           => $request->m27_cas_number ? trim($request->m27_cas_number) : null,
                'm27_formula'              => $request->m27_formula,
                'm27_molecular_weight'     => $request->m27_molecular_weight,
                'm27_grade'                => $request->m27_grade,
                'm27_purity_percent'       => $request->m27_purity_percent,
                'm27_physical_state'       => $request->m27_physical_state,
                'm27_uom'                  => trim($request->m27_uom),
                'm27_ghs_hazard_symbols'   => $request->m27_ghs_hazard_symbols ?? [],
                'm27_hazard_classification'=> $request->m27_hazard_classification,
                'm27_storage_condition'    => $request->m27_storage_condition,
                'm27_incompatibility_notes'=> $request->m27_incompatibility_notes,
                'm27_min_stock_level'      => $request->m27_min_stock_level ?? 0,
                'm27_max_stock_level'      => $request->m27_max_stock_level ?? 0,
                'm27_preferred_supplier'   => $request->m27_preferred_supplier,
                'm27_sds_file_path'        => $sdsPath,
                'm27_sds_version'          => $request->m27_sds_version,
                'm27_status'               => 'ACTIVE',
                'created_by'               => Session::get('user_id'),
            ]);

            DB::commit();

            Session::flash('type', 'success');
            Session::flash('message', "Chemical {$code} ({$chemical->m27_name}) registered successfully.");
            return redirect()->route('chemicals.index');
        } catch (\Throwable $e) {
            DB::rollBack();
            Session::flash('type', 'error');
            Session::flash('message', 'Failed to register chemical: ' . $e->getMessage());
            return back()->withInput();
        }
    }

    /**
     * Update an existing chemical in the catalog.
     */
    public function update(Request $request, $id)
    {
        $chemical = ChemicalMaster::findOrFail($id);

        $request->validate([
            'm27_name'              => 'required|string|max:255',
            'm28_category_id'       => 'required|integer',
            'm27_grade'             => 'nullable|string|max:100',
            'm27_uom'               => 'required|string|max:20',
            'm27_min_stock_level'   => 'nullable|numeric|min:0',
            'm27_max_stock_level'   => 'nullable|numeric|min:0',
            'sds_file'              => 'nullable|file|mimes:pdf|max:10240',
        ]);

        $updateData = [
            'm27_name'              => trim($request->m27_name),
            'm28_category_id'       => $request->m28_category_id,
            'm27_common_name'       => $request->m27_common_name,
            'm27_cas_number'        => $request->m27_cas_number,
            'm27_grade'             => $request->m27_grade,
            'm27_uom'               => trim($request->m27_uom),
            'm27_storage_condition' => $request->m27_storage_condition,
            'm27_min_stock_level'   => $request->m27_min_stock_level ?? 0,
            'm27_max_stock_level'   => $request->m27_max_stock_level ?? 0,
            'm27_status'            => $request->m27_status ?? 'ACTIVE',
        ];

        if ($request->hasFile('sds_file')) {
            $updateData['m27_sds_file_path'] = $request->file('sds_file')->store('chemicals/sds', 'public');
        }

        $chemical->update($updateData);

        Session::flash('type', 'success');
        Session::flash('message', "Chemical {$chemical->m27_chemical_code} updated successfully.");
        return redirect()->route('chemicals.index');
    }
}
