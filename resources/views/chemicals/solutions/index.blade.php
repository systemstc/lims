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
                                        <li class="breadcrumb-item"><a href="{{ route('chemicals.index') }}">Chemical Master</a></li>
                                        <li class="breadcrumb-item active">Prepared Solutions</li>
                                    </ul>
                                </nav>
                                <h3 class="nk-block-title page-title fw-bold mb-0">Prepared Solutions & Reagent Register</h3>
                                <div class="nk-block-des text-soft">
                                    <p class="mb-0 small">Standard solutions, dilutions and reagents with full parent chemical batch traceability (ISO 17025 Cl 6.4.4)</p>
                                </div>
                            </div>
                            <div class="nk-block-head-content">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#prepareSolutionModal" style="border-radius: 6px; font-weight: 500;">
                                        <em class="icon ni ni-plus me-1"></em><span>Prepare New Solution</span>
                                    </button>
                                    <a href="{{ route('chemical-inventory.index') }}" class="btn btn-outline-primary" style="border-radius: 6px; font-weight: 500;">
                                        <em class="icon ni ni-box me-1"></em><span>Chemical Inventory</span>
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

                    <!-- Filter Bar -->
                    <div class="card card-bordered mb-3">
                        <div class="card-inner py-3">
                            <form method="GET" action="{{ route('solutions.index') }}">
                                <div class="row g-2 align-items-center">
                                    <div class="col-md-4">
                                        <div class="form-control-wrap">
                                            <div class="form-icon form-icon-left">
                                                <em class="icon ni ni-search"></em>
                                            </div>
                                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search Solution Name, Prep Code, SOP Ref..." value="{{ request('search') }}">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <select name="status" class="form-select form-select-sm">
                                            <option value="">All Statuses</option>
                                            <option value="ACTIVE" {{ request('status') == 'ACTIVE' ? 'selected' : '' }}>Active / Available</option>
                                            <option value="EXPIRED" {{ request('status') == 'EXPIRED' ? 'selected' : '' }}>Expired</option>
                                            <option value="CONSUMED" {{ request('status') == 'CONSUMED' ? 'selected' : '' }}>Fully Consumed</option>
                                            <option value="DISCARDED" {{ request('status') == 'DISCARDED' ? 'selected' : '' }}>Discarded / Disposed</option>
                                        </select>
                                    </div>
                                    @if(!$isRoScoped)
                                    <div class="col-md-3">
                                        <select name="ro_id" class="form-select form-select-sm">
                                            <option value="">All Laboratories</option>
                                            @foreach($ros as $ro)
                                                <option value="{{ $ro->m04_ro_id }}" {{ request('ro_id') == $ro->m04_ro_id ? 'selected' : '' }}>
                                                    {{ $ro->m04_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @endif
                                    <div class="col-md-2 d-flex gap-2">
                                        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                                        <a href="{{ route('solutions.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Solutions Table -->
                    <div class="card card-bordered">
                        <div class="card-inner p-0">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 50px;">#</th>
                                            <th>Prep Code</th>
                                            <th>Solution / Reagent Name</th>
                                            <th>Concentration / Normality</th>
                                            <th>Prepared Date</th>
                                            <th>Expiry Date</th>
                                            <th>Available Volume</th>
                                            <th>Parent Chemical Components (Traceability)</th>
                                            <th>Prepared By</th>
                                            <th class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($solutions as $index => $sol)
                                        @php
                                            $expDate = \Carbon\Carbon::parse($sol->tr17_expiry_date);
                                            $isExpired = $expDate->isPast();
                                        @endphp
                                        <tr class="{{ $isExpired ? 'table-danger-light' : '' }}">
                                            <td class="text-center fw-bold">{{ $solutions->firstItem() + $index }}</td>
                                            <td>
                                                <span class="badge badge-dim bg-outline-primary fw-bold">{{ $sol->tr17_prep_code }}</span>
                                                <div class="text-muted small mt-1">{{ $sol->ro->m04_name ?? '' }}</div>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark">{{ $sol->tr17_solution_name }}</div>
                                                @if($sol->tr17_sop_reference)
                                                    <div class="text-muted small">SOP: <span class="fw-medium text-dark">{{ $sol->tr17_sop_reference }}</span></div>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="fw-semibold text-primary">{{ $sol->tr17_concentration_normality ?? 'Standard' }}</span>
                                            </td>
                                            <td class="small">
                                                {{ \Carbon\Carbon::parse($sol->tr17_prepared_date)->format('d-M-Y') }}
                                            </td>
                                            <td>
                                                <div class="fw-bold {{ $isExpired ? 'text-danger' : 'text-dark' }}">
                                                    {{ $expDate->format('d-M-Y') }}
                                                </div>
                                                @if($isExpired)
                                                    <span class="badge bg-danger">EXPIRED</span>
                                                @else
                                                    <span class="badge bg-success-dim text-success">Valid</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="fw-bold">{{ number_format($sol->tr17_available_volume, 2) }} / {{ number_format($sol->tr17_total_volume, 2) }} {{ $sol->tr17_uom }}</div>
                                            </td>
                                            <td>
                                                @if($sol->parentLots->isNotEmpty())
                                                    <ul class="list-unstyled mb-0 small">
                                                        @foreach($sol->parentLots as $component)
                                                            <li>
                                                                <em class="icon ni ni-dot text-primary"></em>
                                                                <strong>{{ $component->chemical->m27_name ?? 'Parent Lot' }}</strong>: 
                                                                <span class="badge badge-dim bg-outline-secondary">{{ $component->tr15_lot_number }}</span>
                                                                ({{ $component->pivot->quantity_used ?? 'N/A' }} {{ $component->tr15_uom }})
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                @else
                                                    <span class="text-muted small">No parent lots linked</span>
                                                @endif
                                            </td>
                                            <td class="small">
                                                <div class="fw-medium text-dark">{{ $sol->preparer->m06_name ?? 'Analyst' }}</div>
                                            </td>
                                            <td class="text-center">
                                                @if($sol->tr17_status === 'ACTIVE' && !$isExpired)
                                                    <span class="badge bg-success-dim text-success">Active</span>
                                                @elseif($isExpired || $sol->tr17_status === 'EXPIRED')
                                                    <span class="badge bg-danger-dim text-danger">Expired</span>
                                                @elseif($sol->tr17_status === 'CONSUMED')
                                                    <span class="badge bg-secondary-dim text-secondary">Consumed</span>
                                                @else
                                                    <span class="badge bg-light text-muted">{{ $sol->tr17_status }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="10" class="text-center py-4 text-muted">
                                                <em class="icon ni ni-beaker fs-24px d-block mb-1"></em>
                                                No prepared solutions recorded yet. Click "Prepare New Solution" to formulate standard solutions.
                                            </td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer bg-light py-2">
                            {{ $solutions->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Prepare New Solution -->
<div class="modal fade" id="prepareSolutionModal" tabindex="-1" aria-labelledby="prepareSolutionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-light py-2">
                <h5 class="modal-title fw-bold" id="prepareSolutionModalLabel">
                    <em class="icon ni ni-beaker text-primary me-1"></em> Prepare Standard Solution / Reagent
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('solutions.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        @if(!$isRoScoped)
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Laboratory <span class="text-danger">*</span></label>
                            <select name="m04_ro_id" class="form-select form-select-sm" required>
                                <option value="">-- Select Laboratory --</option>
                                @foreach($ros as $ro)
                                    <option value="{{ $ro->m04_ro_id }}">{{ $ro->m04_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div class="{{ !$isRoScoped ? 'col-md-6' : 'col-md-12' }}">
                            <label class="form-label small fw-semibold">Solution / Reagent Name <span class="text-danger">*</span></label>
                            <input type="text" name="tr17_solution_name" class="form-control form-control-sm" placeholder="e.g. 0.1 N Sodium Hydroxide Solution" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Concentration / Normality / Molarity</label>
                            <input type="text" name="tr17_concentration_normality" class="form-control form-control-sm" placeholder="e.g. 0.1 N, 5% w/v, pH 7.0 buffer">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">SOP / Test Standard Reference</label>
                            <input type="text" name="tr17_sop_reference" class="form-control form-control-sm" placeholder="e.g. SOP-CHM-014 / IS 1390">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Preparation Date <span class="text-danger">*</span></label>
                            <input type="date" name="tr17_prepared_date" class="form-control form-control-sm" max="{{ date('Y-m-d') }}" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Validity / Expiry Date <span class="text-danger">*</span></label>
                            <input type="date" name="tr17_expiry_date" class="form-control form-control-sm" min="{{ date('Y-m-d') }}" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Total Prepared Volume <span class="text-danger">*</span></label>
                            <input type="number" step="0.0001" name="tr17_total_volume" class="form-control form-control-sm" placeholder="e.g. 1000" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Unit of Measurement (UOM) <span class="text-danger">*</span></label>
                            <input type="text" name="tr17_uom" class="form-control form-control-sm" value="mL" placeholder="e.g. mL, L" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Storage Conditions</label>
                            <input type="text" name="tr17_storage_conditions" class="form-control form-control-sm" placeholder="e.g. Amber bottle at room temp">
                        </div>
                    </div>

                    <!-- Traceability: Parent Chemicals used -->
                    <div class="border rounded p-3 bg-light mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <label class="form-label small fw-bold mb-0 text-dark">
                                <em class="icon ni ni-link-alt text-primary me-1"></em> Parent Chemical Components (Automatic Stock Deduction) <span class="text-danger">*</span>
                            </label>
                            <button type="button" class="btn btn-xs btn-outline-primary" id="addComponentBtn">
                                <em class="icon ni ni-plus me-1"></em> Add Component
                            </button>
                        </div>
                        <p class="small text-muted mb-2">Select the parent chemical lots consumed to prepare this solution. The quantity will be automatically deducted from inventory ledger.</p>

                        <div id="componentsContainer">
                            <div class="row g-2 align-items-center component-row mb-2">
                                <div class="col-md-8">
                                    <select name="parent_lots[0][stock_lot_id]" class="form-select form-select-sm" required>
                                        <option value="">-- Choose Stock Lot --</option>
                                        @foreach($availableLots as $lot)
                                            <option value="{{ $lot->tr15_stock_lot_id }}">
                                                {{ $lot->chemical->m27_name ?? 'N/A' }} | Lot: {{ $lot->tr15_lot_number }} (Avail: {{ $lot->tr15_current_quantity }} {{ $lot->tr15_uom }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <input type="number" step="0.0001" min="0.0001" name="parent_lots[0][quantity_used]" class="form-control form-control-sm" placeholder="Qty Consumed" required>
                                </div>
                                <div class="col-md-1 text-center">
                                    <button type="button" class="btn btn-xs btn-outline-danger remove-component-btn" disabled>
                                        <em class="icon ni ni-trash"></em>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Preparation Notes / Standardization Details</label>
                        <textarea name="tr17_preparation_notes" class="form-control form-control-sm" rows="2" placeholder="e.g. Standardized against Potassium Hydrogen Phthalate with Phenolphthalein indicator"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Save & Deduct Parent Lots</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    let componentIndex = 1;
    const container = document.getElementById('componentsContainer');
    const addBtn = document.getElementById('addComponentBtn');

    if (addBtn && container) {
        addBtn.addEventListener('click', function () {
            const firstRow = container.querySelector('.component-row');
            if (firstRow) {
                const newRow = firstRow.cloneNode(true);
                const select = newRow.querySelector('select');
                const input = newRow.querySelector('input');
                const removeBtn = newRow.querySelector('.remove-component-btn');

                select.name = `parent_lots[${componentIndex}][stock_lot_id]`;
                select.value = '';
                input.name = `parent_lots[${componentIndex}][quantity_used]`;
                input.value = '';
                removeBtn.disabled = false;

                removeBtn.addEventListener('click', function () {
                    newRow.remove();
                });

                container.appendChild(newRow);
                componentIndex++;
            }
        });
    }
});
</script>
@endsection
