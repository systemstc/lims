@extends('layouts.app_back')
@section('content')
<!-- Cropper.js for image upload/crop -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
    <div class="container-fluid">
        <div class="nk-content-inner">
            <div class="nk-content-body">
                <div class="components-preview wide-xxl mx-auto">
                    <div class="nk-block nk-block-lg">
                        <div class="nk-block-head">
                            <div class="nk-block-head-content d-flex justify-content-between align-items-center">
                                <h4 class="nk-block-title mb-0">Register Sample</h4>
                                {{-- <a href="{{ url()->previous() }}" class="btn btn-primary">
                                    <em class="icon ni ni-back-alt-fill"></em> &nbsp; Back
                                </a> --}}
                            </div>
                        </div>
                        <div class="row">
                            <!-- Main Form Section -->
                            <div class="col-md-8">
                                <div class="card">
                                    <div class="card-inner">
                                        <form action="{{ route('register_sample') }}" method="POST"
                                            class="nk-wizard nk-wizard-simple is-alter" id="wizard-01"
                                            enctype="multipart/form-data">
                                            @csrf
                                            <div class="nk-wizard-head">
                                                <h5>Customer Details</h5>
                                            </div>
                                            <div class="nk-wizard-content">
                                                <div class="row gy-3">
                                                    <div class="col-md-6 mb-3">
                                                        <label class="form-label">Commercial Category <span class="text-danger">*</span></label>
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <div class="custom-control custom-radio">
                                                                    <input type="radio" id="commercial" name="commercial_type" class="custom-control-input" value="1" required>
                                                                    <label class="custom-control-label" for="commercial">Commercial</label>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <div class="custom-control custom-radio">
                                                                    <input type="radio" id="non_commercial" name="commercial_type" class="custom-control-input" value="2" required>
                                                                    <label class="custom-control-label" for="non_commercial">Non-Commercial</label>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label class="form-label" for="dd_customer_type">Customer
                                                                Type<b class="text-danger">*</b></label>
                                                            <div class="form-control-wrap">
                                                                <select class="form-control required"
                                                                    name="dd_customer_type" id="dd_customer_type" required>
                                                                    <option value="" disabled selected>Select
                                                                        Customer
                                                                        Type</option>
                                                                    @foreach ($customerTypes as $customerType)
                                                                        <option
                                                                            value="{{ $customerType->m09_customer_type_id }}">
                                                                            {{ $customerType->m09_name }}
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <!-- CUSTOMER -->
                                                    <div class="col-md-6">
                                                        <div class="form-group dropdown-container"
                                                            style="position: relative;">
                                                            <label class="form-label" for="txt_customer_name">
                                                                Customer Name<b class="text-danger">*</b>
                                                            </label>
                                                            <div class="form-control-wrap d-flex">
                                                                <input type="text" class="form-control required"
                                                                    id="txt_customer_name" name="txt_customer_name"
                                                                    placeholder="Start typing customer name..."
                                                                    autocomplete="off" required>
                                                                <a href="{{ route('create_customer', ['from' => 'registration']) }}"
                                                                    target="_blank"
                                                                    class="btn btn-sm btn-primary ml-2">+</a>
                                                            </div>
                                                            <div class="d-flex justify-content-around">
                                                                <span id="party-contact-person"></span>
                                                                <span id="party-phone"></span>
                                                                <span id="party-email"></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <input type="hidden" id="selected_customer_id"
                                                        name="selected_customer_id" value="">
                                                    <input type="hidden" id="selected_customer_address_id"
                                                        name="selected_customer_address_id" value="">

                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label class="form-label" for="party-address">Address</label>
                                                            <div class="input-group">
                                                                <select id="party-address" class="form-control">
                                                                    <option value="">Loading addresses...</option>
                                                                </select>
                                                                <div class="input-group-append">
                                                                    <button type="button" data-type="customer"
                                                                        class="btn btn-outline-primary add-address-btn"
                                                                        disabled>
                                                                        +
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>


                                                    <!-- BUYER -->
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label class="form-label" for="txt_buyer_name">Buyer
                                                                Name</label>
                                                            <div class="form-control-wrap d-flex">
                                                                <input type="text" class="form-control"
                                                                    id="txt_buyer_name" name="txt_buyer_name"
                                                                    autocomplete="off">
                                                                <a href="{{ route('create_customer', ['from' => 'registration']) }}"
                                                                    target="_blank"
                                                                    class="btn btn-sm btn-primary ml-2">+</a>
                                                            </div>
                                                            <div class="d-flex justify-content-around">
                                                                <span id="buyer-contact-person"></span>
                                                                <span id="buyer-phone"></span>
                                                                <span id="buyer-email"></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <input type="hidden" id="selected_buyer_id" name="selected_buyer_id"
                                                        value="">
                                                    <input type="hidden" id="selected_buyer_address_id"
                                                        name="selected_buyer_address_id" value="">

                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label class="form-label" for="buyer-address">Address</label>
                                                            <div class="input-group">
                                                                <select id="buyer-address" class="form-control">
                                                                    <option value="">Loading addresses...</option>
                                                                </select>
                                                                <div class="input-group-append">
                                                                    <button type="button" data-type="buyer"
                                                                        class="btn btn-outline-primary add-address-btn"
                                                                        disabled>
                                                                        +
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- THIRD PARTY -->
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label class="form-label" for="txt_third_party">Third
                                                                Party</label>
                                                            <div class="form-control-wrap d-flex">
                                                                <input type="text" class="form-control"
                                                                    id="txt_third_party" name="txt_third_party"
                                                                    autocomplete="off">
                                                                <button type="button" class="btn btn-primary"
                                                                    data-url="{{ route('create_customer', ['from' => 'registration']) }}"
                                                                    onclick="openCustomerPopup(this)">
                                                                    +
                                                                </button>
                                                            </div>
                                                            <div class="d-flex justify-content-around">
                                                                <span id="third-contact-person"></span>
                                                                <span id="third-phone"></span>
                                                                <span id="third-email"></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <input type="hidden" id="selected_third_party_id"
                                                        name="selected_third_party_id" value="">
                                                    <input type="hidden" id="selected_third_party_address_id"
                                                        name="selected_third_party_address_id" value="">

                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label class="form-label" for="third-address">Address</label>
                                                            <div class="input-group">
                                                                <select id="third-address" class="form-control">
                                                                    <option value="">Loading addresses...</option>
                                                                </select>
                                                                <div class="input-group-append">
                                                                    <button type="button" data-type="third"
                                                                        class="btn btn-outline-primary add-address-btn"
                                                                        disabled>
                                                                        +
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <!-- CHA -->
                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label class="form-label" for="txt_cha">CHA</label>
                                                            <div class="form-control-wrap d-flex">
                                                                <input type="text" class="form-control" id="txt_cha"
                                                                    name="txt_cha" autocomplete="off">
                                                                <a href="{{ route('create_customer', ['from' => 'registration']) }}"
                                                                    target="_blank"
                                                                    class="btn btn-sm btn-primary ml-2">+</a>
                                                            </div>
                                                            <div class="d-flex justify-content-around">
                                                                <span id="cha-contact-person"></span>
                                                                <span id="cha-phone"></span>
                                                                <span id="cha-email"></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <input type="hidden" id="selected_cha_id" name="selected_cha_id"
                                                        value="">
                                                    <input type="hidden" id="selected_cha_address_id"
                                                        name="selected_cha_address_id" value="">

                                                    <div class="col-md-6">
                                                        <div class="form-group">
                                                            <label class="form-label" for="cha-address">Address</label>
                                                            <div class="input-group">
                                                                <select id="cha-address" class="form-control">
                                                                    <option value="">Loading addresses...</option>
                                                                </select>
                                                                <div class="input-group-append">
                                                                    <button type="button" data-type="cha"
                                                                        class="btn btn-outline-primary add-address-btn"
                                                                        disabled>
                                                                        +
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-12">
                                                        <div class="preview-block">
                                                            <span class="preview-title overline-title d-block">Payment
                                                                By<b class="text-danger">*</b></span>
                                                            <div class="row">
                                                                <div class="col-md-3 mb-2">
                                                                    <div class="custom-control custom-radio">
                                                                        <input type="radio"
                                                                            class="custom-control-input required"
                                                                            id="firstParty" name="txt_payment_by"
                                                                            value="first_party" required>
                                                                        <label class="custom-control-label"
                                                                            for="firstParty">Customer</label>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-3 mb-2">
                                                                    <div class="custom-control custom-radio">
                                                                        <input type="radio" class="custom-control-input"
                                                                            id="secondParty" name="txt_payment_by"
                                                                            value="second_party">
                                                                        <label class="custom-control-label"
                                                                            for="secondParty">Buyer</label>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-3 mb-2">
                                                                    <div class="custom-control custom-radio">
                                                                        <input type="radio" class="custom-control-input"
                                                                            id="thirdParty" name="txt_payment_by"
                                                                            value="third_party">
                                                                        <label class="custom-control-label"
                                                                            for="thirdParty">Third Party</label>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-3 mb-2">
                                                                    <div class="custom-control custom-radio">
                                                                        <input type="radio" class="custom-control-input"
                                                                            id="cha" name="txt_payment_by"
                                                                            value="cha">
                                                                        <label class="custom-control-label"
                                                                            for="cha">CHA</label>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="col-md-12">
                                                <div class="preview-block">
                                        <span class="preview-title overline-title d-block">Report
                                            To<b class="text-danger">*</b></span>
                                            <div class="row">
                                                <div class="col-md-3 mb-2">
                                                    <div class="custom-control custom-checkbox">
                                                        <input type="checkbox"
                                                        class="custom-control-input required"
                                                        id="reportFirstParty" name="txt_report_to[]"
                                                        value="first_party">
                                                        <label class="custom-control-label"
                                                        for="reportFirstParty">Customer</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-3 mb-2">
                                                    <div class="custom-control custom-checkbox">
                                                        <input type="checkbox"
                                                        class="custom-control-input"
                                                        id="reportSecondParty" name="txt_report_to[]"
                                                        value="second_party">
                                                        <label class="custom-control-label"
                                                        for="reportSecondParty">Buyer</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-3 mb-2">
                                                    <div class="custom-control custom-checkbox">
                                                        <input type="checkbox"
                                                        class="custom-control-input"
                                                        id="reportThirdParty" name="txt_report_to[]"
                                                        value="third_party">
                                                        <label class="custom-control-label"
                                                        for="reportThirdParty">Third Party</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-3 mb-2">
                                                    <div class="custom-control custom-checkbox">
                                                        <input type="checkbox"
                                                        class="custom-control-input"
                                                        id="reportCha" name="txt_report_to[]"
                                                        value="cha">
                                                        <label class="custom-control-label"
                                                        for="reportCha">CHA</label>
                                                    </div>
                                                </div>
                                            </div>

                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                            <!-- STEP 2: SAMPLE INFORMATION -->
                            <div class="nk-wizard-head">
                                <h5>Sample Information</h5>
                            </div>
                            <div class="nk-wizard-content">
                                <div class="row gy-3">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label" for="txt_reference">Reference
                                            No <span class="text-danger">*</span></label>
                                            <div class="form-control-wrap">
                                                <input type="text" class="form-control required"
                                                id="txt_reference" name="txt_reference"
                                                autocomplete="off">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="form-label" for="txt_ref_date">Reference
                                            Date</label>
                                            <div class="form-control-wrap">
                                                <input type="date" class="form-control"
                                                name="txt_ref_date" id="txt_ref_date"
                                                autocomplete="off"
                                                value="{{ \Carbon\Carbon::now()->format('Y-m-d') }}">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="preview-block">
                                            <span
                                            class="preview-title overline-title mt-1 d-block">Received
                                        Through <span class="text-danger">*</span></span>
                                        <div class="row">
                                            <div class="col-md-4 mb-2">
                                                <div class="custom-control custom-radio">
                                                    <input type="radio" class="custom-control-input required"
                                                    id="byCourier" name="txt_received_via"
                                                    value="by_courier">
                                                    <label class="custom-control-label"
                                                    for="byCourier">By Courier</label>
                                                </div>
                                            </div>
                                            <div class="col-md-4 mb-2">
                                                <div class="custom-control custom-radio">
                                                    <input type="radio" class="custom-control-input required"
                                                    id="byPost" name="txt_received_via"
                                                    value="by_post">
                                                    <label class="custom-control-label"
                                                    for="byPost">By Post</label>
                                                </div>
                                            </div>
                                            <div class="col-md-4 mb-2">
                                                <div class="custom-control custom-radio">
                                                    <input type="radio" class="custom-control-input required"
                                                    id="byHand" name="txt_received_via"
                                                    value="by_hand">
                                                    <label class="custom-control-label"
                                                    for="byHand">By Hand</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label" for="txt_details">Details</label>
                                        <div class="form-control-wrap">
                                            <input type="text" class="form-control"
                                            id="txt_details" name="txt_details"
                                            autocomplete="off">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label" for="dd_department">Lab Department<b
                                            class="text-danger">*</b></label>
                                            <div class="form-control-wrap">
                                                <select class="form-control required" name="dd_department"
                                                id="dd_department" required>
                                                <option value="" selected disabled>Select Lab
                                                    Department
                                                </option>
                                                @foreach ($departments as $department)
                                                <option
                                                value="{{ $department->m13_department_id }}">
                                                {{ $department->m13_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label" for="dd_sample_type">Sample
                                            Charactor<b class="text-danger">*</b></label>
                                            <div class="form-control-wrap">
                                                <select class="form-control required"
                                                name="dd_sample_type" id="dd_sample_type" required>
                                                <option value="" selected disabled>Select Type
                                                </option>
                                                @foreach ($labSamples as $labSample)
                                                <option
                                                value="{{ $labSample->m14_lab_sample_id }}">
                                                {{ $labSample->m14_name }}</option>
                                                @endforeach

                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label"
                                        for="dd_priority_type">Priority</label>
                                        <div class="form-control-wrap">
                                            <select class="form-select" name="dd_priority_type"
                                            id="dd_priority_type">
                                            <option value="Normal" selected>Normal</option>
                                            <option value="Tatkal">Tatkal</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label" for="txt_number_of_samples">
                                        Number of Samples
                                    </label>
                                    <div class="form-control-wrap">
                                        <div class="d-flex align-items-center">
                                            <input type="number" class="form-control me-2"
                                            name="txt_number_of_samples"
                                            id="txt_number_of_samples"
                                            placeholder="Enter number of samples"
                                            min="1">


                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-2 d-flex align-items-center mt-4">
                                <div class="form-group mt-1">
                                    <input type="checkbox" class="form-check-input"
                                    name="txt_unknown_sample"
                                    id="txt_unknown_sample" value="Unknown">
                                    <label class="form-check-label"
                                    for="txt_unknown_sample">
                                    Unknown
                                    </label>
                                </div>
                            </div>


                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">Sample Image</label>
                                <div>
                                    <input type="hidden" name="txt_sample_image" id="txt_sample_image">
                                    <button type="button" class="btn btn-primary"
                                    data-bs-toggle="modal" data-bs-target="#cameraModal">
                                    📸 Upload / Capture
                                    </button>
                                </div>
                                <div id="preview" class="mt-2"></div>
                            </div>
                        </div>


                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="txt_sample_mark">Sample Mark</label>
                                <div class="form-control-wrap">
                                    <input class="form-control" id="txt_sample_mark"
                                        name="txt_sample_mark" autocomplete="off" placeholder="Optional">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="txt_description">Sample
                                    Description<b class="text-danger">*</b></label>
                                    <div class="form-control-wrap">
                                        <input class="form-control required" id="txt_description"
                                        name="txt_description" autocomplete="off" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 3: TEST INFORMATION -->
                    <div class="nk-wizard-head">
                        <h5>Test Information</h5>
                    </div>
                    <div class="nk-wizard-content">
                        <div class="row gy-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label" for="dd_test_type">Type<b
                                        class="text-danger">*</b></label>
                                        <div class="form-control-wrap">
                                            <select class="form-control required" name="dd_test_type"
                                            id="dd_test_type" required>
                                            <option value="" selected disabled>Select Test
                                            Type</option>
                                            <option value="CONTRACT">Contract</option>
                                            <option value="CUSTOM">Custom</option>
                                            <option value="GENERAL">General</option>
                                            <option value="PACKAGE">Package</option>
                                            <option value="SPECIFICATION">Specification</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6" id="contract-wrapper" style="display:none;">
                                <div class="form-group">
                                    <label class="form-label" for="dd_contracts">Select
                                    </label>
                                    <div class="form-control-wrap">
                                        <select class="form-select" id="dd_contracts"
                                        name="dd_contracts">
                                        <option value="">Select Contract</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6" id="be-wrapper" style="display:none;">
                            <div class="form-group">
                                <label class="form-label" for="txt_be_no">BE No. <b
                                    class="text-danger small">*</b>
                                </label>
                                <div class="form-control-wrap">
                                    <input type="text" class="form-control"
                                    name="txt_be_no" id="txt_be_no">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="dd_group">Group</label>
                                <div class="form-control-wrap">
                                    <select class="form-control" name="dd_group"
                                    id="dd_group">
                                    <option value="" selected disabled>Select Group
                                    </option>
                                    @foreach ($groups as $group)
                                    <option value="{{ $group->m11_group_code }}">
                                        {{ $group->m11_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="txt_standard">Test</label>
                                <div class="form-control-wrap">
                                    <input type="text" class="form-control"
                                    id="txt_standard" name="txt_standard"
                                    autocomplete="off">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="txt_due_date">Expected
                                Completion Date</label>
                                <div class="form-control-wrap">
                                    <input type="date" class="form-control"
                                    id="txt_due_date" name="txt_due_date"
                                    value="{{ \Carbon\Carbon::now()->addDays(3)->format('Y-m-d') }}">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label" for="txt_testing_charges">Testing
                                Charges</label>
                                <div class="form-control-wrap">
                                    <input type="text" class="form-control"
                                    id="txt_testing_charges" name="txt_testing_charges"
                                    readonly>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="form-label d-flex justify-content-between align-items-center">
                                    <span>Additional Items & Charges</span>
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="addAdditionalItem">
                                        <i class="icon ni ni-plus"></i> Add
                                    </button>
                                </label>

                                <div id="additionalItemsContainer">
                                    <div class="row mb-2 additional-item-row">
                                        <div class="col-md-6">
                                            <input type="text" class="form-control" name="additional_items[0][item]"
                                            placeholder="Additional Item" autocomplete="off">
                                        </div>
                                        <div class="col-md-4">
                                            <input type="number" step="0.01" class="form-control" name="additional_items[0][charge]"
                                            placeholder="Charge" value="0">
                                        </div>
                                        <div class="col-md-2 d-flex align-items-center">
                                            <button type="button" class="btn btn-outline-danger btn-sm removeItem">
                                                <i class="icon ni ni-minus"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="">
                            <div class="form-group">
                                <label class="form-label"
                                for="txt_aditional_charges">Aditional Charges</label>
                                <div class="form-control-wrap">
                                 <input type="text" class="form-control" id="txt_aditional_charges" value="0" name="txt_aditional_charges" readonly>
                             </div>
                         </div>
                     </div>
                     <div class="col-md-4">
                        <div class="form-group">
                            <label class="form-label" for="txt_subtotal_charges">Total Charges (Before GST)</label>
                            <div class="form-control-wrap">
                                <input type="text" class="form-control" readonly id="txt_subtotal_charges">
                            </div>
                        </div>
                    </div>

                    <input type="hidden" id="igst" value="{{ $roGst->igst ?? 0 }}">
                    <input type="hidden" id="cgst" value="{{ $roGst->cgst ?? 0 }}">
                    <input type="hidden" id="sgst" value="{{ $roGst->sgst ?? 0 }}">
                    <input type="hidden" id="ro_gst_no" value="{{ $roGst->gst_no ?? '' }}">

                    <div class="col-md-4">
                        <label>GST Type & Rate:</label>
                        <input class="form-control" type="text" id="txt_gst_type" readonly>
                    </div>

                    <div class="col-md-4">
                        <label>GST Amount:</label>
                        <input class="form-control" type="text" id="txt_gst_amount" readonly>
                    </div>

                    

                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="form-label" for="txt_total_charges">Total Amount (Including GST)</label>
                            <div class="form-control-wrap">
                                <input type="text" class="form-control" readonly id="txt_total_charges" name="txt_total_charges">
                            </div>
                        </div>
                    </div>


                    <div class="col-md-12">
                        <div class="nk-block nk-block-lg">
                            <div class="card card-preview">
                                <table class="table table-tranx">
                                    <thead>
                                        <tr class="tb-tnx-head">
                                            <th class="tb-tnx-id"><span
                                                class="">Test ID</span></th>
                                                <th class="tb-tnx-id"><span
                                                    class="">Test Name</span></th>
                                                    <th class="tb-tnx-id"><span
                                                        class="">Method</span></th>
                                                        <th class="tb-tnx-id"><span
                                                            class="">Charge</span></th>
                                                            <th class="tb-tnx-id"><span
                                                                class="">Count</span></th>
                                                                <th class="tb-tnx-id"><span
                                                                    class="">Remark</span></th>
                                                                    <th class="tb-tnx-action">
                                                                        <span>&nbsp;</span>
                                                                    </th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                            </tbody>
                                                        </table>
                                                    </div><!-- .card -->
                                                </div><!-- nk-block -->
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Search Results Sidebar - Enhanced Dynamic Version -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-inner">
                                <div class="card-head">
                                    <h5 class="card-title">Quick Actions & Stats</h5>
                                </div>

                                <!-- Today's Stats -->
                                <div class="stats-section mb-4">
                                    <div class="card card-bordered">
                                        <div class="card-inner">
                                            <h6
                                            class="card-title d-flex justify-content-between align-items-center">
                                            Today's Stats
                                            <button class="btn btn-sm btn-outline-secondary"
                                            id="refresh_stats">
                                            <em class="icon ni ni-reload"></em>
                                        </button>
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-4">
                                            <div class="stats-count">
                                                <a href="{{ route('view_regional_samples') }}"
                                                class="amount" id="received_from_ros">-</a>
                                                <span class="sub-text">Received from RO's</span>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="stats-count">
                                                <span class="amount" id="today_samples">-</span>
                                                <span class="sub-text">Samples</span>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="stats-count">
                                                <span class="amount" id="pending_tests">-</span>
                                                <span class="sub-text">Pending Tests</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Action - Copy Last Sample -->
                        <div class="quick-actions mb-4">
                            <h6 class="card-title">Quick Actions</h6>
                            <div class="d-grid gap-2">
                                <button class="btn btn-primary" id="copy_last_sample">
                                    <em class="icon ni ni-copy"></em> Copy Last Sample
                                </button>
                            </div>
                        </div>

                        <!-- Recent Samples -->
                        <div class="recent-samples" id="recent_samples_section">
                            <h6 class="card-title d-flex justify-content-between align-items-center">
                                Recent Samples
                                <button class="btn btn-sm btn-outline-secondary" id="refresh_recent">
                                    <em class="icon ni ni-reload"></em>
                                </button>
                            </h6>
                            <div class="list-group list-group-flush" id="recent_samples_list">
                                <!-- Populated dynamically -->
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div><!-- .nk-block -->
</div><!-- .components-preview -->
</div>
</div>
</div>


<!-- Payment Option Decision Modal -->
<div class="modal fade" id="registrationPaymentModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title text-white">
                    <em class="icon ni ni-credit-card me-1"></em> Select Payment Option
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="bg-light rounded p-3 mb-3 border">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Paying Customer:</span>
                        <strong id="modalPayCustomer">-</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">No. of Samples:</span>
                        <strong id="modalPaySamplesCount">1</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Total Payable (Incl. GST):</span>
                        <strong class="text-success fs-16px" id="modalPayAmount">₹0.00</strong>
                    </div>
                </div>

                <label class="form-label fw-bold mb-2">Choose how you want to complete payment:</label>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <div class="border rounded p-3 h-100 payment-choice-card" id="cardChoiceInstant" style="cursor:pointer;">
                            <div class="custom-control custom-radio">
                                <input type="radio" class="custom-control-input" id="modal_payment_instant" name="modal_payment_option" value="instant">
                                <label class="custom-control-label" for="modal_payment_instant" style="cursor:pointer;">
                                    <strong class="d-block">Instant Payment</strong>
                                    <small class="text-muted">Pay immediately now via PayU</small>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="border rounded p-3 h-100 payment-choice-card" id="cardChoiceLater" style="cursor:pointer;">
                            <div class="custom-control custom-radio">
                                <input type="radio" class="custom-control-input" id="modal_payment_later" name="modal_payment_option" value="later">
                                <label class="custom-control-label" for="modal_payment_later" style="cursor:pointer;">
                                    <strong class="d-block">Pay Later</strong>
                                    <small class="text-muted">Email 7-day payment link</small>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Shown after selecting Instant Payment -->
                <div id="modalInstantPanel" style="display:none;" class="border-top pt-3 mt-2">
                    <div class="alert alert-info py-2 mb-3">
                        <small>You will be redirected to PayU secure checkout (UPI / Cards / Net Banking) and returned here upon completion.</small>
                    </div>
                    <button type="button" class="btn btn-success w-100 py-2 fw-bold no-loader" id="btnConfirmInstantPay">
                        <em class="icon ni ni-lock-alt me-1"></em> Proceed to PayU Payment (<span id="btnInstantAmountLabel">₹0.00</span>)
                    </button>
                </div>

                <!-- Shown after selecting Pay Later -->
                <div id="modalLaterPanel" style="display:none;" class="border-top pt-3 mt-2">
                    <div class="form-group mb-3">
                        <label class="form-label fw-bold" for="modal_payer_email">Payer Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="modal_payer_email" placeholder="Enter payer email (payment link expires in 7 days)" autocomplete="email">
                        <small class="form-text text-muted">A secure PayU payment link valid for <strong>7 days</strong> will be emailed to this address.</small>
                    </div>
                    <button type="button" class="btn btn-primary w-100 py-2 fw-bold no-loader" id="btnConfirmLaterPay">
                        <em class="icon ni ni-mail me-1"></em> Register & Send 7-Day Payment Link
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Registration & Payment Success Modal -->
<div class="modal fade" id="registrationSuccessModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title text-white">
                    <em class="icon ni ni-check-circle me-1"></em> <span id="successModalTitle">Registration Successful</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="text-center mb-3">
                    <em class="icon ni ni-check-circle-fill text-success" style="font-size: 48px;"></em>
                    <p class="mt-2 mb-0 text-muted" id="successModalSubtitle">Your sample registration has been completed.</p>
                </div>

                <div class="bg-light rounded p-3 border mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">Sample Reference No:</span>
                        <strong class="text-primary fs-15px" id="successSampleRef">-</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">Payment Reference No:</span>
                        <strong class="text-dark fs-15px" id="successPaymentRef">-</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2" id="successAmountRow">
                        <span class="text-muted">Amount:</span>
                        <strong class="text-success" id="successAmountVal">₹0.00</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Status:</span>
                        <span class="badge bg-success" id="successStatusBadge">PAID</span>
                    </div>
                    <div class="mt-2 pt-2 border-top small text-muted" id="successExtraRow" style="display:none;"></div>
                </div>

                <div id="successLinkCopyBox" style="display:none;" class="mb-2">
                    <label class="form-label small fw-bold mb-1">7-Day Payment Link:</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" id="successPaymentLinkUrl" readonly>
                        <button type="button" class="btn btn-outline-primary no-loader" id="btnCopySuccessLink">Copy</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <a href="{{ route('view_registered_samples') }}" class="btn btn-outline-secondary btn-sm">View Registered Samples</a>
                <button type="button" class="btn btn-success btn-sm" id="btnSuccessModalDone">Register Another Sample</button>
            </div>
        </div>
    </div>
</div>

<!-- Payment Incomplete / Retry Modal (when PayU Instant checkout fails or is cancelled) -->
<div class="modal fade" id="registrationRetryModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title text-dark">
                    <em class="icon ni ni-alert-circle me-1"></em> Payment Pending — Action Required
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-danger mb-3" id="retryErrorMessage">Payment was cancelled or could not be verified.</p>
                <div class="bg-light rounded p-3 border mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Sample Reference No:</span>
                        <strong class="text-primary" id="retrySampleRef">-</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Payment Reference No:</span>
                        <strong id="retryPaymentRef">-</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Payable Amount:</span>
                        <strong class="text-success" id="retryAmountVal">₹0.00</strong>
                    </div>
                </div>

                <form method="POST" action="{{ route('payment.payu.sample.initiate') }}" id="retryPayuForm" class="mb-3">
                    @csrf
                    <input type="hidden" name="amount" id="retryPayuAmount" value="">
                    <input type="hidden" name="sampleIds" id="retryPayuSampleIds" value="">
                    <input type="hidden" name="origin_flow" value="register_sample">
                    <button type="submit" class="btn btn-success w-100 fw-bold">
                        <em class="icon ni ni-cc-alt2 me-1"></em> Retry Instant Payment via PayU
                    </button>
                </form>

                <div class="border-top pt-3">
                    <label class="form-label small fw-bold mb-1" for="retryPayerEmail">Or send a 7-day payment link via email:</label>
                    <div class="input-group input-group-sm">
                        <input type="email" class="form-control" id="retryPayerEmail" placeholder="Enter payer email">
                        <button type="button" class="btn btn-primary no-loader" id="btnRetrySendLink">Send 7-Day Link</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <a href="{{ route('view_registered_samples') }}" class="btn btn-outline-secondary btn-sm">View Registered Samples</a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Custom Query Tests Modal -->
<div class="modal fade" id="customQueryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Select Tests</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered" id="customQueryTestsTable">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="selectAllCustomTests"></th>
                                <th>Test Number</th>
                                <th>Test Name</th>
                                <th>Charge</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Tests will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="saveCustomTestsBtn">Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Standards Modal -->
<div class="modal fade" id="standardModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Choose Standard</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <ul id="standard-list" class="list-group"></ul>
            </div>
        </div>
    </div>
</div>

{{-- model to take image --}}
<div class="modal fade" id="cameraModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Sample Image (Capture or Upload)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <div class="mb-3 d-flex justify-content-center" style="gap: 10px;">
                    <button type="button" class="btn btn-secondary" id="startCameraBtn" style="display:none;">🎥 Restart Camera</button>
                    <label class="btn btn-info mb-0">
                        📁 Upload Image <input type="file" id="uploadImageInput" accept="image/*" hidden>
                    </label>
                </div>
                <!-- Camera View -->
                <div id="camera-view">
                    <video id="video" width="480" height="360" autoplay playsinline style="border:1px solid #ccc; border-radius:8px;"></video>
                </div>
                <!-- Crop View -->
                <div id="crop-view" style="display: none; width: 100%; max-height: 400px; overflow: hidden; text-align: center;">
                    <img id="crop-image" src="" style="max-width: 100%; display: block; margin: 0 auto;">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" id="captureBtn" class="btn btn-primary">📸 Capture Photo</button>
                <button type="button" id="retakeBtn" class="btn btn-warning" style="display:none;">🔄 Retake</button>
                <button type="button" id="saveImageBtn" class="btn btn-success" style="display:none;" data-bs-dismiss="modal">✅ Crop & Use</button>
            </div>
        </div>
    </div>
</div>

<!-- Add Address Modal -->
<div class="modal fade" id="addAddressModal" tabindex="-1" aria-labelledby="addAddressModalLabel"
aria-hidden="true">
<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <form id="addAddressForm">
            @csrf
            <input type="hidden" name="txt_loc_customer_id" id="modal_customer_id">
            <input type="hidden" name="type" id="modal_type">

            <div class="modal-header">
                <h5 class="modal-title" id="addAddressModalLabel">Add New Address</h5>
                <!-- Bootstrap 5 close button -->
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Contact Person</label>
                        <input type="text" class="form-control" name="txt_loc_contact_person" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" class="form-control" name="txt_loc_email">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" class="form-control" name="txt_loc_phone">
                    </div>
                    <div class="form-group">
                        <label>Pincode</label>
                        <input type="text" class="form-control" name="txt_loc_pincode">
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label>State</label>
                        <select class="form-control" name="txt_loc_state_id" id="modal_state_id" required>
                            <option value="">Select State</option>
                            @foreach ($states as $state)
                            <option value="{{ $state->m01_state_id }}">{{ $state->m01_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label>District</label>
                        <select class="form-control" name="txt_loc_district_id" id="modal_district_id" required>
                            <option value="">Select District</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Full Address</label>
                        <textarea class="form-control" name="txt_loc_address" rows="3" required></textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <!-- Bootstrap 5 dismiss -->
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Address</button>
            </div>
        </form>
    </div>
</div>
</div>

<style>
    /* Additional styles for better UI */
    .stats-count {
        text-align: center;
    }

    .stats-count .amount {
        display: block;
        font-size: 1.5rem;
        font-weight: 600;
        color: #364a63;
    }

    .stats-count .sub-text {
        font-size: 0.75rem;
        color: #8094ae;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .recent-sample-item {
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .recent-sample-item:hover {
        background-color: #f5f6fa;
    }

    .copy-sample-btn {
        opacity: 0;
        transition: opacity 0.2s ease;
    }

    .recent-sample-item:hover .copy-sample-btn {
        opacity: 1;
    }

    .badge-outline-primary {
        border: 1px solid #526484;
        color: #526484;
    }

    .loading-spinner {
        display: inline-block;
        width: 1rem;
        height: 1rem;
        border: 2px solid #f3f3f3;
        border-top: 2px solid #526484;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }

    @keyframes spin {
        0% {
            transform: rotate(0deg);
        }

        100% {
            transform: rotate(360deg);
        }
    }
</style>
<style>
    /* Fix wizard navigation button order for the list structure */
    .actions.clearfix ul {
        flex-direction: row-reverse !important;
    }
    /* Reusable dropdown style */
    .custom-dropdown {
        position: absolute;
        z-index: 1050;
        display: none;
        background: white;
        border: 1px solid #dee2e6;
        border-radius: 0.375rem;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        max-height: 300px;
        overflow-y: auto;
        margin-top: 2px;
        width: 100%;
    }

    .custom-dropdown-item {
        padding: 10px 15px;
        cursor: pointer;
        border-bottom: 1px solid #f0f0f0;
    }

    .custom-dropdown-item:last-child {
        border-bottom: none;
    }

    .custom-dropdown-item:hover {
        background-color: #f8f9fa;
    }

    .dropdown-message {
        padding: 15px;
        text-align: center;
        color: #6c757d;
    }
</style>

<script>
    /** =========================
     *  GLOBAL SHARED CONSTANTS & HELPERS
     ========================= **/
    window.CUSTOMER_MAPPING = {
        '#txt_customer_name': {
            type: 'customer',
            address: '#party-address',
            contact: '#party-contact-person',
            phone: '#party-phone',
            email: '#party-email',
            hiddenCustomer: '#selected_customer_id',
            hiddenAddress: '#selected_customer_address_id',
        },
        '#txt_buyer_name': {
            type: 'buyer',
            address: '#buyer-address',
            contact: '#buyer-contact-person',
            phone: '#buyer-phone',
            email: '#buyer-email',
            hiddenCustomer: '#selected_buyer_id',
            hiddenAddress: '#selected_buyer_address_id',
        },
        '#txt_third_party': {
            type: 'third',
            address: '#third-address',
            contact: '#third-contact-person',
            phone: '#third-phone',
            email: '#third-email',
            hiddenCustomer: '#selected_third_party_id',
            hiddenAddress: '#selected_third_party_address_id',
        },
        '#txt_cha': {
            type: 'cha',
            address: '#cha-address',
            contact: '#cha-contact-person',
            phone: '#cha-phone',
            email: '#cha-email',
            hiddenCustomer: '#selected_cha_id',
            hiddenAddress: '#selected_cha_address_id',
        }
    };

    window.fillPartyDetails = function(mapping, customer, type) {
        const $addressSelect = $(mapping.address); // existing <select>
        const $addBtn = $(`.add-address-btn[data-type="${type}"]`); // correct "+ Add" button

        // reset UI
        $addressSelect.empty().append('<option value="">Loading addresses...</option>');
        $addBtn.prop('disabled', true).removeData('customerId');

        // build address list
        let allAddresses = [];
        if (customer.default_address) {
            allAddresses.push({
                ...customer.default_address,
                id: 'default',
                isDefault: true
            });
        }
        if (customer.other_addresses?.length) {
            allAddresses = allAddresses.concat(
                customer.other_addresses.map(addr => ({
                    ...addr,
                    isDefault: false
                }))
            );
        }

        // populate select
        $addressSelect.empty();
        if (allAddresses.length > 0) {
            allAddresses.forEach(addr => {
                $('<option>')
                    .val(addr.id)
                    .text(addr.address || 'No address')
                    .data('contact_person', addr.contact_person)
                    .data('phone', addr.phone)
                    .data('email', addr.email)
                    .data('gst', addr.gst)
                    .appendTo($addressSelect);
            });
            // trigger default (first) selection details
            updateContactDetails($addressSelect.find('option:selected'), mapping, customer.id);
        } else {
            $addressSelect.append('<option value="">No addresses found</option>');
            updateContactDetails($('<option>'), mapping, customer.id);
        }

        // enable "+ Add" button for THIS party and store the selected customerId on it
        if (customer.id) {
            $addBtn.prop('disabled', false).data('customerId', customer.id);
        }

        // on change, update details + hidden IDs
        $addressSelect.off('change.party').on('change.party', function() {
            updateContactDetails($(this).find('option:selected'), mapping, customer.id);
        });

        // also set hidden customer id immediately
        $(mapping.hiddenCustomer).val(customer.id);
    }

    window.updateContactDetails = function($option, mapping, customerId) {
        $(mapping.contact).text($option.data('contact_person') || 'N/A');
        $(mapping.phone).text($option.data('phone') || 'N/A');
        $(mapping.email).text($option.data('email') || 'N/A');

        // store selected address id
        $(mapping.hiddenAddress).val($option.val() || '');
        // customer id is already set in fillPartyDetails, but we can ensure:
        $(mapping.hiddenCustomer).val(customerId || '');
    }

        $(document).ready(function() {
            // Customer type change handler for BE No. visibility - using event delegation for maximum reliability
            $(document).on('change', '#dd_customer_type', function() {
                let selectedText = $(this).find('option:selected').text().trim().toLowerCase();
                if (selectedText.includes('regulatory')) {
                    $('#be-wrapper').show();
                } else {
                    $('#be-wrapper').hide();
                }
            });
            
            // Trigger on load if pre-selected, with a slight delay to avoid race conditions
        setTimeout(function() {
            if ($('#dd_customer_type').val()) {
                $('#dd_customer_type').trigger('change');
            }
        }, 300);

        // Success / Retry modals handled by bottom script using registration_payment_result
        @if(!Session::has('registration_payment_result') && Session::has('registration_id'))
            Swal.fire({
                title: "Success!",
                text: "Sample Registered Successfully! Registration ID: {{ Session::get('registration_id') }}",
                icon: "success",
                confirmButtonText: "OK"
            });
        @endif

        console.log('Document ready - initializing form...');
            // get districts while adding address on the basis of selected state
        $('#modal_state_id').on('change', function() {
            let stateId = $(this).val();
            let districtSelect = $('#modal_district_id');
            fetchDistricts(stateId, districtSelect);
        });

            // Svas Address
        $('#addAddressForm').on('submit', function(e) {
            e.preventDefault();
            $.ajax({
                url: "{{ route('create_customer_location') }}",
                type: "POST",
                data: $(this).serialize(),
                success: function(response) {
                    $('#addAddressModal').modal('hide');
                    toastr.success("Address added successfully!");
                    location.reload();
                },
                error: function(xhr) {
                    toastr.error("Failed to save address");
                }
            });
        });


    window.selectedTestIds = [];
    window.searchTimeout = null;
    window.customerActiveInput = null;
    window.currentStandardCell = null;

            /** =========================
             *  IMMEDIATE INITIALIZATION
             ========================= **/
            // Initialize all events immediately - no waiting for wizard
        initializeAllEvents();

            /** =========================
             *  Shared Dropdown Utility
             ========================= **/
        function positionDropdown($input, $dropdown) {
            const offset = $input.offset();
            $dropdown.css({
                top: offset.top + $input.outerHeight(),
                left: offset.left,
                width: $input.outerWidth()
            }).show();
        }

        function createDropdown(id) {
                // Remove existing dropdown if it exists
            $('#' + id).remove();
            return $('<div>', {
                id: id,
                class: 'custom-dropdown'
            }).appendTo('body').hide();
        }

            /** =========================
             *  INITIALIZE ALL EVENTS
             ========================= **/
        function initializeAllEvents() {
            console.log('Initializing all events...');

                // Initialize immediately and also on any wizard step change
            initializeTestTypeEvents();
            initializeCustomerEvents();
            initializeTestSearchEvents();
            initializeStandardEvents();

                // Also reinitialize on any content change (wizard navigation)
            $(document).on('click',
                '.nk-wizard-head, .wizard-step, [data-toggle="pill"], [data-bs-toggle="pill"]',
                function() {
                    console.log('Wizard navigation detected, reinitializing...');
                    setTimeout(function() {
                        initializeTestTypeEvents();
                    }, 200);
                });

                // Reinitialize when wizard content becomes visible
            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    if (mutation.type === 'childList' || mutation.type === 'attributes') {
                        if ($('#dd_test_type').is(':visible') && $('#dd_test_type').length) {
                            setTimeout(initializeTestTypeEvents, 100);
                        }
                    }
                });
            });

            if (document.querySelector('.nk-wizard')) {
                observer.observe(document.querySelector('.nk-wizard'), {
                    childList: true,
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['style', 'class']
                });
            }
        }

            /** =========================
             *  TEST TYPE & CONTRACT EVENTS
             ========================= **/
    window.loadContractsByType = function(type, onSuccess) {
        console.log('Loading contracts for type:', type);
        const customerIds = {
            customer_id: $('#selected_customer_id').val(),
            buyer_id: $('#selected_buyer_id').val(),
            third_party_id: $('#selected_third_party_id').val(),
            cha_id: $('#selected_cha_id').val()
        };
        const ajaxUrl = "{{ route('get_packages') }}";
        $.ajax({
            url: ajaxUrl,
            type: "GET",
            data: { type: type, ...customerIds },
            dataType: 'json',
            timeout: 10000,
            beforeSend: function() {
                $('#dd_contracts').html('<option value="">Loading...</option>');
            },
            success: function(response) {
                let options = '<option value="">Select ' + type.toLowerCase() + '</option>';
                let contracts = response.data || response.contracts || response || [];
                if (Array.isArray(contracts) && contracts.length > 0) {
                    $.each(contracts, function(i, contract) {
                        options += `<option value="${contract.id}">${contract.name}</option>`;
                    });
                } else {
                    options += '<option value="">No ' + type.toLowerCase() + 's found</option>';
                }
                $('#dd_contracts').html(options);
                if (typeof onSuccess === 'function') onSuccess();
            },
            error: function(xhr) {
                $('#dd_contracts').html('<option value="">Error loading</option>');
                if (typeof onSuccess === 'function') onSuccess();
            }
        });
    }

    window.loadTestsByContract = function(contractId, testType) {
        console.log('Loading tests for contract:', contractId, 'type:', testType);
        $('.table.table-tranx tbody').empty();
        window.selectedTestIds = [];
        const ajaxUrl = "{{ route('get_tests_by_package') }}";
        $.ajax({
            url: ajaxUrl,
            type: "GET",
            data: { contract_id: contractId, package_id: contractId, type: testType },
            dataType: 'json',
            timeout: 10000,
            beforeSend: function() {
                $('.table.table-tranx tbody').html('<tr><td colspan="6" class="text-center">Loading tests...</td></tr>');
            },
            success: function(response) {
                $('.table.table-tranx tbody').empty();
                let packageData = Array.isArray(response) ? response[0] : response;
                let tests = packageData.tests || [];
                if (Array.isArray(tests) && tests.length > 0) {
                    let packageId = packageData.id;
                    let packageCharge = packageData.charge;
                    if (!$(`#package-${packageId}`).length) {
                        $('.table.table-tranx tbody').append(`
                            <tr class="package-charge-row" id="package-${packageId}">
                                <td colspan="4"><strong>Package: ${packageData.name}</strong></td>
                                <td></td>
                                <td class="package-charge" data-charge="${packageCharge}">${packageCharge}</td>
                            </tr>
                        `);
                    }
                    tests.forEach(testItem => {
                        let test = testItem.test;
                        let standard = testItem.standard;
                        if (test && !window.selectedTestIds.includes(test.id)) {
                            window.selectedTestIds.push(test.id);
                            $(`#package-${packageId}`).after(`
                                <tr class="test-row" data-package="${packageId}" data-id="${test.id}">
                                    <td>${test.id}</td>
                                    <td>${test.name}</td>
                                    <td>
                                        <a href="#" class="choose-standard" data-test-id="${test.id}">${standard ? standard.method : 'Click to choose'}</a>
                                        <input type="hidden" name="tests[${test.id}][test_id]" value="${test.id}">
                                        <input type="hidden" name="tests[${test.id}][test_number]" value="${test.test_number}">
                                        <input type="hidden" name="tests[${test.id}][standard_id]" class="standard-id" value="${standard ? standard.id : ''}">
                                        <input type="hidden" name="tests[${test.id}][package_id]" value="${packageId}">
                                    </td>
                                    <td>-</td>
                                    <td><input type="text" name="tests[${test.id}][remark]" class="form-control form-control-sm" placeholder="Enter remark"></td>
                                    <td><a href="#" class="delete-test text-danger"><em class="icon ni ni-trash"></em></a></td>
                                </tr>
                            `);
                        }
                    });
                    calculateCharges();
                } else {
                    $('.table.table-tranx tbody').html('<tr><td colspan="6" class="text-center text-muted">No tests found</td></tr>');
                }
            },
            error: function() {
                $('.table.table-tranx tbody').html('<tr><td colspan="6" class="text-center text-danger">Error loading</td></tr>');
            }
        });
    }

    function initializeTestTypeEvents() {
            console.log('Initializing test type events...');

                // Ensure elements exist before binding
            if (!$('#dd_test_type').length) {
                console.log('Test type dropdown not found, retrying...');
                setTimeout(initializeTestTypeEvents, 500);
                return;
            }

            console.log('Test type dropdown found, binding events...');

                // Remove existing handlers to prevent duplicates - use namespace
            $('#dd_test_type').off('change.testtype');
            $('#dd_contracts').off('change.contracts');

                // Test type change handler with immediate debug
            $('#dd_test_type').on('change.testtype', function() {
                let type = $(this).val();
                console.log('Test type changed to:', type);

                    // Show immediate feedback
                $('#contract-wrapper').show();
                $('#dd_contracts').html('<option value="">Loading...</option>');

                    // Clear previous data
                $('.table.table-tranx tbody');
                selectedTestIds = [];
                calculateCharges();
                


                if (type === "CONTRACT" || type === "PACKAGE" || type === "SPECIFICATION" || type ===
                    "CUSTOM") {
                    console.log('Loading contracts for type:', type);
                loadContractsByType(type);
            } else {
                console.log('Hiding contract wrapper for type:', type);
                $('#contract-wrapper').hide();
                $('#dd_contracts').html('<option value="">Select Contract</option>');
            }
        });

                // Contract selection handler
            $('#dd_contracts').on('change.contracts', function() {
                let contractId = $(this).val();
                let testType = $('#dd_test_type').val();

                console.log('Contract selected:', contractId, 'Type:', testType);

                if (!contractId) {
                    $('.table.table-tranx tbody').empty();
                    selectedTestIds = [];
                    calculateCharges();
                    return;
                }

                loadTestsByContract(contractId, testType);
            });

            console.log('Test type events bound successfully');
        }



        function loadTestsByContract(contractId, testType) {
            console.log('Loading tests for contract:', contractId, 'type:', testType);

            $('.table.table-tranx tbody').empty();
            selectedTestIds = [];

                const ajaxUrl = "{{ route('get_tests_by_package') }}"; // Use your actual route

                $.ajax({
                    url: ajaxUrl,
                    type: "GET",
                    data: {
                        contract_id: contractId,
                        package_id: contractId, // Some APIs might expect this name
                        type: testType
                    },
                    dataType: 'json',
                    timeout: 10000,
                    beforeSend: function() {
                        console.log('Sending AJAX request for tests...');
                        $('.table.table-tranx tbody').html(
                            '<tr><td colspan="6" class="text-center">Loading tests...</td></tr>'
                            );
                    },
                    success: function(response) {
                        console.log('Tests response received:', response);
                        $('.table.table-tranx tbody').empty();

                        // Adjust depending on your backend
                        let packageData = Array.isArray(response) ? response[0] : response;
                        let tests = packageData.tests || [];

                        if (Array.isArray(tests) && tests.length > 0) {
                            let packageId = packageData.id; // assume all belong to same package
                            let packageName = packageData.name;
                            packageCharge = packageData.charge;


                            // Add package row once
                            if (!$(`#package-${packageId}`).length) {
                                let packageRow = `
                                <tr class="package-charge-row" id="package-${packageId}">
                                <td colspan="4"><strong>Package: ${packageName}</strong></td>
                                <td></td>
                                <td class="package-charge" data-charge="${packageCharge}">${packageCharge}</td>
                                </tr>
                                `;
                                $('.table.table-tranx tbody').append(packageRow);
                            }

                            // Now add tests under it (no charges here)
                            // Replace the test row generation part with:
                            tests.forEach(testItem => {
                                let test = testItem.test;
                                let standard = testItem.standard;

                                if (test && !selectedTestIds.includes(test.id)) {
                                    selectedTestIds.push(test.id);

                                    let row = `
                                    <tr class="test-row" data-package="${packageId}" data-id="${test.id}">
                                        <td>${test.id}</td>
                                        <td>${test.name}</td>
                                        <td>
                                            <a href="#" class="choose-standard" data-test-id="${test.id}">
                                                ${standard ? standard.method : 'Click to choose'}
                                            </a>
                                            <input type="hidden" name="tests[${test.id}][test_id]" value="${test.id}">
                                            <input type="hidden" name="tests[${test.id}][test_number]" value="${test.test_number}">
                                            <input type="hidden" name="tests[${test.id}][standard_id]" class="standard-id" value="${standard ? standard.id : ''}">
                                            <input type="hidden" name="tests[${test.id}][package_id]" value="${packageId}">
                                        </td>
                                        <td>-</td>
                                        <td>
                                            <input type="text" name="tests[${test.id}][remark]" class="form-control form-control-sm" placeholder="Enter remark">
                                        </td>
                                        <td>
                                            <a href="#" class="delete-test text-danger" title="Delete">
                                                <em class="icon ni ni-trash"></em>
                                            </a>
                                        </td>
                                    </tr>
                                    `;
                                    $(`#package-${packageId}`).after(row);
                                }
                            });

                            calculateCharges();
                        } else {
                            $('.table.table-tranx tbody').html(
                                '<tr><td colspan="6" class="text-center text-muted">No tests found for this selection</td></tr>'
                                );
                            console.log('No tests found in response');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error loading tests:', {
                            status: status,
                            error: error,
                            responseText: xhr.responseText,
                            url: ajaxUrl
                        });

                        $('.table.table-tranx tbody').html(
                            '<tr><td colspan="6" class="text-center text-danger">Error loading tests</td></tr>'
                            );

                        let errorMsg = 'Error loading tests: ';
                        if (xhr.status === 404) {
                            errorMsg += 'Route not found. Please check if the route exists.';
                        } else if (xhr.status === 500) {
                            errorMsg += 'Server error. Please check server logs.';
                        } else {
                            errorMsg += `${status} - ${error}`;
                        }

                        alert(errorMsg);
                    }
                });
}
$(document).off('change.azo', '#dd_charge_type').on('change.azo', '#dd_charge_type', function() {
    $('#dd_contracts').trigger('change');
});



            /** =========================
             *  CUSTOMER SEARCH EVENTS (EXISTING - WORKING)
             ========================= **/



function initializeCustomerEvents() {
    const CUSTOMER_INPUTS = ['#txt_customer_name', '#txt_buyer_name', '#txt_third_party', '#txt_cha'];
    const CUSTOMER_URL = '{{ route('search_customer') }}';
    let $customerDropdown = createDropdown('customer-dropdown');

                // --- Delegated click for ALL "+ Add" buttons (single handler) ---
    $(document).off('click.addAddress').on('click.addAddress', '.add-address-btn', function() {
                    const type = $(this).data('type'); // customer/buyer/third/cha
                    const customerId = $(this).data('customerId'); // set in fillPartyDetails
                    if (!customerId) return; // no customer picked yet
                    openAddAddressModal(customerId, type);
                });

                // --- Customer search with delegation (unchanged) ---
    $(document).off('input.customer').on('input.customer', CUSTOMER_INPUTS.join(','), function() {
        const query = $(this).val().trim();
        customerActiveInput = $(this);
        clearTimeout(searchTimeout);

        if (query.length < 2) {
            $customerDropdown.hide().empty();
            return;
        }

        searchTimeout = setTimeout(() => {
            positionDropdown(customerActiveInput, $customerDropdown);
            $customerDropdown.html('<div class="dropdown-message">Searching...</div>');
            $.getJSON(CUSTOMER_URL, {
                query
            }, function(customers) {
                $customerDropdown.empty();
                if (customers.length) {
                    customers.forEach(c => {
                        const label = c.name + (c.gst ? ' (' + c.gst + ')' : '');
                        $('<div>')
                            .addClass('custom-dropdown-item')
                            .data('customer', c)
                            .text(label)
                            .appendTo($customerDropdown);
                    });
                } else {
                    $customerDropdown.html(
                        '<div class="dropdown-message">No customers found.</div>'
                        );
                }
            });
        }, 300);
    });

    $(document).off('click.customer').on('click.customer', '#customer-dropdown .custom-dropdown-item',
        function() {
            const customer = $(this).data('customer');
            if (!customer || !customerActiveInput) return;

                        // Put chosen name into the correct text input
            customerActiveInput.val(customer.name);

                        // Work out mapping + type for this input
            const inputSelector = '#' + customerActiveInput.attr('id');
            const mapping = CUSTOMER_MAPPING[inputSelector];
            if (mapping) fillPartyDetails(mapping, customer, mapping.type);

            $customerDropdown.hide().empty();
        });

                // Example stub for modal call (replace with your modal logic)
                function openAddAddressModal(customerId, type) {
                    $('#modal_customer_id').val(customerId);
                    $('#modal_type').val(type);
                    $('#addAddressModal').modal('show');
                }
            }



            /** =========================
             *  TEST SEARCH EVENTS (EXISTING - WORKING)
             ========================= **/
            function initializeTestSearchEvents() {
                const TEST_INPUT = '#txt_standard';
                const TEST_URL = '{{ route('search_test') }}';
                let $testDropdown = createDropdown('test-dropdown');

                $(document).off('input.testsearch').on('input.testsearch', TEST_INPUT, function() {
                    const query = $(this).val().trim();
                    clearTimeout(searchTimeout);

                    if (query.length < 2) {
                        $testDropdown.hide().empty();
                        return;
                    }

                    const groupId = $('#dd_group').val();
                    if (!groupId) {
                        alert('Please select a group first.');
                        $(TEST_INPUT).val('');
                        return;
                    }

                    searchTimeout = setTimeout(() => {
                        positionDropdown($(this), $testDropdown);
                        $testDropdown.html('<div class="dropdown-message">Searching...</div>');

                        $.getJSON(TEST_URL, {
                            query,
                            group_id: groupId
                        }, function(tests) {
                            const filtered = tests.filter(t => !selectedTestIds.includes(t
                                .id));
                            $testDropdown.empty();
                            if (filtered.length) {
                                filtered.forEach(test => $('<div>')
                                    .addClass('custom-dropdown-item')
                                    .data('test', test)
                                    .text(test.test_name)
                                    .appendTo($testDropdown));
                            } else {
                                $testDropdown.html(
                                    '<div class="dropdown-message">No tests found.</div>'
                                    );
                            }
                        });
                    }, 300);
                });

                $(document).off('click.testsearch').on('click.testsearch', '#test-dropdown .custom-dropdown-item',
                    function() {
                        const test = $(this).data('test');
                        if (test) {
                            addTestToTable(test);
                            selectedTestIds.push(test.id);
                            $(TEST_INPUT).val('');
                            $testDropdown.hide().empty();
                        }
                    });
            }

            /** =========================
             *  STANDARDS EVENTS (EXISTING)
             ========================= **/
            function initializeStandardEvents() {
                $(document).off('click.standards').on('click.standards', '.choose-standard', function(e) {
                    e.preventDefault();
                    currentStandardCell = $(this);
                    let testId = $(this).data('test-id');
                    loadStandards(testId);
                    $('#standardModal').modal('show');
                });

                $(document).off('click.standardselect').on('click.standardselect', '.standard-item', function() {
                    let standardName = $(this).text().trim();
                    let standardId = $(this).data('id');
                    let testId = currentStandardCell.data('test-id');

                    if (currentStandardCell && standardId) {
                        currentStandardCell.text(standardName);
                        // Update the hidden input for this specific test
                        $(`input[name="tests[${testId}][standard_id]"]`).val(standardId);
                        $('#standardModal').modal('hide');
                    }
                });
            }

            function loadStandards(testId) {
                $('#standard-list').html('<li class="list-group-item">Loading...</li>');

                $.ajax({
                    url: '{{ route('get_standards_by_test') }}',
                    type: 'GET',
                    data: {
                        test_id: testId
                    },
                    success: function(standards) {
                        $('#standard-list').empty();
                        if (standards.length) {
                            standards.forEach(function(std) {
                                $('#standard-list').append(`
                                    <li class="list-group-item standard-item" data-id="${std.id}" style="cursor: pointer;">
                                        ${std.name}
                                    </li>
                                    `);
                            });
                        } else {
                            $('#standard-list').html(
                                '<li class="list-group-item text-muted">No standards found.</li>');
                        }
                    },
                    error: function() {
                        $('#standard-list').html(
                            '<li class="list-group-item text-danger">Error loading standards.</li>');
                    }
                });
            }

            /** =========================
             *  TABLE & CALCULATION FUNCTIONS
             ========================= **/
    window.addTestToTable = function(test) {
        let testName = (test.test_name || test.name || '').trim().toLowerCase();
        let isFibreBlend = testName.includes('% fibre blend composition') || testName.includes('% fiber blend composition');
        
        if (isFibreBlend) {
            let hasIdFiber = false;
            $('.table.table-tranx tbody tr').each(function() {
                let text = $(this).find('td:nth-child(2)').text().toLowerCase();
                if (text.includes('identification of fibre')) hasIdFiber = true;
            });

            if (!hasIdFiber) {
                $.ajax({
                    url: '{{ route('search_test') }}',
                    type: 'GET',
                    data: { query: 'Identification of fibre' },
                    success: function(results) {
                        if (results && results.length > 0) {
                            let idTest = results[0];
                            if (!selectedTestIds.includes(idTest.id)) {
                                addTestToTable(idTest);
                                selectedTestIds.push(idTest.id);
                            }
                        }
                    }
                });
            }
        }

        const row = `
        <tr data-id="${test.id}">
        <td>${test.test_number}</td>
        <td>${test.test_name || test.name}</td>
        <td>
        <a href="#" class="choose-standard" data-test-id="${test.id}">
        ${test.standard?.name || 'Click to choose'}
        </a>
        <input type="hidden" name="tests[${test.id}][test_id]" value="${test.id}">
        <input type="hidden" name="tests[${test.id}][test_number]" value="${test.test_number}">
        <input type="hidden" name="tests[${test.id}][standard_id]" class="standard-id" value="${test.standard?.standard_id || ''}">
        </td>
        <td class="test-charge" data-charge="${test.charge || 0}" 
        data-base-charge="${test.charge || 0}" data-original-charge="${test.charge || 0}">${test.charge || 0}</td>
        <td>
        <div class="d-flex align-items-center">
        <button type="button" class="btn btn-sm btn-light decrement-qty" data-id="${test.id}">-</button>
        <span class="mx-2 test-qty" data-qty="1">1</span>
        <button type="button" class="btn btn-sm btn-light increment-qty" data-id="${test.id}">+</button>
        </div>
        <input type="hidden" name="tests[${test.id}][quantity]" class="test-qty-input" value="1">
        </td>
        <td>
        <input type="text" name="tests[${test.id}][remark]" class="form-control form-control-sm" placeholder="Enter remark" value="${test.remark || ''}">
        </td>
        <td>
        <a href="#" class="delete-test text-danger" title="Delete">
        <em class="icon ni ni-trash"></em>
        </a>
        </td>
        </tr>
        `;
        $(".table.table-tranx tbody").append(row);
        calculateCharges();
    }

            // increment quantity
            $(document).on("click", ".increment-qty", function() {
                const row = $(this).closest("tr");
                const qtySpan = row.find(".test-qty");
                const qtyInput = row.find(".test-qty-input");
                const chargeCell = row.find(".test-charge");

                const baseCharge = parseFloat(chargeCell.attr("data-base-charge")) || 0;
                let qty = parseInt(qtySpan.attr("data-qty")) || 1;

                qty++;
                qtySpan.attr("data-qty", qty).text(qty);
                qtyInput.val(qty);

                const newCharge = qty * baseCharge;

                chargeCell.text(newCharge.toFixed(2));
                chargeCell.attr("data-charge", newCharge.toFixed(2));
                chargeCell.data("charge", newCharge.toFixed(2));

                calculateCharges();
            });

            // decrement quantity
            $(document).on("click", ".decrement-qty", function() {
                const row = $(this).closest("tr");
                const qtySpan = row.find(".test-qty");
                const qtyInput = row.find(".test-qty-input");
                const chargeCell = row.find(".test-charge");

                const baseCharge = parseFloat(chargeCell.attr("data-base-charge")) || 0;
                let qty = parseInt(qtySpan.attr("data-qty")) || 1;

                if (qty > 1) {
                    qty--;
                    qtySpan.attr("data-qty", qty).text(qty);
                    qtyInput.val(qty);

                    const newCharge = qty * baseCharge;

                    chargeCell.text(newCharge.toFixed(2));
                    chargeCell.attr("data-charge", newCharge.toFixed(2));
                    chargeCell.data("charge", newCharge.toFixed(2));

                    calculateCharges();
                }
            });



            $(document).off('click.deletetest').on('click.deletetest', '.delete-test', function(e) {
                e.preventDefault();
                let testId = $(this).closest("tr").data("id");
                selectedTestIds = selectedTestIds.filter(id => id !== testId);
                $(this).closest("tr").remove();
                calculateCharges();
            });

            // function calculateCharges() {
            //     let total = 0;
            //     let priority = $('#dd_priority_type').val();
            //     $(".package-charge").each(function() {
            //         total += parseFloat($(this).data("charge")) || 0;
            //     });
            //     $(".test-charge").each(function() {
            //         let $testRow = $(this).closest('tr');
            //         let isInPackage = $testRow.data('package');

            //         if (!isInPackage) {
            //             total += parseFloat($(this).data("charge")) || 0;
            //         }
            //     });

            //     $("#txt_testing_charges").val(total.toFixed(2));
            //     let additional = parseFloat($('#txt_aditional_charges').val()) || 0;
            //     let finalTotal = total + additional;
            //     if (priority === 'Tatkal') {
            //         finalTotal += (total * 0.50);
            //     }
            //     $("#txt_total_charges").val(finalTotal.toFixed(2));
            // }
            window.calculateCharges = function() {
                // === Custom Logic: Apply Fibre Blend Bundle Pricing ===
                let hasFibreBlend = false;
                $(".test-charge").each(function () {
                    let $testRow = $(this).closest('tr');
                    let text = $testRow.find('td:nth-child(2)').text().toLowerCase();
                    if (text.includes('% fibre blend composition') || text.includes('% fiber blend composition')) {
                        hasFibreBlend = true;
                    }
                });

                $(".test-charge").each(function () {
                    let $testRow = $(this).closest('tr');
                    let text = $testRow.find('td:nth-child(2)').text().toLowerCase();
                    let originalCharge = parseFloat($(this).data("original-charge")) || 0;
                    
                    if (text.includes('% fibre blend composition') || text.includes('% fiber blend composition')) {
                        $(this).attr('data-base-charge', 550).data('base-charge', 550);
                    }
                    
                    if (text.includes('identification of fibre')) {
                        if (hasFibreBlend) {
                            $(this).attr('data-base-charge', 0).data('base-charge', 0);
                        } else {
                            $(this).attr('data-base-charge', originalCharge).data('base-charge', originalCharge);
                        }
                    }
                });

                // Recalculate row charge based on qty and new base-charge
                $(".test-charge").each(function () {
                    let $testRow = $(this).closest('tr');
                    let qty = parseInt($testRow.find(".test-qty").data("qty")) || 1;
                    let baseCharge = parseFloat($(this).data("base-charge")) || 0;
                    let newCharge = qty * baseCharge;
                    
                    $(this).text(newCharge.toFixed(2));
                    $(this).attr("data-charge", newCharge.toFixed(2));
                    $(this).data("charge", newCharge.toFixed(2));
                });

                let total = 0;

    // === Step 1: Get Priority Type ===
                let priority = $('#dd_priority_type').val();

    // === Step 2: Sum all package charges ===
                $(".package-charge").each(function () {
                    total += parseFloat($(this).data("charge")) || 0;
                });

    // === Step 3: Sum test charges not part of any package ===
                $(".test-charge").each(function () {
                    let $testRow = $(this).closest('tr');
                    let isInPackage = $testRow.data('package');
                    if (!isInPackage) {
                        total += parseFloat($(this).data("charge")) || 0;
                    }
                });

    // === Step 4: Add additional manual charges ===
                let additional = parseFloat($('#txt_aditional_charges').val()) || 0;
                let numSamples = parseInt($('#txt_number_of_samples').val()) || 1;
                
                let finalTotal = (total + additional) * numSamples;
                
                if (priority === 'Tatkal') {
                    finalTotal += (total * 0.50 * numSamples);
                }

                // Commercial Category Logic: Non-Commercial (value 2) means total is 0
                let commercialType = $('input[name="commercial_type"]:checked').val();
                if (commercialType == "2") {
                    finalTotal = 0;
                }

    // === Step 6: Display subtotal (before GST) ===
                $("#txt_subtotal_charges").val(finalTotal.toFixed(2));

    // ✅ NEW: Testing Charges should also be before GST
                $("#txt_testing_charges").val(total.toFixed(2));

    // === Step 7: GST Calculation ===
    // === Step 7: GST Calculation ===
                // Get RO GST No
                let roGstNo = $('#ro_gst_no').val() || '';
                let customerGstNo = '';

                // Determine which customer is paying to get their GST
                let paymentBy = $('input[name="txt_payment_by"]:checked').val();
                if (paymentBy) {
                    // Logic to find the selected address option for the paying party
                    let addressSelector = '';
                    if (paymentBy === 'first_party') addressSelector = '#party-address';
                    else if (paymentBy === 'second_party') addressSelector = '#buyer-address';
                    else if (paymentBy === 'third_party') addressSelector = '#third-address';
                    else if (paymentBy === 'cha') addressSelector = '#cha-address';

                    if (addressSelector) {
                        let selectedOption = $(addressSelector).find('option:selected');
                        customerGstNo = selectedOption.data('gst') || '';
                    }
                }

                let roStateCode = roGstNo.substring(0, 2);
                let custStateCode = customerGstNo.substring(0, 2);

                // Default GST rates (fallback to hidden fields if needed, or assume standard)
                // Actually, hidden fields 'igst', 'cgst', 'sgst' contain rates from controller
                let roIgstRate = parseFloat($('#igst').val()) || 18;
                let roCgstRate = parseFloat($('#cgst').val()) || 9;
                let roSgstRate = parseFloat($('#sgst').val()) || 9;

                // Handle case where IGST might be 0 in DB but CGST/SGST are set, or vice versa
                // If IGST is 0, sum CGST+SGST for Interstate? Usually IGST = CGST+SGST
                if(roIgstRate == 0 && (roCgstRate > 0 || roSgstRate > 0)) {
                    roIgstRate = roCgstRate + roSgstRate;
                }

                let gstPercent = 0;
                let gstType = '';

                // GST Logic:
                // If RO GST or Customer GST is missing, what to do? 
                // Assumption: If missing, apply IGST? Or default to Intra?
                // Usually if registered vs unregistered, rules apply.
                // For now, if codes avail and match -> Intra (CGST+SGST). Else -> Inter (IGST).

                if (roStateCode && custStateCode && roStateCode === custStateCode) {
                    // Match: CGST + SGST
                    gstPercent = roCgstRate + roSgstRate;
                    gstType = `CGST ${roCgstRate}% + SGST ${roSgstRate}%`;
                } else {
                    // No Match or Missing: IGST
                    gstPercent = roIgstRate;
                    gstType = `IGST ${roIgstRate}%`;
                }

                $("#txt_gst_type").val(gstType);

                let gstAmount = (finalTotal * gstPercent) / 100;
                $("#txt_gst_amount").val(gstAmount.toFixed(2));

    // === Step 8: Grand total (including GST) ===
                let grandTotal = finalTotal + gstAmount;

    // ✅ Main total field (including GST)
                $("#txt_total_charges").val(grandTotal.toFixed(2));

    // === Debug logs ===
                console.log({
                    subtotalBeforeGST: finalTotal,
                    gstType,
                    gstPercent,
                    gstAmount,
                    grandTotal,
                    roGstNo,
                    customerGstNo,
                    paymentBy
                });
            }




            $(document).off('change.priority').on('change.priority', '#dd_priority_type', calculateCharges);
            $(document).off('input.additional').on('input.additional', '#txt_aditional_charges', calculateCharges);
            $(document).off('input.num_samples').on('input.num_samples', '#txt_number_of_samples', calculateCharges);
            $(document).off('change.commercial').on('change.commercial', 'input[name="commercial_type"]', calculateCharges);


            window.updateAdditionalCharges = function() {
                let totalAdditional = 0;
                $('#additionalItemsContainer .additional-item-row').each(function () {
                    let charge = parseFloat($(this).find('input[name*="[charge]"]').val()) || 0;
                    totalAdditional += charge;
                });

                $('#txt_aditional_charges').val(totalAdditional.toFixed(2));
                calculateCharges();
            }

    // === Add new additional item row ===
            $(document).on('click', '#addAdditionalItem', function () {
                let index = $('#additionalItemsContainer .additional-item-row').length;

                let newRow = `
                <div class="row mb-2 additional-item-row">
                <div class="col-md-6">
                <input type="text" class="form-control" name="additional_items[${index}][item]" placeholder="Additional Item" autocomplete="off">
                </div>
                <div class="col-md-4">
                <input type="number" step="0.01" class="form-control" name="additional_items[${index}][charge]" placeholder="Charge" value="0">
                </div>
                <div class="col-md-2 d-flex align-items-center">
                <button type="button" class="btn btn-outline-danger btn-sm removeItem">
                <i class="icon ni ni-minus"></i>
                </button>
                </div>
                </div>
                `;

                $('#additionalItemsContainer').append(newRow);
            });

    // === Remove additional item row ===
            $(document).on('click', '.removeItem', function () {
                $(this).closest('.additional-item-row').remove();
                updateAdditionalCharges();
            });

    // === Auto-update when user changes a charge value ===
            $(document).on('input', 'input[name*="[charge]"]', function () {
                updateAdditionalCharges();
            });

    // === Initial run ===
            updateAdditionalCharges();

            /** =========================
             *  DROPDOWN HIDE ON OUTSIDE CLICK
             ========================= **/
            $(document).off('click.hidedrops').on('click.hidedrops', function(e) {
                if (!$(e.target).closest('#customer-dropdown, input[type="text"]').length) {
                    $('#customer-dropdown').hide();
                }
                if (!$(e.target).closest('#test-dropdown, #txt_standard').length) {
                    $('#test-dropdown').hide();
                }
            });

            console.log('All events initialized successfully');
        });
    </script>

    <script>
        $(document).ready(function() {
            initializeSimplifiedSidebar();
        });

        function initializeSimplifiedSidebar() {

            loadRecentSamples();
            loadTodayStats();

            initializeEventHandlers();

            setInterval(function() {
                loadRecentSamples();
                loadTodayStats();
            }, 60000);
        }
        // --------------------
        // EVENT HANDLERS
        // --------------------
        function initializeEventHandlers() {
            $('#copy_last_sample').on('click', function(e) {
                e.preventDefault();
                copyLastSample();
            });

            $(document).on('click', '.copy-sample-btn', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const sampleId = $(this).data('sample-id');
                copySampleData(sampleId);
            });

            $('#refresh_stats').on('click', function(e) {
                e.preventDefault();
                loadTodayStats();
                showNotification('Stats refreshed successfully', 'success');
            });

            $('#refresh_recent').on('click', function(e) {
                e.preventDefault();
                loadRecentSamples();
                showNotification('Recent samples refreshed successfully', 'success');
            });

            $(document).on('click', '.recent-sample-item', function(e) {
                if (!$(e.target).hasClass('copy-sample-btn') && !$(e.target).closest('.copy-sample-btn').length) {
                    const sampleId = $(this).data('sample-id');
                    copySampleData(sampleId);
                }
            });
        }
        // --------------------
        // DATA LOADING FUNCTIONS
        // --------------------
        function loadRecentSamples() {
            console.log('Loading recent samples...');

            const $container = $('#recent_samples_list');
            $container.html(`
                <div class="list-group-item px-0" id="recent_loading">
                <div class="d-flex align-items-center">
                <div class="loading-spinner me-2"></div>
                <span>Loading recent samples...</span>
                </div>
                </div>
                `);
            $.ajax({
                url: '{{ route('recent_records') }}',
                type: 'GET',
                success: function(records) {
                    displayRecentSamples(records);
                },
                error: function() {
                    $container.html(`
                        <div class="list-group-item px-0 text-center text-muted">
                        <em class="icon ni ni-alert-circle"></em>
                        <br><small>Error loading recent samples</small>
                        </div>
                        `);
                }
            });
        }

        function loadTodayStats() {
            // Show loading state
            $('#received_from_ros').html('<div class="loading-spinner"></div>');
            $('#today_samples').html('<div class="loading-spinner"></div>');
            $('#pending_tests').html('<div class="loading-spinner"></div>');

            $.ajax({
                url: '{{ route('today_stats') }}',
                type: 'GET',
                success: function(stats) {
                    $('#received_from_ros').text(stats.receivedFromRosCount || 0);
                    $('#today_samples').text(stats.today_samples || 0);
                    $('#pending_tests').text(stats.pending_tests || 0);
                },
                error: function() {
                    $('#received_from_ros').text('-');
                    $('#today_samples').text('-');
                    $('#pending_tests').text('-');
                }
            });
        }
        // --------------------
        // DISPLAY FUNCTIONS
        // --------------------
        function displayRecentSamples(records) {
            const $container = $('#recent_samples_list');
            // Filter only samples from the records
            const samples = records.filter(record => record.type === 'Sample');

            if (!samples || samples.length === 0) {
                $container.html(`
                    <div class="list-group-item px-0 text-center text-muted">
                    <em class="icon ni ni-inbox"></em>
                    <br><small>No recent samples found</small>
                    </div>
                    `);
                return;
            }
            $container.empty();
            samples.slice(0, 5).forEach(function(sample) {
                const item = $(`
                    <div class="list-group-item list-group-item-action px-0 border-0 recent-sample-item" 
                    data-sample-id="${sample.id}" 
                    title="Click to copy this sample data">
                    <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                    <div class="d-flex align-items-center mb-1">
                    <div class="fw-medium small">${sample.title}</div>
                    </div>
                    <small class="text-secondary d-block">
                    <strong>Customer:</strong> ${sample.customer ?? 'N/A'}
                    </small>
                    <small class="text-muted d-block">${sample.date}</small>
                    </div>
                    <button class="btn btn-sm btn-outline-primary copy-sample-btn" 
                    data-sample-id="${sample.id}"
                    title="Copy Sample Data">
                    <em class="icon ni ni-copy"></em>
                    </button>
                    </div>
                    </div>
                    `);
                $container.append(item);
            });
        }

        // --------------------
        // ACTION FUNCTIONS
        // --------------------
        function copyLastSample() {
            console.log('Copying last sample...');

            // Show loading state on button
            const $btn = $('#copy_last_sample');
            const originalText = $btn.html();
            $btn.html('<div class="loading-spinner me-2"></div>Loading...').prop('disabled', true);

            $.ajax({
                url: '{{ route('recent_records') }}',
                type: 'GET',
                success: function(records) {
                    const samples = records.filter(r => r.type === 'Sample');
                    if (samples.length > 0) {
                        const lastSample = samples[0];
                        copySampleData(lastSample.id);
                    } else {
                        showNotification('No recent samples found to copy', 'warning');
                    }
                },
                error: function() {
                    showNotification('Error loading recent samples', 'danger');
                },
                complete: function() {
                    $btn.html(originalText).prop('disabled', false);
                }
            });
        }

        function copySampleData(sampleId) {
            showNotification('Copying sample data...', 'info');

            $.ajax({
                url: '{{ route('get_sample_details') }}',
                type: 'GET',
                data: {
                    sample_id: sampleId
                },
                success: function(sampleData) {
                    clearFormData();
                    // Populate commercial type
                    if (sampleData.commercial_type) {
                        $('input[name="commercial_type"][value="' + sampleData.commercial_type + '"]').prop('checked', true).trigger('change');
                    }
                    
                    // Populate customer information
                    if (sampleData.customer_type) {
                        $('#dd_customer_type').val(sampleData.customer_type).trigger('change');
                    }
                    
                    if (sampleData.customer) {
                        $('#txt_customer_name').val(sampleData.customer.name || '');
                        fillPartyDetails(CUSTOMER_MAPPING['#txt_customer_name'], sampleData.customer, 'customer');
                        if (sampleData.customer_address_id) {
                            setTimeout(() => { $('#party-address').val(sampleData.customer_address_id).trigger('change.party'); }, 200);
                        }
                    }
                    if (sampleData.buyer) {
                        $('#txt_buyer_name').val(sampleData.buyer.name || '');
                        fillPartyDetails(CUSTOMER_MAPPING['#txt_buyer_name'], sampleData.buyer, 'buyer');
                        if (sampleData.buyer_address_id) {
                            setTimeout(() => { $('#buyer-address').val(sampleData.buyer_address_id).trigger('change.party'); }, 200);
                        }
                    }
                    if (sampleData.third_party) {
                        $('#txt_third_party').val(sampleData.third_party.name || '');
                        fillPartyDetails(CUSTOMER_MAPPING['#txt_third_party'], sampleData.third_party, 'third');
                        if (sampleData.third_party_address_id) {
                            setTimeout(() => { $('#third-address').val(sampleData.third_party_address_id).trigger('change.party'); }, 200);
                        }
                    }
                    if (sampleData.cha) {
                        $('#txt_cha').val(sampleData.cha.name || '');
                        fillPartyDetails(CUSTOMER_MAPPING['#txt_cha'], sampleData.cha, 'cha');
                        if (sampleData.cha_address_id) {
                            setTimeout(() => { $('#cha-address').val(sampleData.cha_address_id).trigger('change.party'); }, 200);
                        }
                    }

                    $('input[name="txt_payment_by"][value="' + (sampleData.payment_by || '') + '"]').prop('checked', true);

                    // Handle Report To (multiple checkboxes)
                    if (sampleData.report_to) {
                        $('input[name="txt_report_to[]"]').prop('checked', false);

                        let reportToArray;
                        try {
                            reportToArray = JSON.parse(sampleData.report_to);
                        } catch (e) {
                            console.error("Invalid JSON in report_to:", sampleData.report_to);
                            reportToArray = [];
                        }

                        reportToArray.forEach(val => {
                            $('input[name="txt_report_to[]"]').filter(function() {
                                return $(this).val() === val.trim();
                            }).prop('checked', true);
                        });
                    }

                    $('input[name="txt_received_via"][value="' + (sampleData.received_via || '') + '"]').prop('checked', true);
                    $('#txt_details').val(sampleData.details || '');
                    
                    // Populate sample details
                    $('#txt_reference').val(sampleData.reference_no || '');
                    $('#txt_ref_date').val(sampleData.reference_date || '');
                    $('#txt_sample_mark').val(sampleData.sample_mark || '');
                    $('#txt_description').val(sampleData.description || '');
                    
                    if (sampleData.due_date) {
                        $('#txt_due_date').val(sampleData.due_date || '');
                    }
                    if (sampleData.be_no) {
                        $('#txt_be_no').val(sampleData.be_no || '');
                    }
                    if (sampleData.charge_type) {
                        $('#dd_charge_type').val(sampleData.charge_type);
                    }
                    if (sampleData.group_code) {
                        $('#dd_group').val(sampleData.group_code).trigger('change');
                    }

                    // Populate dropdowns
                    if (sampleData.sample_type_id) {
                        $('#dd_sample_type').val(sampleData.sample_type_id).trigger('change');
                    }
                    if (sampleData.priority) {
                        $('#dd_priority_type').val(sampleData.priority).trigger('change');
                    }
                    if (sampleData.department) {
                        $('#dd_department').val(sampleData.department).trigger('change');
                    }
                    if (sampleData.sample_numbers === 'Unknown') {
                        $('#txt_unknown_sample').prop('checked', true);
                        $('#txt_number_of_samples').val('').prop('disabled', true);
                    } else {
                        $('#txt_unknown_sample').prop('checked', false);
                        $('#txt_number_of_samples').prop('disabled', false);
                        $('#txt_number_of_samples').val(sampleData.sample_numbers || '');
                    }
                    $('#txt_testing_charges').val(sampleData.testing_charges || 0.00);
                    $('#txt_aditional_charges').val(sampleData.additional_charges || 0.00);
                    $('#txt_total_charges').val(sampleData.total_charges || 0.00);
                    
                    if (sampleData.test_type) {
                        $('#dd_test_type').val(sampleData.test_type);
                        loadContractsByType(sampleData.test_type, function() {
                            if (sampleData.package_id) {
                                $('#dd_contracts').val(sampleData.package_id).trigger('change');
                            }
                        });
                    }

                    // Reconstruct Additional Items
                    $('#additionalItemsContainer').empty();
                    if (sampleData.additional_items && sampleData.additional_items.length > 0) {
                        sampleData.additional_items.forEach((item, index) => {
                            let newRow = `
                            <div class="row mb-2 additional-item-row">
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="additional_items[${index}][item]" placeholder="Additional Item" autocomplete="off" value="${item.item || ''}">
                                </div>
                                <div class="col-md-4">
                                    <input type="number" step="0.01" class="form-control" name="additional_items[${index}][charge]" placeholder="Charge" value="${item.charge || 0}">
                                </div>
                                <div class="col-md-2 d-flex align-items-center">
                                    <button type="button" class="btn btn-outline-danger btn-sm removeItem">
                                        <i class="icon ni ni-minus"></i>
                                    </button>
                                </div>
                            </div>
                            `;
                            $('#additionalItemsContainer').append(newRow);
                        });
                        updateAdditionalCharges();
                    }

                    // Add tests to table if they exist
                    if (sampleData.tests && sampleData.tests.length > 0) {
                        setTimeout(() => {
                            sampleData.tests.forEach(test => {
                                // Check if test is not already in the selected list
                                if (typeof selectedTestIds !== 'undefined' && !selectedTestIds.includes(test.id)) {
                                    addTestToTable({
                                        id: test.id,
                                        test_number: test.test_number,
                                        test_name: test.name,
                                        name: test.name,
                                        charge: test.charge || 0,
                                        remark: test.remark || '',
                                        standard: {
                                            standard_id: test.standard_id || null,
                                            name: test.standard_method || ''
                                        }
                                    });
                                    selectedTestIds.push(test.id);
                                }
                            });

                            // Recalculate charges if function exists
                            if (typeof calculateCharges === 'function') {
                                calculateCharges();
                            }
                        }, 500);
                    }

                    showNotification('Sample data copied successfully', 'success');
                    $(`.recent-sample-item[data-sample-id="${sampleId}"]`)
                    .addClass('bg-light')
                    .delay(2000)
                    .queue(function(next) {
                        $(this).removeClass('bg-light');
                        next();
                    });

                },
                error: function(xhr, status, error) {
                    console.error('Error copying sample data:', error);
                    showNotification('Error copying sample data. Please try again.', 'danger');
                }
            });
}
        // --------------------
        // UTILITY FUNCTIONS
        // --------------------
window.clearFormData = function() {
    $('#txt_customer_name, #txt_reference, #txt_ref_date, #txt_sample_mark, #txt_description').val('');
    $('#selected_customer_id').val('');
    $('#dd_sample_type, #dd_priority_type, #dd_test_type').val('').trigger('change');
    if ($('.table.table-tranx tbody').length) {
        $('.table.table-tranx tbody').empty();
    }
    if (typeof selectedTestIds !== 'undefined') {
        selectedTestIds.length = 0;
    }
    $('#party-address, #buyer-address, #third-address, #cha-address').empty();
    $('#party-contact-person, #party-phone, #party-email').empty();
    $('#buyer-contact-person, #buyer-phone, #buyer-email').empty();
    $('#third-contact-person, #third-phone, #third-email').empty();
    $('#cha-contact-person, #cha-phone, #cha-email').empty();
}

window.showNotification = function(message, type = 'info') {
    if (typeof toastr !== 'undefined') {
        toastr.clear();
    }
    const typeMap = {
        'info': 'info',
        'success': 'success',
        'warning': 'warning',
        'danger': 'error',
        'error': 'error'
    };

    const toastType = typeMap[type] || 'info';

    if (typeof NioApp !== 'undefined' && NioApp.Toast) {
        NioApp.Toast(message, toastType, {
            position: 'top-right'
        });
    } else if (typeof toastr !== 'undefined') {
        toastr[toastType](message);
    } else {
        console.log(`[${toastType.toUpperCase()}] ${message}`);
    }
}
        // --------------------
        // HELPER FUNCTIONS FOR FORM INTEGRATION
        // --------------------

</script>
<script>
    $(document).ready(function() {
        let video = document.getElementById("video");
        let captureBtn = $("#captureBtn");
        let retakeBtn = $("#retakeBtn");
        let saveImageBtn = $("#saveImageBtn");
        let streamRef = null;
        let cropper = null;

        function startCamera() {
            $('#camera-view').show();
            $('#crop-view').hide();
            $('#startCameraBtn').hide();
            captureBtn.show();
            retakeBtn.hide();
            saveImageBtn.hide();

            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                navigator.mediaDevices.getUserMedia({
                    video: { width: { ideal: 1280 }, height: { ideal: 720 }, facingMode: "environment" }
                })
                .then(function(stream) {
                    streamRef = stream;
                    video.srcObject = stream;
                })
                .catch(function(err) {
                    alert("Camera not available: " + err.message);
                });
            }
        }

        function stopCamera() {
            if (streamRef) {
                streamRef.getTracks().forEach(track => track.stop());
                streamRef = null;
            }
        }

        function initCropper(imageSrc) {
            stopCamera();
            $('#camera-view').hide();
            $('#crop-view').show();
            $('#startCameraBtn').show();
            captureBtn.hide();
            retakeBtn.show();
            saveImageBtn.show();
            
            let cropImage = document.getElementById('crop-image');
            cropImage.src = imageSrc;
            
            if (cropper) { cropper.destroy(); }
            
            // Need a slight timeout for the image to render before cropper attaches
            setTimeout(() => {
                cropper = new Cropper(cropImage, {
                    viewMode: 1,
                    autoCropArea: 1,
                });
            }, 100);
        }

        $('#cameraModal').on('shown.bs.modal', function() {
            startCamera();
        });

        $('#cameraModal').on('hidden.bs.modal', function() {
            stopCamera();
            if (cropper) { cropper.destroy(); cropper = null; }
            $('#uploadImageInput').val('');
        });

        $('#startCameraBtn').on("click", function() {
            if (cropper) { cropper.destroy(); cropper = null; }
            startCamera();
        });

        $('#uploadImageInput').on('change', function(e) {
            if (e.target.files && e.target.files[0]) {
                let reader = new FileReader();
                reader.onload = function(e) {
                    initCropper(e.target.result);
                }
                reader.readAsDataURL(e.target.files[0]);
            }
        });

        captureBtn.on("click", function() {
            let canvas = document.createElement("canvas");
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            let context = canvas.getContext("2d");
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            initCropper(canvas.toDataURL("image/jpeg", 0.9));
        });

        retakeBtn.on("click", function() {
            if (cropper) { cropper.destroy(); cropper = null; }
            startCamera();
        });

        saveImageBtn.on("click", function() {
            if (cropper) {
                let croppedCanvas = cropper.getCroppedCanvas({
                    maxWidth: 1280,
                    maxHeight: 1280
                });
                let base64Image = croppedCanvas.toDataURL("image/jpeg", 0.8);
                $("#txt_sample_image").val(base64Image);
                $("#preview").html(`<img src="${base64Image}" class="img-thumbnail mt-2" style="max-height: 200px;">`);
            }
        });
    });
</script>
<script>
    function openCustomerPopup(el) {
        let url = el.dataset.url;
        window.open(
            url,
            "CustomerPopup",
            "width=900,height=600"
            );
    }
</script>

<script>
    $(document).ready(function() {
        $(document).on('change', '#txt_unknown_sample', function() {
            let numberInput = $('#txt_number_of_samples');
            if (this.checked) {
                numberInput.prop('disabled', true).val('');
            } else {
                numberInput.prop('disabled', false);
                                </div>
                                <div class="col-md-4">
                                    <input type="number" step="0.01" class="form-control" name="additional_items[${index}][charge]" placeholder="Charge" value="${item.charge || 0}">
                                </div>
                                <div class="col-md-2 d-flex align-items-center">
                                    <button type="button" class="btn btn-outline-danger btn-sm removeItem">
                                        <i class="icon ni ni-minus"></i>
                                    </button>
                                </div>
                            </div>
                            `;
                            $('#additionalItemsContainer').append(newRow);
                        });
                        updateAdditionalCharges();
                    }

                    // Add tests to table if they exist
                    if (sampleData.tests && sampleData.tests.length > 0) {
                        setTimeout(() => {
                            sampleData.tests.forEach(test => {
                                // Check if test is not already in the selected list
                                if (typeof selectedTestIds !== 'undefined' && !selectedTestIds.includes(test.id)) {
                                    addTestToTable({
                                        id: test.id,
                                        test_number: test.test_number,
                                        test_name: test.name,
                                        name: test.name,
                                        charge: test.charge || 0,
                                        remark: test.remark || '',
                                        standard: {
                                            standard_id: test.standard_id || null,
                                            name: test.standard_method || ''
                                        }
                                    });
                                    selectedTestIds.push(test.id);
                                }
                            });

                            // Recalculate charges if function exists
                            if (typeof calculateCharges === 'function') {
                                calculateCharges();
                            }
                        }, 500);
                    }

                    showNotification('Sample data copied successfully', 'success');
                    $(`.recent-sample-item[data-sample-id="${sampleId}"]`)
                    .addClass('bg-light')
                    .delay(2000)
                    .queue(function(next) {
                        $(this).removeClass('bg-light');
                        next();
                    });

                },
                error: function(xhr, status, error) {
                    console.error('Error copying sample data:', error);
                    showNotification('Error copying sample data. Please try again.', 'danger');
                }
            });
}
        // --------------------
        // UTILITY FUNCTIONS
        // --------------------
window.clearFormData = function() {
    $('#txt_customer_name, #txt_reference, #txt_ref_date, #txt_sample_mark, #txt_description').val('');
    $('#selected_customer_id').val('');
    $('#dd_sample_type, #dd_priority_type, #dd_test_type').val('').trigger('change');
    if ($('.table.table-tranx tbody').length) {
        $('.table.table-tranx tbody').empty();
    }
    if (typeof selectedTestIds !== 'undefined') {
        selectedTestIds.length = 0;
    }
    $('#party-address, #buyer-address, #third-address, #cha-address').empty();
    $('#party-contact-person, #party-phone, #party-email').empty();
    $('#buyer-contact-person, #buyer-phone, #buyer-email').empty();
    $('#third-contact-person, #third-phone, #third-email').empty();
    $('#cha-contact-person, #cha-phone, #cha-email').empty();
}

window.showNotification = function(message, type = 'info') {
    if (typeof toastr !== 'undefined') {
        toastr.clear();
    }
    const typeMap = {
        'info': 'info',
        'success': 'success',
        'warning': 'warning',
        'danger': 'error',
        'error': 'error'
    };

    const toastType = typeMap[type] || 'info';

    if (typeof NioApp !== 'undefined' && NioApp.Toast) {
        NioApp.Toast(message, toastType, {
            position: 'top-right'
        });
    } else if (typeof toastr !== 'undefined') {
        toastr[toastType](message);
    } else {
        console.log(`[${toastType.toUpperCase()}] ${message}`);
    }
}
        // --------------------
        // HELPER FUNCTIONS FOR FORM INTEGRATION
        // --------------------

</script>
<script>
    $(document).ready(function() {
        let video = document.getElementById("video");
        let canvas = document.getElementById("canvas");
        let context = canvas.getContext("2d");
        let captureBtn = $("#captureBtn");
        let retakeBtn = $("#retakeBtn");
        let saveImageBtn = $("#saveImageBtn");
        let inputBase64 = $("#sample_image_base64");
        let streamRef = null;

            // When modal opens → start camera
        $('#cameraModal').on('shown.bs.modal', function() {
            navigator.mediaDevices.getUserMedia({
                video: {
                    width: {
                        ideal: 1280
                            }, // HD resolution
                            height: {
                                ideal: 720
                            },
                            facingMode: "environment"
                        }
                    })
            .then(function(stream) {
                streamRef = stream;
                video.srcObject = stream;
            })
            .catch(function(err) {
                alert("Camera not available: " + err.message);
            });
        });

        captureBtn.on("click", function() {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            $(canvas).show();
            $(video).hide();
            captureBtn.hide();
            retakeBtn.show();
            saveImageBtn.show();
        });

            // Retake
        retakeBtn.on("click", function() {
            $(canvas).hide();
            $(video).show();
            captureBtn.show();
            retakeBtn.hide();
            saveImageBtn.hide();
        });

            // Save image (to hidden input + show thumbnail)
        saveImageBtn.on("click", function() {
                let base64Image = canvas.toDataURL("image/jpeg", 0.9); // 90% quality JPEG
                console.log(base64Image);

                $("#txt_sample_image").val(base64Image);

                $("#preview").html(
                    `<img src="${base64Image}" width="200" class="img-thumbnail mt-2">`
                    );
            });
    });
</script>
<script>
    function openCustomerPopup(el) {
        let url = el.dataset.url;
        window.open(
            url,
            "CustomerPopup",
            "width=900,height=600"
            );
    }
</script>

<script>
    $(document).ready(function() {
        $(document).on('change', '#txt_unknown_sample', function() {
            let numberInput = $('#txt_number_of_samples');
            if (this.checked) {
                numberInput.prop('disabled', true).val('');
            } else {
                numberInput.prop('disabled', false);
            }
        });
    });
</script>
<script>
    $(document).ready(function() {
        $(document).on('change', '#dd_group', function() {
            let groupText = $(this).find("option:selected").text().trim().toLowerCase();
            let groupId = $(this).val();

            if (groupText === 'custom query') {
                // Load tests for this group
                $('#customQueryTestsTable tbody').html('<tr><td colspan="4" class="text-center">Loading tests...</td></tr>');
                $('#customQueryModal').modal('show');

                $.ajax({
                    url: '{{ route("get_group_tests_modal") }}',
                    type: 'GET',
                    data: { group_id: groupId },
                    dataType: 'json',
                    cache: false,
                    success: function(tests) {
                        if (typeof tests === 'string') {
                            try { tests = JSON.parse(tests); } catch(e) { tests = []; }
                        }
                        if (tests && tests.data) {
                            tests = tests.data;
                        }
                        if (!Array.isArray(tests)) {
                            tests = Object.values(tests);
                        }

                        window.currentCustomTests = tests;
                        let tbody = $('#customQueryTestsTable tbody');
                        tbody.empty();
                        let filteredTests = tests.filter(t => !window.selectedTestIds.includes(t.id));

                        if (filteredTests.length > 0) {
                            filteredTests.forEach(function(test) {
                                let tr = $('<tr>');
                                tr.append(`<td><input type="checkbox" class="custom-test-checkbox" value="${test.id}"></td>`);
                                tr.append(`<td>${test.test_number}</td>`);
                                tr.append(`<td>${test.test_name}</td>`);
                                tr.append(`<td>${test.charge || 0}</td>`);
                                tbody.append(tr);
                            });
                        } else {
                            tbody.html('<tr><td colspan="4" class="text-center">No new tests available for this group.</td></tr>');
                        }
                        $('#selectAllCustomTests').prop('checked', false);
                    },
                    error: function(xhr) {
                        console.error(xhr);
                        let errMsg = "Error loading tests.";
                        if (xhr.responseJSON && xhr.responseJSON.error) {
                            errMsg += " Detail: " + xhr.responseJSON.error;
                        } else if (xhr.responseText) {
                            let text = xhr.responseText.substring(0, 200).replace(/</g, "&lt;").replace(/>/g, "&gt;");
                            errMsg += " Detail: " + text;
                        }
                        $('#customQueryTestsTable tbody').html(`<tr><td colspan="4" class="text-center text-danger">${errMsg}</td></tr>`);
                    }
                });
            }
        });

        $(document).on('change', '#selectAllCustomTests', function() {
            $('.custom-test-checkbox').prop('checked', $(this).prop('checked'));
        });

        $(document).on('click', '#saveCustomTestsBtn', function() {
            $('.custom-test-checkbox:checked').each(function() {
                let testId = parseInt($(this).val());
                if (window.currentCustomTests) {
                    let test = window.currentCustomTests.find(t => t.id === testId);
                    if (test && !window.selectedTestIds.includes(test.id)) {
                        addTestToTable(test);
                        window.selectedTestIds.push(test.id);
                    }
                }
            });
            $('#customQueryModal').modal('hide');
        });
    });
</script>

<script>
    $(document).ready(function() {
        const form = document.getElementById('wizard-01');
        const originalSubmit = form.submit;
        let allowDirectSubmit = false;
        let isProcessingPayment = false;

        function resetWizardFinishState() {
            const $form = $('#wizard-01');
            $form.removeAttr('data-is-submitting');
            const $finishBtn = $form.find('a[href="#finish"]');
            if ($finishBtn.length) {
                const origText = $finishBtn.data('original-text') || 'Submit';
                $finishBtn.removeClass('disabled processing').html(origText).off('click.lock');
            }
            if (typeof hideLoader === 'function') {
                hideLoader(true);
            }
        }

        function getSelectedPayingPartyName() {
            const paymentBy = $('input[name="txt_payment_by"]:checked').val();
            if (paymentBy === 'second_party') return ($('#txt_buyer_name').val() || 'Buyer').trim();
            if (paymentBy === 'third_party') return ($('#txt_third_party').val() || 'Third Party').trim();
            if (paymentBy === 'cha') return ($('#txt_cha').val() || 'CHA').trim();
            return ($('#txt_customer_name').val() || 'Customer').trim();
        }

        function getSelectedPayingPartyEmail() {
            const paymentBy = $('input[name="txt_payment_by"]:checked').val();
            let rawEmail = '';
            if (paymentBy === 'first_party') rawEmail = $('#party-email').text();
            else if (paymentBy === 'second_party') rawEmail = $('#buyer-email').text();
            else if (paymentBy === 'third_party') rawEmail = $('#third-email').text();
            else if (paymentBy === 'cha') rawEmail = $('#cha-email').text();

            const cleaned = (rawEmail || '').replace('Email:', '').trim();
            if (!cleaned || cleaned.toUpperCase() === 'N/A' || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(cleaned)) {
                return '';
            }
            return cleaned;
        }

        function openPaymentDecisionModal() {
            const customerName = getSelectedPayingPartyName();
            const numSamples = parseInt($('#txt_number_of_samples').val(), 10) || 1;
            const totalAmount = parseFloat($('#txt_total_charges').val() || '0') || 0;

            $('#modalPayCustomer').text(customerName || 'Customer');
            $('#modalPaySamplesCount').text(numSamples);
            $('#modalPayAmount').text('₹' + totalAmount.toFixed(2));
            $('#btnInstantAmountLabel').text('₹' + totalAmount.toFixed(2));

            $('input[name="modal_payment_option"]').prop('checked', false);
            $('.payment-choice-card').removeClass('border-primary bg-light');
            $('#modalInstantPanel').hide();
            $('#modalLaterPanel').hide();

            const suggestedEmail = getSelectedPayingPartyEmail();
            $('#modal_payer_email').val(suggestedEmail).data('manual', false);

            $('#registrationPaymentModal').modal('show');
        }

        function showRegistrationSuccessModal(data) {
            const sampleRefs = Array.isArray(data.sample_references)
                ? data.sample_references.join(', ')
                : (data.sample_references || '-');
            const payRef = data.payment_reference || 'Not Applicable';
            const mode = data.mode || 'instant';
            const amount = parseFloat(data.amount || 0);

            $('#successSampleRef').text(sampleRefs);
            $('#successPaymentRef').text(payRef);

            if (mode === 'non_commercial') {
                $('#successModalTitle').text('Sample Registered Successfully');
                $('#successModalSubtitle').text('Non-Commercial sample has been registered.');
                $('#successAmountRow').hide();
                $('#successStatusBadge').removeClass().addClass('badge bg-secondary').text('NOT APPLICABLE');
                $('#successExtraRow').hide();
                $('#successLinkCopyBox').hide();
            } else if (mode === 'later') {
                const emailSent = data.mail_sent !== false;
                $('#successModalTitle').text(emailSent ? 'Sample Registered & Payment Link Sent' : 'Sample Registered (Email Not Sent)');
                $('#successModalSubtitle').text(
                    emailSent
                        ? 'Sample is registered with Pending Payment and a 7-day payment link has been sent.'
                        : 'Sample is registered with Pending Payment, but the email could not be delivered. Please share the payment link below.'
                );
                $('#successAmountRow').show();
                $('#successAmountVal').text('₹' + amount.toFixed(2));
                $('#successStatusBadge')
                    .removeClass()
                    .addClass(emailSent ? 'badge bg-warning text-dark' : 'badge bg-danger')
                    .text(emailSent ? '7-DAY LINK SENT' : 'EMAIL FAILED');
                $('#successExtraRow')
                    .html(
                        emailSent
                            ? `Email sent to <strong>${$('<div>').text(data.payer_email || '').html()}</strong> • Valid until <strong>${$('<div>').text(data.expires_at || '').html()}</strong>`
                            : `Email failed for <strong>${$('<div>').text(data.payer_email || '').html()}</strong> • Link valid until <strong>${$('<div>').text(data.expires_at || '').html()}</strong>`
                    )
                    .show();
                if (data.payment_url) {
                    $('#successPaymentLinkUrl').val(data.payment_url);
                    $('#successLinkCopyBox').show();
                } else {
                    $('#successLinkCopyBox').hide();
                }
            } else {
                $('#successModalTitle').text('Registration & Payment Successful');
                $('#successModalSubtitle').text('Payment has been verified and sample registration is confirmed.');
                $('#successAmountRow').show();
                $('#successAmountVal').text('₹' + amount.toFixed(2));
                $('#successStatusBadge').removeClass().addClass('badge bg-success').text('PAID & REGISTERED');
                $('#successExtraRow').hide();
                $('#successLinkCopyBox').hide();
            }

            $('#registrationSuccessModal').modal('show');
        }

        function showRetryModal(data) {
            const sampleRefs = Array.isArray(data.sample_references)
                ? data.sample_references.join(', ')
                : (data.sample_references || '-');
            const sampleIds = Array.isArray(data.sample_ids)
                ? data.sample_ids.join(',')
                : (data.sample_ids || '');
            const amount = parseFloat(data.amount || 0);

            $('#retryErrorMessage').text(data.message || 'Payment could not be completed.');
            $('#retrySampleRef').text(sampleRefs);
            $('#retryPaymentRef').text(data.order_id || data.payment_reference || '-');
            $('#retryAmountVal').text('₹' + amount.toFixed(2));
            $('#retryPayuAmount').val(amount.toFixed(2));
            $('#retryPayuSampleIds').val(sampleIds);
            $('#retryPayerEmail').val(data.default_email || '');
            $('#registrationRetryModal').modal('show');
        }

        // Handle option selection inside modal
        $(document).on('click', '#cardChoiceInstant', function() {
            $('#modal_payment_instant').prop('checked', true).trigger('change');
        });
        $(document).on('click', '#cardChoiceLater', function() {
            $('#modal_payment_later').prop('checked', true).trigger('change');
        });

        $(document).on('change', 'input[name="modal_payment_option"]', function() {
            const val = $(this).val();
            $('.payment-choice-card').removeClass('border-primary bg-light');
            if (val === 'instant') {
                $('#cardChoiceInstant').addClass('border-primary bg-light');
                $('#modalLaterPanel').hide();
                $('#modalInstantPanel').fadeIn(150);
            } else if (val === 'later') {
                $('#cardChoiceLater').addClass('border-primary bg-light');
                $('#modalInstantPanel').hide();
                if (!$('#modal_payer_email').data('manual') && !$('#modal_payer_email').val().trim()) {
                    $('#modal_payer_email').val(getSelectedPayingPartyEmail());
                }
                $('#modalLaterPanel').fadeIn(150);
                setTimeout(() => $('#modal_payer_email').focus(), 180);
            }
        });

        $('#modal_payer_email').on('input', function() {
            $(this).data('manual', $(this).val().trim().length > 0);
        });

        $('#registrationPaymentModal').on('hidden.bs.modal', function() {
            if (!isProcessingPayment) {
                resetWizardFinishState();
            }
        });

        function submitRegistrationAjax(option, payerEmail, $triggerBtn, idleHtml) {
            isProcessingPayment = true;
            $triggerBtn.prop('disabled', true).text('Processing...');

            const formData = new FormData(form);
            formData.set('payment_option', option);
            if (payerEmail) {
                formData.set('payer_email', payerEmail);
            }

            $.ajax({
                url: form.action,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(res) {
                    if (!res || !res.success) {
                        isProcessingPayment = false;
                        $triggerBtn.prop('disabled', false).html(idleHtml);
                        Swal.fire('Error', res?.message || 'Registration could not be processed.', 'error');
                        return;
                    }

                    if (res.mode === 'instant' && res.payu_action && res.payu_params) {
                        $('#registrationPaymentModal').modal('hide');
                        if (typeof showLoader === 'function') {
                            showLoader('Redirecting to PayU...');
                        }
                        const payuForm = document.createElement('form');
                        payuForm.method = 'POST';
                        payuForm.action = res.payu_action;
                        Object.entries(res.payu_params).forEach(([k, v]) => {
                            const inp = document.createElement('input');
                            inp.type = 'hidden';
                            inp.name = k;
                            inp.value = v ?? '';
                            payuForm.appendChild(inp);
                        });
                        document.body.appendChild(payuForm);
                        originalSubmit.call(payuForm);
                        return;
                    }

                    // Pay Later completed on same page -> show Success Modal with Sample Ref + Payment Ref
                    isProcessingPayment = false;
                    $triggerBtn.prop('disabled', false).html(idleHtml);
                    $('#registrationPaymentModal').modal('hide');
                    resetWizardFinishState();
                    showRegistrationSuccessModal(res);
                },
                error: function(xhr) {
                    isProcessingPayment = false;
                    $triggerBtn.prop('disabled', false).html(idleHtml);
                    const msg = xhr.responseJSON?.message
                        || (xhr.responseJSON?.errors ? Object.values(xhr.responseJSON.errors).flat().join(' ') : null)
                        || 'Failed to process registration. Please verify entered details.';
                    Swal.fire('Error', msg, 'error');
                }
            });
        }

        $('#btnConfirmInstantPay').on('click', function() {
            const $btn = $(this);
            const origHtml = $btn.html();
            submitRegistrationAjax('instant', '', $btn, origHtml);
        });

        $('#btnConfirmLaterPay').on('click', function() {
            const email = ($('#modal_payer_email').val() || '').trim();
            if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                Swal.fire('Payer Email Required', 'Please enter a valid email address to send the 7-day payment link.', 'error');
                $('#modal_payer_email').focus();
                return;
            }
            const $btn = $(this);
            const origHtml = $btn.html();
            submitRegistrationAjax('later', email, $btn, origHtml);
        });

        $('#btnCopySuccessLink').on('click', function() {
            const url = $('#successPaymentLinkUrl').val();
            if (url && navigator.clipboard) {
                navigator.clipboard.writeText(url);
                $(this).text('Copied!');
            }
        });

        $('#btnSuccessModalDone').on('click', function() {
            window.location.href = "{{ route('register_sample') }}";
        });

        $('#btnRetrySendLink').on('click', function() {
            const sampleIds = ($('#retryPayuSampleIds').val() || '').trim();
            const firstId = sampleIds.split(',')[0];
            const email = ($('#retryPayerEmail').val() || '').trim();
            if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                Swal.fire('Valid Email Required', 'Please enter a valid payer email address.', 'error');
                return;
            }
            const $btn = $(this);
            $btn.prop('disabled', true).text('Sending...');
            $.ajax({
                url: "{{ url('samples') }}/" + firstId + "/send-payment-link",
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                data: { payer_email: email, sample_ids: sampleIds },
                success: function(res) {
                    $('#registrationRetryModal').modal('hide');
                    showRegistrationSuccessModal({
                        mode: 'later',
                        mail_sent: res.status !== 'warning',
                        sample_references: $('#retrySampleRef').text(),
                        payment_reference: res.payment_reference || '-',
                        amount: parseFloat($('#retryPayuAmount').val() || '0'),
                        payer_email: email,
                        expires_at: res.expires_at,
                        payment_url: res.payment_url
                    });
                },
                error: function(xhr) {
                    Swal.fire('Error', xhr.responseJSON?.message || 'Failed to send payment link.', 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false).text('Send 7-Day Link');
                }
            });
        });

        function checkPaymentAndSubmit() {
            if (allowDirectSubmit) {
                return true;
            }
            const isNonCommercial = $('input[name="commercial_type"]:checked').val() == '2';
            if (isNonCommercial) {
                return true;
            }
            openPaymentDecisionModal();
            return false;
        }

        // Override native submit to catch wizard finish
        form.submit = function() {
            if (checkPaymentAndSubmit()) {
                originalSubmit.call(form);
            }
        };

        $(form).on('submit', function(e) {
            if (!checkPaymentAndSubmit()) {
                e.preventDefault();
                return false;
            }
        });

        @if(Session::has('registration_payment_result'))
            const paymentResult = @json(Session::get('registration_payment_result'));
            if (paymentResult && paymentResult.success) {
                showRegistrationSuccessModal(paymentResult);
            } else if (paymentResult) {
                showRetryModal(paymentResult);
            }
        @endif
    });
</script>
@endsection
