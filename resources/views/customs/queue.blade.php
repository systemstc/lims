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
                        <div class="nk-block-head-content d-flex gap-2">
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#swiftReconModal">
                                <em class="icon ni ni-reload me-1"></em> SWIFT Recon &amp; Pull
                            </button>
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

<!-- SWIFT Reconciliation & Pull Modal (APIs 2.3, 2.4, 2.6, 2.7, 2.20) -->
<div class="modal fade" id="swiftReconModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">SWIFT Reconciliation &amp; Pull APIs</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">API Action</label>
                        <select id="recon_action" class="form-select">
                            <option value="be_reconcile">API 2.3 - BE Reconciliation (fetchBeRecon)</option>
                            <option value="be_repush_missing">API 2.4 - Push Missing BE (beRepushJsonToPga)</option>
                            <option value="doc_reconcile">API 2.6 - Doc Reconciliation</option>
                            <option value="doc_repush_missing">API 2.7 - Push Missing Docs</option>
                            <option value="payment_pull">API 2.20 - Pull Payment Status</option>
                        </select>
                    </div>
                    <div class="col-md-6 recon-field" data-for="be_reconcile doc_reconcile">
                        <label class="form-label">Request ID</label>
                        <input type="text" id="recon_request_id" class="form-control" placeholder="e.g. be_20261214170144">
                    </div>
                    <div class="col-md-6 recon-field" data-for="be_reconcile">
                        <label class="form-label">Transmission Date</label>
                        <input type="date" id="recon_transmission_date" class="form-control" value="{{ date('Y-m-d') }}">
                    </div>
                    <div class="col-md-6 recon-field d-none" data-for="be_repush_missing">
                        <label class="form-label">Unique ID</label>
                        <input type="text" id="recon_unique_id" class="form-control" placeholder="e.g. 95784700032451708122026chswi01">
                    </div>
                    <div class="col-md-4 recon-field d-none" data-for="be_repush_missing doc_reconcile doc_repush_missing">
                        <label class="form-label">BE No</label>
                        <input type="text" id="recon_boe_no" class="form-control" placeholder="e.g. 2026414">
                    </div>
                    <div class="col-md-4 recon-field d-none" data-for="be_repush_missing doc_reconcile doc_repush_missing">
                        <label class="form-label">BE Date</label>
                        <input type="date" id="recon_boe_date" class="form-control" value="{{ date('Y-m-d') }}">
                    </div>
                    <div class="col-md-4 recon-field d-none" data-for="be_repush_missing doc_reconcile doc_repush_missing">
                        <label class="form-label">Site ID</label>
                        <input type="text" id="recon_site_id" class="form-control" value="INDEL4">
                    </div>
                    <div class="col-md-12 recon-field d-none" data-for="doc_repush_missing">
                        <label class="form-label">IRNs (comma-separated)</label>
                        <input type="text" id="recon_irns" class="form-control" placeholder="IRN1, IRN2">
                    </div>
                    <div class="col-md-12 recon-field d-none" data-for="payment_pull">
                        <label class="form-label">ARN</label>
                        <input type="text" id="recon_arn" class="form-control" placeholder="e.g. TC2026INDEL42026414I001V1">
                    </div>
                    <div class="col-12">
                        <button type="button" class="btn btn-primary" id="btn_run_recon">Send Request to SWIFT</button>
                    </div>
                    <div class="col-12">
                        <pre id="recon_result" class="bg-light p-3 rounded border small mb-0 d-none" style="max-height: 260px; overflow: auto;"></pre>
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
                query_scope: 'SAMPLE_CLARIFICATION',
                query_reason: result.value
            }).done(function(res) {
                Swal.fire('Query Sent', res.message || 'Dispatched to SWIFT.', 'success');
                $('#customs_samples_table').DataTable().ajax.reload(null, false);
            }).fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Failed to raise query.', 'error');
            });
        });
    });

    // Push Payment Details to SWIFT (API 2.16 nocPaymentDetails) with editable preview
    $(document).on('click', '.pay-btn', function() {
        const sampleId = $(this).data('id');
        Swal.fire({ title: 'Loading Payment Details...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

        $.get("{{ route('customs.payment_preview') }}", { sample_id: sampleId }).done(function(preview) {
            const d = preview.data;
            Swal.fire({
                title: 'Push Payment Details (API 2.16)',
                width: 680,
                html: `
                    <div class="text-start row g-2 small">
                        <div class="col-md-6">
                            <label class="form-label mb-1">BE No (boeNo)</label>
                            <input id="pay_boe_no" class="form-control form-control-sm" value="${d.boe_no || ''}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1">ARN (arn)</label>
                            <input id="pay_arn" class="form-control form-control-sm" value="${d.arn || ''}" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Base Amount (baseAmount)</label>
                            <input id="pay_base_amount" type="number" step="0.01" class="form-control form-control-sm" value="${d.base_amount || ''}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Total GST (gstAmount)</label>
                            <input id="pay_gst_amount" type="number" step="0.01" class="form-control form-control-sm" value="${d.gst_amount || '0.00'}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1">Total Payable (paymentAmount)</label>
                            <input id="pay_amount" type="number" step="0.01" class="form-control form-control-sm" value="${d.amount || ''}" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1">Region (region)</label>
                            <input id="pay_region" class="form-control form-control-sm" value="${d.region || 'MUMBAI'}" placeholder="e.g. MUMBAI, DELHI">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1">HSN / CTH Code (hsnCode)</label>
                            <input id="pay_hsn" class="form-control form-control-sm" value="${d.hsn_code || ''}">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label mb-1">Payment Purpose (paymentPurpose)</label>
                            <input id="pay_purpose" class="form-control form-control-sm" value="${d.payment_purpose || ''}">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label mb-1">Application Status (applicationStatus)</label>
                            <input id="pay_status" class="form-control form-control-sm" value="${d.application_status || ''}">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label mb-1">Product Description (productDescription)</label>
                            <input id="pay_desc" class="form-control form-control-sm" value="${(d.product_description || '').replace(/"/g, '&quot;')}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1">No. of Samples (noOfSample)</label>
                            <input id="pay_samples" type="number" min="1" class="form-control form-control-sm" value="${d.no_of_sample || '1'}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1">Item Total Amount (totalAmount)</label>
                            <input id="pay_total" type="number" step="0.01" class="form-control form-control-sm" value="${d.total_amount || ''}">
                        </div>
                    </div>
                `,
                didOpen: () => {
                    const syncTotals = () => {
                        const base = parseFloat($('#pay_base_amount').val() || 0);
                        const gst = parseFloat($('#pay_gst_amount').val() || 0);
                        const sum = (base + gst).toFixed(2);
                        $('#pay_amount').val(sum);
                        $('#pay_total').val(sum);
                    };
                    $('#pay_base_amount, #pay_gst_amount').on('input', syncTotals);
                },
                showCancelButton: true,
                confirmButtonText: 'Push to SWIFT (2.16)',
                preConfirm: () => ({
                    _token: "{{ csrf_token() }}",
                    sample_id: sampleId,
                    boe_no: $('#pay_boe_no').val(),
                    base_amount: $('#pay_base_amount').val(),
                    gst_amount: $('#pay_gst_amount').val(),
                    amount: $('#pay_amount').val(),
                    region: $('#pay_region').val(),
                    hsn_code: $('#pay_hsn').val(),
                    payment_purpose: $('#pay_purpose').val(),
                    application_status: $('#pay_status').val(),
                    product_description: $('#pay_desc').val(),
                    no_of_sample: $('#pay_samples').val(),
                    total_amount: $('#pay_total').val()
                })
            }).then((result) => {
                if (!result.isConfirmed) return;
                Swal.fire({ title: 'Pushing to SWIFT...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
                $.post("{{ route('customs.push_payment') }}", result.value).done(function(res) {
                    Swal.fire('Payment Details Pushed', res.message || 'Dispatched to SWIFT.', 'success');
                    $('#customs_samples_table').DataTable().ajax.reload(null, false);
                }).fail(function(xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Failed to push payment details.', 'error');
                });
            });
        }).fail(function(xhr) {
            Swal.fire('Error', xhr.responseJSON?.message || 'Could not load payment preview.', 'error');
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

    // View Supporting Documents pushed by SWIFT (API 2.5 / 2.7)
    $(document).on('click', '.docs-btn', function() {
        const beNo = $(this).data('be');
        $.get("{{ route('customs.docs') }}", { be_no: beNo }).done(function(res) {
            let html = '<div class="text-start">';
            if (res.docs && res.docs.length) {
                html += '<div class="list-group">';
                res.docs.forEach(d => {
                    const sizeKb = d.file_size_bytes ? `${Math.round(d.file_size_bytes / 1024)} KB` : '';
                    const url = `{{ url('customs/docs/download') }}/${d.id}`;
                    html += `<div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">${d.doc_name || 'Document'}</div>
                            <small class="text-muted">IRN: ${d.irn_num} | Type: ${d.doc_type} ${sizeKb ? '| ' + sizeKb : ''}</small>
                        </div>
                        <a href="${url}" target="_blank" class="btn btn-sm btn-primary ms-2">View PDF</a>
                    </div>`;
                });
                html += '</div>';
            } else {
                html += '<p class="text-muted mb-0">No supporting documents received for BE ' + beNo + ' yet.</p>';
            }
            html += '</div>';
            Swal.fire({ title: `Supporting Docs — BE ${beNo}`, html: html, width: 680 });
        }).fail(function(xhr) {
            Swal.fire('Error', xhr.responseJSON?.message || 'Failed to load supporting documents.', 'error');
        });
    });

    // View Query Replies (API 2.12)
    $(document).on('click', '.replies-btn', function() {
        const arn = $(this).data('arn');
        $.get("{{ route('customs.query_replies') }}", { arn: arn }).done(function(res) {
            let html = '<div class="text-start">';
            if (!res.replies || res.replies.length === 0) {
                html += '<p class="text-muted">No replies received from ICEGATE yet for this ARN.</p>';
            } else {
                res.replies.forEach(r => {
                    html += `<div class="border rounded p-2 mb-2">
                        <strong>Query ID:</strong> ${r.query_identifier}<br>
                        <strong>Reply:</strong> ${r.query_response_description || ''}<br>
                        <small class="text-muted">Received: ${r.received_at || r.created_at}</small>
                    </div>`;
                });
            }
            html += '</div>';
            Swal.fire({ title: `Query Replies (${arn})`, html: html, width: 600 });
        }).fail(function(xhr) {
            Swal.fire('Error', xhr.responseJSON?.message || 'Failed to load replies.', 'error');
        });
    });

    // Push Accounts-uploaded GST Invoice PDF to SWIFT (API 2.19 nocGstInvoiceArray)
    $(document).on('click', '.inv-btn', function() {
        const sampleId = $(this).data('id');
        Swal.fire({ title: 'Loading GST & Payment Info...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

        $.get("{{ route('customs.invoice_preview') }}", { sample_id: sampleId }).done(function(res) {
            const d = res.data;
            Swal.fire({
                title: 'Upload & Push GST Invoice (API 2.19)',
                width: 640,
                html: `
                    <div class="text-start row g-2 small">
                        <div class="col-12 p-2 bg-light rounded border mb-1">
                            <strong>GST No:</strong> ${d.gst_number || '<em>Not received from SWIFT yet</em>'}<br>
                            <strong>GST Holder:</strong> ${d.gst_holder_name || '-'}<br>
                            <strong>GST Address:</strong> ${d.gst_holder_address || '-'}<br>
                            <strong>Payment Status:</strong> ${d.payment_status || 'INITIATED'}
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1">BE No (boeNo)</label>
                            <input id="inv_boe_no" class="form-control form-control-sm" value="${d.boe_no || ''}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1">Unique Transaction ID</label>
                            <input id="inv_txn_id" class="form-control form-control-sm" value="${d.unique_transaction_id || ''}" placeholder="From 2.17 / PayU">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1">Payment Transaction Status</label>
                            <input id="inv_status" class="form-control form-control-sm" value="Success">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1">GST Invoice PDF (Accounts)</label>
                            <input id="inv_pdf" type="file" accept="application/pdf" class="form-control form-control-sm">
                        </div>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Upload & Push Invoice',
                preConfirm: () => {
                    const file = document.getElementById('inv_pdf').files[0];
                    const txnId = $('#inv_txn_id').val().trim();
                    if (!txnId) {
                        Swal.showValidationMessage('Unique Transaction ID is required.');
                        return false;
                    }
                    if (!file) {
                        Swal.showValidationMessage('Please select the GST Invoice PDF prepared by Accounts.');
                        return false;
                    }
                    const fd = new FormData();
                    fd.append('_token', "{{ csrf_token() }}");
                    fd.append('sample_id', sampleId);
                    fd.append('boe_no', $('#inv_boe_no').val());
                    fd.append('transaction_id', txnId);
                    fd.append('payment_transaction_status', $('#inv_status').val());
                    fd.append('invoice_pdf', file);
                    return fd;
                }
            }).then((result) => {
                if (!result.isConfirmed) return;
                Swal.fire({ title: 'Pushing GST Invoice...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
                $.ajax({
                    url: "{{ route('customs.push_invoice') }}",
                    method: 'POST',
                    data: result.value,
                    processData: false,
                    contentType: false
                }).done(function(resp) {
                    Swal.fire('Invoice Pushed', resp.message || 'Dispatched to SWIFT.', 'success');
                }).fail(function(xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Failed to push invoice.', 'error');
                });
            });
        }).fail(function(xhr) {
            Swal.fire('Error', xhr.responseJSON?.message || 'Failed to load invoice details.', 'error');
        });
    });

    // Toggle SWIFT Recon modal fields
    $('#recon_action').on('change', function() {
        const action = $(this).val();
        $('.recon-field').addClass('d-none');
        $(`.recon-field`).each(function() {
            const list = ($(this).data('for') || '').split(' ');
            if (list.includes(action)) $(this).removeClass('d-none');
        });
    });

    $('#btn_run_recon').on('click', function() {
        const action = $('#recon_action').val();
        const $out = $('#recon_result').removeClass('d-none').text('Calling SWIFT...');
        $.post("{{ route('customs.reconcile') }}", {
            _token: "{{ csrf_token() }}",
            action: action,
            request_id: $('#recon_request_id').val(),
            transmission_date: $('#recon_transmission_date').val(),
            unique_id: $('#recon_unique_id').val(),
            boe_no: $('#recon_boe_no').val(),
            boe_date: $('#recon_boe_date').val(),
            site_id: $('#recon_site_id').val(),
            irns: $('#recon_irns').val(),
            arn: $('#recon_arn').val()
        }).done(function(res) {
            $out.text(JSON.stringify(res, null, 2));
        }).fail(function(xhr) {
            $out.text(JSON.stringify(xhr.responseJSON || xhr.responseText, null, 2));
        });
    });
});
</script>
@endsection
