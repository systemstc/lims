<?php

use App\Http\Controllers\AllottmentController;
use App\Http\Controllers\AnalystController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FrontController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\RoController;
use App\Http\Controllers\SampleController;
use App\Http\Controllers\TestResultController;
use App\Http\Controllers\CumulativeReportController;
use App\Http\Controllers\ValidationController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PayUController;
use App\Http\Controllers\SampleTransferController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\AdminProfileController;
use App\Http\Controllers\CustodyController;
use App\Http\Controllers\ContractReviewController;
use App\Http\Controllers\SampleTrackingController;
use App\Http\Controllers\CustomsInwardController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\CalibrationController;
use App\Http\Controllers\ChemicalController;
use App\Http\Controllers\ChemicalInventoryController;
use App\Http\Controllers\SolutionController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

Route::get('/', function () {
    return view('welcome');
});


Route::post('contact-us', [FrontController::class, 'contactSupport'])->name('contact_support');

// Customer Portal Routes
Route::get('customer/login', [CustomerPortalController::class, 'showLogin'])->name('customer.login');
Route::post('customer/login', [CustomerPortalController::class, 'login'])->name('customer.login.post');
Route::get('customer/otp', [CustomerPortalController::class, 'showOtp'])->name('customer.otp');
Route::post('customer/otp', [CustomerPortalController::class, 'verifyOtp'])->name('customer.otp.verify');

