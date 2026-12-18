@extends('layouts.app_back')

@section('content')
<div class="container-fluid">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            <div class="components-preview wide-xxl mx-auto">
                <div class="nk-block-head nk-block-head-sm">
                    <div class="nk-block-between">
                        <div class="nk-block-head-content">
                            <h3 class="nk-block-title page-title">
                                <em class="icon ni ni-shield-check text-primary me-2"></em>Customs SWIFT Sample Queue
                            </h3>
                            <div class="nk-block-des text-soft">
                                <p>Monitor all import clearance samples flowing through LIMS testing and their Indian Customs SWIFT NOC status.</p>
                            </div>
                        </div>
                        <div class="nk-block-head-content">
                            <a href="{{ route('customs.inward') }}" class="btn btn-primary">
                                <em class="icon ni ni-plus-circle me-1"></em> Inward Physical Sample
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card card-bordered card-preview">
                    <div class="card-inner">
                        <table class="nowrap table" id="customs_samples_table">
                            <thead>
                                <tr>
                                    <th>Ref ID / Date</th>
                                    <th>Customs BE Info</th>
                                    <th>Importer / Consignee</th>
                                    <th>Tests Assigned</th>
                                    <th>LIMS Stage</th>
                                    <th>SWIFT Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    $('#customs_samples_table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('customs.queue') }}",
        columns: [
            { 
                data: 'tr04_reference_id', 
                render: function(data, type, row) {
                    return `<strong>${data}</strong><br><small class='text-muted'>${row.created_at ? new Date(row.created_at).toLocaleDateString() : ''}</small>`;
                }
            },
            { data: 'be_info', name: 'be_info' },
            { data: 'importer', name: 'customer.m07_name' },
            { data: 'tests_count', orderable: false, searchable: false },
            { data: 'lims_stage', name: 'tr04_progress' },
            { data: 'swift_status_badge', name: 'tr04_swift_status' },
            { data: 'actions', orderable: false, searchable: false }
        ],
        order: [[0, 'desc']]
    });

    // Raise SWIFT Query (API 2.11)
    $(document).on('click', '.query-btn', function() {
        const sampleId = $(this).data('id');
        const arn = $(this).data('arn') || $(this).data('be');
        Swal.fire({
            title: 'Raise SWIFT Query',
            text: `ARN: ${arn}`,
            input: 'textarea',
            inputPlaceholder: 'Enter clarification query for importer / customs...',
            showCancelButton: true,
            confirmButtonText: 'Send to SWIFT',
        }).then((result) => {
            if (!result.isConfirmed || !result.value) return;
            $.post("{{ route('customs.query') }}", {
                _token: "{{ csrf_token() }}",
                sample_id: sampleId,
                query_scope: 'OTHER',
                query_reason: result.value
            }).done(function(res) {
                Swal.fire('Query Sent', res.message || 'Dispatched to SWIFT.', 'success');
                $('#customs_samples_table').DataTable().ajax.reload(null, false);
            }).fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Failed to raise query.', 'error');
            });
        });
    });

    // Push Real PayU Payment Link to SWIFT (API 2.17)
    $(document).on('click', '.pay-btn', function() {
        const sampleId = $(this).data('id');
        const arn = $(this).data('arn');
        const defaultAmt = $(this).data('amount') || 1500;
        Swal.fire({
            title: 'Push Payment Link to SWIFT',
            text: `ARN: ${arn}`,
            input: 'number',
            inputValue: defaultAmt,
            inputLabel: 'Testing Fee Amount (INR)',
            showCancelButton: true,
            confirmButtonText: 'Generate PayU Link & Push',
        }).then((result) => {
            if (!result.isConfirmed || !result.value) return;
            $.post("{{ route('customs.push_payment') }}", {
                _token: "{{ csrf_token() }}",
                sample_id: sampleId,
                amount: result.value
            }).done(function(res) {
                Swal.fire({
                    icon: 'success',
                    title: 'Payment Link Pushed',
                    html: `<p>${res.message}</p><small><a href="${res.payment_link}" target="_blank">${res.payment_link}</a></small>`
                });
                $('#customs_samples_table').DataTable().ajax.reload(null, false);
            }).fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Failed to push payment link.', 'error');
            });
        });
    });

    // Push Actual LIMS Test Report PDF to SWIFT (API 2.13)
    $(document).on('click', '.rlo-btn', function() {
        const sampleId = $(this).data('id');
        const arn = $(this).data('arn');
        Swal.fire({
            title: 'Push Test Report to SWIFT?',
            text: `This will send the actual LIMS Test Report PDF for ARN: ${arn}`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, Push Report',
        }).then((result) => {
            if (!result.isConfirmed) return;
            Swal.fire({ title: 'Pushing Report...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            $.post("{{ route('customs.push_report') }}", {
                _token: "{{ csrf_token() }}",
                sample_id: sampleId
            }).done(function(res) {
                Swal.fire('Report Pushed', res.message || 'Dispatched to SWIFT.', 'success');
                $('#customs_samples_table').DataTable().ajax.reload(null, false);
            }).fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Failed to push test report.', 'error');
            });
        });
    });
});
</script>
@endsection
