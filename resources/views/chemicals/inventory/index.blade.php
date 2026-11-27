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
                                        <li class="breadcrumb-item active">Chemical Inventory (FEFO)</li>
                                    </ul>
                                </nav>
                                <h3 class="nk-block-title page-title fw-bold mb-0">Batch-wise Chemical Inventory</h3>
                                <div class="nk-block-des text-soft">
                                    <p class="mb-0 small">Goods receipt, First-Expiry-First-Out (FEFO) allocation, CoA verification & batch traceability</p>
                                </div>
                            </div>
                            <div class="nk-block-head-content">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#receiveChemicalModal" style="border-radius: 6px; font-weight: 500;">
                                        <em class="icon ni ni-plus me-1"></em><span>Inward Goods Receipt</span>
                                    </button>
                                    <a href="{{ route('solutions.index') }}" class="btn btn-outline-primary" style="border-radius: 6px; font-weight: 500;">
                                        <em class="icon ni ni-beaker me-1"></em><span>Prepared Solutions</span>
                                    </a>
                                    <a href="{{ route('chemical-transactions.index') }}" class="btn btn-outline-secondary" style="border-radius: 6px; font-weight: 500;">
                                        <em class="icon ni ni-histroy me-1"></em><span>Stock Ledger</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-bordered border-start border-4 border-primary">
                                <div class="card-inner py-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <span class="fs-12px text-muted text-uppercase fw-semibold">Total Stock Lots</span>
                                            <h4 class="fw-bold mb-0 mt-1">{{ number_format($stats['total_lots']) }}</h4>
                                        </div>
                                        <div class="nk-iv-wg-icon bg-primary-dim text-primary p-2 rounded-circle">
                                            <em class="icon ni ni-layers fs-24px"></em>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-bordered border-start border-4 border-success">
                                <div class="card-inner py-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <span class="fs-12px text-muted text-uppercase fw-semibold">Active In-Stock Batches</span>
                                            <h4 class="fw-bold mb-0 mt-1 text-success">{{ number_format($stats['active_lots']) }}</h4>
                                        </div>
                                        <div class="nk-iv-wg-icon bg-success-dim text-success p-2 rounded-circle">
                                            <em class="icon ni ni-check-circle fs-24px"></em>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-bordered border-start border-4 border-warning">
                                <div class="card-inner py-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <span class="fs-12px text-muted text-uppercase fw-semibold">Expiring in 30 Days</span>
                                            <h4 class="fw-bold mb-0 mt-1 text-warning">{{ number_format($stats['expiring_soon']) }}</h4>
                                        </div>
                                        <div class="nk-iv-wg-icon bg-warning-dim text-warning p-2 rounded-circle">
                                            <em class="icon ni ni-clock fs-24px"></em>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-bordered border-start border-4 border-danger">
                                <div class="card-inner py-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <span class="fs-12px text-muted text-uppercase fw-semibold">Expired Stock Lots</span>
                                            <h4 class="fw-bold mb-0 mt-1 text-danger">{{ number_format($stats['expired_lots']) }}</h4>
                                        </div>
                                        <div class="nk-iv-wg-icon bg-danger-dim text-danger p-2 rounded-circle">
                                            <em class="icon ni ni-alert-circle fs-24px"></em>
                                        </div>
                                    </div>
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

                    <!-- Search and Filter Bar -->
                    <div class="card card-bordered mb-3">
                        <div class="card-inner py-3">
                            <form method="GET" action="{{ route('chemical-inventory.index') }}">
                                <div class="row g-2 align-items-center">
                                    <div class="col-md-3">
                                        <div class="form-control-wrap">
                                            <div class="form-icon form-icon-left">
                                                <em class="icon ni ni-search"></em>
                                            </div>
                                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search Lot No, Mfg Batch, Location..." value="{{ request('search') }}">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <select name="chemical_id" class="form-select form-select-sm">
                                            <option value="">All Chemicals</option>
                                            @foreach($chemicals as $ch)
                                                <option value="{{ $ch->m27_chemical_id }}" {{ request('chemical_id') == $ch->m27_chemical_id ? 'selected' : '' }}>
                                                    {{ $ch->m27_name }} ({{ $ch->m27_chemical_code }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @if(!$isRoScoped)
                                    <div class="col-md-2">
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
                                    <div class="col-md-2">
                                        <select name="status" class="form-select form-select-sm">
                                            <option value="">Acceptance Status</option>
                                            <option value="ACCEPTED" {{ request('status') == 'ACCEPTED' ? 'selected' : '' }}>Accepted</option>
                                            <option value="QUARANTINED" {{ request('status') == 'QUARANTINED' ? 'selected' : '' }}>Quarantined</option>
                                            <option value="REJECTED" {{ request('status') == 'REJECTED' ? 'selected' : '' }}>Rejected</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 d-flex gap-2">
                                        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                                        <a href="{{ route('chemical-inventory.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Stock Lots Table (FEFO) -->
                    <div class="card card-bordered">
                        <div class="card-inner p-0">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 50px;">#</th>
                                            <th>Lot / Inward ID</th>
                                            <th>Chemical Name</th>
                                            <th>Mfg Batch No</th>
                                            <th>Laboratory</th>
                                            <th>Available Stock</th>
                                            <th>Expiry Date (FEFO)</th>
                                            <th>Storage Location</th>
                                            <th class="text-center">CoA</th>
                                            <th class="text-center">Status</th>
                                            <th class="text-center" style="width: 100px;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($stockLots as $index => $lot)
                                        @php
                                            $expiry = \Carbon\Carbon::parse($lot->tr15_expiry_date);
                                            $isExpired = $expiry->isPast();
                                            $isExpiringSoon = !$isExpired && $expiry->diffInDays(now()) <= 30;
                                            $pct = $lot->tr15_quantity_received > 0 ? ($lot->tr15_current_quantity / $lot->tr15_quantity_received) * 100 : 0;
                                        @endphp
                                        <tr class="{{ $isExpired ? 'table-danger-light' : '' }}">
                                            <td class="text-center fw-bold">{{ $stockLots->firstItem() + $index }}</td>
                                            <td>
                                                <span class="badge badge-dim bg-outline-primary fw-bold">{{ $lot->tr15_lot_number }}</span>
                                                <div class="text-muted small mt-1">Rec: {{ \Carbon\Carbon::parse($lot->tr15_receipt_date)->format('d-M-Y') }}</div>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark">{{ $lot->chemical->m27_name ?? 'N/A' }}</div>
                                                <div class="text-soft small">
                                                    <span>{{ $lot->chemical->m27_chemical_code ?? '' }}</span>
                                                    @if($lot->chemical && $lot->chemical->m27_cas_number)
                                                        &bull; CAS: {{ $lot->chemical->m27_cas_number }}
                                                    @endif
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-semibold">{{ $lot->tr15_mfg_batch_no }}</div>
                                                <div class="text-muted small">{{ $lot->tr15_manufacturer }}</div>
                                            </td>
                                            <td>{{ $lot->ro->m04_name ?? 'N/A' }}</td>
                                            <td>
                                                <div class="d-flex align-items-center justify-content-between mb-1">
                                                    <span class="fw-bold fs-14px {{ $lot->tr15_current_quantity <= 0 ? 'text-muted' : 'text-primary' }}">
                                                        {{ number_format($lot->tr15_current_quantity, 3) }}
                                                    </span>
                                                    <span class="text-muted small">/ {{ number_format($lot->tr15_quantity_received, 2) }} {{ $lot->tr15_uom }}</span>
                                                </div>
                                                <div class="progress progress-sm" style="height: 4px;">
                                                    <div class="progress-bar {{ $pct < 20 ? 'bg-danger' : ($pct < 50 ? 'bg-warning' : 'bg-success') }}" style="width: {{ min(100, $pct) }}%;"></div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-bold {{ $isExpired ? 'text-danger' : ($isExpiringSoon ? 'text-warning' : 'text-dark') }}">
                                                    {{ $expiry->format('d-M-Y') }}
                                                </div>
                                                @if($isExpired)
                                                    <span class="badge bg-danger">EXPIRED</span>
                                                @elseif($isExpiringSoon)
                                                    <span class="badge bg-warning text-dark">{{ (int) now()->diffInDays($expiry) }} days left</span>
                                                @else
                                                    <span class="badge bg-success-dim text-success">Valid</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="small fw-semibold">{{ $lot->tr15_storage_location }}</div>
                                            </td>
                                            <td class="text-center">
                                                @if($lot->tr15_coa_file_path)
                                                    <a href="{{ asset('storage/' . $lot->tr15_coa_file_path) }}" target="_blank" class="btn btn-xs btn-outline-primary" title="View Certificate of Analysis (CoA)">
                                                        <em class="icon ni ni-file-pdf"></em>
                                                    </a>
                                                @else
                                                    <span class="text-muted small">-</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if($lot->tr15_acceptance_status === 'ACCEPTED')
                                                    <span class="badge bg-success-dim text-success">Accepted</span>
                                                @elseif($lot->tr15_acceptance_status === 'QUARANTINED')
                                                    <span class="badge bg-warning-dim text-warning">Quarantine</span>
                                                @else
                                                    <span class="badge bg-danger-dim text-danger">Rejected</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if($lot->tr15_acceptance_status === 'ACCEPTED' && $lot->tr15_current_quantity > 0 && !$isExpired)
                                                    <button type="button" class="btn btn-xs btn-primary open-issue-modal" 
                                                            data-lot-id="{{ $lot->tr15_stock_lot_id }}"
                                                            data-lot-no="{{ $lot->tr15_lot_number }}"
                                                            data-chem-name="{{ $lot->chemical->m27_name ?? '' }}"
                                                            data-avail-qty="{{ $lot->tr15_current_quantity }}"
                                                            data-uom="{{ $lot->tr15_uom }}"
                                                            data-bs-toggle="modal" data-bs-target="#issueChemicalModal">
                                                        <em class="icon ni ni-arrow-up-right me-1"></em>Issue
                                                    </button>
                                                @elseif($isExpired)
                                                    <span class="text-danger small fw-semibold">Expired</span>
                                                @elseif($lot->tr15_current_quantity <= 0)
                                                    <span class="text-muted small">Exhausted</span>
                                                @else
                                                    <span class="text-muted small">Not Available</span>
                                                @endif
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="11" class="text-center py-4 text-muted">
                                                <em class="icon ni ni-inbox fs-24px d-block mb-1"></em>
                                                No chemical stock lots found. Click "Inward Goods Receipt" to record newly delivered chemicals.
                                            </td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer bg-light py-2">
                            {{ $stockLots->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal 1: Inward Goods Receipt -->
<div class="modal fade" id="receiveChemicalModal" tabindex="-1" aria-labelledby="receiveChemicalModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-light py-2">
                <h5 class="modal-title fw-bold" id="receiveChemicalModalLabel">
                    <em class="icon ni ni-box text-primary me-1"></em> Inward Chemical Goods Receipt (GRN)
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('chemical-inventory.receipt.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        @if(!$isRoScoped)
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Receiving Laboratory <span class="text-danger">*</span></label>
                            <select name="m04_ro_id" class="form-select form-select-sm" required>
                                <option value="">-- Select Laboratory --</option>
                                @foreach($ros as $ro)
                                    <option value="{{ $ro->m04_ro_id }}">{{ $ro->m04_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div class="{{ !$isRoScoped ? 'col-md-6' : 'col-md-12' }}">
                            <label class="form-label small fw-semibold">Chemical Catalog Item <span class="text-danger">*</span></label>
                            <select name="m27_chemical_id" id="receiptChemicalSelect" class="form-select form-select-sm" required>
                                <option value="">-- Select Chemical --</option>
                                @foreach($chemicals as $ch)
                                    <option value="{{ $ch->m27_chemical_id }}" data-uom="{{ $ch->m27_uom }}">
                                        {{ $ch->m27_chemical_code }} - {{ $ch->m27_name }} ({{ $ch->m27_grade ?? 'Standard' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Supplier / Distributor <span class="text-danger">*</span></label>
                            <input type="text" name="tr15_supplier_name" class="form-control form-control-sm" placeholder="e.g. S.D. Fine Chem Ltd" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Original Manufacturer <span class="text-danger">*</span></label>
                            <input type="text" name="tr15_manufacturer" class="form-control form-control-sm" placeholder="e.g. Merck Life Science" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Manufacturer Batch No <span class="text-danger">*</span></label>
                            <input type="text" name="tr15_mfg_batch_no" class="form-control form-control-sm" placeholder="e.g. B240901" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Quantity Received <span class="text-danger">*</span></label>
                            <input type="number" step="0.0001" name="tr15_quantity_received" class="form-control form-control-sm" placeholder="e.g. 2500" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Unit of Measurement (UOM) <span class="text-danger">*</span></label>
                            <input type="text" name="tr15_uom" id="receiptUomInput" class="form-control form-control-sm" placeholder="e.g. mL, g, kg" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Receipt Date <span class="text-danger">*</span></label>
                            <input type="date" name="tr15_receipt_date" class="form-control form-control-sm" max="{{ date('Y-m-d') }}" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Expiry Date (FEFO Base) <span class="text-danger">*</span></label>
                            <input type="date" name="tr15_expiry_date" class="form-control form-control-sm" min="{{ date('Y-m-d') }}" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Storage Location / Shelf <span class="text-danger">*</span></label>
                            <input type="text" name="tr15_storage_location" class="form-control form-control-sm" placeholder="e.g. Cabinet A-3, Chemical Store Room" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Acceptance Status <span class="text-danger">*</span></label>
                            <select name="tr15_acceptance_status" class="form-select form-select-sm" required>
                                <option value="ACCEPTED">ACCEPTED (Pass physical & CoA inspection)</option>
                                <option value="QUARANTINED">QUARANTINED (Pending COA or QC verification)</option>
                                <option value="REJECTED">REJECTED (Damaged / non-conforming)</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Purchase Order Ref</label>
                            <input type="text" name="tr15_purchase_order_ref" class="form-control form-control-sm" placeholder="e.g. PO/2026/112">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Invoice Number</label>
                            <input type="text" name="tr15_invoice_number" class="form-control form-control-sm" placeholder="e.g. INV-9042">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Unit Cost (INR)</label>
                            <input type="number" step="0.01" name="tr15_unit_cost" class="form-control form-control-sm" placeholder="e.g. 1450.00">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Certificate of Analysis (CoA) No</label>
                            <input type="text" name="tr15_coa_number" class="form-control form-control-sm" placeholder="e.g. COA-MK-9821">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Upload CoA PDF</label>
                            <input type="file" name="coa_file" class="form-control form-control-sm" accept=".pdf">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Receive & Post to Ledger</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 2: Issue Chemical (FEFO) -->
<div class="modal fade" id="issueChemicalModal" tabindex="-1" aria-labelledby="issueChemicalModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-light py-2">
                <h5 class="modal-title fw-bold" id="issueChemicalModalLabel">
                    <em class="icon ni ni-arrow-up-right text-primary me-1"></em> Issue Chemical from Batch
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('chemical-inventory.issue.store') }}" method="POST">
                @csrf
                <input type="hidden" name="tr15_stock_lot_id" id="issueLotId">
                <div class="modal-body">
                    <div class="alert alert-primary py-2 px-3 mb-3">
                        <div class="fw-bold" id="issueLotTitle">Chemical Name</div>
                        <div class="small">Lot No: <span class="fw-semibold" id="issueLotNumber"></span> &bull; Available Balance: <span class="fw-bold text-success" id="issueAvailQty"></span> <span id="issueUomBadge"></span></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Quantity to Issue <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm">
                            <input type="number" step="0.0001" min="0.0001" name="quantity_issued" id="issueQuantityInput" class="form-control" placeholder="Enter quantity" required>
                            <span class="input-group-text" id="issueUomSpan">UOM</span>
                        </div>
                        <div class="form-text small">Cannot exceed currently available balance.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Sample / Test Tracker ID (Traceability)</label>
                        <input type="text" name="tr04_reference_id" class="form-control form-control-sm" placeholder="e.g. 01111022627-00033 (Optional sample linkage)">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Purpose of Issue <span class="text-danger">*</span></label>
                        <select name="purpose" class="form-select form-select-sm" required>
                            <option value="TESTING">Laboratory Sample Testing</option>
                            <option value="SOLUTION_PREPARATION">Standard Solution / Reagent Preparation</option>
                            <option value="CALIBRATION">Equipment Calibration / Verification</option>
                            <option value="GENERAL">General Laboratory Use</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Remarks / Test Standard Reference</label>
                        <textarea name="remarks" class="form-control form-control-sm" rows="2" placeholder="e.g. For IS 667 Identification of Fibre test"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Confirm Issue & Deduct Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Auto-populate UOM in receipt modal
    const chemSelect = document.getElementById('receiptChemicalSelect');
    const uomInput = document.getElementById('receiptUomInput');
    if (chemSelect && uomInput) {
        chemSelect.addEventListener('change', function () {
            const selected = this.options[this.selectedIndex];
            const uom = selected.getAttribute('data-uom');
            if (uom) {
                uomInput.value = uom;
            }
        });
    }

    // Populate Issue Modal
    const issueButtons = document.querySelectorAll('.open-issue-modal');
    issueButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const lotId = this.getAttribute('data-lot-id');
            const lotNo = this.getAttribute('data-lot-no');
            const chemName = this.getAttribute('data-chem-name');
            const availQty = parseFloat(this.getAttribute('data-avail-qty'));
            const uom = this.getAttribute('data-uom');

            document.getElementById('issueLotId').value = lotId;
            document.getElementById('issueLotTitle').textContent = chemName;
            document.getElementById('issueLotNumber').textContent = lotNo;
            document.getElementById('issueAvailQty').textContent = availQty.toLocaleString();
            document.getElementById('issueUomBadge').textContent = uom;
            document.getElementById('issueUomSpan').textContent = uom;

            const qtyInput = document.getElementById('issueQuantityInput');
            qtyInput.max = availQty;
            qtyInput.value = '';
        });
    });
});
</script>
@endsection