Route::prefix('customer')->name('customer.')->group(function () {
    Route::get('dashboard', [CustomerPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('profile', [CustomerPortalController::class, 'profile'])->name('profile');
    Route::post('profile', [CustomerPortalController::class, 'updateProfile'])->name('profile.update');
    Route::get('logout', [CustomerPortalController::class, 'logout'])->name('logout');
});

// 2FA Challenge Routes - these must be accessible after password verify but before role assignment
Route::get('auth/2fa/challenge', [TwoFactorController::class, 'showChallenge'])->name('auth.2fa.challenge');
Route::post('auth/2fa/challenge', [TwoFactorController::class, 'verifyChallenge'])->name('auth.2fa.verify');
Route::post('auth/2fa/resend', [TwoFactorController::class, 'resendLoginOtp'])->name('auth.2fa.resend');


Route::middleware(['access_control'])->group(function () {
    Route::match(['get', 'post'], 'admin/login', [AuthController::class, 'adminLogin'])->name('admin_login');
    Route::match(['get', 'post'], 'user/login', [AuthController::class, 'userLogin'])->name('user_login');
    Route::get('dashboard', [MasterController::class, 'adminDashboard'])->name('dashboard');
    Route::get('user/logout', [AuthController::class, 'logout'])->name('user_logout');
    Route::get('admin/logout', [AuthController::class, 'adminLogout'])->name('admin_logout');
    Route::get('switch-role/{roleId}', [AuthController::class, 'switchRole'])->name('switch_role');
    Route::get('states', [MasterController::class, 'viewStates'])->name('view_states');
    Route::get('login-logs', [MasterController::class, 'viewLoginLogs'])->name('view_login_logs');

    Route::get('districts', [MasterController::class, 'viewDistricts'])->name('view_districts');
    Route::post('update-district', [MasterController::class, 'updateDistrict'])->name('update_district');
    Route::post('district/change-status', [MasterController::class, 'changeStatus'])->name('change_district_status');

    Route::get('roles', [MasterController::class, 'viewRoles'])->name('view_roles');
    Route::post('create-role', [MasterController::class, 'createRole'])->name('create_role');
    Route::post('update-role', [MasterController::class, 'updateRole'])->name('update_role');
    Route::post('change-role-status', [MasterController::class, 'changeRoleStatus'])->name('change_role_status');

    Route::get('employees', [EmployeeController::class, 'viewEmployee'])->name('view_employees');
    Route::match(['get', 'post'], 'create-employee', [EmployeeController::class, 'createEmployee'])->name('create_employee');
    Route::match(['get', 'post'], 'update-employee/{id}', [EmployeeController::class, 'updateEmployee'])->name('update_employee');
    Route::post('employees/import', [EmployeeController::class, 'importEmployees'])->name('import_employees');
    Route::get('employees/sample-csv', [EmployeeController::class, 'downloadSampleCsv'])->name('employee_sample_csv');

    // User 2FA Control
    Route::post('user/{user}/toggle-2fa', [MasterController::class, 'toggleTwoFactorAccess'])->name('toggle_2fa_access');


    Route::get('payment/sample-checkout', [PayUController::class, 'sampleCheckout'])->name('payment.sample_checkout');
    Route::post('payment/payu/sample-initiate', [PayUController::class, 'initiateSamplePayment'])->name('payment.payu.sample.initiate');

    Route::get('/search-names', [SampleController::class, 'searchNames'])->name('search.names');

    // Ros
    Route::get('ros', [RoController::class, 'ros'])->name('view_ros');
    Route::post('create-ro', [RoController::class, 'createRo'])->name('create_ro');
    Route::post('update-ro', [RoController::class, 'updateRo'])->name('update_ro');
    Route::post('change-status-ro', [RoController::class, 'changeRoStatus'])->name('change_ro_status');

    // Customer Routes
    Route::get('customers', [CustomerController::class, 'customerAll'])->name('customers');
    Route::match(['get', 'post'], 'create-customer', [CustomerController::class, 'createCustomer'])->name('create_customer');
    Route::match(['get', 'post'], 'update-customer/{id}', [CustomerController::class, 'updateCustomer'])->name('update_customer');
    Route::post('delete-customer', [CustomerController::class, 'deleteCustomer'])->name('delet_customer');
    Route::match(['get', 'post'], 'fetch-gst-details', [CustomerController::class, 'fetchGstDetails'])->name('fetch_gst_details');
    // Customer types 
    Route::get('view-customer-types', [CustomerController::class, 'viewCustomerTypes'])->name('view_customer_type');
    Route::post('create-customer-type', [CustomerController::class, 'createCustomerType'])->name('create_customer_type');
    Route::post('update-customer-type', [CustomerController::class, 'updateCustomerType'])->name('update_customer_type');
    Route::post('delete-customer-type', [CustomerController::class, 'deleteCustomerType'])->name('delete_customer_type');

    // Samples 
    Route::get('samples', [MasterController::class, 'viewSamples'])->name('view_samples');
    Route::post('create-sample', [MasterController::class, 'createSample'])->name('create_sample');
    Route::post('update-sample', [MasterController::class, 'updateSample'])->name('update_sample');
    Route::post('delete-sample', [MasterController::class, 'deleteSample'])->name('delete_sample');

    // Groups
    Route::get('groups', [MasterController::class, 'viewGroups'])->name('view_groups');
    Route::post('create-group', [MasterController::class, 'createGroup'])->name('create_group');
    Route::post('update-group', [MasterController::class, 'updateGroup'])->name('update_group');
    Route::post('delete-group', [MasterController::class, 'deleteGroup'])->name('delete_group');

    // Departments
    Route::get('departments', [MasterController::class, 'viewDepartments'])->name('view_departments');
    Route::post('create-department', [MasterController::class, 'createDepartment'])->name('create_department');
    Route::post('update-department', [MasterController::class, 'updateDepartment'])->name('update_department');
    Route::post('delete-department', [MasterController::class, 'deleteDepartment'])->name('delete_department');

    // Lab Samples
    Route::get('lab_samples', [MasterController::class, 'viewLabSamples'])->name('view_lab_samples');
    Route::post('create-lab-sample', [MasterController::class, 'createLabSamples'])->name('create_lab_sample');
    Route::post('update-lab-sample', [MasterController::class, 'updateLabSamples'])->name('update_lab_sample');
    Route::post('delete-lab-sample', [MasterController::class, 'deleteLabSamples'])->name('delete_lab_sample');

    // Tests
    Route::get('tests-all', [MasterController::class, 'viewTests'])->name('view_tests');
    Route::match(['get', 'post'], 'create-test', [MasterController::class, 'createTest'])->name('create_test');
    Route::match(['get', 'post'], 'update-test/{id}', [MasterController::class, 'updateTest'])->name('update_test');
    Route::post('delete-test', [MasterController::class, 'deleteTest'])->name('delete_test');
    // Importing All tests 
    Route::post('/tests/import', [MasterController::class, 'importTests'])->name('import_all_tests');
    Route::post('/standards/import', [MasterController::class, 'importStandards'])->name('import_all_standards');
    Route::post('/primary-tests/import', [MasterController::class, 'importPrimaryTests'])->name('import_all_primary');
    Route::post('/secondary-tests/import', [MasterController::class, 'importSecondaryTests'])->name('import_all_secondary');

    // Accredations Related Routes
    Route::get('view-accreditations', [MasterController::class, 'accreditations'])->name('view_accreditations');
    Route::post('create-accreditation', [MasterController::class, 'createAccreditation'])->name('create_accreditation');
    Route::post('delete-accreditation', [MasterController::class, 'deleteAccreditation'])->name('delete_accreditation');
    // Standards
    Route::get('standards', [MasterController::class, 'viewStandards'])->name('view_standards');
    Route::match(['get', 'post'], 'create-standard', [MasterController::class, 'createStandard'])->name('create_standard_main');
    Route::match(['get', 'post'], 'update-standard/{id}', [MasterController::class, 'updateStandard'])->name('update_standard');
    Route::post('delete-standard', [MasterController::class, 'deleteStandard'])->name('delete_standard');

    // Primary Tests
    Route::get('primary-tests', [MasterController::class, 'viewPrimaryTests'])->name('view_primary_tests');
    Route::match(['get', 'post'], 'create-primary-test', [MasterController::class, 'createPrimaryTest'])->name('create_primary');
    Route::match(['get', 'post'], 'update-primary-test/{id}', [MasterController::class, 'updatePrimaryTest'])->name('update_primary_test');
    Route::post('delete-primary-test', [MasterController::class, 'deletePrimaryTest'])->name('delete_primary_test');

    // Secondary test 
    Route::get('secondary-tests', [MasterController::class, 'viewSecondaryTests'])->name('view_secondary_tests');
    Route::match(['get', 'post'], 'create-secondary-test', [MasterController::class, 'createSecondaryTest'])->name('create_secondary');
    Route::match(['get', 'post'], 'update-secondary-test/{id}', [MasterController::class, 'updateSecondaryTest'])->name('update_secondary_test');
    Route::post('delete-secondary-test', [MasterController::class, 'deleteSecondaryTest'])->name('delete_secondary_test');

    // For Packages 
    Route::get('packages', [MasterController::class, 'viewPackage'])->name('view_package');
    Route::match(['get', 'post'], 'create-package', [MasterController::class, 'createPackage'])->name('create_package');
    Route::match(['get', 'post'], 'update-package/{id}', [MasterController::class, 'updatePackage'])->name('update_package');
    Route::post('delete-pckage', [MasterController::class, 'deletePackage'])->name('delete_package');

    // For Contracts 
    Route::get('contracts', [MasterController::class, 'viewContract'])->name('view_contract');
    Route::match(['get', 'post'], 'create-contract', [MasterController::class, 'createContract'])->name('create_contract');
    Route::match(['get', 'post'], 'update-contract/{id}', [MasterController::class, 'updateContract'])->name('update_contract');

    // For Specification 
    Route::get('specifications', [MasterController::class, 'viewSpecification'])->name('view_specification');
    Route::match(['get', 'post'], 'create-specification', [MasterController::class, 'createSpecification'])->name('create_specification');
    Route::match(['get', 'post'], 'update-specification/{id}', [MasterController::class, 'updateSpecification'])->name('update_specification');

    // For Custom 
    Route::get('customs', [MasterController::class, 'viewCustom'])->name('view_custom');
    Route::match(['get', 'post'], 'create-custom', [MasterController::class, 'createCustom'])->name('create_custom');
    Route::match(['get', 'post'], 'update-custom/{id}', [MasterController::class, 'updateCustom'])->name('update_custom');

    //Sample Registration
    Route::match(['get', 'post'], 'sample-registration', [RegistrationController::class, 'preRegistration'])->name('register_sample');
    Route::get('registered-samples', [RegistrationController::class, 'viewRegSamples'])->name('view_registered_samples');
    Route::post('samples/{id}/send-payment-link', [RegistrationController::class, 'sendSamplePaymentLink'])->name('samples.send_payment_link');

    // Blank Registration
    Route::match(['get', 'post'], 'blank-registration', [RegistrationController::class, 'blankRegistration'])->name('blank_registration');

    // Customs SWIFT Inward & Dual-Bucket Test Mapping
    Route::get('customs/inward', [CustomsInwardController::class, 'index'])->name('customs.inward');
    Route::post('customs/search', [CustomsInwardController::class, 'searchBeOrArn'])->name('customs.search');
    Route::get('customs/search-tests', [CustomsInwardController::class, 'searchLimsTests'])->name('customs.search_tests');
    Route::post('customs/register', [CustomsInwardController::class, 'registerSample'])->name('customs.register');
    Route::post('customs/raise-query', [CustomsInwardController::class, 'raiseSwiftQuery'])->name('customs.query');
    Route::get('customs/payment-preview', [CustomsInwardController::class, 'getPaymentPreview'])->name('customs.payment_preview');
    Route::post('customs/push-payment', [CustomsInwardController::class, 'pushPaymentRequest'])->name('customs.push_payment');
    Route::post('customs/push-report', [CustomsInwardController::class, 'pushTestReport'])->name('customs.push_report');
    Route::get('customs/invoice-preview', [CustomsInwardController::class, 'getInvoicePreview'])->name('customs.invoice_preview');
    Route::post('customs/push-invoice', [CustomsInwardController::class, 'pushInvoice'])->name('customs.push_invoice');
    Route::get('customs/query-replies', [CustomsInwardController::class, 'viewQueryReplies'])->name('customs.query_replies');
    Route::get('customs/docs', [CustomsInwardController::class, 'viewSupportingDocs'])->name('customs.docs');
    Route::get('customs/docs/download/{id}', [CustomsInwardController::class, 'downloadSupportingDoc'])->name('customs.docs.download');
    Route::post('customs/reconcile', [CustomsInwardController::class, 'swiftReconcile'])->name('customs.reconcile');
    Route::get('customs/queue', [CustomsInwardController::class, 'customsQueue'])->name('customs.queue');

    // ISO/IEC 17025 Clause 7.1 Contract Review Routes (Lab In-Charge / Technical Manager)
    Route::get('contract-reviews', [ContractReviewController::class, 'index'])->name('view_contract_reviews');
    Route::get('contract-reviews/{id}/show', [ContractReviewController::class, 'show'])->name('show_contract');
    Route::get('show-contract/{id}', [ContractReviewController::class, 'show']); // Alias
    Route::match(['get', 'post'], 'contract-reviews/{id}/edit', [ContractReviewController::class, 'edit'])->name('edit_contract_details');
    Route::match(['get', 'post'], 'edit-contract-details/{id}', [ContractReviewController::class, 'edit']); // Alias
    Route::put('contract-reviews/{id}/update', [ContractReviewController::class, 'update'])->name('update_contract_details');
    Route::match(['post', 'delete'], 'contract-reviews/{id}/delete', [ContractReviewController::class, 'destroy'])->name('delete_details');
    Route::match(['post', 'delete'], 'delete-details/{id}', [ContractReviewController::class, 'destroy']); // Alias
    Route::post('contract-reviews/{id}/decision', [ContractReviewController::class, 'updateDecision'])->name('contract_review_decision');
    Route::get('contract-reviews/{id}/print', [ContractReviewController::class, 'printReview'])->name('print_contract_review');
    Route::get('contract-reviews-ajax/standards', [ContractReviewController::class, 'getStandardsByTest'])->name('contract_standards_by_test');
    Route::get('contract-reviews-ajax/tests', [ContractReviewController::class, 'getTestsByGroup'])->name('contract_tests_by_group');

    // Invoice Registration
    Route::get('/samples/{id}/invoicedetails', [InvoiceController::class, 'showInvoiceDetails'])->name('view_invoice');
    Route::get('/customer/{id}/invoicedetails', [InvoiceController::class, 'showAllInvoiceDetails'])->name('view_all_invoice');
    Route::get('/generate-combined-invoice', [InvoiceController::class, 'generateCombinedInvoice'])->name('generate_combined_invoice');



    // Sample detail routes 
    Route::get('/samples/{id}/details', [RegistrationController::class, 'showSampleDetails'])->name('view_registration_pdf');
    Route::get('/samples/{id}/print', [RegistrationController::class, 'printSampleDetails'])->name('print_sample_acknowledgement');
    Route::post('/samples/upgrade', [RegistrationController::class, 'upgradeToTatkal'])->name('upgrade_to_tatkal');
    Route::post('/samples/dispatch', [RegistrationController::class, 'dispatchSample'])->name('dispatch_sample');

    // aLLOTTMENT 
    Route::prefix('allotment')->group(function () {
        Route::get('/dashboard', [AllottmentController::class, 'pendingAllotments'])->name('view_allottment');
        Route::get('/manage/{registrationId}', [AllottmentController::class, 'viewAllottment'])->name('show_allotment');

        Route::match(['get', 'post'], 'update-sample-tests/{id}', [AllottmentController::class, 'editSampleTests'])->name('edit_sample');
    });

    Route::get('sample-status-past-30-days', [SampleController::class, 'viewSampleStatus'])->name('view_sample_status_by_month');

    // Analyst Ruotes
    Route::prefix('analyst')->group(function () {
        Route::get('dashboard', [AnalystController::class, 'viewAnalystDashboard'])->name('view_analyst_dashboard');
        // Route::get('test/{id}', [AnalystController::class, 'viewTest'])->name('create_analysis');
        Route::get('update/{id}', [AnalystController::class, 'updateStatus'])->name('update_analysis');
        Route::get('bulk-update-status/{id}', [AnalystController::class, 'bulkUpdateStatus'])->name('bulk_update_analysis');
        Route::get('rejected-samples', [AnalystController::class, 'rejectedSamples'])->name('rejected_samples');
        Route::match(['get', 'post'], 'revise-test/{refId}', [AnalystController::class, 'reviseTest'])->name('revise_test');

        // Add this route to your existing routes
        Route::get('sample-tests/{sampleId}', [AnalystController::class, 'viewSampleTests'])->name('view_sample_tests');

        // Calendar Drilldown
        Route::post('get-date-samples', [AnalystController::class, 'getAnalystDateSamples'])->name('analyst_date_samples');
        Route::post('save-remark', [AnalystController::class, 'saveRemark'])->name('save_remark');
    });
    // ACM Routes
    Route::get('acm-view', [MasterController::class, 'viewACM'])->name('view_acm');
    Route::match(['get', 'post'], 'update-access-to-routes', [MasterController::class, 'updatePermission'])->name('update_acm');
    Route::get('search-role', [MasterController::class, 'searchRole'])->name('search_role');
    Route::post('get-menus', [MasterController::class, 'getMenusForRole'])->name('get_menus_acm');

    // Test Result Management Routes
    Route::prefix('test-results')->group(function () {
        // Main CRUD routes
        Route::get('view-test-results', [TestResultController::class, 'reporting'])->name('test_results');
        Route::post('/create-result-test', [TestResultController::class, 'createResult'])->name('create_test_result');
        Route::get('/show-result/{id}', [TestResultController::class, 'showSampleResult'])->name('show_sample_result');


        // Existing routes
        Route::get('generate-report/{id}', [TestResultController::class, 'generateReport'])->name('generate_report');
        Route::get('/test-reports/move-up/{id}/{index}', [TestResultController::class, 'moveTestUp'])->name('move_test_up');
        Route::get('/test-reports/move-down/{id}/{index}', [TestResultController::class, 'moveTestDown'])->name('move_test_down');

        // New routes for enhanced interface
        Route::post('/test-reports/{id}/update-order', [TestResultController::class, 'updateOrder'])->name('update_test_order');
        Route::post('/test-reports/{id}/reset-order', [TestResultController::class, 'resetOrder'])->name('reset_test_order');
        Route::get('/test-reports/{id}/preview', [TestResultController::class, 'previewReport'])->name('generate_report_preview');

        Route::get('/{id}/version/{versionNumber}', [TestResultController::class, 'viewVersion'])->name('view-version');
        Route::get('/{id}/compare', [TestResultController::class, 'compareVersions'])->name('compare-versions');

        // Audit Trail
        Route::get('/audit/trail', [TestResultController::class, 'audit'])->name('test_results_audit');
        Route::get('/audit', [TestResultController::class, 'audit'])->name('test-results.audit');

        // Formula & Raw Entry
        Route::get('/get-formula-details/{id}', [TestResultController::class, 'getFormulaDetails'])->name('get_formula_details');
        Route::post('/get-raw-entry', [TestResultController::class, 'getRawEntry'])->name('get_raw_entry');
        Route::post('/save-raw-entry', [TestResultController::class, 'saveRawEntry'])->name('save_raw_entry');
        Route::post('/update-test-standard', [TestResultController::class, 'updateTestStandard'])->name('update_test_standard');
    });
    Route::get('cumulative-reports', [CumulativeReportController::class, 'index'])->name('cumulative_reports');
    Route::match(['get', 'post'], 'cumulative-reports/preview', [CumulativeReportController::class, 'preview'])->name('show_cumulative_report');
    Route::post('cumulative-reports/generate', [CumulativeReportController::class, 'generate'])->name('generate_cumulative_report');

    Route::get('/template', [TestResultController::class, 'getTestTemplate'])->name('create_test_template');
    Route::post('/template', [TestResultController::class, 'createTestTemplate']);
    Route::post('/create-test-template', [TestResultController::class, 'createTestTemplate'])->name('store_test_template');

    Route::get('/get-districts', [MasterController::class, 'getDistricts'])->name('get_districts');
    Route::get('group-bysample', [MasterController::class, 'getGroups'])->name('get_groups');
    Route::get('test-bygroup', [MasterController::class, 'getTests'])->name('get_tests');
    Route::get('primarytest-bytest', [MasterController::class, 'getPrimaryTests'])->name('get_primary_tests');

    // Search routes for test creation
    Route::get('/search-standards', [MasterController::class, 'searchStandards'])->name('search_standards');
    Route::get('/search-primary-tests', [MasterController::class, 'searchPrimaryTests'])->name('search_primary_tests');
    Route::get('/search-secondary-tests', [MasterController::class, 'searchSecondaryTests'])->name('search_secondary_tests');

    // Create new item routes
    Route::post('/ajax/create-standard', [MasterController::class, 'createAjaxStandard'])->name('create_standard');
    Route::post('/ajax/create-primary-test', [MasterController::class, 'createAjaxPrimaryTest'])->name('create_primary_test');
    Route::post('/ajax/create-secondary-test', [MasterController::class, 'createAjaxSecondaryTest'])->name('create_secondary_test');

    // Routes for getting individual items by ID (needed for edit form)
    Route::get('/get-standard-by-id', [MasterController::class, 'getStandardsByIds'])->name('get_standards_by_ids');
    Route::get('/get-primary-test-by-id', [MasterController::class, 'getPrimaryTestById'])->name('get_primary_tests_by_ids');
    Route::get('/get-secondary-test-by-id', [MasterController::class, 'getSecondaryTestById'])->name('get_secondary_tests_by_ids');

    Route::get('/check-test-exists', [MasterController::class, 'checkTestExists'])->name('check_test_exists');
    Route::get('search-customers', [RegistrationController::class, 'searchCustomer'])->name('search_customer');
    Route::get('/search-test', [RegistrationController::class, 'searchTest'])->name('search_test');
    Route::get('/get-group-tests', [RegistrationController::class, 'getGroupTestsModal'])->name('get_group_tests_modal');
    Route::get('/get-standards-by-test', [RegistrationController::class, 'getStandardByTest'])->name('get_standards_by_test');


    // Get packages on the basis of test types 
    Route::get('/get-package-data', [RegistrationController::class, 'getPackages'])->name('get_packages');
    Route::get('/get-test-by-package', [RegistrationController::class, 'getTestByPackage'])->name('get_tests_by_package');


    // Dynamic search side bar
    Route::get('/recent-records', [SampleController::class, 'recentRecords'])->name('recent_records');
    Route::get('/today-stats', [SampleController::class, 'todayStats'])->name('today_stats');
    Route::get('/sample-details', [SampleController::class, 'getSampleDetails'])->name('get_sample_details');

    // End-to-End Sample History Journey Track
    Route::get('/sample-history/{identifier?}', [SampleTrackingController::class, 'showTrack'])->name('sample_history');
    Route::get('/track-sample/{trackerId}', [SampleTrackingController::class, 'showTrack'])->name('track_sample');
    Route::get('/search-tracker', [SampleTrackingController::class, 'showTrack'])->name('search_tracker');

    // Validation
    Route::post('/validate-field', [ValidationController::class, 'checkField'])->name('validate_field');

    //  Create customer location 
    Route::post('add-location', [CustomerController::class, 'addLocation'])->name('create_customer_location');

    // Additional routes for allotment that needs to be under a middleware i had to fix it 
    // Allotment operations
    Route::post('/create', [AllottmentController::class, 'createAllottment'])->name('create_allotment');
    Route::post('/bulk-allot', [AllottmentController::class, 'allotTests'])->name('allot_tests');

    // Transfer operations
    Route::post('/transfer', [AllottmentController::class, 'transferTests'])->name('transfer_tests');
    Route::post('/accept-transfer', [AllottmentController::class, 'acceptTransferred'])->name('accept_transferred');

    // New Transfer Management Routes
    Route::get('/view-transferred-samples', [SampleTransferController::class, 'viewTransferredSamples'])->name('view_transferred_samples');
    Route::post('/cancel-transfer', [SampleTransferController::class, 'cancelTransfer'])->name('cancel_transfer');
    Route::post('/pull-result', [SampleTransferController::class, 'pullResult'])->name('pull_result');
    Route::get('/download-remote-report/{id}', [SampleTransferController::class, 'downloadRemoteReport'])->name('download_remote_report');

    // Bulk allot Sample
    Route::post('bulk-allot-sample', [AllottmentController::class, 'bulkAllotSamples'])->name('bulk_allot_sample');
    // Quick Allotment 
    Route::post('quick-allot-sample', [AllottmentController::class, 'quickAllotSample'])->name('quick_allot_sample');
    // Bluck Sample Transfer
    Route::post('bulk-transfer-sample', [AllottmentController::class, 'bulkTransferSamples'])->name('bulk_sample_transfer');
    // Quick Transfer Sample
    Route::post('quick-transfer-sample', [AllottmentController::class, 'quickTransferSample'])->name('quick_sample_transfer');
    // Search and allot test from all samples
    Route::post('/get-test-samples-allotment', [AllottmentController::class, 'getTestSamplesForAllotment'])->name('get_test_samples_allotment');
    // Route::post('/search-tests-allotment', [AllottmentController::class, 'searchTestsForAllotment'])->name('search_tests_allotment');
    Route::post('/allot-specific-tests', [AllottmentController::class, 'allotSpecificTests'])->name('allot_specific_tests');
    Route::post('/get-analyst-test-details', [AllottmentController::class, 'getAnalystTestDetails'])->name('get_analyst_test_details');
    // Additional operations
    Route::post('/reassign', [AllottmentController::class, 'reassignTest'])->name('reassign');
    Route::post('/revert-allotment', [AllottmentController::class, 'revertAllotment'])->name('revert_allotment');
    Route::post('/bulk-revert-allotment', [AllottmentController::class, 'bulkRevertAllotment'])->name('bulk_revert_allotment');
    Route::get('/search-sample-for-allotment', [AllottmentController::class, 'searchSampleForAllotment'])->name('search_sample_for_allotment');
    Route::get('/history/{testId}', [AllottmentController::class, 'getAllotmentHistory'])->name('history');

    // Manuscript
    Route::get('/manuscripts', [MasterController::class, 'viewManuscript'])->name('view_manuscripts');
    Route::post('/manuscripts/import', [MasterController::class, 'manuscriptImport'])->name('manuscripts_import');
    Route::get('/get-manuscripts', [MasterController::class, 'getManuscripts'])->name('get_manuscripts');
    Route::get('/get-test-standards', [MasterController::class, 'getTestStandards'])->name('get_test_standards');
    Route::match(['get', 'post'], 'create/manuscripts', [MasterController::class, 'createManuscript'])->name('create_manuscript');
    Route::get('/manuscripts/{id}/view', [MasterController::class, 'showManuscript'])->name('show_manuscript');
    Route::get('/manuscripts/{id}/edit', [MasterController::class, 'editManuscript'])->name('edit_manuscript');
    Route::post('/manuscripts/{id}/update', [MasterController::class, 'updateManuscript'])->name('update_manuscript');
    Route::get('manuscript-template/{id}', [TestResultController::class, 'templateTestResult'])->name('template_manuscript');
    Route::get('manuscript-dd-template/{id}', [TestResultController::class, 'templateManuscript'])->name('manuscript_template');
    Route::get('manuscript-download/{id}', [TestResultController::class, 'downloadManuscript'])->name('download_manuscript');
    Route::get('manuscript-file/{filename}', [TestResultController::class, 'serveManuscriptFile'])->name('serve_manuscript_file');
    Route::get('completed-tests', [TestResultController::class, 'viewCompletedTests'])->name('view_completed_camples');
    Route::post('/test-result/upload/{id}', [TestResultController::class, 'uploadDocument'])->name('testresult_upload');

    // Test Remarks Library
    Route::get('/get-remark-suggestions', [TestResultController::class, 'getRemarkSuggestions'])->name('get_remark_suggestions');
    Route::post('/save-remark-library', [TestResultController::class, 'saveRemarkToLibrary'])->name('save_remark_library');
    Route::post('/save-remark-to-library', [TestResultController::class, 'saveRemarkToLibrary'])->name('save_remark_to_library');

    // Transferred samples from other regional offices 
    Route::get('accept-pending-samples', [SampleController::class, 'viewPedingSmples'])->name('view_regional_samples');
    Route::post('accept-pending-transfer-sample/{id}', [SampleController::class, 'acceptTransferdSample'])->name('accept_sample');

    // Verification Routes
    Route::get('view-result-verification', [VerificationController::class, 'viewVerification'])->name('view_result_verification');
    Route::match(['get', 'post'], 'verify-result/{id}', [VerificationController::class, 'verifyResult'])->name('verify_result');

    // Chain of Custody & Clarification Routes
    Route::post('sample-custody/send-back', [CustodyController::class, 'sendBack'])->name('sample.custody.send_back');
    Route::post('sample-custody/forward', [CustodyController::class, 'forward'])->name('sample.custody.forward');
    Route::get('sample-custody/timeline/{sampleId}', [CustodyController::class, 'timeline'])->name('sample.custody.timeline');



    Route::get('view-support', [FrontController::class, 'viewSupport'])->name('view_support');

    // Two-Factor Authentication (Profile)
    Route::prefix('profile/2fa')->name('profile.2fa.')->group(function () {
        Route::get('/', [TwoFactorController::class, 'index'])->name('index');
        Route::get('/setup-google', [TwoFactorController::class, 'setupGoogle'])->name('setup_google');
        Route::post('/setup-google', [TwoFactorController::class, 'confirmGoogle'])->name('confirm_google');
        Route::get('/setup-email', [TwoFactorController::class, 'setupEmail'])->name('setup_email');
        Route::post('/send-email-code', [TwoFactorController::class, 'sendEmailCode'])->name('send_email_code');
        Route::post('/setup-email', [TwoFactorController::class, 'confirmEmail'])->name('confirm_email');
        Route::get('/setup-mobile', [TwoFactorController::class, 'setupMobile'])->name('setup_mobile');
        Route::post('/send-mobile-code', [TwoFactorController::class, 'sendMobileCode'])->name('send_mobile_code');
        Route::post('/setup-mobile', [TwoFactorController::class, 'confirmMobile'])->name('confirm_mobile');
        Route::post('/disable', [TwoFactorController::class, 'disable'])->name('disable');
        Route::post('/regenerate-recovery-codes', [TwoFactorController::class, 'regenerateRecoveryCodes'])->name('regenerate_recovery_codes');
    });

    // Admin Profile Routes
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('profile', [AdminProfileController::class, 'show'])->name('profile');
        Route::post('profile/update', [AdminProfileController::class, 'updateProfile'])->name('profile.update');
        Route::post('profile/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password');
    });
});
Route::get('customer-wallet/{id}', [WalletController::class, 'viewWallet'])->name('view_wallet');

