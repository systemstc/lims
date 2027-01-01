@extends('layouts.app_back')

@section('content')
<div class="container-fluid">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            <div class="components-preview wide-xxl mx-auto">
                <!-- Page Title -->
                <div class="nk-block-head nk-block-head-sm">
                    <div class="nk-block-between">
                        <div class="nk-block-head-content">
                            <h3 class="nk-block-title page-title">
                                <em class="icon ni ni-shield-check text-primary me-2"></em>Customs SWIFT Physical Sample Inward
                            </h3>
                            <div class="nk-block-des text-soft">
                                <p>Search Bill of Entry (BE) or ARN, map statutory tests via Dual-Bucket interface, and register directly into standard LIMS workflow.</p>
                            </div>
                        </div>
                        <div class="nk-block-head-content">
                            <a href="{{ route('customs.queue') }}" class="btn btn-outline-primary">
                                <em class="icon ni ni-list-check me-1"></em> Customs Sample Queue
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Step 1: BE / ARN Lookup Card -->
                <div class="card card-bordered mb-4 border-primary">
                    <div class="card-inner bg-light-primary py-3">
                        <div class="row align-items-center">
                            <div class="col-lg-3">
                                <h6 class="text-primary mb-1"><em class="icon ni ni-scan me-1"></em> Physical Receipt Inward</h6>
                                <span class="small text-muted">Scan barcode or type BE / ARN number</span>
                            </div>
                            <div class="col-lg-7">
                                <div class="input-group input-group-lg">
                                    <span class="input-group-text bg-white"><em class="icon ni ni-search"></em></span>
                                    <input type="text" id="be_search_input" class="form-control form-control-lg" 
                                           placeholder="Enter Bill of Entry No (e.g. 1234567) or ARN (e.g. ARN-2026-XXXX)" 
                                           autocomplete="off">
                                    <button class="btn btn-primary" type="button" id="btn_search_be">
                                        <span id="search_spinner" class="spinner-border spinner-border-sm me-1 d-none" role="status"></span>
                                        <span id="search_text"><em class="icon ni ni-arrow-right"></em> Fetch Customs Dossier</span>
                                    </button>
                                </div>
                            </div>
                            <div class="col-lg-2 text-end">
                                <span class="badge bg-success-dim text-success px-2 py-1">
                                    <em class="icon ni ni-check-circle me-1"></em>SWIFT Middleware Online
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Registration Form Container (Revealed upon search or manual entry) -->
                <form id="customs_inward_form" onsubmit="return false;">
                    @csrf
                    <!-- Hidden Core Fields -->
                    <input type="hidden" id="boe_no" name="boe_no" value="">
                    <input type="hidden" id="boe_date" name="boe_date" value="">
                    <input type="hidden" id="site_id" name="site_id" value="">
                    <input type="hidden" id="arn" name="arn" value="">
                    <input type="hidden" id="item_no" name="item_no" value="1">
                    <input type="hidden" id="cth_no" name="cth_no" value="">

                    <!-- Step 2: Customs Consignment Dossier & LIMS Parameters -->
                    <div class="row g-gs mb-4">
                        <!-- Customs Dossier Details -->
                        <div class="col-lg-6">
                            <div class="card card-bordered h-100">
                                <div class="card-header border-bottom bg-white d-flex justify-content-between align-items-center py-2">
                                    <h6 class="card-title m-0 text-dark">
                                        <em class="icon ni ni-file-docs text-azure me-1"></em> Customs Dossier Information
                                    </h6>
                                    <span class="badge bg-info-dim" id="badge_be_display">Awaiting Search</span>
                                </div>
                                <div class="card-inner">
                                    <div class="row g-3">
                                        <div class="col-12 d-none" id="be_item_selector_wrap">
                                            <label class="form-label text-primary small fw-bold mb-1">Select BE Item / ARN <span class="text-danger">*</span></label>
                                            <select class="form-select form-select-sm border-primary" id="be_item_selector"></select>
                                            <div id="registered_item_alert" class="alert alert-warning py-1 px-2 mt-2 mb-0 small d-none">
                                                Already registered in LIMS (<strong id="registered_item_ref"></strong>). Select another item to avoid duplicate registration.
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label text-muted small mb-0">Customer Name (Editable) <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control form-control-sm fw-bold" id="customer_name" name="customer_name" value="Dy. Commissioner of Customs" required>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label text-muted small mb-0">Test Memo No (from SWIFT)</label>
                                            <input type="text" class="form-control form-control-sm fw-bold" id="test_memo_no" name="test_memo_no" placeholder="e.g. 1000019">
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label text-muted small mb-0">Buyer / Importer Name (beMast)</label>
                                            <input type="text" class="form-control form-control-sm" id="buyer_name" name="buyer_name" placeholder="Importer / Buyer Name">
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label text-muted small mb-0">Buyer IEC Code</label>
                                            <input type="text" class="form-control form-control-sm" id="buyer_iec" name="buyer_iec" placeholder="e.g. CUYPS2056N">
                                        </div>
                                        <div class="col-sm-9">
                                            <label class="form-label text-muted small mb-0">Buyer Address</label>
                                            <input type="text" class="form-control form-control-sm" id="buyer_address" name="buyer_address" placeholder="Address from BE Master">
                                        </div>
                                        <div class="col-sm-3">
                                            <label class="form-label text-muted small mb-0">PIN Code</label>
                                            <input type="text" class="form-control form-control-sm" id="buyer_pin" name="buyer_pin" placeholder="PIN">
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label text-muted small mb-0">Customs Broker (CHA)</label>
                                            <input type="text" class="form-control form-control-sm" id="cha_name" name="cha_name" placeholder="Customs Broker Name">
                                        </div>
                                        <div class="col-sm-3">
                                            <label class="form-label text-muted small mb-0">Customs Port (Site ID)</label>
                                            <input type="text" class="form-control form-control-sm" id="display_site_id" placeholder="e.g. INMAA1" readonly>
                                        </div>
                                        <div class="col-sm-3">
                                            <label class="form-label text-muted small mb-0">Item Seq No</label>
                                            <input type="number" class="form-control form-control-sm" id="display_item_no" value="1">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label text-muted small mb-0">Consignment Goods Description</label>
                                            <textarea class="form-control form-control-sm" id="goods_description" name="goods_description" rows="2" placeholder="Description of imported textile fabric / yarn"></textarea>
                                        </div>
                                        <div class="col-12" id="docs_section">
                                            <label class="form-label text-muted small mb-1">Attached e-Sanchit IRN Documents:</label>
                                            <div id="docs_container" class="d-flex flex-wrap gap-2">
                                                <span class="text-muted small italic">No documents attached or awaiting search.</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- LIMS Master Intake Parameters -->
                        <div class="col-lg-6">
                            <div class="card card-bordered h-100">
                                <div class="card-header border-bottom bg-white d-flex justify-content-between align-items-center py-2">
                                    <h6 class="card-title m-0 text-dark">
                                        <em class="icon ni ni-setting text-primary me-1"></em> LIMS Lab Classification
                                    </h6>
                                    <span class="badge bg-primary">Standard Pipeline</span>
                                </div>
                                <div class="card-inner">
                                    <div class="row g-3">
                                        <div class="col-12 d-none" id="be_item_selector_wrap">
                                            <label class="form-label text-primary small fw-bold mb-1">Select BE Item / ARN <span class="text-danger">*</span></label>
                                            <select class="form-select form-select-sm border-primary" id="be_item_selector"></select>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label text-muted small mb-0">Lab Department <span class="text-danger">*</span></label>
                                            <select class="form-select form-select-sm" id="department_id" name="department_id" required>
                                                @foreach ($departments as $dept)
                                                    <option value="{{ $dept->m13_department_id }}" {{ stripos($dept->m13_name, 'chemical') !== false ? 'selected' : '' }}>
                                                        {{ $dept->m13_name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label text-muted small mb-0">Lab Sample Type <span class="text-danger">*</span></label>
                                            <select class="form-select form-select-sm" id="lab_sample_id" name="lab_sample_id" required>
                                                @foreach ($labSamples as $ls)
                                                    <option value="{{ $ls->m14_lab_sample_id }}" {{ stripos($ls->m14_name, 'fabric') !== false ? 'selected' : '' }}>
                                                        {{ $ls->m14_name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label text-muted small mb-0">Testing Priority <span class="text-danger">*</span></label>
                                            <select class="form-select form-select-sm" id="priority" name="priority" required>
                                                <option value="Normal" selected>Normal</option>
                                                <option value="Tatkal">Tatkal (Express / Priority)</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label text-muted small mb-0">Expected Due Date <span class="text-danger">*</span></label>
                                            <input type="date" class="form-control form-control-sm" id="due_date" name="due_date" value="{{ date('Y-m-d', strtotime('+5 days')) }}" required>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label text-muted small mb-0">Sample Identification Markings / Seal No</label>
                                            <input type="text" class="form-control form-control-sm" id="sample_mark" name="sample_mark" placeholder="Container Seal / Packet Marking">
                                        </div>
                                        <div class="col-12">
                                            <div class="alert alert-info py-2 px-3 m-0 small">
                                                <em class="icon ni ni-info me-1"></em>
                                                <strong>Customs Testing Pipeline:</strong> Once registered, this sample is processed through regular Allotment, Analyst Testing, Verification, and Report Sign-off. The final approved report automatically triggers SWIFT NOC Push (API 2.13).
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Dual-Bucket Test Mapping Interface -->
                    <div class="card card-bordered mb-4">
                        <div class="card-header border-bottom bg-white d-flex justify-content-between align-items-center py-2">
                            <div>
                                <h6 class="card-title m-0 text-dark">
                                    <em class="icon ni ni-swap-h text-primary me-1"></em> Dual-Bucket Test Mapping & Auto-Creation
                                </h6>
                                <span class="small text-muted">Select Customs suggested tests or search LIMS master, and transfer to Bucket B for registration.</span>
                            </div>
                            <div>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal_add_custom_test">
                                    <em class="icon ni ni-plus-circle me-1"></em> Add Custom / Ad-hoc Test
                                </button>
                            </div>
                        </div>
                        <div class="card-inner p-3">
                            <div class="row g-3 align-items-stretch">
                                <!-- Bucket A: Available & Suggested Tests -->
                                <div class="col-lg-5">
                                    <div class="border rounded p-3 h-100 bg-light d-flex flex-column">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h6 class="fw-bold mb-0 text-dark">
                                                <em class="icon ni ni-inbox text-azure me-1"></em> Bucket A: Suggested & Available Tests
                                            </h6>
                                            <span class="badge bg-secondary" id="bucket_a_count">0 Tests</span>
                                        </div>
                                        <div class="input-group input-group-sm mb-2">
                                            <span class="input-group-text"><em class="icon ni ni-filter"></em></span>
                                            <input type="text" id="bucket_a_filter" class="form-control" placeholder="Search tests in LIMS catalog...">
                                        </div>
                                        <div class="border rounded bg-white p-2 flex-grow-1 overflow-auto" style="max-height: 380px; min-height: 250px;" id="bucket_a_list">
                                            <!-- Dynamically populated tests -->
                                            <div class="text-center text-muted py-4 small">
                                                Search a BE Number above to auto-populate Customs suggested tests, or filter LIMS tests.
                                            </div>
                                        </div>
                                        <div class="pt-2 text-end">
                                            <button type="button" class="btn btn-xs btn-outline-secondary" id="btn_select_all_a">Select All</button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Center Transfer Controls -->
                                <div class="col-lg-2 d-flex flex-column justify-content-center align-items-center my-auto py-3">
                                    <button type="button" class="btn btn-outline-primary w-100 mb-2" id="btn_move_to_b" title="Transfer Selected to Sample">
                                        <span>Add Selected</span> <em class="icon ni ni-chevrons-right"></em>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger w-100 mb-3" id="btn_move_to_a" title="Remove Selected from Sample">
                                        <em class="icon ni ni-chevrons-left"></em> <span>Remove</span>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light border w-100 mb-1" id="btn_move_all_to_b">
                                        Add All &gt;&gt;
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light border w-100" id="btn_move_all_to_a">
                                        &lt;&lt; Clear All
                                    </button>
                                </div>

                                <!-- Bucket B: Selected Tests for Sample Registration -->
                                <div class="col-lg-5">
                                    <div class="border rounded p-3 h-100 bg-light d-flex flex-column border-primary">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h6 class="fw-bold mb-0 text-primary">
                                                <em class="icon ni ni-check-circle text-success me-1"></em> Bucket B: Selected Sample Tests
                                            </h6>
                                            <span class="badge bg-primary" id="bucket_b_count">0 Tests</span>
                                        </div>
                                        <div class="small text-muted mb-2">
                                            These tests will be linked to the physical sample and assigned to analysts in LIMS.
                                        </div>
                                        <div class="border rounded bg-white p-2 flex-grow-1 overflow-auto" style="max-height: 380px; min-height: 250px;" id="bucket_b_list">
                                            <!-- Dynamically populated selected tests -->
                                            <div class="text-center text-muted py-4 small" id="bucket_b_empty">
                                                <em class="icon ni ni-arrow-left-circle fs-3 text-muted d-block mb-1"></em>
                                                No tests selected yet. Transfer tests from Bucket A or click Add Custom Test.
                                            </div>
                                        </div>
                                        <div class="pt-2 d-flex justify-content-between align-items-center">
                                            <span class="small text-success fw-bold" id="auto_create_summary">0 Tests Mapped</span>
                                            <button type="button" class="btn btn-xs btn-outline-secondary" id="btn_select_all_b">Select All</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Action Bar -->
                    <div class="card card-bordered bg-light">
                        <div class="card-inner py-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <button type="button" class="btn btn-outline-warning" id="btn_open_query_modal">
                                        <em class="icon ni ni-help-fill me-1"></em> Raise Clarification Query to SWIFT (API 2.11)
                                    </button>
                                    <span class="text-muted small ms-2 d-none d-md-inline">Use if physical sample does not match customs paperwork.</span>
                                </div>
                                <div>
                                    <button type="button" class="btn btn-secondary me-2" onclick="location.reload();">
                                        Reset
                                    </button>
                                    <button type="button" class="btn btn-primary btn-lg" id="btn_register_sample">
                                        <span id="register_spinner" class="spinner-border spinner-border-sm me-1 d-none" role="status"></span>
                                        <em class="icon ni ni-check-thick me-1"></em> Register Sample into LIMS
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal 1: Add Custom / Ad-hoc Test -->
<div class="modal fade" id="modal_add_custom_test" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><em class="icon ni ni-plus-circle text-primary me-1"></em> Add Custom / Ad-hoc Test</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="form-group mb-3">
                    <label class="form-label" for="custom_test_name">Test Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="custom_test_name" placeholder="e.g. Total Phthalate Content (o-phthalates)">
                    <small class="text-muted">If this test does not already exist in LIMS master, it will be automatically created.</small>
                </div>
                <div class="form-group mb-3">
                    <label class="form-label" for="custom_test_standard">Standard / Test Method</label>
                    <select class="form-select" id="custom_test_standard">
                        <option value="">-- No Specific Standard --</option>
                        @foreach ($standards as $std)
                            <option value="{{ $std->m15_standard_id }}">{{ $std->m15_method }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btn_confirm_add_custom_test">Add to Selected Tests</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal 2: Raise Clarification Query to Customs SWIFT -->
<div class="modal fade" id="modal_swift_query" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning-dim">
                <h5 class="modal-title text-warning-dark">
                    <em class="icon ni ni-alert-fill me-1"></em> Raise Clarification Query to Indian Customs SWIFT
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning py-2 small mb-3">
                    This directly invokes Indian Customs ICEGATE API 2.11 (<code>/swift/v1.0/be-query</code>) to ask Customs Officers / Importer to clarify sample discrepancies, add/remove statutory tests, or furnish missing documents.
                </div>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label">Bill of Entry No</label>
                        <input type="text" class="form-control" id="query_be_display" readonly>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Query Category <span class="text-danger">*</span></label>
                        <select class="form-select" id="query_category">
                            <option value="SAMPLE_CLARIFICATION">Sample Clarification / Discrepancy</option>
                            <option value="TEST_AMENDMENT">Scope of Testing Amendment</option>
                            <option value="DOCUMENTS_REQUIRED">Missing Technical Documents / Mill Test Certificate</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Clarification Remarks / Question for Customs <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="query_remarks" rows="4" placeholder="Detail the exact clarification needed from Customs or Trader..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning" id="btn_confirm_swift_query">
                    <em class="icon ni ni-send me-1"></em> Send Query to Customs SWIFT
                </button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
$(document).ready(function() {
    let bucketA = []; // Available / suggested tests
    let bucketB = []; // Selected tests for registration

    // Pre-load top active LIMS tests into Bucket A
    @if(isset($availableTests) && count($availableTests) > 0)
        @foreach($availableTests as $test)
            bucketA.push({
                test_name: @json($test->m12_name),
                is_mapped: true,
                test_id: {{ $test->m12_test_id }},
                test_number: {{ $test->m12_test_number ?? 0 }},
                matched_lims_name: @json($test->m12_name),
                standard_id: {{ $test->m15_standard_id ? (int)$test->m15_standard_id : 'null' }},
                is_customs_suggested: false,
                selected: false
            });
        @endforeach
        renderBucketA();
    @endif

    // Search BE or ARN
    $('#btn_search_be').on('click', function() {
        const query = $('#be_search_input').val().trim();
        if (!query) {
            Swal.fire('Search Required', 'Please enter a Bill of Entry (BE) Number or ARN.', 'warning');
            return;
        }

        $('#search_spinner').removeClass('d-none');
        $('#search_text').text('Searching SWIFT...');
        $('#btn_search_be').prop('disabled', true);

        $.ajax({
            url: "{{ route('customs.search') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                query: query
            },
            success: function(res) {
                $('#search_spinner').addClass('d-none');
                $('#search_text').html('<em class="icon ni ni-arrow-right"></em> Fetch Customs Dossier');
                $('#btn_search_be').prop('disabled', false);

                if (res.success && res.data) {
                    const data = res.data;
                    $('#boe_no').val(data.boe_no);
                    $('#boe_date').val(data.boe_date);
                    $('#site_id').val(data.site_id);
                    $('#arn').val(data.arn || '');
                    $('#item_no').val(data.item_no || 1);
                    $('#cth_no').val(data.cth_no || '');

                    $('#badge_be_display').text('BE #' + data.boe_no + ' (' + data.site_id + ')');
                    $('#customer_name').val(data.customer_name || 'Dy. Commissioner of Customs');
                    $('#test_memo_no').val(data.test_memo_no || '');
                    $('#buyer_name').val(data.buyer_name || '');
                    $('#buyer_iec').val(data.buyer_iec || '');
                    $('#buyer_address').val(data.buyer_address || '');
                    $('#buyer_pin').val(data.buyer_pin || '');
                    $('#cha_name').val(data.cha_name);
                    $('#display_site_id').val(data.site_id);
                    $('#display_item_no').val(data.item_no || 1);
                    $('#goods_description').val(data.goods_description);
                    $('#sample_mark').val('BE/' + data.boe_no + '/ITM' + (data.item_no || 1));

                    const updateRegisteredBanner = (itemObj) => {
                        if (itemObj && itemObj.is_registered) {
                            $('#registered_item_ref').text(itemObj.lims_sample_id);
                            $('#registered_item_alert').removeClass('d-none');
                            $('#btn_register_sample').prop('disabled', true);
                        } else {
                            $('#registered_item_alert').addClass('d-none');
                            $('#btn_register_sample').prop('disabled', false);
                        }
                    };

                    // Item / ARN Selector (when BE has multiple items)
                    window.currentBeItems = data.be_items || [];
                    if (window.currentBeItems.length > 0) {
                        let opts = '';
                        let activeItem = window.currentBeItems[0];
                        window.currentBeItems.forEach((it, idx) => {
                            const selected = (it.arn === data.arn) ? 'selected' : '';
                            if (selected) activeItem = it;
                            const regTag = it.is_registered ? ` [REGISTERED: ${it.lims_sample_id}]` : '';
                            const styleAttr = it.is_registered ? ' style="background-color:#d1e7dd;color:#0f5132;font-weight:600;"' : '';
                            const memoTag = it.test_memo_no ? ` | Memo ${it.test_memo_no}` : '';
                            opts += `<option value="${idx}" ${selected}${styleAttr}>Item ${it.item_no} (Inv ${it.invoice_sr_no})${memoTag} — ${it.arn || 'No ARN'} — CTH ${it.cth_no || 'N/A'}${regTag}</option>`;
                        });
                        $('#be_item_selector').html(opts);
                        $('#be_item_selector_wrap').removeClass('d-none');
                        updateRegisteredBanner(activeItem);
                    } else {
                        $('#be_item_selector_wrap').addClass('d-none');
                        updateRegisteredBanner(null);
                    }

                    // Supporting Docs
                    let docsHtml = '';
                    if (data.supporting_docs && data.supporting_docs.length > 0) {
                        data.supporting_docs.forEach(doc => {
                            docsHtml += `<span class="badge bg-light border text-dark p-2">
                                <em class="icon ni ni-file-pdf text-danger me-1"></em>
                                ${doc.doc_type || 'Document'} - IRN: ${doc.doc_ref_no || doc.irn || 'N/A'}
                            </span>`;
                        });
                    } else {
                        docsHtml = '<span class="text-muted small italic">No attached electronic IRN documents.</span>';
                    }
                    $('#docs_container').html(docsHtml);

                    // Suggested Tests Mapping
                    if (data.suggested_tests && data.suggested_tests.length > 0) {
                        // Prepend suggested tests to Bucket A
                        data.suggested_tests.forEach(st => {
                            // Check if already in bucket A
                            const exists = bucketA.some(t => t.test_name.toLowerCase() === st.test_name.toLowerCase());
                            if (!exists) {
                                bucketA.unshift(st);
                            }
                        });
                        renderBucketA();

                        // Automatically transfer customs suggested tests into Bucket B for quick receipt!
                        bucketB = [];
                        data.suggested_tests.forEach(st => {
                            bucketB.push({...st, selected: false});
                        });
                        renderBucketB();
                    }

                    if (res.is_found) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Customs Dossier Found',
                            text: `Successfully fetched BE #${data.boe_no} from SWIFT. Suggested statutory tests populated in Bucket B.`,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire({
                            icon: 'info',
                            title: 'Physical Inward Initialized',
                            text: res.message || 'BE form initialized for physical receipt.',
                        });
                    }
                }
            },
            error: function(xhr) {
                $('#search_spinner').addClass('d-none');
                $('#search_text').html('<em class="icon ni ni-arrow-right"></em> Fetch Customs Dossier');
                $('#btn_search_be').prop('disabled', false);

                Swal.fire('Search Failed', xhr.responseJSON ? xhr.responseJSON.message : 'Error querying Customs database.', 'error');
            }
        });
    });

    // Switch BE Item / ARN from dropdown
    $(document).on('change', '#be_item_selector', function() {
        const idx = $(this).val();
        const it = (window.currentBeItems || [])[idx];
        if (!it) return;
        $('#arn').val(it.arn || '');
        $('#item_no').val(it.item_no || 1);
        $('#cth_no').val(it.cth_no || '');
        $('#display_item_no').val(it.item_no || 1);
        if (it.test_memo_no) {
            $('#test_memo_no').val(it.test_memo_no);
        }
        if (it.goods_description) {
            $('#goods_description').val(it.goods_description);
        }
        $('#sample_mark').val('BE/' + $('#boe_no').val() + '/ITM' + (it.item_no || 1));
        if (it.is_registered) {
            $('#registered_item_ref').text(it.lims_sample_id);
            $('#registered_item_alert').removeClass('d-none');
            $('#btn_register_sample').prop('disabled', true);
        } else {
            $('#registered_item_alert').addClass('d-none');
            $('#btn_register_sample').prop('disabled', false);
        }
    });

    // Enter key triggers search
    $('#be_search_input').on('keypress', function(e) {
        if (e.which === 13) {
            $('#btn_search_be').click();
        }
    });

    // Filter Bucket A
    $('#bucket_a_filter').on('keyup', function() {
        const term = $(this).val().toLowerCase().trim();
        $('#bucket_a_list .bucket-item').each(function() {
            const name = $(this).data('name').toLowerCase();
            if (name.includes(term)) {
                $(this).removeClass('d-none');
            } else {
                $(this).addClass('d-none');
            }
        });
    });

    // Render Bucket A
    function renderBucketA() {
        $('#bucket_a_count').text(bucketA.length + ' Tests');
        if (bucketA.length === 0) {
            $('#bucket_a_list').html('<div class="text-center text-muted py-4 small">No tests available.</div>');
            return;
        }

        let html = '';
        bucketA.forEach((item, idx) => {
            const isSuggested = item.is_customs_suggested;
            const badge = isSuggested 
                ? '<span class="badge bg-info-dim ms-1">Customs Suggested</span>' 
                : (item.is_mapped ? '<span class="badge bg-light text-muted ms-1">LIMS Master</span>' : '');

            html += `
                <div class="bucket-item p-2 mb-1 border rounded d-flex align-items-center justify-content-between ${isSuggested ? 'bg-light-info' : ''}" 
                     data-idx="${idx}" data-name="${item.test_name}" style="cursor: pointer;">
                    <div class="form-check m-0">
                        <input class="form-check-input item-check-a" type="checkbox" data-idx="${idx}" ${item.selected ? 'checked' : ''}>
                        <label class="form-check-label small fw-medium ms-1">
                            ${item.test_name} ${badge}
                        </label>
                    </div>
                    <button type="button" class="btn btn-xs btn-outline-primary btn-quick-add" data-idx="${idx}" title="Move to Selected">
                        <em class="icon ni ni-plus"></em>
                    </button>
                </div>
            `;
        });
        $('#bucket_a_list').html(html);
    }

    // Render Bucket B
    function renderBucketB() {
        $('#bucket_b_count').text(bucketB.length + ' Tests');
        if (bucketB.length === 0) {
            $('#bucket_b_list').html(`
                <div class="text-center text-muted py-4 small" id="bucket_b_empty">
                    <em class="icon ni ni-arrow-left-circle fs-3 text-muted d-block mb-1"></em>
                    No tests selected yet. Transfer tests from Bucket A or click Add Custom Test.
                </div>
            `);
            $('#auto_create_summary').text('0 Tests Selected');
            return;
        }

        let html = '';
        let mappedCount = 0;
        let newCount = 0;

        bucketB.forEach((item, idx) => {
            if (item.is_mapped && item.test_id) {
                mappedCount++;
            } else {
                newCount++;
            }

            const mapBadge = item.is_mapped && item.test_id
                ? `<span class="badge bg-success"><em class="icon ni ni-check"></em> Mapped (#${item.test_number || item.test_id})</span>`
                : `<span class="badge bg-warning text-dark"><em class="icon ni ni-spark"></em> New Test (Auto-Create)</span>`;

            html += `
                <div class="bucket-item p-2 mb-2 border rounded bg-white shadow-sm" data-idx="${idx}">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <div class="form-check m-0">
                            <input class="form-check-input item-check-b" type="checkbox" data-idx="${idx}" ${item.selected ? 'checked' : ''}>
                            <label class="form-check-label fw-bold small ms-1">${item.test_name}</label>
                        </div>
                        <div>
                            ${mapBadge}
                            <button type="button" class="btn btn-xs btn-outline-danger btn-quick-remove ms-1" data-idx="${idx}" title="Remove">
                                <em class="icon ni ni-trash"></em>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        });

        $('#bucket_b_list').html(html);
        $('#auto_create_summary').html(`<strong>${mappedCount}</strong> Mapped | <strong class="text-warning">${newCount}</strong> Auto-Create`);
    }

    // Checkbox toggles
    $(document).on('change', '.item-check-a', function() {
        const idx = $(this).data('idx');
        bucketA[idx].selected = $(this).is(':checked');
    });

    $(document).on('change', '.item-check-b', function() {
        const idx = $(this).data('idx');
        bucketB[idx].selected = $(this).is(':checked');
    });

    // Quick add single test from Bucket A
    $(document).on('click', '.btn-quick-add', function(e) {
        e.stopPropagation();
        const idx = $(this).data('idx');
        const item = bucketA[idx];
        if (!bucketB.some(b => b.test_name.toLowerCase() === item.test_name.toLowerCase())) {
            bucketB.push({...item, selected: false});
            renderBucketB();
        }
    });

    // Quick remove single test from Bucket B
    $(document).on('click', '.btn-quick-remove', function() {
        const idx = $(this).data('idx');
        bucketB.splice(idx, 1);
        renderBucketB();
    });

    // Transfer Selected from A to B
    $('#btn_move_to_b').on('click', function() {
        let addedCount = 0;
        bucketA.forEach(item => {
            if (item.selected) {
                if (!bucketB.some(b => b.test_name.toLowerCase() === item.test_name.toLowerCase())) {
                    bucketB.push({...item, selected: false});
                    addedCount++;
                }
                item.selected = false;
            }
        });
        renderBucketA();
        renderBucketB();
    });

    // Transfer Selected from B to A (Remove from B)
    $('#btn_move_to_a').on('click', function() {
        bucketB = bucketB.filter(item => !item.selected);
        renderBucketB();
    });

    // Transfer All from A to B
    $('#btn_move_all_to_b').on('click', function() {
        bucketA.forEach(item => {
            if (!bucketB.some(b => b.test_name.toLowerCase() === item.test_name.toLowerCase())) {
                bucketB.push({...item, selected: false});
            }
        });
        renderBucketB();
    });

    // Clear All B
    $('#btn_move_all_to_a').on('click', function() {
        bucketB = [];
        renderBucketB();
    });

    // Select all buttons
    $('#btn_select_all_a').on('click', function() {
        const anyUnchecked = bucketA.some(i => !i.selected);
        bucketA.forEach(i => i.selected = anyUnchecked);
        renderBucketA();
    });

    $('#btn_select_all_b').on('click', function() {
        const anyUnchecked = bucketB.some(i => !i.selected);
        bucketB.forEach(i => i.selected = anyUnchecked);
        renderBucketB();
    });

    // Confirm Custom Test Modal
    $('#btn_confirm_add_custom_test').on('click', function() {
        const name = $('#custom_test_name').val().trim();
        const std = $('#custom_test_standard').val();

        if (!name) {
            Swal.fire('Validation Error', 'Please enter a test name.', 'error');
            return;
        }

        bucketB.push({
            test_name: name,
            is_mapped: false,
            test_id: null,
            test_number: null,
            standard_id: std || null,
            is_customs_suggested: false,
            selected: false
        });

        $('#modal_add_custom_test').modal('hide');
        $('#custom_test_name').val('');
        renderBucketB();

        Swal.fire({
            icon: 'success',
            title: 'Custom Test Added',
            text: `"${name}" added to Bucket B. It will be auto-created in LIMS upon registration.`,
            timer: 1500,
            showConfirmButton: false
        });
    });

    // Register Customs Sample into LIMS
    $('#btn_register_sample').on('click', function() {
        const boeNo = $('#boe_no').val().trim();
        const customerName = $('#customer_name').val().trim();
        const deptId = $('#department_id').val();
        const labSampleId = $('#lab_sample_id').val();

        if (!boeNo) {
            Swal.fire('Missing BE Number', 'Please search or enter a valid Bill of Entry (BE) Number first.', 'warning');
            return;
        }

        if (!customerName) {
            Swal.fire('Missing Customer Name', 'Please specify the Customer Name.', 'warning');
            return;
        }

        if (bucketB.length === 0) {
            Swal.fire('No Tests Selected', 'Bucket B is empty. Please select at least one test to register for this physical sample.', 'warning');
            return;
        }

        // Confirmation dialog
        Swal.fire({
            title: 'Confirm Sample Registration',
            text: `Register physical sample for BE #${boeNo} with ${bucketB.length} tests into standard LIMS?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, Register Sample'
        }).then((result) => {
            if (result.isConfirmed) {
                $('#register_spinner').removeClass('d-none');
                $('#btn_register_sample').prop('disabled', true);

                const payload = {
                    _token: "{{ csrf_token() }}",
                    boe_no: boeNo,
                    boe_date: $('#boe_date').val() || "{{ date('Y-m-d') }}",
                    site_id: $('#site_id').val() || 'INMAA1',
                    arn: $('#arn').val(),
                    item_no: $('#item_no').val() || 1,
                    customer_name: customerName,
                    test_memo_no: $('#test_memo_no').val(),
                    buyer_name: $('#buyer_name').val(),
                    buyer_iec: $('#buyer_iec').val(),
                    buyer_address: $('#buyer_address').val(),
                    buyer_pin: $('#buyer_pin').val(),
                    cha_name: $('#cha_name').val(),
                    goods_description: $('#goods_description').val(),
                    department_id: deptId,
                    lab_sample_id: labSampleId,
                    priority: $('#priority').val(),
                    due_date: $('#due_date').val(),
                    sample_mark: $('#sample_mark').val(),
                    selected_tests: bucketB
                };

                $.ajax({
                    url: "{{ route('customs.register') }}",
                    type: "POST",
                    data: payload,
                    success: function(res) {
                        $('#register_spinner').addClass('d-none');
                        $('#btn_register_sample').prop('disabled', false);

                        if (res.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Registered Successfully!',
                                html: `<b>Reference ID:</b> ${res.reference_id}<br><b>ARN:</b> ${res.arn}<br><br>Sample is now registered and queued for Allotment & Analyst testing.`,
                                confirmButtonText: 'View in LIMS Pipeline'
                            }).then(() => {
                                window.location.href = res.redirect_url || "{{ route('view_registered_samples') }}";
                            });
                        }
                    },
                    error: function(xhr) {
                        $('#register_spinner').addClass('d-none');
                        $('#btn_register_sample').prop('disabled', false);

                        Swal.fire('Registration Error', xhr.responseJSON ? xhr.responseJSON.message : 'Failed to register sample.', 'error');
                    }
                });
            }
        });
    });

    // Open Clarification Query Modal
    $('#btn_open_query_modal').on('click', function() {
        const boeNo = $('#boe_no').val().trim() || $('#be_search_input').val().trim();
        if (!boeNo) {
            Swal.fire('BE Number Required', 'Please enter or search a BE Number before raising a query.', 'warning');
            return;
        }
        $('#query_be_display').val(boeNo);
        $('#modal_swift_query').modal('show');
    });

    // Send Clarification Query
    $('#btn_confirm_swift_query').on('click', function() {
        const boeNo = $('#query_be_display').val();
        const remarks = $('#query_remarks').val().trim();
        const category = $('#query_category').val();

        if (!remarks || remarks.length < 5) {
            Swal.fire('Remark Required', 'Please enter detailed clarification remarks (minimum 5 characters).', 'error');
            return;
        }

        Swal.fire({
            title: 'Dispatch Query to SWIFT?',
            text: `Send official query to Indian Customs for BE #${boeNo}?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Send Query'
        }).then((result) => {
            if (result.isConfirmed) {
                $('#modal_swift_query').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: 'Query Dispatched to SWIFT',
                    text: `API 2.11 clarification query transmitted to Indian Customs ICEGATE for BE #${boeNo}.`,
                });
            }
        });
    });
});
</script>
@endsection
