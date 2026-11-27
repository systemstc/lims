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
                                        <li class="breadcrumb-item"><a href="{{ route('chemical-inventory.index') }}">Chemical Inventory</a></li>
                                        <li class="breadcrumb-item active">Stock Transaction Ledger</li>
                                    </ul>
                                </nav>
                                <h3 class="nk-block-title page-title fw-bold mb-0">Chemical Stock Transaction Audit Ledger</h3>
                                <div class="nk-block-des text-soft">
                                    <p class="mb-0 small">Immutable audit trail of all receipts, issues, solution consumption and adjustments (ISO 17025 Cl 6.4/7.5)</p>
                                </div>
                            </div>
                            <div class="nk-block-head-content">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <a href="{{ route('chemical-inventory.index') }}" class="btn btn-outline-primary" style="border-radius: 6px; font-weight: 500;">
                                        <em class="icon ni ni-arrow-left me-1"></em><span>Back to Inventory</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filter Bar -->
                    <div class="card card-bordered mb-3">
                        <div class="card-inner py-3">
                            <form method="GET" action="{{ route('chemical-transactions.index') }}">
                                <div class="row g-2 align-items-center">
                                    <div class="col-md-4">
                                        <div class="form-control-wrap">
                                            <div class="form-icon form-icon-left">
                                                <em class="icon ni ni-search"></em>
                                            </div>
                                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search Sample Tracker ID, Lot No, Purpose..." value="{{ request('search') }}">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <select name="tx_type" class="form-select form-select-sm">
                                            <option value="">All Transaction Types</option>
                                            <option value="RECEIPT" {{ request('tx_type') == 'RECEIPT' ? 'selected' : '' }}>RECEIPT (Inward Goods)</option>
                                            <option value="ISSUE" {{ request('tx_type') == 'ISSUE' ? 'selected' : '' }}>ISSUE (Testing / General)</option>
                                            <option value="CONSUMPTION" {{ request('tx_type') == 'CONSUMPTION' ? 'selected' : '' }}>CONSUMPTION (Solution Preparation)</option>
                                            <option value="RETURN" {{ request('tx_type') == 'RETURN' ? 'selected' : '' }}>RETURN (Back to Store)</option>
                                            <option value="ADJUSTMENT" {{ request('tx_type') == 'ADJUSTMENT' ? 'selected' : '' }}>ADJUSTMENT (Audit / Reconciliation)</option>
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
                                        <a href="{{ route('chemical-transactions.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Ledger Table -->
                    <div class="card card-bordered">
                        <div class="card-inner p-0">
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 70px;">Tx ID</th>
                                            <th>Timestamp</th>
                                            <th>Laboratory</th>
                                            <th>Chemical & Lot Details</th>
                                            <th class="text-center">Transaction Type</th>
                                            <th class="text-end">Quantity</th>
                                            <th class="text-end">Balance After</th>
                                            <th>Sample Tracker / Ref</th>
                                            <th>Purpose & Remarks</th>
                                            <th>Logged By</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($transactions as $tx)
                                        @php
                                            $uom = $tx->stockLot->tr15_uom ?? '';
                                            $isPositive = $tx->tr16_quantity > 0;
                                        @endphp
                                        <tr>
                                            <td class="text-center fw-bold text-muted">
                                                #TX-{{ $tx->tr16_tx_id }}
                                            </td>
                                            <td class="small">
                                                <div class="fw-semibold text-dark">{{ $tx->created_at->format('d-M-Y') }}</div>
                                                <div class="text-muted">{{ $tx->created_at->format('h:i A') }}</div>
                                            </td>
                                            <td>{{ $tx->ro->m04_name ?? 'N/A' }}</td>
                                            <td>
                                                <div class="fw-bold text-dark">{{ $tx->stockLot->chemical->m27_name ?? 'N/A' }}</div>
                                                <div class="text-muted small">
                                                    Lot: <span class="badge badge-dim bg-outline-secondary">{{ $tx->stockLot->tr15_lot_number ?? 'N/A' }}</span>
                                                    @if($tx->stockLot && $tx->stockLot->tr15_mfg_batch_no)
                                                        &bull; Batch: {{ $tx->stockLot->tr15_mfg_batch_no }}
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                @if($tx->tr16_tx_type === 'RECEIPT')
                                                    <span class="badge bg-success-dim text-success">RECEIPT</span>
                                                @elseif($tx->tr16_tx_type === 'ISSUE')
                                                    <span class="badge bg-info-dim text-info">ISSUE</span>
                                                @elseif($tx->tr16_tx_type === 'CONSUMPTION')
                                                    <span class="badge bg-purple-dim text-purple">SOLUTION PREP</span>
                                                @elseif($tx->tr16_tx_type === 'RETURN')
                                                    <span class="badge bg-warning-dim text-warning">RETURN</span>
                                                @else
                                                    <span class="badge bg-secondary-dim text-secondary">{{ $tx->tr16_tx_type }}</span>
                                                @endif
                                            </td>
                                            <td class="text-end fw-bold {{ $isPositive ? 'text-success' : 'text-danger' }}">
                                                {{ $isPositive ? '+' : '' }}{{ number_format($tx->tr16_quantity, 4) }} {{ $uom }}
                                            </td>
                                            <td class="text-end fw-bold text-dark">
                                                {{ number_format($tx->tr16_balance_after, 4) }} {{ $uom }}
                                            </td>
                                            <td>
                                                @if($tx->tr04_reference_id)
                                                    <span class="badge bg-outline-primary font-monospace">{{ $tx->tr04_reference_id }}</span>
                                                @else
                                                    <span class="text-muted small">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($tx->tr16_purpose)
                                                    <div class="fw-semibold small">{{ $tx->tr16_purpose }}</div>
                                                @endif
                                                <div class="text-soft small">{{ $tx->tr16_remarks ?? '-' }}</div>
                                            </td>
                                            <td class="small">
                                                <span class="fw-medium text-dark">{{ $tx->user->m06_name ?? 'System' }}</span>
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="10" class="text-center py-4 text-muted">
                                                <em class="icon ni ni-histroy fs-24px d-block mb-1"></em>
                                                No stock ledger transactions recorded yet.
                                            </td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer bg-light py-2">
                            {{ $transactions->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