// Wallet Balance
Route::get('/wallet/balance', [WalletController::class, 'getBalance'])->name('wallet.balance');

// Wallet Transactions
Route::get('/wallet/transactions', [WalletController::class, 'transactions'])->name('wallet.transactions');

// Process Sample to Reporting
Route::post('/wallet/process-reporting', [WalletController::class, 'processToReporting'])->name('wallet.process.reporting');

// Download Statement
Route::get('/wallet/statement', [WalletController::class, 'downloadStatement'])->name('wallet.statement');

// PayU Payment Routes
Route::get('/payment/checkout', function () {
    return view('payments.payment');
})->name('payment.checkout');
$payuStatelessMiddleware = [
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
];

Route::post('/wallet/payu/initiate', [PayUController::class, 'initiateWalletTopup'])->name('wallet.payu.initiate');
Route::match(['get', 'post'], '/wallet/payu/response', [PayUController::class, 'handleWalletResponse'])
    ->withoutMiddleware($payuStatelessMiddleware)
    ->name('payment.payu.wallet.response');
Route::match(['get', 'post'], '/payment/payu/sample-response', [PayUController::class, 'handleSampleResponse'])
    ->withoutMiddleware($payuStatelessMiddleware)
    ->name('payment.payu.sample.response');
Route::get('/payment/payu/complete', [PayUController::class, 'completeRedirect'])->name('payment.payu.complete');
Route::get('/payment/link/{token}', [PayUController::class, 'showPaymentLink'])->name('payment.link.show');
Route::post('/payment/link/{token}/initiate', [PayUController::class, 'initiateLinkPayment'])->name('payment.link.initiate');
Route::post('/payment/payu/webhook', [PayUController::class, 'handleWebhook'])
    ->withoutMiddleware($payuStatelessMiddleware)
    ->name('payment.payu.webhook');

