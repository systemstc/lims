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
                                        <li class="breadcrumb-item active">Equipment Master</li>
                                    </ul>
                                </nav>
                                <h3 class="nk-block-title page-title fw-bold mb-0">Laboratory Equipment Register</h3>
                                <div class="nk-block-des text-soft">
                                    <p class="mb-0 small">Centralized equipment lifecycle, calibration compliance & fitness-for-use register</p>
                                </div>
                            </div>
                            <div class="nk-block-head-content">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#registerEquipmentModal" style="border-radius: 6px; font-weight: 500;">
                                        <em class="icon ni ni-plus me-1"></em><span>Register Equipment</span>
                                    </button>
                                    <a href="{{ route('calibration.index') }}" class="btn btn-outline-primary" style="border-radius: 6px; font-weight: 500;">
                                        <em class="icon ni ni-check-circle-cut me-1"></em><span>Calibration Register</span>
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
                                            <span class="fs-12px text-muted text-uppercase fw-semibold">Total Equipment</span>
                                            <h4 class="fw-bold mb-0 mt-1">{{ number_format($stats['total']) }}</h4>
                                        </div>
                                        <div class="nk-iv-wg-icon bg-primary-dim text-primary p-2 rounded-circle">
                                            <em class="icon ni ni-puzzle fs-24px"></em>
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
                                            <span class="fs-12px text-muted text-uppercase fw-semibold">Active & Operational</span>
                                            <h4 class="fw-bold mb-0 mt-1 text-success">{{ number_format($stats['active']) }}</h4>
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
                                            <span class="fs-12px text-muted text-uppercase fw-semibold">Calibration Due / Overdue</span>
                                            <h4 class="fw-bold mb-0 mt-1 text-warning">{{ number_format($stats['calibration_due']) }}</h4>
                                        </div>
                                        <div class="nk-iv-wg-icon bg-warning-dim text-warning p-2 rounded-circle">
                                            <em class="icon ni ni-alert-circle fs-24px"></em>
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
                                            <span class="fs-12px text-muted text-uppercase fw-semibold">Breakdown / Maintenance</span>
                                            <h4 class="fw-bold mb-0 mt-1 text-danger">{{ number_format($stats['breakdown']) }}</h4>
                                        </div>
                                        <div class="nk-iv-wg-icon bg-danger-dim text-danger p-2 rounded-circle">
                                            <em class="icon ni ni-cross-circle fs-24px"></em>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Search and Filter Bar -->
                    <div class="card card-bordered mb-4">
                        <div class="card-inner py-2 px-3">
                            <form method="GET" action="{{ route('equipment.index') }}" class="row g-2 align-items-center">
                                @if(!$isRoScoped)
                                <div class="col-md-3">
                                    <select name="ro_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="">-- All Laboratories (ROs) --</option>
                                        @foreach($ros as $ro)
                                            <option value="{{ $ro->m04_ro_id }}" {{ request('ro_id') == $ro->m04_ro_id ? 'selected' : '' }}>{{ $ro->m04_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @endif
                                <div class="col-md-3">
                                    <select name="category_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="">-- All Categories --</option>
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat->m25_category_id }}" {{ request('category_id') == $cat->m25_category_id ? 'selected' : '' }}>{{ $cat->m25_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="">-- All Statuses --</option>
                                        <option value="ACTIVE" {{ request('status') == 'ACTIVE' ? 'selected' : '' }}>Active</option>
                                        <option value="CALIBRATION_DUE" {{ request('status') == 'CALIBRATION_DUE' ? 'selected' : '' }}>Calibration Due</option>
                                        <option value="UNDER_MAINTENANCE" {{ request('status') == 'UNDER_MAINTENANCE' ? 'selected' : '' }}>Under Maintenance</option>
                                        <option value="BREAKDOWN" {{ request('status') == 'BREAKDOWN' ? 'selected' : '' }}>Breakdown</option>
                                        <option value="QUARANTINED" {{ request('status') == 'QUARANTINED' ? 'selected' : '' }}>Quarantined</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by name, code, serial..." value="{{ request('search') }}">
                                </div>
                                <div class="col-md-1">
                                    <button type="submit" class="btn btn-sm btn-dim btn-secondary w-100">Filter</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Equipment Table -->
                    <div class="card card-bordered">
                        <div class="card-inner p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-striped mb-0">
                                    <thead class="table-light">
                                        <tr class="tb-tnx-head small text-muted text-uppercase">
                                            <th style="width: 50px;">#</th>
                                            <th>Code & Name</th>
                                            <th>Category</th>
                                            <th>Make / Model / Serial</th>
                                            <th>Location / Lab</th>
                                            <th>Calibration Status</th>
                                            <th>Status</th>
                                            <th class="text-end" style="width: 100px;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($equipmentList as $idx => $eq)
                                        <tr>
                                            <td class="align-middle text-muted small">{{ $equipmentList->firstItem() + $idx }}</td>
                                            <td class="align-middle">
                                                <div class="fw-bold text-primary">{{ $eq->m26_equipment_code }}</div>
                                                <div class="text-dark">{{ $eq->m26_name }}</div>
                                            </td>
                                            <td class="align-middle">
                                                <span class="badge bg-light text-secondary border">{{ $eq->category->m25_name ?? 'N/A' }}</span>
                                            </td>
                                            <td class="align-middle small">
                                                <div><strong>Make:</strong> {{ $eq->m26_manufacturer }}</div>
                                                <div><strong>Model:</strong> {{ $eq->m26_model }}</div>
                                                <div class="text-muted"><strong>S/N:</strong> {{ $eq->m26_serial_number }}</div>
                                            </td>
                                            <td class="align-middle small">
                                                <div><em class="icon ni ni-building text-primary me-1"></em>{{ $eq->ro->m04_name ?? 'N/A' }}</div>
                                                <div class="text-muted"><em class="icon ni ni-map-pin me-1"></em>{{ $eq->m26_location_room }}</div>
                                            </td>
                                            <td class="align-middle small">
                                                @if($eq->m26_is_calibration_required === 'YES')
                                                    @if($eq->m26_next_calibration_due)
                                                        @php
                                                            $isOverdue = $eq->m26_next_calibration_due->isPast();
                                                            $isSoon = !$isOverdue && $eq->m26_next_calibration_due->diffInDays(now()) <= 30;
                                                        @endphp
                                                        @if($isOverdue)
                                                            <span class="badge bg-danger">Overdue: {{ $eq->m26_next_calibration_due->format('d M Y') }}</span>
                                                        @elseif($isSoon)
                                                            <span class="badge bg-warning text-dark">Due Soon: {{ $eq->m26_next_calibration_due->format('d M Y') }}</span>
                                                        @else
                                                            <span class="badge bg-success">Valid till {{ $eq->m26_next_calibration_due->format('d M Y') }}</span>
                                                        @endif
                                                    @else
                                                        <span class="badge bg-light text-warning border">Schedule Pending</span>
                                                    @endif
                                                @else
                                                    <span class="badge bg-light text-muted border">Not Required</span>
                                                @endif
                                            </td>
                                            <td class="align-middle">
                                                @if($eq->m26_status === 'ACTIVE')
                                                    <span class="badge bg-success">Active</span>
                                                @elseif($eq->m26_status === 'CALIBRATION_DUE')
                                                    <span class="badge bg-warning text-dark">Calib Due</span>
                                                @elseif(in_array($eq->m26_status, ['BREAKDOWN', 'QUARANTINED']))
                                                    <span class="badge bg-danger">{{ $eq->m26_status }}</span>
                                                @else
                                                    <span class="badge bg-secondary">{{ $eq->m26_status }}</span>
                                                @endif
                                            </td>
                                            <td class="align-middle text-end">
                                                <a href="{{ route('equipment.show', $eq->m26_equipment_id) }}" class="btn btn-sm btn-icon btn-outline-primary" title="View Full Details">
                                                    <em class="icon ni ni-eye"></em>
                                                </a>
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="8" class="text-center py-4 text-muted">
                                                <em class="icon ni ni-inbox fs-36px d-block mb-1"></em>
                                                No laboratory equipment found matching your criteria.
                                            </td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @if($equipmentList->hasPages())
                        <div class="card-footer py-2">
                            {{ $equipmentList->links() }}
                        </div>
                        @endif
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Register Equipment -->
<div class="modal fade" id="registerEquipmentModal" tabindex="-1" aria-labelledby="registerEquipmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-3">
                <h5 class="modal-title text-white" id="registerEquipmentModalLabel">
                    <em class="icon ni ni-puzzle me-1"></em> Register New Laboratory Equipment
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('equipment.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        @if(!$isRoScoped)
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Regional Lab (RO) <span class="text-danger">*</span></label>
                            <select name="m04_ro_id" class="form-select" required>
                                <option value="">Select Laboratory</option>
                                @foreach($ros as $ro)
                                    <option value="{{ $ro->m04_ro_id }}" {{ old('m04_ro_id') == $ro->m04_ro_id ? 'selected' : '' }}>{{ $ro->m04_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Equipment Category <span class="text-danger">*</span></label>
                            <select name="m25_category_id" class="form-select" required>
                                <option value="">Select Category</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->m25_category_id }}" {{ old('m25_category_id') == $cat->m25_category_id ? 'selected' : '' }}>{{ $cat->m25_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-bold">Equipment Name / Description <span class="text-danger">*</span></label>
                            <input type="text" name="m26_name" class="form-control" placeholder="e.g. Tensile Strength Tester / Spectrophotometer" value="{{ old('m26_name') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Manufacturer <span class="text-danger">*</span></label>
                            <input type="text" name="m26_manufacturer" class="form-control" placeholder="e.g. Shimadzu, Instron" value="{{ old('m26_manufacturer') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Model Number <span class="text-danger">*</span></label>
                            <input type="text" name="m26_model" class="form-control" placeholder="e.g. AG-X Plus" value="{{ old('m26_model') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Serial Number <span class="text-danger">*</span></label>
                            <input type="text" name="m26_serial_number" class="form-control" placeholder="e.g. SN-98231-X" value="{{ old('m26_serial_number') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Room / Location within Lab <span class="text-danger">*</span></label>
                            <input type="text" name="m26_location_room" class="form-control" placeholder="e.g. Room 104 - Physical Lab" value="{{ old('m26_location_room') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Equipment Custodian (Officer in Charge)</label>
                            <select name="m06_custodian_id" class="form-select">
                                <option value="">Select Custodian</option>
                                @foreach($custodians as $emp)
                                    <option value="{{ $emp->m06_employee_id }}" {{ old('m06_custodian_id') == $emp->m06_employee_id ? 'selected' : '' }}>{{ $emp->m06_name }} ({{ $emp->m06_designation ?? 'Analyst' }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12"><hr class="my-2"></div>
                        <h6 class="fw-bold text-primary mb-1"><em class="icon ni ni-shield-check me-1"></em> Calibration & Maintenance Planning</h6>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Calibration Required? <span class="text-danger">*</span></label>
                            <select name="m26_is_calibration_required" class="form-select" id="calibReqSelect">
                                <option value="YES" selected>YES</option>
                                <option value="NO">NO</option>
                            </select>
                        </div>
                        <div class="col-md-4 calib-field">
                            <label class="form-label small fw-bold">Calibration Interval (Days)</label>
                            <input type="number" name="m26_calibration_interval_days" class="form-control" value="365" min="1">
                        </div>
                        <div class="col-md-4 calib-field">
                            <label class="form-label small fw-bold">Last Calibrated Date</label>
                            <input type="date" name="m26_last_calibrated_at" class="form-control" max="{{ date('Y-m-d') }}">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Preventive Maintenance (PM)? <span class="text-danger">*</span></label>
                            <select name="m26_is_pm_required" class="form-select">
                                <option value="YES" selected>YES</option>
                                <option value="NO">NO</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">PM Interval (Days)</label>
                            <input type="number" name="m26_pm_interval_days" class="form-control" value="90" min="1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Equipment Type</label>
                            <select name="m26_equipment_type" class="form-select">
                                <option value="TESTING" selected>Testing Equipment</option>
                                <option value="SUPPORTING">Supporting Instrument</option>
                                <option value="UTILITY">Laboratory Utility</option>
                            </select>
                        </div>

                        <div class="col-12"><hr class="my-2"></div>
                        <h6 class="fw-bold text-primary mb-1"><em class="icon ni ni-file-docs me-1"></em> Documentation & Uploads</h6>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Operating Manual (PDF)</label>
                            <input type="file" name="operating_manual" class="form-control" accept="application/pdf">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Equipment Photograph</label>
                            <input type="file" name="photo" class="form-control" accept="image/*">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><em class="icon ni ni-save me-1"></em> Save Equipment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
