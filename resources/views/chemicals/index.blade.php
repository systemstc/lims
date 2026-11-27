@extends('layouts.app_back')
@section('content')
<div class="container-fluid">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            <div class="components-preview wide-xxl mx-auto">
                <div class="nk-block nk-block-lg">
                    <!-- Page Header -->
                    <div class="nk-block-head nk-block-head-sm mb-3">
                        <div class="nk-block-between align-items-center flex-wrap" style="gap: 15px;">
                            <div class="nk-block-head-content">
                                <nav>
                                    <ul class="breadcrumb breadcrumb-arrow mb-1">
                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                                        <li class="breadcrumb-item active">Chemical Master Catalog</li>
                                    </ul>
                                </nav>
                                <h3 class="nk-block-title page-title fw-bold mb-0">Chemical & Reagent Master Catalog</h3>
                                <div class="nk-block-des text-soft">
                                    <p class="mb-0 small">Central chemical repository, CAS numbers, grades, GHS hazard pictograms & SDS safety data</p>
                                </div>
                            </div>
                            <div class="nk-block-head-content">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#registerChemicalModal" style="border-radius: 6px; font-weight: 500;">
                                        <em class="icon ni ni-plus me-1"></em><span>Register New Chemical</span>
                                    </button>
                                    <a href="{{ route('chemical-inventory.index') }}" class="btn btn-outline-primary" style="border-radius: 6px; font-weight: 500;">
                                        <em class="icon ni ni-box me-1"></em><span>Stock Inventory (FEFO)</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Flash Messages -->
                    @if(Session::has('message'))
                        <div class="alert alert-{{ Session::get('type') == 'error' ? 'danger' : 'success' }} alert-dismissible fade show mb-3" role="alert">
                            <strong>{{ Session::get('type') == 'error' ? 'Notice:' : 'Success!' }}</strong> {{ Session::get('message') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <!-- Search & Filter Card -->
                    <div class="card card-bordered mb-3">
                        <div class="card-inner py-3">
                            <form method="GET" action="{{ route('chemicals.index') }}">
                                <div class="row g-2 align-items-center">
                                    <div class="col-md-4">
                                        <div class="form-control-wrap">
                                            <div class="form-icon form-icon-left">
                                                <em class="icon ni ni-search"></em>
                                            </div>
                                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search Chemical Name, Code, CAS No..." value="{{ request('search') }}">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <select name="category_id" class="form-select form-select-sm">
                                            <option value="">All Categories</option>
                                            @foreach($categories as $cat)
                                                <option value="{{ $cat->m28_category_id }}" {{ request('category_id') == $cat->m28_category_id ? 'selected' : '' }}>
                                                    {{ $cat->m28_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <select name="status" class="form-select form-select-sm">
                                            <option value="">All Statuses</option>
                                            <option value="ACTIVE" {{ request('status') == 'ACTIVE' ? 'selected' : '' }}>Active</option>
                                            <option value="INACTIVE" {{ request('status') == 'INACTIVE' ? 'selected' : '' }}>Inactive</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 d-flex gap-2">
                                        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                                        <a href="{{ route('chemicals.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Chemical Master Table -->
                    <div class="card card-bordered">
                        <div class="card-inner p-0">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 50px;">#</th>
                                            <th>Chemical Code</th>
                                            <th>Chemical & Common Name</th>
                                            <th>CAS & Formula</th>
                                            <th>Category & Grade</th>
                                            <th>State / UOM</th>
                                            <th>GHS Hazards</th>
                                            <th>Storage & Precautions</th>
                                            <th class="text-center">Safety Data (SDS)</th>
                                            <th class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($chemicals as $index => $ch)
                                        <tr>
                                            <td class="text-center fw-bold">{{ $chemicals->firstItem() + $index }}</td>
                                            <td>
                                                <span class="badge badge-dim bg-outline-primary fw-bold">{{ $ch->m27_chemical_code }}</span>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark">{{ $ch->m27_name }}</div>
                                                @if($ch->m27_common_name)
                                                    <div class="text-muted small">Alias: {{ $ch->m27_common_name }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                <div>CAS: <span class="fw-semibold text-dark">{{ $ch->m27_cas_number ?? 'N/A' }}</span></div>
                                                @if($ch->m27_formula)
                                                    <div class="text-soft small font-monospace">{{ $ch->m27_formula }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                <div><span class="badge bg-light text-dark border">{{ $ch->category->m28_name ?? 'General' }}</span></div>
                                                @if($ch->m27_grade)
                                                    <div class="text-muted small mt-1">Grade: <span class="fw-medium text-dark">{{ $ch->m27_grade }}</span></div>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge bg-outline-info">{{ $ch->m27_physical_state }}</span>
                                                <div class="text-muted small mt-1">UOM: <strong>{{ $ch->m27_uom }}</strong></div>
                                            </td>
                                            <td>
                                                @if(!empty($ch->m27_ghs_hazard_symbols) && is_array($ch->m27_ghs_hazard_symbols))
                                                    <div class="d-flex flex-wrap gap-1">
                                                        @foreach($ch->m27_ghs_hazard_symbols as $hazard)
                                                            <span class="badge bg-danger-dim text-danger" style="font-size: 11px;">
                                                                <em class="icon ni ni-alert-fill me-1"></em>{{ $hazard }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="text-muted small">Non-hazardous / None</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="small">{{ $ch->m27_storage_condition ?? 'Standard ambient storage' }}</div>
                                                @if($ch->m27_incompatibility_notes)
                                                    <div class="text-danger small mt-1"><em class="icon ni ni-cross-circle me-1"></em>Avoid: {{ \Illuminate\Support\Str::limit($ch->m27_incompatibility_notes, 30) }}</div>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if($ch->m27_sds_file_path)
                                                    <a href="{{ asset('storage/' . $ch->m27_sds_file_path) }}" target="_blank" class="btn btn-xs btn-outline-danger" title="Download SDS PDF">
                                                        <em class="icon ni ni-file-pdf me-1"></em><span>SDS</span>
                                                    </a>
                                                    @if($ch->m27_sds_version)
                                                        <div class="text-muted small mt-1">v{{ $ch->m27_sds_version }}</div>
                                                    @endif
                                                @else
                                                    <span class="text-muted small">No SDS</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if($ch->m27_status === 'ACTIVE')
                                                    <span class="badge bg-success-dim text-success">Active</span>
                                                @else
                                                    <span class="badge bg-light text-muted">Inactive</span>
                                                @endif
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="10" class="text-center py-4 text-muted">
                                                <em class="icon ni ni-info-fill fs-24px d-block mb-1"></em>
                                                No chemicals cataloged yet. Click "Register New Chemical" to add.
                                            </td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer bg-light py-2">
                            {{ $chemicals->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Register Chemical Modal -->
<div class="modal fade" id="registerChemicalModal" tabindex="-1" aria-labelledby="registerChemicalModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-light py-2">
                <h5 class="modal-title fw-bold" id="registerChemicalModalLabel">
                    <em class="icon ni ni-flask text-primary me-1"></em> Register Chemical into Master Catalog
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('chemicals.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Chemical Name <span class="text-danger">*</span></label>
                            <input type="text" name="m27_name" class="form-control form-control-sm" placeholder="e.g. Hydrochloric Acid, Sodium Hydroxide" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
                            <select name="m28_category_id" class="form-select form-select-sm" required>
                                <option value="">-- Select Category --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->m28_category_id }}">{{ $cat->m28_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Common / Trade Name</label>
                            <input type="text" name="m27_common_name" class="form-control form-control-sm" placeholder="e.g. Caustic Soda">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">CAS Number</label>
                            <input type="text" name="m27_cas_number" class="form-control form-control-sm" placeholder="e.g. 7647-01-0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Chemical Formula</label>
                            <input type="text" name="m27_formula" class="form-control form-control-sm" placeholder="e.g. HCl, NaOH">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Grade / Purity Specification</label>
                            <input type="text" name="m27_grade" class="form-control form-control-sm" placeholder="e.g. AR Grade, HPLC, LR">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Physical State <span class="text-danger">*</span></label>
                            <select name="m27_physical_state" class="form-select form-select-sm" required>
                                <option value="LIQUID">LIQUID</option>
                                <option value="SOLID">SOLID</option>
                                <option value="GAS">GAS</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Unit of Measurement (UOM) <span class="text-danger">*</span></label>
                            <input type="text" name="m27_uom" class="form-control form-control-sm" placeholder="e.g. mL, L, g, kg" required>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-semibold d-block">GHS Hazard Pictograms / Classification</label>
                            <div class="d-flex flex-wrap gap-3 p-2 border rounded bg-light">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="m27_ghs_hazard_symbols[]" value="FLAMMABLE" id="ghs_flam">
                                    <label class="form-check-label small" for="ghs_flam">Flammable</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="m27_ghs_hazard_symbols[]" value="CORROSIVE" id="ghs_corr">
                                    <label class="form-check-label small" for="ghs_corr">Corrosive</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="m27_ghs_hazard_symbols[]" value="TOXIC" id="ghs_tox">
                                    <label class="form-check-label small" for="ghs_tox">Toxic / Poison</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="m27_ghs_hazard_symbols[]" value="OXIDIZING" id="ghs_oxi">
                                    <label class="form-check-label small" for="ghs_oxi">Oxidizing</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="m27_ghs_hazard_symbols[]" value="IRRITANT" id="ghs_irr">
                                    <label class="form-check-label small" for="ghs_irr">Harmful / Irritant</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="m27_ghs_hazard_symbols[]" value="HEALTH_HAZARD" id="ghs_hh">
                                    <label class="form-check-label small" for="ghs_hh">Health Hazard / CMR</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="m27_ghs_hazard_symbols[]" value="ENVIRONMENTAL" id="ghs_env">
                                    <label class="form-check-label small" for="ghs_env">Aquatic Toxicity</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Storage Conditions</label>
                            <input type="text" name="m27_storage_condition" class="form-control form-control-sm" placeholder="e.g. 2°C - 8°C in Desiccator, Dark Glass Bottle">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Incompatible With</label>
                            <input type="text" name="m27_incompatibility_notes" class="form-control form-control-sm" placeholder="e.g. Strong bases, water, reducing agents">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Min Buffer Stock Level</label>
                            <input type="number" step="0.01" name="m27_min_stock_level" class="form-control form-control-sm" placeholder="e.g. 500">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Max Stock Level</label>
                            <input type="number" step="0.01" name="m27_max_stock_level" class="form-control form-control-sm" placeholder="e.g. 2500">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Preferred Supplier</label>
                            <input type="text" name="m27_preferred_supplier" class="form-control form-control-sm" placeholder="e.g. Merck, Sigma-Aldrich">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Safety Data Sheet (SDS) PDF</label>
                            <input type="file" name="sds_file" class="form-control form-control-sm" accept=".pdf">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">SDS Version / Revision Date</label>
                            <input type="text" name="m27_sds_version" class="form-control form-control-sm" placeholder="e.g. Rev 4.1 (2026)">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Save Chemical to Catalog</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
