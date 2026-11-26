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
});
</script>
@endsection