// Internal SWIFT Middleware -> LIMS Payment Hooks (API 2.17, 2.18 & PayGov)
Route::post('/api/v1/swift/payment/initiate-gst', [CustomsInwardController::class, 'swiftInitiateGstPayment'])
    ->withoutMiddleware($payuStatelessMiddleware);
Route::post('/api/v1/swift/payment/verify', [CustomsInwardController::class, 'swiftVerifyPayment'])
    ->withoutMiddleware($payuStatelessMiddleware);
Route::post('/api/v1/swift/payment/paygov-callback', [CustomsInwardController::class, 'swiftPayGovCallback'])
    ->withoutMiddleware($payuStatelessMiddleware);


Route::get('/get-all-samples-data', [AllottmentController::class, 'getAllSamplesData'])->name('get_all_samples_data');

Route::post('/dashboard/date-samples', [MasterController::class, 'getDateSamples'])
    ->name('dashboard.date.samples');

// Forgot Password Routes

Route::get('/forgot-password', [PasswordResetController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');

// ==============================================================
// Laboratory Resources & Compliance Management Module (Phase 1)
// ==============================================================
Route::prefix('equipment')->name('equipment.')->group(function () {
    Route::get('/', [EquipmentController::class, 'index'])->name('index');
    Route::post('/store', [EquipmentController::class, 'store'])->name('store');
    Route::get('/{id}', [EquipmentController::class, 'show'])->name('show');
    Route::post('/{id}/update', [EquipmentController::class, 'update'])->name('update');
});

Route::prefix('calibration')->name('calibration.')->group(function () {
    Route::get('/', [CalibrationController::class, 'index'])->name('index');
    Route::post('/store', [CalibrationController::class, 'store'])->name('store');
    Route::post('/{id}/review', [CalibrationController::class, 'review'])->name('review');
});

Route::prefix('chemicals')->name('chemicals.')->group(function () {
    Route::get('/', [ChemicalController::class, 'index'])->name('index');
    Route::post('/store', [ChemicalController::class, 'store'])->name('store');
    Route::post('/{id}/update', [ChemicalController::class, 'update'])->name('update');
});

Route::prefix('chemical-inventory')->name('chemical-inventory.')->group(function () {
    Route::get('/', [ChemicalInventoryController::class, 'index'])->name('index');
    Route::post('/receipt/store', [ChemicalInventoryController::class, 'storeReceipt'])->name('receipt.store');
    Route::post('/issue/store', [ChemicalInventoryController::class, 'storeIssue'])->name('issue.store');
});

Route::get('/chemical-transactions', [ChemicalInventoryController::class, 'transactions'])->name('chemical-transactions.index');

Route::prefix('solutions')->name('solutions.')->group(function () {
    Route::get('/', [SolutionController::class, 'index'])->name('index');
    Route::post('/store', [SolutionController::class, 'store'])->name('store');
});
