@extends('layouts.app_back')
@section('content')
<div class="container-fluid">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            <div class="components-preview wide-xxl mx-auto">
                <div class="nk-block nk-block-lg">
                    <!-- Header -->
                    <div class="nk-block-head nk-block-head-sm mb-3">
                        <div class="nk-block-between align-items-center flex-wrap" style="gap: 15px;">
                            <div class="nk-block-head-content">
                                <nav>
                                    <ul class="breadcrumb breadcrumb-arrow mb-1">
                                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                                        <li class="breadcrumb-item"><a href="{{ route('equipment.index') }}">Equipment Register</a></li>
                                        <li class="breadcrumb-item active">{{ $equipment->m26_equipment_code }}</li>
                                    </ul>
                                </nav>
                                <div class="d-flex align-items-center gap-2">
                                    <h3 class="nk-block-title page-title fw-bold mb-0">{{ $equipment->m26_name }}</h3>
                                    <span class="badge bg-primary fs-12px">{{ $equipment->m26_equipment_code }}</span>
                                    @if($equipment->m26_status === 'ACTIVE')
                                        <span class="badge bg-success">ACTIVE & FIT FOR USE</span>
                                    @elseif($equipment->m26_status === 'CALIBRATION_DUE')
                                        <span class="badge bg-warning text-dark">CALIBRATION DUE</span>
                                    @elseif(in_array($equipment->m26_status, ['BREAKDOWN', 'QUARANTINED']))
                                        <span class="badge bg-danger">{{ $equipment->m26_status }}</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $equipment->m26_status }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="nk-block-head-content">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <a href="{{ route('equipment.index') }}" class="btn btn-outline-light bg-white text-secondary">
                                        <em class="icon ni ni-arrow-left me-1"></em><span>Back to Register</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Details Card -->
                    <div class="row g-4 mb-4">
                        <div class="col-lg-8">
                            <div class="card card-bordered h-100">
                                <div class="card-inner">
                                    <h6 class="fw-bold text-primary mb-3">Technical Specifications & Profile</h6>
                                    <div class="row g-3 small">
                                        <div class="col-sm-6">
                                            <span class="text-muted d-block">Category:</span>
                                            <strong>{{ $equipment->category->m25_name ?? 'N/A' }}</strong>
                                        </div>
                                        <div class="col-sm-6">
                                            <span class="text-muted d-block">Laboratory (RO):</span>
                                            <strong>{{ $equipment->ro->m04_name ?? 'N/A' }}</strong>
                                        </div>
                                        <div class="col-sm-4">
                                            <span class="text-muted d-block">Manufacturer:</span>
                                            <strong>{{ $equipment->m26_manufacturer }}</strong>
                                        </div>
                                        <div class="col-sm-4">
                                            <span class="text-muted d-block">Model:</span>
                                            <strong>{{ $equipment->m26_model }}</strong>
                                        </div>
                                        <div class="col-sm-4">
                                            <span class="text-muted d-block">Serial Number:</span>
                                            <strong class="font-monospace">{{ $equipment->m26_serial_number }}</strong>
                                        </div>
                                        <div class="col-sm-6">
                                            <span class="text-muted d-block">Room / Location:</span>
                                            <strong>{{ $equipment->m26_location_room }}</strong>
                                        </div>
                                        <div class="col-sm-6">
                                            <span class="text-muted d-block">Custodian Officer:</span>
                                            <strong>{{ $equipment->custodian->m06_name ?? 'Not Assigned' }}</strong>
                                        </div>
                                        @if($equipment->m26_technical_specs)
                                        <div class="col-12">
                                            <span class="text-muted d-block">Technical Specifications:</span>
                                            <p class="mb-0 bg-light p-2 rounded">{{ $equipment->m26_technical_specs }}</p>
                                        </div>
                                        @endif
                                    </div>

                                    <hr class="my-4">

                                    <h6 class="fw-bold text-primary mb-3">Operating Documents & Manuals</h6>
                                    <div class="d-flex align-items-center gap-3">
                                        @if($equipment->m26_operating_manual_path)
                                            <a href="{{ asset('storage/' . $equipment->m26_operating_manual_path) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                <em class="icon ni ni-file-pdf me-1"></em> View Operating Manual
                                            </a>
                                        @else
                                            <span class="text-muted small"><em class="icon ni ni-alert-circle me-1"></em> No manual uploaded</span>
                                        @endif
                                        @if($equipment->m26_photo_path)
                                            <a href="{{ asset('storage/' . $equipment->m26_photo_path) }}" target="_blank" class="btn btn-sm btn-outline-info">
                                                <em class="icon ni ni-image me-1"></em> View Equipment Photo
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Side Status Card -->
                        <div class="col-lg-4">
                            <div class="card card-bordered h-100">
                                <div class="card-inner">
                                    <h6 class="fw-bold text-primary mb-3">Calibration & Verification Status</h6>
                                    @if($equipment->m26_is_calibration_required === 'YES')
                                        <ul class="list-group list-group-flush small mb-3">
                                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                                <span class="text-muted">Interval:</span>
                                                <strong>Every {{ $equipment->m26_calibration_interval_days }} Days</strong>
                                            </li>
                                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                                <span class="text-muted">Last Calibrated:</span>
                                                <strong>{{ $equipment->m26_last_calibrated_at ? $equipment->m26_last_calibrated_at->format('d M Y') : 'N/A' }}</strong>
                                            </li>
                                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                                <span class="text-muted">Next Due Date:</span>
                                                @if($equipment->m26_next_calibration_due)
                                                    <strong class="{{ $equipment->isCalibrationOverdue() ? 'text-danger' : 'text-success' }}">
                                                        {{ $equipment->m26_next_calibration_due->format('d M Y') }}
                                                    </strong>
                                                @else
                                                    <span class="text-warning">Pending</span>
                                                @endif
                                            </li>
                                        </ul>
                                    @else
                                        <div class="alert alert-light border small text-muted mb-3">
                                            Calibration is not marked as mandatory for this supporting equipment.
                                        </div>
                                    @endif

                                    <div class="alert {{ $equipment->isEligibleForTesting() ? 'alert-success' : 'alert-danger' }} py-2 px-3 small mb-0">
                                        <div class="d-flex align-items-center">
                                            <em class="icon ni ni-{{ $equipment->isEligibleForTesting() ? 'check-circle' : 'cross-circle' }} fs-18px me-2"></em>
                                            <div>
                                                <strong>{{ $equipment->isEligibleForTesting() ? 'Fit for Testing Allocation' : 'Restricted from Testing' }}</strong>
                                                <div class="fs-11px">{{ $equipment->isEligibleForTesting() ? 'Meets ISO 17025 validity criteria.' : 'Cannot be allotted to tests until calibration/maintenance is updated.' }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Calibration History Card -->
                    <div class="card card-bordered">
                        <div class="card-inner py-3 border-bottom d-flex align-items-center justify-content-between">
                            <h5 class="card-title mb-0 fw-bold">Calibration Records & Certificates</h5>
                            <a href="{{ route('calibration.index') }}" class="btn btn-sm btn-primary">
                                <em class="icon ni ni-plus me-1"></em> Log New Calibration
                            </a>
                        </div>
                        <div class="card-inner p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr class="small text-muted text-uppercase">
                                            <th>Certificate #</th>
                                            <th>Calibration Agency</th>
                                            <th>Calibrated On</th>
                                            <th>Valid Upto</th>
                                            <th>Result</th>
                                            <th>Approval Status</th>
                                            <th class="text-end">Certificate</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($equipment->calibrations as $cal)
                                        <tr>
                                            <td class="align-middle fw-bold text-primary">{{ $cal->tr12_certificate_number }}</td>
                                            <td class="align-middle small">
                                                <div>{{ $cal->tr12_agency_name }}</div>
                                                @if($cal->tr12_agency_nabl_accr_no)
                                                    <span class="badge bg-light text-muted border">NABL: {{ $cal->tr12_agency_nabl_accr_no }}</span>
                                                @endif
                                            </td>
                                            <td class="align-middle small">{{ $cal->tr12_calibration_date->format('d M Y') }}</td>
                                            <td class="align-middle small fw-semibold">{{ $cal->tr12_valid_upto->format('d M Y') }}</td>
                                            <td class="align-middle">
                                                @if($cal->tr12_overall_result === 'WITHIN_LIMITS')
                                                    <span class="badge bg-success">Within Limits</span>
                                                @elseif($cal->tr12_overall_result === 'OUTSIDE_LIMITS')
                                                    <span class="badge bg-danger">Outside Limits</span>
                                                @else
                                                    <span class="badge bg-warning text-dark">{{ $cal->tr12_overall_result }}</span>
                                                @endif
                                            </td>
                                            <td class="align-middle">
                                                <span class="badge bg-{{ $cal->tr12_approval_status === 'APPROVED' ? 'success' : 'secondary' }}">
                                                    {{ $cal->tr12_approval_status }}
                                                </span>
                                            </td>
                                            <td class="align-middle text-end">
                                                @if($cal->tr12_certificate_file)
                                                    <a href="{{ asset('storage/' . $cal->tr12_certificate_file) }}" target="_blank" class="btn btn-xs btn-outline-primary">
                                                        <em class="icon ni ni-download me-1"></em> PDF
                                                    </a>
                                                @else
                                                    <span class="text-muted small">No file</span>
                                                @endif
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">
                                                No calibration certificates logged yet for this equipment.
                                            </td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
