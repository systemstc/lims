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
                                        <li class="breadcrumb-item"><a href="{{ route('equipment.index') }}">Equipment Master</a></li>
                                        <li class="breadcrumb-item active">Calibration Compliance</li>
                                    </ul>
                                </nav>
                                <h3 class="nk-block-title page-title fw-bold mb-0">Equipment Calibration Management</h3>
                                <div class="nk-block-des text-soft">
                                    <p class="mb-0 small">Schedule monitoring, calibration certificates, uncertainty validation & ISO 17025 compliance</p>
                                </div>
                            </div>
                            <div class="nk-block-head-content">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#logCalibrationModal" style="border-radius: 6px; font-weight: 500;">
                                        <em class="icon ni ni-plus me-1"></em><span>Log Calibration Record</span>
                                    </button>
                                    <a href="{{ route('equipment.index') }}" class="btn btn-outline-secondary" style="border-radius: 6px; font-weight: 500;">
                                        <em class="icon ni ni-arrow-left me-1"></em><span>Equipment Register</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Statistics / Alert Cards -->
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-bordered border-start border-4 border-danger">
                                <div class="card-inner py-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <span class="fs-12px text-muted text-uppercase fw-semibold">Calibration Overdue</span>
                                            <h4 class="fw-bold mb-0 mt-1 text-danger">{{ number_format($overdueList->count()) }}</h4>
                                        </div>
                                        <div class="nk-iv-wg-icon bg-danger-dim text-danger p-2 rounded-circle">
                                            <em class="icon ni ni-alert-circle fs-24px"></em>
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
                                            <span class="fs-12px text-muted text-uppercase fw-semibold">Due in Next 30 Days</span>
                                            <h4 class="fw-bold mb-0 mt-1 text-warning">{{ number_format($upcomingList->count()) }}</h4>
                                        </div>
                                        <div class="nk-iv-wg-icon bg-warning-dim text-warning p-2 rounded-circle">
                                            <em class="icon ni ni-clock fs-24px"></em>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="card card-bordered border-start border-4 border-primary">
                                <div class="card-inner py-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <span class="fs-12px text-muted text-uppercase fw-semibold">Calibration Records</span>
                                            <h4 class="fw-bold mb-0 mt-1 text-primary">{{ number_format($calibrations->total()) }}</h4>
                                        </div>
                                        <div class="nk-iv-wg-icon bg-primary-dim text-primary p-2 rounded-circle">
                                            <em class="icon ni ni-file-docs fs-24px"></em>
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
                                            <span class="fs-12px text-muted text-uppercase fw-semibold">Calibrated Equipment</span>
                                            <h4 class="fw-bold mb-0 mt-1 text-success">{{ number_format($equipments->count()) }}</h4>
                                        </div>
                                        <div class="nk-iv-wg-icon bg-success-dim text-success p-2 rounded-circle">
                                            <em class="icon ni ni-check-circle fs-24px"></em>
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

                    <!-- Tabs & Main Card -->
                    <div class="card card-bordered">
                        <div class="card-header border-bottom py-2 bg-lighter">
                            <ul class="nav nav-tabs card-header-tabs" id="calibrationTab" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active fw-medium" id="history-tab" data-bs-toggle="tab" href="#tab-history" role="tab">
                                        <em class="icon ni ni-list-thumb me-1"></em> Calibration History ({{ $calibrations->total() }})
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link fw-medium text-danger" id="overdue-tab" data-bs-toggle="tab" href="#tab-overdue" role="tab">
                                        <em class="icon ni ni-alert-circle me-1"></em> Overdue Equipment ({{ $overdueList->count() }})
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link fw-medium text-warning" id="upcoming-tab" data-bs-toggle="tab" href="#tab-upcoming" role="tab">
                                        <em class="icon ni ni-clock me-1"></em> Upcoming (30 Days) ({{ $upcomingList->count() }})
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <div class="tab-content" id="calibrationTabContent">
                            <!-- TAB 1: CALIBRATION HISTORY -->
                            <div class="tab-pane fade show active p-3" id="tab-history" role="tabpanel">
                                <!-- Filters -->
                                <form method="GET" action="{{ route('calibration.index') }}" class="mb-3">
                                    <div class="row g-2 align-items-center">
                                        <div class="col-md-3">
                                            <div class="form-control-wrap">
                                                <div class="form-icon form-icon-left">
                                                    <em class="icon ni ni-search"></em>
                                                </div>
                                                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search Cert No, Agency, Equipment..." value="{{ request('search') }}">
                                            </div>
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
                                            <select name="result" class="form-select form-select-sm">
                                                <option value="">All Results</option>
                                                <option value="WITHIN_LIMITS" {{ request('result') == 'WITHIN_LIMITS' ? 'selected' : '' }}>Within Limits (Pass)</option>
                                                <option value="OUTSIDE_LIMITS" {{ request('result') == 'OUTSIDE_LIMITS' ? 'selected' : '' }}>Outside Limits (Fail)</option>
                                                <option value="CONDITIONAL_PASS" {{ request('result') == 'CONDITIONAL_PASS' ? 'selected' : '' }}>Conditional Pass</option>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <select name="status" class="form-select form-select-sm">
                                                <option value="">Verification Status</option>
                                                <option value="APPROVED" {{ request('status') == 'APPROVED' ? 'selected' : '' }}>Approved</option>
                                                <option value="PENDING" {{ request('status') == 'PENDING' ? 'selected' : '' }}>Pending Review</option>
                                                <option value="REJECTED" {{ request('status') == 'REJECTED' ? 'selected' : '' }}>Rejected</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3 d-flex gap-2">
                                            <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                                            <a href="{{ route('calibration.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                                        </div>
                                    </div>
                                </form>

                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="text-center" style="width: 50px;">#</th>
                                                <th>Equipment Details</th>
                                                <th>Agency & Certificate</th>
                                                <th>Calib Date</th>
                                                <th>Valid Until</th>
                                                <th>Uncertainty</th>
                                                <th>Result</th>
                                                <th>QM Review</th>
                                                <th class="text-center">Certificate</th>
                                                <th class="text-center" style="width: 100px;">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($calibrations as $index => $cal)
                                            <tr>
                                                <td class="text-center fw-bold">{{ $calibrations->firstItem() + $index }}</td>
                                                <td>
                                                    <a href="{{ route('equipment.show', $cal->m26_equipment_id) }}" class="fw-bold text-primary">
                                                        {{ $cal->equipment->m26_name ?? 'N/A' }}
                                                    </a>
                                                    <div class="text-muted small">
                                                        <span class="badge badge-dim bg-outline-secondary">{{ $cal->equipment->m26_equipment_code ?? '' }}</span>
                                                        <span class="ms-1">{{ $cal->ro->m04_name ?? '' }}</span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold">{{ $cal->tr12_agency_name }}</div>
                                                    <div class="text-soft small">Cert: <span class="fw-medium text-dark">{{ $cal->tr12_certificate_number }}</span></div>
                                                    @if($cal->tr12_agency_nabl_accr_no)
                                                        <div class="text-muted small">NABL: {{ $cal->tr12_agency_nabl_accr_no }}</div>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="fw-semibold">{{ \Carbon\Carbon::parse($cal->tr12_calibration_date)->format('d-M-Y') }}</span>
                                                    <div class="text-muted small">{{ $cal->tr12_calibration_type }}</div>
                                                </td>
                                                <td>
                                                    @php
                                                        $validUntil = \Carbon\Carbon::parse($cal->tr12_valid_upto);
                                                        $isOverdue = $validUntil->isPast();
                                                    @endphp
                                                    <span class="fw-semibold {{ $isOverdue ? 'text-danger' : 'text-success' }}">
                                                        {{ $validUntil->format('d-M-Y') }}
                                                    </span>
                                                    @if($isOverdue)
                                                        <span class="badge bg-danger-dim text-danger ms-1">Expired</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div>{{ $cal->tr12_uncertainty ?: 'N/A' }}</div>
                                                    @if($cal->tr12_method_standard)
                                                        <span class="text-muted small">{{ $cal->tr12_method_standard }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($cal->tr12_overall_result === 'WITHIN_LIMITS')
                                                        <span class="badge bg-success">Within Limits</span>
                                                    @elseif($cal->tr12_overall_result === 'OUTSIDE_LIMITS')
                                                        <span class="badge bg-danger">Outside Limits</span>
                                                    @elseif($cal->tr12_overall_result === 'REQUIRES_TECHNICAL_REVIEW')
                                                        <span class="badge bg-warning text-dark">Technical Review</span>
                                                    @else
                                                        <span class="badge bg-secondary">{{ $cal->tr12_overall_result }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($cal->tr12_approval_status === 'APPROVED')
                                                        <span class="badge bg-success-dim text-success">Approved</span>
                                                        <div class="text-muted small">{{ $cal->approver->m06_name ?? '' }}</div>
                                                    @elseif($cal->tr12_approval_status === 'REJECTED')
                                                        <span class="badge bg-danger-dim text-danger">Rejected</span>
                                                    @else
                                                        <span class="badge bg-warning-dim text-warning">Pending QM Review</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if($cal->tr12_certificate_file)
                                                        <a href="{{ asset('storage/' . $cal->tr12_certificate_file) }}" target="_blank" class="btn btn-xs btn-outline-primary" title="View Certificate PDF">
                                                            <em class="icon ni ni-file-pdf"></em>
                                                        </a>
                                                    @else
                                                        <span class="text-muted small">-</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if($cal->tr12_approval_status === 'PENDING')
                                                        <button type="button" class="btn btn-xs btn-outline-info" data-bs-toggle="modal" data-bs-target="#reviewModal{{ $cal->tr12_calibration_id }}">
                                                            Review
                                                        </button>

                                                        <!-- Review Modal -->
                                                        <div class="modal fade" id="reviewModal{{ $cal->tr12_calibration_id }}" tabindex="-1" aria-hidden="true">
                                                            <div class="modal-dialog">
                                                                <div class="modal-content">
                                                                    <div class="modal-header bg-lighter py-2">
                                                                        <h6 class="modal-title">QM Review: Cert #{{ $cal->tr12_certificate_number }}</h6>
                                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                    </div>
                                                                    <form action="{{ route('calibration.review', $cal->tr12_calibration_id) }}" method="POST">
                                                                        @csrf
                                                                        <div class="modal-body text-start">
                                                                            <p class="small text-muted mb-2">Review calibration results for <strong>{{ $cal->equipment->m26_name ?? '' }}</strong> to confirm compliance with ISO 17025.</p>
                                                                            
                                                                            <div class="mb-3">
                                                                                <label class="form-label small fw-semibold">Review Decision <span class="text-danger">*</span></label>
                                                                                <select name="approval_status" class="form-select form-select-sm" required>
                                                                                    <option value="APPROVED">APPROVE - Certificate & Results Compliant</option>
                                                                                    <option value="REJECTED">REJECT - Noncompliant / Resubmit</option>
                                                                                </select>
                                                                            </div>

                                                                            <div class="mb-3">
                                                                                <label class="form-label small fw-semibold">QM Decision Notes / Observations</label>
                                                                                <textarea name="decision_notes" class="form-control form-control-sm" rows="3" placeholder="Enter review remarks..."></textarea>
                                                                            </div>
                                                                        </div>
                                                                        <div class="modal-footer bg-light py-2">
                                                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                            <button type="submit" class="btn btn-sm btn-primary">Submit Decision</button>
                                                                        </div>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @else
                                                        <span class="text-muted small">Completed</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="10" class="text-center py-4 text-muted">
                                                    <em class="icon ni ni-info-fill fs-24px d-block mb-1"></em>
                                                    No calibration records found matching criteria.
                                                </td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                <div class="mt-3">
                                    {{ $calibrations->links() }}
                                </div>
                            </div>

                            <!-- TAB 2: OVERDUE EQUIPMENT -->
                            <div class="tab-pane fade p-3" id="tab-overdue" role="tabpanel">
                                @if($overdueList->isEmpty())
                                    <div class="alert alert-success d-flex align-items-center mb-0">
                                        <em class="icon ni ni-check-circle fs-20px me-2"></em>
                                        <div>All scheduled equipment are up-to-date with calibration! No overdue equipment found.</div>
                                    </div>
                                @else
                                    <div class="alert alert-danger mb-3">
                                        <em class="icon ni ni-alert-circle me-1"></em>
                                        <strong>Attention ISO 17025 Compliance:</strong> The following equipment are past their next calibration date and must be recalibrated or quarantined before test allocation.
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Equipment Code</th>
                                                    <th>Equipment Name</th>
                                                    <th>Laboratory</th>
                                                    <th>Next Due Date</th>
                                                    <th>Days Overdue</th>
                                                    <th>Custodian</th>
                                                    <th>Status</th>
                                                    <th class="text-center">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($overdueList as $eq)
                                                @php
                                                    $dueDate = \Carbon\Carbon::parse($eq->m26_next_calibration_due);
                                                    $daysOverdue = (int) $dueDate->diffInDays(now());
                                                @endphp
                                                <tr>
                                                    <td><span class="badge badge-dim bg-outline-danger">{{ $eq->m26_equipment_code }}</span></td>
                                                    <td class="fw-bold">{{ $eq->m26_name }}</td>
                                                    <td>{{ $eq->ro->m04_name ?? 'N/A' }}</td>
                                                    <td class="text-danger fw-bold">{{ $dueDate->format('d-M-Y') }}</td>
                                                    <td><span class="badge bg-danger">{{ $daysOverdue }} days overdue</span></td>
                                                    <td>{{ $eq->custodian->m06_name ?? 'Unassigned' }}</td>
                                                    <td><span class="badge bg-danger-dim text-danger">{{ $eq->m26_status }}</span></td>
                                                    <td class="text-center">
                                                        <button type="button" class="btn btn-xs btn-primary open-calib-modal" data-eq-id="{{ $eq->m26_equipment_id }}" data-bs-toggle="modal" data-bs-target="#logCalibrationModal">
                                                            Log Calibration
                                                        </button>
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>

                            <!-- TAB 3: UPCOMING CALIBRATIONS (NEXT 30 DAYS) -->
                            <div class="tab-pane fade p-3" id="tab-upcoming" role="tabpanel">
                                @if($upcomingList->isEmpty())
                                    <div class="alert alert-info d-flex align-items-center mb-0">
                                        <em class="icon ni ni-info-fill fs-20px me-2"></em>
                                        <div>No equipment calibrations due in the next 30 days.</div>
                                    </div>
                                @else
                                    <div class="alert alert-warning mb-3">
                                        <em class="icon ni ni-clock me-1"></em>
                                        <strong>Scheduled Maintenance:</strong> Calibrations due within the next 30 days. Plan agency visits and intermediate checks in advance.
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover align-middle mb-0" style="font-size: 13px;">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Equipment Code</th>
                                                    <th>Equipment Name</th>
                                                    <th>Laboratory</th>
                                                    <th>Next Due Date</th>
                                                    <th>Days Remaining</th>
                                                    <th>Custodian</th>
                                                    <th>Status</th>
                                                    <th class="text-center">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($upcomingList as $eq)
                                                @php
                                                    $dueDate = \Carbon\Carbon::parse($eq->m26_next_calibration_due);
                                                    $daysRemaining = (int) now()->diffInDays($dueDate, false);
                                                @endphp
                                                <tr>
                                                    <td><span class="badge badge-dim bg-outline-warning">{{ $eq->m26_equipment_code }}</span></td>
                                                    <td class="fw-bold">{{ $eq->m26_name }}</td>
                                                    <td>{{ $eq->ro->m04_name ?? 'N/A' }}</td>
                                                    <td class="text-warning fw-bold">{{ $dueDate->format('d-M-Y') }}</td>
                                                    <td><span class="badge bg-warning text-dark">{{ $daysRemaining }} days left</span></td>
                                                    <td>{{ $eq->custodian->m06_name ?? 'Unassigned' }}</td>
                                                    <td><span class="badge bg-success-dim text-success">{{ $eq->m26_status }}</span></td>
                                                    <td class="text-center">
                                                        <button type="button" class="btn btn-xs btn-primary open-calib-modal" data-eq-id="{{ $eq->m26_equipment_id }}" data-bs-toggle="modal" data-bs-target="#logCalibrationModal">
                                                            Log Calibration
                                                        </button>
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Log Calibration Record Modal -->
<div class="modal fade" id="logCalibrationModal" tabindex="-1" aria-labelledby="logCalibrationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-light py-2">
                <h5 class="modal-title fw-bold" id="logCalibrationModalLabel">
                    <em class="icon ni ni-file-docs text-primary me-1"></em> Log Equipment Calibration Record
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('calibration.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Select Equipment <span class="text-danger">*</span></label>
                            <select name="m26_equipment_id" id="modalEquipmentSelect" class="form-select form-select-sm" required>
                                <option value="">-- Choose Equipment --</option>
                                @foreach($equipments as $eq)
                                    <option value="{{ $eq->m26_equipment_id }}">
                                        {{ $eq->m26_equipment_code }} - {{ $eq->m26_name }} ({{ $eq->m26_serial_number ?? 'No S/N' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Calibration Type <span class="text-danger">*</span></label>
                            <select name="tr12_calibration_type" class="form-select form-select-sm" required>
                                <option value="EXTERNAL">EXTERNAL (Accredited Calibration Lab)</option>
                                <option value="INTERNAL">INTERNAL (In-house Reference Standard)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Calibration Agency / Provider <span class="text-danger">*</span></label>
                            <input type="text" name="tr12_agency_name" class="form-control form-control-sm" placeholder="e.g. IDEMI, NABL Lab #..." required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Agency NABL Accreditation No</label>
                            <input type="text" name="tr12_agency_nabl_accr_no" class="form-control form-control-sm" placeholder="e.g. CC-1234">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Certificate Number <span class="text-danger">*</span></label>
                            <input type="text" name="tr12_certificate_number" class="form-control form-control-sm" placeholder="e.g. CAL/2026/089" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Calibration Date <span class="text-danger">*</span></label>
                            <input type="date" name="tr12_calibration_date" class="form-control form-control-sm" max="{{ date('Y-m-d') }}" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Valid Upto Date <span class="text-danger">*</span></label>
                            <input type="date" name="tr12_valid_upto" class="form-control form-control-sm" min="{{ date('Y-m-d') }}" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Expanded Uncertainty</label>
                            <input type="text" name="tr12_uncertainty" class="form-control form-control-sm" placeholder="e.g. ± 0.05 mm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Standard / Test Method</label>
                            <input type="text" name="tr12_method_standard" class="form-control form-control-sm" placeholder="e.g. ISO 17025 / IS 1390">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Overall Result <span class="text-danger">*</span></label>
                            <select name="tr12_overall_result" class="form-select form-select-sm" required>
                                <option value="WITHIN_LIMITS">WITHIN LIMITS (Fit for use)</option>
                                <option value="OUTSIDE_LIMITS">OUTSIDE LIMITS (Quarantine Equipment)</option>
                                <option value="REQUIRES_TECHNICAL_REVIEW">REQUIRES TECHNICAL REVIEW</option>
                                <option value="CALIBRATION_INCOMPLETE">CALIBRATION INCOMPLETE</option>
                            </select>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Calibration Certificate (PDF)</label>
                            <input type="file" name="certificate_file" class="form-control form-control-sm" accept=".pdf">
                            <div class="form-text small">Upload NABL accredited calibration certificate copy (max 10MB PDF).</div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Observations & Remarks</label>
                            <textarea name="tr12_calibration_remarks" class="form-control form-control-sm" rows="2" placeholder="Traceability standards used, environmental conditions during calibration..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary">Save Calibration Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const calibButtons = document.querySelectorAll('.open-calib-modal');
    calibButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            const eqId = this.getAttribute('data-eq-id');
            const select = document.getElementById('modalEquipmentSelect');
            if (select && eqId) {
                select.value = eqId;
            }
        });
    });
});
</script>
@endsection
