<?php

namespace App\Http\Controllers;

use App\Models\CustomField;
use App\Models\Employee;
use App\Models\PrimaryTest;
use App\Models\SampleRegistration;
use App\Models\SampleTest;
use App\Models\SecondaryTest;
use App\Models\Standard;
use App\Models\Test;
use App\Models\TestReport;
use App\Models\TestRemark;
use App\Models\TestResultAudit;
use App\Models\TestTemplate;
use App\Models\TestTemplateParameter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\TestResult;
use App\Models\Formula;
use App\Models\RawEntry;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Traits\HasManuscriptContent;
use App\Services\CustodyService;
use App\Models\SampleManuscript;
use App\Models\SampleCustodyLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Yajra\DataTables\Facades\DataTables;

class TestResultController extends Controller
{
    use HasManuscriptContent;

    public function reporting(Request $request)
    {
        // Base query with filters for 
        $query = TestResult::with('creator')
            ->whereIn('tr07_result_status', ['VERIFIED', 'REPORTED'])
            ->where('tr07_is_current', 'YES')
            ->active();

        // Restrict by RO if available
        if (Session::get('ro_id')) {
            $query->where('m04_ro_id', Session::get('ro_id'));
        }

        // Apply filters
        // if ($request->filled('status')) {
        //     $query->byStatus($request->status);
        // }

        if ($request->filled('date_from')) {
            $query->whereDate('tr07_test_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('tr07_test_date', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('m22_manuscript_id', 'like', "%{$search}%")
                    ->orWhere('m12_test_number', 'like', "%{$search}%")
                    ->orWhere('tr04_reference_id', 'like', "%{$search}%");
            });
        }

        $testResults = $query
            ->with('registration:tr04_reference_id,tr04_progress')
            ->select(
                'tr04_reference_id',
                DB::raw('MAX(tr07_test_date) as last_test_date'),
                DB::raw('MAX(tr07_result_status) as result_status'),
                DB::raw('MAX(created_at) as created_at'),
                DB::raw('COUNT(*) as total_tests')
            )
            ->groupBy('tr04_reference_id')
            ->orderByDesc('last_test_date')
            ->get();
        return view('test-results.view_test_results', compact('testResults'));
    }

    // public function templateTestResult(Request $request, $id)
    // {
    //     $route = '';
    //     // Get tests based on role
    //     if (Session::get('role') === 'Manager') {
    //         $sampleTests = SampleTest::with([
    //             'test',
    //             'test.standard',
    //             'registration',
    //             'registration.labSample',
    //             'allotedTo'
    //         ])->where('tr04_sample_registration_id', $id)->get();
    //         $route = 'back';
    //     } elseif (Session::get('role') === 'DEO') {
    //         $sampleTests = SampleTest::with([
    //             'test',
    //             'test.standard',
    //             'registration',
    //             'registration.labSample',
    //             'allotedTo'
    //         ])->where('tr05_status', 'COMPLETED')
    //             ->where('tr04_sample_registration_id', $id)->get();
    //         $route = 'view_completed_camples';
    //     } else {
    //         $sampleTests = SampleTest::with([
    //             'test',
    //             'test.standard',
    //             'registration',
    //             'registration.labSample',
    //             'allotedTo',
    //             'allotedBy'
    //         ])
    //             ->where('tr04_sample_registration_id', $id)
    //             ->where('m06_alloted_to', Session::get('user_id'))
    //             ->whereIn('tr05_status', ['ALLOTED', 'IN_PROGRESS', 'COMPLETED'])
    //             ->get();
    //         $route = 'view_analyst_dashboard';
    //     }

    //     $registrationId = $sampleTests->first()->registration->tr04_reference_id ?? null;

    //     // Check if results exist and are not in DRAFT or SUBMITTED status
    //     if ($registrationId) {
    //         $existingFinalResults = TestResult::where('tr04_reference_id', $registrationId)
    //             ->whereNotIn('tr07_result_status', ['DRAFT', 'SUBMITTED'])
    //             ->exists();

    //         $existingFinalCustomFields = CustomField::where('tr04_reference_id', $registrationId)
    //             ->whereNotIn('tr08_result_status', ['DRAFT', 'SUBMITTED'])
    //             ->exists();

    //         // If final results exist (not draft or submitted), redirect back
    //         if ($existingFinalResults || $existingFinalCustomFields) {
    //             Session::flash('type', 'warning');
    //             Session::flash('message', 'Test results have already been finalized and cannot be modified.');
    //             return to_route($route);
    //         }
    //     }

    //     // Fetch primary and secondary tests for each test
    //     foreach ($sampleTests as $sampleTest) {
    //         if ($sampleTest->test) {
    //             $test = $sampleTest->test;

    //             // Load primary tests
    //             if ($test->m16_primary_test_id) {
    //                 $primaryTestIds = explode(',', $test->m16_primary_test_id);
    //                 $primaryTests = PrimaryTest::whereIn('m16_primary_test_id', $primaryTestIds)->get();
    //                 $test->primaryTests = $primaryTests;

    //                 // Load secondary tests for each primary test
    //                 foreach ($primaryTests as $primaryTest) {
    //                     if ($test->m17_secondary_test_id) {
    //                         $secondaryTestIds = explode(',', $test->m17_secondary_test_id);
    //                         $secondaryTests = SecondaryTest::whereIn('m17_secondary_test_id', $secondaryTestIds)
    //                             ->where('m16_primary_test_id', $primaryTest->m16_primary_test_id)
    //                             ->get();
    //                         $primaryTest->secondaryTests = $secondaryTests;
    //                     }
    //                 }
    //             }
    //         }
    //     }

    //     // Fetch existing test results and custom fields (only DRAFT or SUBMITTED)
    //     $existingResults = collect();
    //     $existingCustomFields = collect();
    //     $testDate = null;
    //     $performanceDate = null;

    //     if ($registrationId) {
    //         $existingResults = TestResult::where('tr04_reference_id', $registrationId)
    //             ->whereIn('tr07_result_status', ['DRAFT', 'SUBMITTED'])
    //             ->get();

    //         $existingCustomFields = CustomField::where('tr04_reference_id', $registrationId)
    //             ->whereIn('tr08_result_status', ['DRAFT', 'SUBMITTED'])
    //             ->get();

    //         // Get dates from first result if exists
    //         if ($existingResults->isNotEmpty()) {
    //             $firstResult = $existingResults->first();
    //             $testDate = $firstResult->tr07_test_date ?? null;
    //             $performanceDate = $firstResult->tr07_performance_date ?? null;
    //         } elseif ($existingCustomFields->isNotEmpty()) {
    //             $firstCustomField = $existingCustomFields->first();
    //             $testDate = $firstCustomField->tr08_test_date ?? null;
    //             $performanceDate = $firstCustomField->tr08_performance_date ?? null;
    //         }
    //     }

    //     return view('testresult.result_template', compact(
    //         'sampleTests',
    //         'existingResults',
    //         'existingCustomFields',
    //         'testDate',
    //         'performanceDate'
    //     ));
    // }

    /**
     * Load secondary tests for a primary test, restricted to only those selected in the main test.
     */
    private function getSelectedSecondaryTestsForPrimary($test, $primaryTest)
    {
        $selectedSecondaryIds = !empty($test->m17_secondary_test_id)
            ? array_values(array_filter(array_map('trim', explode(',', (string)$test->m17_secondary_test_id))))
            : [];

        if (empty($selectedSecondaryIds)) {
            return collect();
        }

        $associations = [];
        if (!empty($test->m17_secondary_test_associations)) {
            $decoded = is_array($test->m17_secondary_test_associations)
                ? $test->m17_secondary_test_associations
                : json_decode($test->m17_secondary_test_associations, true);
            if (is_array($decoded) && !empty($decoded)) {
                $associations = $decoded;
            }
        }

        $secIdsForPrimary = [];
        if (!empty($associations)) {
            $secIdsForPrimary = collect($associations)
                ->filter(function ($a) use ($primaryTest, $selectedSecondaryIds) {
                    return (string)($a['primary_test_id'] ?? '') === (string)$primaryTest->m16_primary_test_id
                        && in_array((string)($a['secondary_test_id'] ?? ''), array_map('strval', $selectedSecondaryIds));
                })
                ->pluck('secondary_test_id')
                ->map(fn($id) => (string)$id)
                ->filter()
                ->unique()
                ->values()
                ->toArray();
        }

        if (!empty($secIdsForPrimary)) {
            return SecondaryTest::with('formula')
                ->whereIn('m17_secondary_test_id', $secIdsForPrimary)
                ->get();
        }

        // If associations exist, check if any selected secondary IDs were unassociated and belong to this primary test
        $associatedAnySecIds = !empty($associations)
            ? collect($associations)->pluck('secondary_test_id')->map(fn($id) => (string)$id)->toArray()
            : [];
        $unassociatedSecIds = array_diff(array_map('strval', $selectedSecondaryIds), $associatedAnySecIds);

        if (!empty($unassociatedSecIds)) {
            return SecondaryTest::with('formula')
                ->where('m16_primary_test_id', $primaryTest->m16_primary_test_id)
                ->whereIn('m17_secondary_test_id', $unassociatedSecIds)
                ->get();
        }

        if (empty($associations)) {
            return SecondaryTest::with('formula')
                ->where('m16_primary_test_id', $primaryTest->m16_primary_test_id)
                ->whereIn('m17_secondary_test_id', $selectedSecondaryIds)
                ->get();
        }

        return collect();
    }

    public function templateTestResult(Request $request, $id)
    {
        // If an Analyst accesses this route, redirect them to the Analyst manuscript result entry view
        if (Session::get('role') === 'Analyst') {
            return redirect()->route('manuscript_template', $id);
        }

        ini_set('memory_limit', '512M');
        $route = '';
        // Get tests based on role
        if (Session::get('role') === 'Manager') {
            $sampleTests = SampleTest::with([
                'test',
                'test.standard',
                'standard',
                'registration',
                'registration.labSample',
                'allotedTo'
            ])->where('tr04_sample_registration_id', $id)->get();
            $route = 'back';
        } elseif (Session::get('role') === 'DEO') {
            $sampleTests = SampleTest::with([
                'test',
                'test.formula',
                'test.standard',
                'standard',
                'registration',
                'registration.labSample',
                'allotedTo'
            ])->where('tr05_status', 'COMPLETED')
                ->where('tr04_sample_registration_id', $id)->get();
            $route = 'view_completed_camples';
        } else {
            $sampleTests = SampleTest::with([
                'test',
                'test.formula',
                'test.standard',
                'standard',
                'registration',
                'registration.labSample',
                'allotedTo',
                'allotedBy'
            ])
                ->where('tr04_sample_registration_id', $id)
                ->where('m06_alloted_to', Session::get('user_id'))
                ->whereIn('tr05_status', ['ALLOTED', 'IN_PROGRESS', 'COMPLETED'])
                ->get();
            $route = 'view_analyst_dashboard';
        }

        $registrationId = $sampleTests->first()?->registration?->tr04_reference_id ?? null;

        // Filter out tests that are already submitted/resulted
        if ($registrationId) {
            $completedTestNumbers = TestResult::where('tr04_reference_id', $registrationId)
                ->whereIn('tr07_result_status', ['SUBMITTED', 'RESULTED', 'REPORTED', 'FINALIZED', 'VERIFIED'])
                ->pluck('m12_test_number')
                ->map(fn($num) => (string)$num)
                ->toArray();

            $sampleTests = $sampleTests->filter(function ($sampleTest) use ($completedTestNumbers) {
                if (!$sampleTest->test) return false;
                return !in_array((string)$sampleTest->test->m12_test_number, $completedTestNumbers);
            })->values();
        }

        if ($sampleTests->isEmpty()) {
            Session::flash('swal_title', 'All Tests Completed');
            Session::flash('swal_icon', 'error');
            Session::flash('swal_message', 'All assigned tests for this sample have already been completed or submitted. No pending tests require result entry at this time.');
            return redirect()->back();
        }

        // Prepare test data with associated primary and secondary tests
        foreach ($sampleTests as $sampleTest) {
            if ($sampleTest->test) {
                $test = $sampleTest->test;

                // Load primary tests that are associated with this test
                if ($test->m16_primary_test_id) {
                    $primaryTestIds = explode(',', $test->m16_primary_test_id);
                    $primaryTests = PrimaryTest::with('formula')->whereIn('m16_primary_test_id', $primaryTestIds)->get();

                    // Filter primary tests based on sample registration's lab sample ID
                    if ($sampleTest->registration && $sampleTest->registration->m14_lab_sample_id) {
                        $labSampleId = $sampleTest->registration->m14_lab_sample_id;
                        $primaryTests = $primaryTests->filter(function ($primaryTest) use ($labSampleId) {
                            if (empty($primaryTest->m14_lab_sample_ids)) {
                                return true; // Applicable to all if empty
                            }
                            return in_array((string)$labSampleId, array_map('strval', $primaryTest->m14_lab_sample_ids ?? []));
                        })->values();
                    }

                    // Load secondary tests for each primary test (only those selected in the main test)
                    foreach ($primaryTests as $primaryTest) {
                        $secondaryTests = $this->getSelectedSecondaryTestsForPrimary($test, $primaryTest);
                        $primaryTest->setRelation('secondaryTests', $secondaryTests);
                    }

                    $test->setRelation('primaryTests', $primaryTests);
                }
            }
        }

        // Fetch existing test results and custom fields (only DRAFT or SUBMITTED)
        $existingResults = collect();
        $existingCustomFields = collect();
        $testDate = null;
        $performanceDate = null;

        if ($registrationId) {
            $sampleReg = $sampleTests->first()?->registration;
            if ($sampleReg) {
                $clarificationRemarks = collect();
                if (!empty($sampleReg->tr04_latest_clarification_remark)) {
                    $clarificationRemarks->push(trim($sampleReg->tr04_latest_clarification_remark));
                }
                $custodyRemarks = SampleCustodyLog::where('tr04_sample_registration_id', $sampleReg->tr04_sample_registration_id)
                    ->orWhere('tr04_reference_id', $registrationId)
                    ->pluck('clarification_remark')
                    ->map(fn($r) => trim($r))
                    ->filter();
                $clarificationRemarks = $clarificationRemarks->merge($custodyRemarks)->unique()->filter()->values();

                if ($clarificationRemarks->isNotEmpty()) {
                    // Sanitize any DRAFT test results that were corrupted by custody remarks
                    TestResult::where('tr04_reference_id', $registrationId)
                        ->whereIn('tr07_result_status', ['DRAFT'])
                        ->whereIn('tr07_remarks', $clarificationRemarks->toArray())
                        ->update(['tr07_remarks' => null]);

                    CustomField::where('tr04_reference_id', $registrationId)
                        ->whereIn('tr08_result_status', ['DRAFT'])
                        ->whereIn('tr08_remarks', $clarificationRemarks->toArray())
                        ->update(['tr08_remarks' => null]);
                }
            }

            $existingResults = TestResult::where('tr04_reference_id', $registrationId)
                ->whereIn('tr07_result_status', ['DRAFT', 'SUBMITTED', 'RESULTED'])
                ->get();

            $existingCustomFields = CustomField::where('tr04_reference_id', $registrationId)
                ->whereIn('tr08_result_status', ['DRAFT', 'SUBMITTED', 'RESULTED'])
                ->get();

            // Get dates from first result if exists
            if ($existingResults->isNotEmpty()) {
                $firstResult = $existingResults->first();
                $testDate = $firstResult->tr07_test_date ?? null;
                $performanceDate = $firstResult->tr07_performance_date ?? null;
            } elseif ($existingCustomFields->isNotEmpty()) {
                $firstCustomField = $existingCustomFields->first();
                $testDate = $firstCustomField->tr08_test_date ?? null;
                $performanceDate = $firstCustomField->tr08_performance_date ?? null;
            }
        }

        SampleManuscript::ensureManuscriptSchemaExists();
        SampleTest::ensureStandardColumnSupportsMultiple();
        $sampleManuscripts = SampleManuscript::where('tr04_sample_registration_id', $sampleTests->first()?->tr04_sample_registration_id)
            ->where('is_current', 1)
            ->orderBy('m06_analyst_id')
            ->orderBy('page_number')
            ->orderBy('tr11_manuscript_id')
            ->get();

        $allStandards = Standard::where('m15_status', 'ACTIVE')->orderBy('m15_method')->get();

        return view('testresult.result_template', compact(
            'sampleTests',
            'registrationId',
            'existingResults',
            'existingCustomFields',
            'testDate',
            'performanceDate',
            'sampleManuscripts',
            'allStandards'
        ));
    }
    public function templateManuscript(Request $request, $id)
    {
        // If a DEO accesses this route, redirect them to the DEO result entry view
        if (Session::get('role') === 'DEO') {
            return redirect()->route('template_manuscript', $id);
        }

        // Get manuscripts based on role
        if (Session::get('role') === 'Manager') {
            $manuscripts = SampleTest::with([
                'test',
                'manuscript',
                'standard',
                'registration',
                'registration.labSample',
                'allotedTo'
            ])->where('tr04_sample_registration_id', $id)->get();
        } elseif (Session::get('role') === 'DEO') {
            $manuscripts = SampleTest::with([
                'test',
                'manuscript',
                'standard',
                'registration',
                'registration.labSample',
                'allotedTo'
            ])->where('tr05_status', 'COMPLETED')
                ->where('tr04_sample_registration_id', $id)->get();
        } else {
            $manuscripts = SampleTest::with([
                'test',
                'manuscript',
                'standard',
                'registration',
                'registration.labSample',
                'allotedTo',
                'allotedBy'
            ])
                ->where('tr04_sample_registration_id', $id)
                ->where('m06_alloted_to', Session::get('user_id'))
                ->whereIn('tr05_status', ['ALLOTED', 'IN_PROGRESS', 'COMPLETED'])
                ->get();
        }
        $registrationId = $manuscripts->first()?->registration?->tr04_reference_id ?? null;

        // Filter out tests that are already submitted/resulted
        if ($registrationId) {
            $completedTestNumbers = TestResult::where('tr04_reference_id', $registrationId)
                ->whereIn('tr07_result_status', ['SUBMITTED', 'RESULTED', 'REPORTED', 'FINALIZED', 'VERIFIED'])
                ->pluck('m12_test_number')
                ->map(fn($num) => (string)$num)
                ->toArray();

            $manuscripts = $manuscripts->filter(function ($manuscript) use ($completedTestNumbers) {
                return !in_array((string)$manuscript->test?->m12_test_number, $completedTestNumbers);
            })->values();
        }

        if ($manuscripts->isEmpty()) {
            Session::flash('swal_title', 'All Tests Completed');
            Session::flash('swal_icon', 'error');
            Session::flash('swal_message', 'All assigned tests for this sample registration have already been completed or submitted. No pending tests require result entry at this time.');
            return redirect()->back();
        }

        // Attach corresponding manuscript template content based on standard ID
        foreach ($manuscripts as $manuscript) {
            $applicableTemplate = \App\Models\Manuscript::where('m12_test_number', $manuscript->m12_test_number)
                ->where('m22_status', 'ACTIVE')
                ->get()
                ->first(function ($t) use ($manuscript) {
                    if (!$t->m15_standard_ids) return true; // generic template for all standards
                    $standardIdsArray = explode(',', $t->m15_standard_ids);
                    return in_array((string)$manuscript->m15_standard_id, $standardIdsArray);
                });

            $manuscript->m22_content = $applicableTemplate ? $applicableTemplate->m22_content : '';

            // Load primary and secondary tests for results entry (same logic as result template)
            if ($manuscript->test) {
                $test = $manuscript->test;
                if ($test->m16_primary_test_id) {
                    $primaryTestIds = explode(',', $test->m16_primary_test_id);
                    $primaryTests = PrimaryTest::with('formula')->whereIn('m16_primary_test_id', $primaryTestIds)->get();

                    // Filter primary tests based on sample registration's lab sample ID
                    if ($manuscript->registration && $manuscript->registration->m14_lab_sample_id) {
                        $labSampleId = $manuscript->registration->m14_lab_sample_id;
                        $primaryTests = $primaryTests->filter(function ($primaryTest) use ($labSampleId) {
                            if (empty($primaryTest->m14_lab_sample_ids)) {
                                return true; // Applicable to all if empty
                            }
                            return in_array((string)$labSampleId, array_map('strval', $primaryTest->m14_lab_sample_ids ?? []));
                        })->values();
                    }

                    // Load secondary tests for each primary test (only those selected in the main test)
                    foreach ($primaryTests as $primaryTest) {
                        $secondaryTests = $this->getSelectedSecondaryTestsForPrimary($test, $primaryTest);
                        $primaryTest->setRelation('secondaryTests', $secondaryTests);
                    }
                    $test->setRelation('primaryTests', $primaryTests);
                }
            }
        }

        $testDate = null;
        $performanceDate = null;

        if ($registrationId) {
            $existingResults = TestResult::where('tr04_reference_id', $registrationId)
                ->whereIn('tr07_result_status', ['DRAFT', 'SUBMITTED'])
                ->get();

            // Get dates from first result if exists
            if ($existingResults->isNotEmpty()) {
                $firstResult = $existingResults->first();
                $testDate = $firstResult->tr07_test_date ?? null;
                $performanceDate = $firstResult->tr07_performance_date ?? null;
            }

            // Fetch existing custom fields
            $customFields = \App\Models\CustomField::where('tr04_reference_id', $registrationId)
                ->whereIn('tr08_result_status', ['DRAFT', 'SUBMITTED'])
                ->get();
        } else {
            $existingResults = collect();
            $customFields = collect();
        }
        return view('manuscript.template_manuscript', compact(
            'manuscripts',
            'existingResults',
            'customFields',
            'testDate',
            'performanceDate'
        ));
    }

    public function uploadDocument(Request $request, $id)
    {
        @ini_set('upload_max_filesize', '64M');
        @ini_set('post_max_size', '64M');
        @ini_set('memory_limit', '512M');
        @ini_set('max_execution_time', '300');

        try {
            SampleManuscript::ensureManuscriptSchemaExists();

            // Collect all incoming files (supporting both result_files[] and result_file)
            $uploadedFiles = [];
            if ($request->hasFile('result_files')) {
                $raw = $request->file('result_files');
                $uploadedFiles = is_array($raw) ? $raw : [$raw];
            } elseif ($request->hasFile('result_file')) {
                $raw = $request->file('result_file');
                $uploadedFiles = is_array($raw) ? $raw : [$raw];
            }

            if (empty($uploadedFiles)) {
                $maxUpload = ini_get('upload_max_filesize') ?: '64M';
                $maxPost = ini_get('post_max_size') ?: '64M';
                $errorMessage = 'No file was received. Please select at least one document or photo to upload.';

                $rawFiles = $_FILES['result_file'] ?? ($_FILES['result_files'] ?? null);
                $errorCode = null;
                if ($rawFiles && isset($rawFiles['error'])) {
                    $errorCode = is_array($rawFiles['error']) ? ($rawFiles['error'][0] ?? null) : $rawFiles['error'];
                }

                $contentLength = (int) ($request->server('CONTENT_LENGTH') ?? 0);
                if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
                    $errorMessage = "The uploaded file exceeds the server upload limit ({$maxUpload}). Please compress the file or contact administrator.";
                } elseif ($contentLength > 0 && empty($_POST) && empty($_FILES)) {
                    $errorMessage = "The total upload payload exceeds post_max_size ({$maxPost}). Please compress the file before uploading.";
                } elseif ($errorCode === UPLOAD_ERR_PARTIAL) {
                    $errorMessage = 'The file was only partially uploaded. Please check your connection and try again.';
                }

                Session::flash('swal_icon', 'error');
                Session::flash('swal_title', 'Upload Failed');
                Session::flash('swal_message', $errorMessage);
                return back();
            }

            // Find registration by reference ID or registration ID
            $registration = SampleRegistration::with(['sampleTests.allotedTo', 'sampleTests.test'])
                ->where('tr04_reference_id', $id)
                ->orWhere('tr04_sample_registration_id', $id)
                ->first();

            if (!$registration) {
                Session::flash('swal_icon', 'error');
                Session::flash('swal_title', 'Not Found');
                Session::flash('swal_message', 'Sample registration not found.');
                return back();
            }

            $refId = $registration->tr04_reference_id;
            $currentUserId = Session::get('user_id');
            $currentRole = Session::get('role') ?? 'Analyst';

            // Determine Target Analyst & Associated Tests
            $targetAnalystId = $request->input('analyst_id');
            if (!$targetAnalystId && $currentRole === 'Analyst') {
                $targetAnalystId = $currentUserId;
            }

            // Filter relevant tests allotted to this analyst
            $relevantTests = collect();
            if ($targetAnalystId) {
                $relevantTests = $registration->sampleTests->where('m06_alloted_to', $targetAnalystId);
            }

            if ($relevantTests->isEmpty()) {
                $relevantTests = $registration->sampleTests;
            }

            $targetAnalystName = null;
            if ($targetAnalystId) {
                $emp = \App\Models\Employee::find($targetAnalystId);
                $targetAnalystName = $emp?->m06_name;
            }
            if (!$targetAnalystName) {
                $targetAnalystName = $relevantTests->first()?->allotedTo?->m06_name ?? ($currentRole === 'DEO' ? 'DEO Entry' : 'Analyst');
            }

            $testIds = $relevantTests->pluck('m12_test_id')->filter()->unique()->implode(',');
            $testNames = $relevantTests->map(fn($st) => $st->test?->m12_name)->filter()->unique()->implode(', ');

            $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx'];
            $totalPages = count($uploadedFiles);
            $savedFileNames = [];
            $savedImagePaths = [];
            $allImages = true;

            $storageDir = storage_path('app/public/test_results');
            $publicDir = public_path('storage/test_results');
            if (!is_dir($storageDir)) @mkdir($storageDir, 0755, true);
            if (!is_dir($publicDir)) @mkdir($publicDir, 0755, true);

            // Supersede any older manuscript uploads for this registration and analyst
            // so only the newest upload batch is active in verification, review, and reporting
            SampleManuscript::where('tr04_sample_registration_id', $registration->tr04_sample_registration_id)
                ->when($targetAnalystId, function ($query) use ($targetAnalystId) {
                    $query->where(function ($q) use ($targetAnalystId) {
                        $q->where('m06_analyst_id', $targetAnalystId)
                          ->orWhereNull('m06_analyst_id');
                    });
                })
                ->update(['is_current' => 0]);

            foreach ($uploadedFiles as $index => $file) {
                if (!$file->isValid()) {
                    continue;
                }

                $originalExtension = strtolower($file->getClientOriginalExtension());
                if (!in_array($originalExtension, $allowedExtensions)) {
                    continue;
                }

                $pageNumber = $index + 1;
                $isImg = in_array($originalExtension, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
                $isPdf = $originalExtension === 'pdf';
                $fileType = $isImg ? 'image' : ($isPdf ? 'pdf' : 'other');

                if (!$isImg) {
                    $allImages = false;
                }

                $analystSlug = $targetAnalystId ? '_analyst' . $targetAnalystId : '';
                $pageSlug = $totalPages > 1 ? '_pg' . $pageNumber : '';
                $targetExt = ($isImg && $originalExtension === 'png') ? 'jpg' : $originalExtension;
                $fileName = 'manuscript_' . $refId . $analystSlug . $pageSlug . '_' . now()->timestamp . '_' . $pageNumber . '.' . $targetExt;

                $fullStoragePath = $storageDir . '/' . $fileName;
                $fullPublicPath = $publicDir . '/' . $fileName;

                if ($isImg) {
                    $this->compressAndSaveImage($file, $fullStoragePath, 80);
                    $savedImagePaths[] = $fullStoragePath;
                } else {
                    $file->storeAs('test_results', $fileName, 'public');
                }

                // Sync copy to public directory for direct asset serving
                if (file_exists($fullStoragePath) && is_dir($publicDir)) {
                    @copy($fullStoragePath, $fullPublicPath);
                }

                $fileSize = file_exists($fullStoragePath) ? filesize($fullStoragePath) : $file->getSize();
                $savedFileNames[] = $fileName;

                // Create individual page record in tr11_sample_manuscripts
                SampleManuscript::create([
                    'tr04_sample_registration_id' => $registration->tr04_sample_registration_id,
                    'tr04_reference_id'           => $refId,
                    'm06_analyst_id'              => $targetAnalystId,
                    'analyst_name'                => $targetAnalystName,
                    'm12_test_ids'                => $testIds,
                    'test_names'                  => $testNames,
                    'file_path'                   => $fileName,
                    'original_name'               => $file->getClientOriginalName(),
                    'page_number'                 => $pageNumber,
                    'total_pages'                 => $totalPages,
                    'is_current'                  => 1,
                    'file_type'                   => $fileType,
                    'file_size'                   => $fileSize,
                    'uploaded_by'                 => $currentUserId,
                    'uploader_role'               => $currentRole,
                    'remarks'                     => $request->input('remarks'),
                ]);
            }

            if (empty($savedFileNames)) {
                Session::flash('swal_icon', 'error');
                Session::flash('swal_title', 'Upload Failed');
                Session::flash('swal_message', 'No valid files could be processed. Allowed types: JPG, PNG, WEBP, PDF.');
                return back();
            }

            // If multiple images were uploaded, create an optional combined multi-page PDF
            if ($totalPages > 1 && $allImages && !empty($savedImagePaths)) {
                try {
                    $html = '<html><head><style>@page { margin: 0; size: A4 portrait; } body { margin: 0; padding: 0; background: #fff; text-align: center; } .page { page-break-after: always; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; } img { max-width: 98%; max-height: 98%; object-fit: contain; }</style></head><body>';
                    foreach ($savedImagePaths as $imgPath) {
                        if (file_exists($imgPath)) {
                            $base64 = base64_encode(file_get_contents($imgPath));
                            $html .= '<div class="page"><img src="data:image/jpeg;base64,' . $base64 . '"></div>';
                        }
                    }
                    $html .= '</body></html>';

                    $pdf = Pdf::loadHTML($html)->setPaper('a4', 'portrait');
                    $combinedFileName = 'manuscript_' . $refId . $analystSlug . '_combined_' . now()->timestamp . '.pdf';
                    $combinedStoragePath = $storageDir . '/' . $combinedFileName;
                    $pdf->save($combinedStoragePath);

                    if (is_dir($publicDir)) {
                        @copy($combinedStoragePath, $publicDir . '/' . $combinedFileName);
                    }

                    // Register combined PDF in manuscripts table
                    SampleManuscript::create([
                        'tr04_sample_registration_id' => $registration->tr04_sample_registration_id,
                        'tr04_reference_id'           => $refId,
                        'm06_analyst_id'              => $targetAnalystId,
                        'analyst_name'                => $targetAnalystName,
                        'm12_test_ids'                => $testIds,
                        'test_names'                  => $testNames,
                        'file_path'                   => $combinedFileName,
                        'original_name'               => 'Combined_' . $totalPages . '_Pages.pdf',
                        'page_number'                 => 1,
                        'total_pages'                 => 1,
                        'is_current'                  => 1,
                        'file_type'                   => 'pdf',
                        'file_size'                   => file_exists($combinedStoragePath) ? filesize($combinedStoragePath) : null,
                        'uploaded_by'                 => $currentUserId,
                        'uploader_role'               => $currentRole,
                        'remarks'                     => 'Combined multi-page PDF for ' . $targetAnalystName,
                    ]);
                } catch (\Throwable $pdfEx) {
                    Log::warning('Combined PDF generation skipped: ' . $pdfEx->getMessage());
                }
            }

            // Update tr05_sample_tests with uploaded manuscript for the relevant tests
            $primaryFileName = $savedFileNames[0];
            $relevantTestPks = $relevantTests->pluck('tr05_sample_test_id')->toArray();
            if (!empty($relevantTestPks)) {
                SampleTest::whereIn('tr05_sample_test_id', $relevantTestPks)
                    ->update(['tr05_manuscript' => $primaryFileName]);
            }

            // Also keep tr04_manuscript on SampleRegistration updated for backwards compatibility
            $registration->update([
                'tr04_manuscript' => $primaryFileName,
            ]);

            $pageMsg = $totalPages > 1 ? " ({$totalPages} pages compressed & structured)" : ' (compressed & optimized)';
            Session::flash('type', 'success');
            Session::flash('message', "Manuscript for {$targetAnalystName} uploaded successfully{$pageMsg}.");
            Session::flash('swal_icon', 'success');
            Session::flash('swal_title', 'Uploaded Successfully');
            Session::flash('swal_message', "Manuscript sheet(s) for {$targetAnalystName} uploaded and attached to all allotted tests{$pageMsg}.");

            if ($request->filled('redirect_to_result')) {
                return redirect()->route('template_manuscript', $registration->tr04_sample_registration_id);
            }

            return back();
        } catch (\Exception $e) {
            Session::flash('swal_icon', 'error');
            Session::flash('swal_title', 'Upload Error');
            Session::flash('swal_message', 'Failed to upload document: ' . $e->getMessage());
            return back();
        }
    }

    /**
     * Compress and fix orientation of uploaded image file using PHP GD.
     * Downscales images larger than 1920x1920 to prevent bloat while maintaining laboratory sharpness.
     */
    private function compressAndSaveImage($file, string $destinationFullPath, int $quality = 80): bool
    {
        try {
            $sourcePath = $file->getRealPath();
            $ext = strtolower($file->getClientOriginalExtension());

            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                return copy($sourcePath, $destinationFullPath);
            }

            $image = null;
            if ($ext === 'png') {
                $image = @imagecreatefrompng($sourcePath);
            } elseif ($ext === 'webp') {
                $image = @imagecreatefromwebp($sourcePath);
            } elseif ($ext === 'gif') {
                $image = @imagecreatefromgif($sourcePath);
            } else {
                $image = @imagecreatefromjpeg($sourcePath);
            }

            if (!$image) {
                $image = @imagecreatefromstring(file_get_contents($sourcePath));
            }

            if (!$image) {
                return copy($sourcePath, $destinationFullPath);
            }

            // Auto-correct smartphone EXIF camera orientation
            if (function_exists('exif_read_data') && in_array($ext, ['jpg', 'jpeg'])) {
                try {
                    $exif = @exif_read_data($sourcePath);
                    if (!empty($exif['Orientation'])) {
                        switch ($exif['Orientation']) {
                            case 3:
                                $image = imagerotate($image, 180, 0);
                                break;
                            case 6:
                                $image = imagerotate($image, -90, 0);
                                break;
                            case 8:
                                $image = imagerotate($image, 90, 0);
                                break;
                        }
                    }
                } catch (\Throwable $exifEx) {
                    // Ignore EXIF errors
                }
            }

            $origWidth = imagesx($image);
            $origHeight = imagesy($image);
            $maxDimension = 1920;

            if ($origWidth > $maxDimension || $origHeight > $maxDimension) {
                if ($origWidth > $origHeight) {
                    $newWidth = $maxDimension;
                    $newHeight = (int)round(($origHeight / $origWidth) * $maxDimension);
                } else {
                    $newHeight = $maxDimension;
                    $newWidth = (int)round(($origWidth / $origHeight) * $maxDimension);
                }

                $resizedImage = imagecreatetruecolor($newWidth, $newHeight);
                if ($ext === 'png') {
                    imagealphablending($resizedImage, false);
                    imagesavealpha($resizedImage, true);
                }

                imagecopyresampled($resizedImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);
                imagedestroy($image);
                $image = $resizedImage;
            }

            $dir = dirname($destinationFullPath);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }

            // Save optimized JPEG format (saves up to 90% space on paper calculation scans)
            imagejpeg($image, $destinationFullPath, $quality);
            imagedestroy($image);
            return true;
        } catch (\Throwable $e) {
            Log::warning('Image compression fallback: ' . $e->getMessage());
            return copy($file->getRealPath(), $destinationFullPath);
        }
    }

    public function serveManuscriptFile($filename)
    {
        $safeName = basename($filename);
        $path = public_path('storage/test_results/' . $safeName);
        if (!file_exists($path)) {
            $path = storage_path('app/public/test_results/' . $safeName);
        }

        if (!file_exists($path)) {
            abort(404, 'Manuscript file not found.');
        }

        return response()->file($path);
    }

    public function downloadManuscript(Request $request, $id)
    {
        // Find registration by reference ID or registration ID
        $registration = SampleRegistration::with([
            'labSample',
            'ro',
            'sampleTests.test',
            'sampleTests.standard',
            'sampleTests.allotedTo',
            'sampleTests.allotedBy'
        ])
            ->where('tr04_sample_registration_id', $id)
            ->orWhere('tr04_reference_id', $id)
            ->firstOrFail();

        // Get RO Name
        $roName = 'MUMBAI';
        if ($registration->ro) {
            $roName = strtoupper(str_replace('RO ', '', $registration->ro->m04_name));
        } elseif (Session::has('ro_id')) {
            $ro = \App\Models\Ro::find(Session::get('ro_id'));
            if ($ro) {
                $roName = strtoupper(str_replace('RO ', '', $ro->m04_name));
            }
        }

        // Resolve sample characteristics
        $sampleCharacteristics = $registration->labSample->m14_name ?? 'Fabric';

        // Dates and names
        $allotmentDate = null;
        $testDate = null;
        $performanceDate = null;
        $analystName = null;
        $managerName = null;

        // Check existing test results for dates
        $existingResults = TestResult::where('tr04_reference_id', $registration->tr04_reference_id)->get();
        if ($existingResults->isNotEmpty()) {
            $firstResult = $existingResults->first();
            if ($firstResult->tr07_test_date) {
                $testDate = Carbon::parse($firstResult->tr07_test_date)->format('d F Y');
            }
            if ($firstResult->tr07_performance_date) {
                $performanceDate = Carbon::parse($firstResult->tr07_performance_date)->format('d F Y');
            }
        }

        // Get sample tests
        $sampleTests = $registration->sampleTests->sortBy('tr05_sample_test_id')->values();
        $uniqueSampleTests = $sampleTests->unique('m12_test_number')->values();

        if ($sampleTests->isNotEmpty()) {
            $firstSampleTest = $sampleTests->first();
            if ($firstSampleTest->tr05_alloted_at) {
                $allotmentDate = Carbon::parse($firstSampleTest->tr05_alloted_at)->format('d F Y');
            } elseif ($registration->created_at) {
                $allotmentDate = Carbon::parse($registration->created_at)->format('d F Y');
            }

            // Analyst name
            $allotedTo = $firstSampleTest->allotedTo;
            if ($allotedTo) {
                $analystName = $allotedTo->m06_name;
            }

            // Technical Manager name
            $allotedBy = $firstSampleTest->allotedBy;
            if ($allotedBy) {
                $managerName = $allotedBy->m06_name;
            } elseif (Session::get('role') === 'Manager') {
                $managerName = Session::get('name');
            }
        }

        // Build list of tests with Summernote manuscript or blank line
        $testsList = [];
        foreach ($uniqueSampleTests as $sampleTest) {
            $testName = $sampleTest->test->m12_name ?? 'Test';
            $standardMethod = $sampleTest->standard_method ?? ($sampleTest->standard->m15_method ?? '');

            // Check if existing result has manuscript content
            $existingResult = $existingResults->where('m12_test_number', $sampleTest->m12_test_number)
                ->whereNull('m16_primary_test_id')
                ->whereNull('m17_secondary_test_id')
                ->first();

            $content = $existingResult->tr07_manuscript_content ?? null;

            if (empty($content)) {
                $applicableTemplate = \App\Models\Manuscript::where('m12_test_number', $sampleTest->m12_test_number)
                    ->where('m22_status', 'ACTIVE')
                    ->get()
                    ->first(function ($t) use ($sampleTest) {
                        if (!$t->m15_standard_ids) return true;
                        $standardIdsArray = array_filter(array_map('trim', explode(',', $t->m15_standard_ids)));
                        $sampleStdIds = array_filter(array_map('trim', explode(',', (string)$sampleTest->m15_standard_id)));
                        return !empty(array_intersect($sampleStdIds, $standardIdsArray));
                    });

                $content = $applicableTemplate ? $applicableTemplate->m22_content : '';
            }

            // Check if manuscript has meaningful content
            $cleanContent = trim(strip_tags($content));
            $hasManuscript = !empty($cleanContent) || str_contains($content, '<img') || str_contains($content, '<table');

            // Resolve units
            $units = [];
            if (!empty($sampleTest->test->m12_unit)) {
                $units[] = $sampleTest->test->m12_unit;
            }
            if (!empty($sampleTest->test->m16_primary_test_id)) {
                $primaryIds = explode(',', $sampleTest->test->m16_primary_test_id);
                $primaries = PrimaryTest::whereIn('m16_primary_test_id', $primaryIds)->get();
                foreach ($primaries as $pt) {
                    if (!empty($pt->m16_unit) && !in_array($pt->m16_unit, $units)) {
                        $units[] = $pt->m16_unit;
                    }
                }
            }

            $testsList[] = [
                'test_number' => $sampleTest->m12_test_number,
                'test_name' => $testName,
                'standard_method' => $standardMethod,
                'manuscript_content' => $hasManuscript ? $content : null,
                'units' => implode('   ', $units),
            ];
        }

        // Fallback to test_details if sampleTests table had no entries
        if (empty($testsList) && !empty($registration->test_details)) {
            foreach ($registration->test_details as $detail) {
                $test = $detail['test'] ?? null;
                $standard = $detail['standard'] ?? null;
                if (!$test) continue;

                $applicableTemplate = \App\Models\Manuscript::where('m12_test_number', $test->m12_test_number)
                    ->where('m22_status', 'ACTIVE')
                    ->first();

                $content = $applicableTemplate ? $applicableTemplate->m22_content : '';
                $cleanContent = trim(strip_tags($content));
                $hasManuscript = !empty($cleanContent) || str_contains($content, '<img') || str_contains($content, '<table');

                $units = [];
                if (!empty($test->m12_unit)) {
                    $units[] = $test->m12_unit;
                }

                $testsList[] = [
                    'test_number' => $test->m12_test_number,
                    'test_name' => $test->m12_name ?? 'Test',
                    'standard_method' => $standard->m15_method ?? '',
                    'manuscript_content' => $hasManuscript ? $content : null,
                    'units' => implode('   ', $units),
                ];
            }
        }

        $numberOfSamples = $registration->tr04_number_of_samples ?? '1';
        $sampleMark = $registration->tr04_sample_mark ?? '-';

        $pdf = Pdf::loadView('manuscript.manuscript_pdf', compact(
            'registration',
            'roName',
            'sampleCharacteristics',
            'allotmentDate',
            'testDate',
            'performanceDate',
            'analystName',
            'managerName',
            'numberOfSamples',
            'sampleMark',
            'testsList'
        ))->setPaper('A4', 'portrait');

        $pdf->setOptions(['isPhpEnabled' => true, 'isRemoteEnabled' => true]);

        $safeRef = preg_replace('/[^A-Za-z0-9_\-]/', '_', $registration->tr04_reference_id);
        $fileName = 'manuscript_' . $safeRef . '.pdf';
        return $pdf->stream($fileName);
    }


    // public function createResult(Request $request)
    // {
    //     $validated = $request->validate([
    //         'registration_id' => 'required|string',
    //         'test_date' => 'required|date',
    //         'performance_date' => 'required|date',
    //         'test_data' => 'nullable|array',
    //         'manuscript_data' => 'nullable|array',
    //         'remarks' => 'nullable|string',
    //         'action' => 'required|string|in:DRAFT,SUBMITTED,RESULTED'
    //     ]);
    //     DB::beginTransaction();
    //     try {
    //         // Handle test data (tests without manuscripts)
    //         if (!empty($request->test_data)) {
    //             foreach ($request->test_data as $test) {
    //                 // Check if result_id exists (updating)
    //                 if (!empty($test['result_id'])) {
    //                     TestResult::where('tr07_test_result_id', $test['result_id'])
    //                         ->update([
    //                             'tr07_result' => $test['result'],
    //                             'tr07_result_status' => $request->action,
    //                             'tr07_test_date' => $request->test_date,
    //                             'tr07_performance_date' => $request->performance_date,
    //                             'tr07_remarks' => $request->remarks,
    //                             'm06_updated_by' => Session::get('user_id') ?? -1,
    //                             'tr07_updated_at' => now(),
    //                         ]);
    //                 } else {
    //                     // Creating new result
    //                     TestResult::create([
    //                         'm04_ro_id' => Session::get('ro_id'),
    //                         'tr04_reference_id' => $request->registration_id,
    //                         'm12_test_number' => $test['test_id'],
    //                         'm22_manuscript_id' => null,
    //                         'tr07_result' => $test['result'],
    //                         'tr07_test_date' => $request->test_date,
    //                         'tr07_performance_date' => $request->performance_date,
    //                         'tr07_remarks' => $request->remarks,
    //                         'tr07_current_version' => 1,
    //                         'tr07_result_status' => $request->action,
    //                         'm06_created_by' => Session::get('user_id') ?? -1,
    //                         'tr07_created_at' => now(),
    //                     ]);
    //                 }
    //             }
    //         }

    //         // Handle manuscript data (tests with manuscripts)
    //         if (!empty($request->manuscript_data)) {
    //             foreach ($request->manuscript_data as $testIndex => $manuscripts) {
    //                 foreach ($manuscripts as $manuscript) {
    //                     // Check if result_id exists (updating)
    //                     if (!empty($manuscript['result_id'])) {
    //                         TestResult::where('tr07_test_result_id', $manuscript['result_id'])
    //                             ->update([
    //                                 'tr07_result' => $manuscript['result'],
    //                                 'tr07_result_status' => $request->action,
    //                                 'tr07_test_date' => $request->test_date,
    //                                 'tr07_performance_date' => $request->performance_date,
    //                                 'tr07_remarks' => $request->remarks,
    //                                 'm06_updated_by' => Session::get('user_id') ?? -1,
    //                                 'tr07_updated_at' => now(),
    //                             ]);
    //                     } else {
    //                         // Creating new result
    //                         TestResult::create([
    //                             'm04_ro_id' => Session::get('ro_id'),
    //                             'tr04_reference_id' => $request->registration_id,
    //                             'm12_test_number' => $manuscript['test_id'],
    //                             'm22_manuscript_id' => $manuscript['manuscript_id'],
    //                             'tr07_result' => $manuscript['result'],
    //                             'tr07_test_date' => $request->test_date,
    //                             'tr07_performance_date' => $request->performance_date,
    //                             'tr07_remarks' => $request->remarks,
    //                             'tr07_current_version' => 1,
    //                             'tr07_result_status' => $request->action,
    //                             'm06_created_by' => Session::get('user_id') ?? -1,
    //                             'tr07_created_at' => now(),
    //                         ]);
    //                     }
    //                 }
    //             }
    //         }
    //         DB::commit();
    //         $message = $request->action === 'DRAFT'
    //             ? 'Test results saved as draft successfully.'
    //             : 'Test results submitted successfully.';

    //         Session::flash('type', 'success');
    //         Session::flash('message', $message);
    //         return back();
    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         Log::error('Error saving test results: ' . $e->getMessage());
    //         Session::flash('type', 'error');
    //         Session::flash('message', 'Failed to save test results: ' . $e->getMessage());
    //         return back()->withInput();
    //     }
    // }


    public function createResult(Request $request)
    {
        Log::info('createResult Started. Payload:', $request->all());
        $processedTestIds = []; // Initialize array to track processed tests


        $minDate = now()->subDays(15)->format('Y-m-d');
        $today = now()->format('Y-m-d');

        $isDraft = ($request->action === 'DRAFT');

        $rules = [
            'registration_id' => 'required|string',
            'test_date' => $isDraft ? 'nullable|date' : 'required|date|after_or_equal:' . $minDate . '|before_or_equal:' . $today,
            'performance_date' => $isDraft ? 'nullable|date' : 'required|date|after_or_equal:' . $minDate . '|before_or_equal:' . $today,
            'results' => 'nullable|array',
            'manuscript_data' => 'nullable|array',
            'test_data' => 'nullable|array',
            'custom_fields' => 'nullable|array',
            'remarks' => 'nullable|string',
            'action' => 'required|string|in:DRAFT,SUBMITTED,RESULTED',
        ];

        if (!$isDraft) {
            // Nested validation for custom fields
            $rules['results.*.custom_fields.*.value'] = 'required_with:results.*.custom_fields.*.label';
            $rules['results.*.primary_tests.*.custom_fields.*.value'] = 'required_with:results.*.primary_tests.*.custom_fields.*.label';
            $rules['results.*.primary_tests.*.secondary_tests.*.custom_fields.*.value'] = 'required_with:results.*.primary_tests.*.secondary_tests.*.custom_fields.*.label';
            
            // For template_manuscript test_data and manuscript_data
            $rules['test_data.*.result'] = 'required_with:test_data.*.test_id';
            $rules['manuscript_data.*.*.result'] = 'required_with:manuscript_data.*.*.test_id';
        }

        $messages = [
            'test_date.before_or_equal' => 'Test Date cannot be in the future.',
            'test_date.after_or_equal' => 'Test Date cannot be older than 15 days.',
            'performance_date.before_or_equal' => 'Date of Performance of Tests cannot be in the future.',
            'performance_date.after_or_equal' => 'Date of Performance of Tests cannot be older than 15 days.',
            
            'results.*.custom_fields.*.value.required_with' => 'Custom field value cannot be empty.',
            'results.*.primary_tests.*.custom_fields.*.value.required_with' => 'Custom field value cannot be empty.',
            'results.*.primary_tests.*.secondary_tests.*.custom_fields.*.value.required_with' => 'Custom field value cannot be empty.',
            
            'test_data.*.result.required_with' => 'Test result value cannot be empty.',
            'manuscript_data.*.*.result.required_with' => 'Test result value cannot be empty.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        // Flexible validation supporting:
        // - Direct parent result only (with or without primary/secondary tests)
        // - Primary test results only (with or without secondary tests)
        // - Secondary test results under primary tests
        // - Custom fields at parent, primary, or secondary levels
        // - Manuscript or calculation test data
        // - Any composition / combination of the above
        if (!$isDraft) {
            $validator->after(function ($v) use ($request) {
                // Recursive helper to check if any custom field has a non-empty value
                $checkCustomFieldValues = function ($array) use (&$checkCustomFieldValues) {
                    if (!is_array($array)) return false;
                    foreach ($array as $key => $val) {
                        if (is_array($val)) {
                            if (isset($val['value']) && trim(strip_tags((string)$val['value'])) !== '') {
                                return true;
                            }
                            if ($checkCustomFieldValues($val)) {
                                return true;
                            }
                        }
                    }
                    return false;
                };

                // Collect all test numbers being submitted across results, custom_fields, manuscript_data, test_data
                $allSubmittingTestNumbers = collect();

                if (!empty($request->results) && is_array($request->results)) {
                    $allSubmittingTestNumbers = $allSubmittingTestNumbers->merge(array_keys($request->results));
                }

                if (!empty($request->custom_fields) && is_array($request->custom_fields)) {
                    $allSubmittingTestNumbers = $allSubmittingTestNumbers->merge(array_keys($request->custom_fields));
                }

                if (!empty($request->manuscript_data) && is_array($request->manuscript_data)) {
                    $allSubmittingTestNumbers = $allSubmittingTestNumbers->merge(array_keys($request->manuscript_data));
                }

                if (!empty($request->test_data) && is_array($request->test_data)) {
                    foreach ($request->test_data as $td) {
                        if (isset($td['test_id'])) {
                            $allSubmittingTestNumbers->push($td['test_id']);
                        }
                    }
                }

                // Scope to only test numbers that genuinely belong to this sample registration
                $registration = SampleRegistration::where('tr04_reference_id', $request->registration_id)->first();
                if ($registration) {
                    $validTestNumbers = SampleTest::where('tr04_sample_registration_id', $registration->tr04_sample_registration_id)
                        ->pluck('m12_test_number')
                        ->map(fn($n) => (string)$n)
                        ->toArray();
                    $allSubmittingTestNumbers = $allSubmittingTestNumbers->filter(function ($num) use ($validTestNumbers) {
                        return in_array((string)$num, $validTestNumbers);
                    });
                }

                $allSubmittingTestNumbers = $allSubmittingTestNumbers->unique()->values();

                if ($allSubmittingTestNumbers->isEmpty()) {
                    $v->errors()->add('results', 'No test results submitted.');
                    return;
                }

                foreach ($allSubmittingTestNumbers as $testNumber) {
                    $resultData = $request->results[$testNumber] ?? null;

                    // 1. Direct parent result check
                    $hasMainResult = isset($resultData['test']['result']) && trim(strip_tags((string)$resultData['test']['result'])) !== '';

                    // 2. Primary / Secondary tests result check
                    $hasPrimaryResult = false;
                    if (!empty($resultData['primary_tests']) && is_array($resultData['primary_tests'])) {
                        foreach ($resultData['primary_tests'] as $pData) {
                            if (isset($pData['result']) && trim(strip_tags((string)$pData['result'])) !== '') {
                                $hasPrimaryResult = true;
                                break;
                            }
                            if (!empty($pData['secondary_tests']) && is_array($pData['secondary_tests'])) {
                                foreach ($pData['secondary_tests'] as $sData) {
                                    if (isset($sData['result']) && trim(strip_tags((string)$sData['result'])) !== '') {
                                        $hasPrimaryResult = true;
                                        break 2;
                                    }
                                }
                            }
                        }
                    }

                    // 3. Custom fields check (at parent, primary, or secondary levels)
                    $hasCustomFieldResult = false;
                    if (!empty($request->custom_fields[$testNumber])) {
                        $hasCustomFieldResult = $checkCustomFieldValues($request->custom_fields[$testNumber]);
                    }
                    if (!$hasCustomFieldResult && !empty($resultData['custom_fields'])) {
                        $hasCustomFieldResult = $checkCustomFieldValues($resultData['custom_fields']);
                    }
                    if (!$hasCustomFieldResult && !empty($resultData['primary_tests']) && is_array($resultData['primary_tests'])) {
                        foreach ($resultData['primary_tests'] as $pData) {
                            if (!empty($pData['custom_fields']) && $checkCustomFieldValues($pData['custom_fields'])) {
                                $hasCustomFieldResult = true;
                                break;
                            }
                            if (!empty($pData['secondary_tests']) && is_array($pData['secondary_tests'])) {
                                foreach ($pData['secondary_tests'] as $sData) {
                                    if (!empty($sData['custom_fields']) && $checkCustomFieldValues($sData['custom_fields'])) {
                                        $hasCustomFieldResult = true;
                                        break 2;
                                    }
                                }
                            }
                        }
                    }

                    // 4. Manuscript or calculation test data check
                    $hasManuscriptResult = false;
                    if (!empty($request->manuscript_data[$testNumber]) && is_array($request->manuscript_data[$testNumber])) {
                        foreach ($request->manuscript_data[$testNumber] as $mItem) {
                            if (isset($mItem['result']) && trim(strip_tags((string)$mItem['result'])) !== '') {
                                $hasManuscriptResult = true;
                                break;
                            }
                        }
                    }
                    if (!$hasManuscriptResult && !empty($request->test_data) && is_array($request->test_data)) {
                        foreach ($request->test_data as $tItem) {
                            if (isset($tItem['test_id']) && $tItem['test_id'] == $testNumber && isset($tItem['result']) && trim(strip_tags((string)$tItem['result'])) !== '') {
                                $hasManuscriptResult = true;
                                break;
                            }
                        }
                    }

                    // If test has completely NO results across any form/level:
                    if (!$hasMainResult && !$hasPrimaryResult && !$hasCustomFieldResult && !$hasManuscriptResult) {
                        $testRecord = Test::where('m12_test_number', $testNumber)->first();
                        $testName = $testRecord?->m12_name ? " ({$testRecord->m12_name})" : '';
                        $v->errors()->add("results.{$testNumber}.test.result", "Test #{$testNumber}{$testName} requires a result. Please enter a direct result, sub-test results, or custom field values.");
                    }

                    // If primary tests were added without main result, ensure the added sub-rows are not left blank
                    if (!$hasMainResult && !empty($resultData['primary_tests']) && is_array($resultData['primary_tests'])) {
                        foreach ($resultData['primary_tests'] as $pId => $pData) {
                            $pHasVal = isset($pData['result']) && trim(strip_tags((string)$pData['result'])) !== '';
                            $pHasCustom = !empty($pData['custom_fields']) && $checkCustomFieldValues($pData['custom_fields']);
                            $hasSecRows = !empty($pData['secondary_tests']) && is_array($pData['secondary_tests']);
                            $secHasVal = false;
                            if ($hasSecRows) {
                                foreach ($pData['secondary_tests'] as $sId => $sData) {
                                    $sHasVal = isset($sData['result']) && trim(strip_tags((string)$sData['result'])) !== '';
                                    $sHasCustom = !empty($sData['custom_fields']) && $checkCustomFieldValues($sData['custom_fields']);
                                    if ($sHasVal || $sHasCustom) {
                                        $secHasVal = true;
                                    } else {
                                        $sName = $sData['secondary_test_name'] ?? 'Secondary Test';
                                        $v->errors()->add("results.{$testNumber}.primary_tests.{$pId}.secondary_tests.{$sId}.result", "{$sName} (under Test #{$testNumber}) requires a result value.");
                                    }
                                }
                            }
                            if (!$hasSecRows && !$pHasVal && !$pHasCustom) {
                                $pName = $pData['primary_test_name'] ?? 'Primary Test';
                                $v->errors()->add("results.{$testNumber}.primary_tests.{$pId}.result", "{$pName} (under Test #{$testNumber}) requires a result value.");
                            }
                        }
                    }
                }
            });
        }

        if ($validator->fails()) {
            Log::error('Validation Failed:', $validator->errors()->toArray());
            Session::flash('type', 'error');
            Session::flash('message', 'Please check the highlighted fields: ' . implode(' | ', $validator->errors()->all()));
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        Log::info('Validation Passed.');

        DB::beginTransaction();
        try {
            $userId = Session::get('user_id') ?? -1;
            $roId = Session::get('ro_id');
            Log::info('User ID: ' . $userId . ', RO ID: ' . $roId);

            $testDate = $request->test_date ?: date('Y-m-d');
            $performanceDate = $request->performance_date ?: date('Y-m-d');

            // Persist analyst-edited sample test standard selection from manuscript entries
            if (!empty($request->sample_tests) && is_array($request->sample_tests)) {
                SampleTest::ensureStandardColumnSupportsMultiple();
                $registration = SampleRegistration::where('tr04_reference_id', $request->registration_id)->first();
                $regId = $registration->tr04_sample_registration_id ?? null;

                foreach ($request->sample_tests as $sampleTestId => $sampleTestData) {
                    $updatePayload = [];

                    if (array_key_exists('standard_id', $sampleTestData)) {
                        $stdValue = is_array($sampleTestData['standard_id']) 
                            ? implode(',', array_filter($sampleTestData['standard_id'])) 
                            : ($sampleTestData['standard_id'] ?: null);
                        $updatePayload['m15_standard_id'] = $stdValue;
                    }

                    if (array_key_exists('standard_qualifier', $sampleTestData)) {
                        $updatePayload['tr05_standard_qualifier'] = !empty(trim((string)$sampleTestData['standard_qualifier'])) ? trim((string)$sampleTestData['standard_qualifier']) : null;
                    }

                    if (!empty($updatePayload) && $regId) {
                        SampleTest::where('tr04_sample_registration_id', $regId)
                            ->where(function ($q) use ($sampleTestId) {
                                $q->where('tr05_sample_test_id', $sampleTestId)
                                  ->orWhere('m12_test_id', $sampleTestId);
                            })
                            ->update($updatePayload);
                    }
                }
            }

            // Pre-process custom fields if they are nested in results
            $customFields = $request->custom_fields ?? [];
            if (empty($customFields) && !empty($request->results)) {
                foreach ($request->results as $testNumber => $resultData) {
                    if (isset($resultData['custom_fields'])) {
                        foreach ($resultData['custom_fields'] as $cfKey => $cfData) {
                            $customFields[$testNumber][$cfKey] = $cfData;
                        }
                    }
                    if (isset($resultData['primary_tests'])) {
                        foreach ($resultData['primary_tests'] as $pId => $pData) {
                            if (isset($pData['custom_fields'])) {
                                foreach ($pData['custom_fields'] as $cfKey => $cfData) {
                                    $customFields[$testNumber]['primary_' . $pId][$cfKey] = $cfData;
                                }
                            }
                            if (isset($pData['secondary_tests'])) {
                                foreach ($pData['secondary_tests'] as $sId => $sData) {
                                    if (isset($sData['custom_fields'])) {
                                        foreach ($sData['custom_fields'] as $cfKey => $cfData) {
                                            $customFields[$testNumber]['primary_' . $pId]['secondary_' . $sId][$cfKey] = $cfData;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }

            // Handle manuscript data
            if (!empty($request->manuscript_data)) {
                Log::info('Processing Manuscript Data');
                foreach ($request->manuscript_data as $testIndex => $manuscripts) {
                    foreach ($manuscripts as $mIndex => $manuscript) {
                        if (isset($manuscript['test_id']) && isset($manuscript['manuscript_id'])) {
                            $manuscriptContent = $request->test_calculation[$manuscript['test_id']] ?? null;
                            $this->saveTestResult([
                                'registration_id' => $request->registration_id,
                                'test_number' => $manuscript['test_id'],
                                'manuscript_id' => $manuscript['manuscript_id'],
                                'result_data' => $manuscript,
                                'manuscript_content' => $manuscriptContent,
                                'test_date' => $request->test_date,
                                'performance_date' => $request->performance_date,
                                'remarks' => $request->remarks,
                                'action' => $request->action,
                                'user_id' => $userId,
                                'ro_id' => $roId
                            ]);

                            // Track processed ID
                            $sampleTest = SampleTest::where('tr04_sample_registration_id', function ($q) use ($request) {
                                $q->select('tr04_sample_registration_id')->from('tr04_sample_registrations')->where('tr04_reference_id', $request->registration_id);
                            })->where('m12_test_number', $manuscript['test_id'])->first();
                            if ($sampleTest) $processedTestIds[] = $sampleTest->m12_test_id;
                        }
                    }
                }
            }

            // Handle test data (from manuscript form when no sub-manuscripts)
            if (!empty($request->test_data)) {
                Log::info('Processing Manuscript Test Data');
                foreach ($request->test_data as $index => $testData) {
                    if (isset($testData['test_id']) && isset($testData['result'])) {
                        $manuscriptContent = $request->test_calculation[$testData['test_id']] ?? null;
                        $this->saveTestResult([
                            'registration_id' => $request->registration_id,
                            'test_number' => $testData['test_id'],
                            'result_data' => $testData,
                            'manuscript_content' => $manuscriptContent,
                            'test_date' => $request->test_date,
                            'performance_date' => $request->performance_date,
                            'remarks' => $request->remarks,
                            'action' => $request->action,
                            'user_id' => $userId,
                            'ro_id' => $roId
                        ]);

                        // Track processed ID
                        $sampleTest = SampleTest::where('tr04_sample_registration_id', function ($q) use ($request) {
                            $q->select('tr04_sample_registration_id')->from('tr04_sample_registrations')->where('tr04_reference_id', $request->registration_id);
                        })->where('m12_test_number', $testData['test_id'])->first();
                        if ($sampleTest) $processedTestIds[] = $sampleTest->m12_test_id;
                    }
                }
            }

            $sampleRegObj = SampleRegistration::where('tr04_reference_id', $request->registration_id)->first();
            $isUnderClarification = $sampleRegObj && ($sampleRegObj->tr04_is_under_clarification || !empty($sampleRegObj->tr04_latest_clarification_remark));

            // Handle main test results
            if (!empty($request->results)) {
                Log::info('Processing Results Data');
                foreach ($request->results as $testNumber => $resultData) {
                    Log::info("Processing Test Number: $testNumber");

                    // Handle main test result (Case 1 or Case 3)
                    if (isset($resultData['test'])) {
                        $testResult = $resultData['test'];
                        $cleanResult = trim(strip_tags((string)($testResult['result'] ?? '')));
                        $hasExistingId = !empty($testResult['result_id']);

                        $hasRemark = !empty(trim((string)($testResult['remarks'] ?? '')));

                        if ($cleanResult !== '' || $hasExistingId || $hasRemark) {
                            Log::info("Found Main Test Result for $testNumber");
                            $manuscriptContent = $request->test_calculation[$testNumber] ?? null;
                            $this->saveTestResult([
                                'registration_id' => $request->registration_id,
                                'test_number' => $testNumber,
                                'result_data' => $testResult,
                                'manuscript_content' => $manuscriptContent,
                                'test_date' => $request->test_date,
                                'performance_date' => $request->performance_date,
                                'remarks' => $request->remarks,
                                'action' => $request->action,
                                'user_id' => $userId,
                                'ro_id' => $roId,
                                'is_under_clarification' => $isUnderClarification,
                            ]);
                        }
                    }

                    // Handle primary tests (Case 2 or Case 3)
                    if (isset($resultData['primary_tests'])) {
                        Log::info("Found Primary Tests for $testNumber");
                        foreach ($resultData['primary_tests'] as $primaryTestId => $primaryData) {
                            $cleanPrimary = trim(strip_tags((string)($primaryData['result'] ?? '')));
                            $hasExistingPrimaryId = !empty($primaryData['result_id']);

                            $hasPrimaryRemark = !empty(trim((string)($primaryData['remarks'] ?? '')));

                            // Primary test without secondary tests (Direct result)
                            if ($cleanPrimary !== '' || $hasExistingPrimaryId || $hasPrimaryRemark) {
                                Log::info("Saving Direct Result for Primary Test $primaryTestId");
                                // Sub-manuscripts use the main test calculation if not specified specifically
                                $manuscriptContent = $request->test_calculation[$testNumber]['primary_' . $primaryTestId]
                                    ?? ($request->test_calculation[$testNumber] ?? null);

                                $this->saveTestResult([
                                    'registration_id' => $request->registration_id,
                                    'test_number' => $testNumber,
                                    'primary_test_id' => $primaryTestId,
                                    'result_data' => $primaryData,
                                    'manuscript_content' => $manuscriptContent,
                                    'test_date' => $request->test_date,
                                    'performance_date' => $request->performance_date,
                                    'remarks' => $request->remarks,
                                    'action' => $request->action,
                                    'user_id' => $userId,
                                    'ro_id' => $roId,
                                    'is_under_clarification' => $isUnderClarification,
                                ]);
                            }

                            // Primary test with secondary tests
                            if (isset($primaryData['secondary_tests'])) {
                                Log::info("Found Secondary Tests for Primary Test $primaryTestId");
                                foreach ($primaryData['secondary_tests'] as $secondaryTestId => $secondaryData) {
                                    $cleanSec = trim(strip_tags((string)($secondaryData['result'] ?? '')));
                                    $hasExistingSecId = !empty($secondaryData['result_id']);

                                    $hasSecRemark = !empty(trim((string)($secondaryData['remarks'] ?? '')));

                                    if ($cleanSec !== '' || $hasExistingSecId || $hasSecRemark) {
                                        $manuscriptContent = $request->test_calculation[$testNumber]['primary_' . $primaryTestId]['secondary_' . $secondaryTestId]
                                            ?? ($request->test_calculation[$testNumber] ?? null);

                                        $this->saveTestResult([
                                            'registration_id' => $request->registration_id,
                                            'test_number' => $testNumber,
                                            'primary_test_id' => $primaryTestId,
                                            'secondary_test_id' => $secondaryTestId,
                                            'result_data' => $secondaryData,
                                            'manuscript_content' => $manuscriptContent,
                                            'test_date' => $request->test_date,
                                            'performance_date' => $request->performance_date,
                                            'remarks' => $request->remarks,
                                            'action' => $request->action,
                                            'user_id' => $userId,
                                            'ro_id' => $roId,
                                            'is_under_clarification' => $isUnderClarification,
                                        ]);
                                    }
                                }
                            }
                        }
                    }

                    // Track processed ID for Results Loop
                    $sampleTest = SampleTest::where('tr04_sample_registration_id', function ($q) use ($request) {
                        $q->select('tr04_sample_registration_id')->from('tr04_sample_registrations')->where('tr04_reference_id', $request->registration_id);
                    })->where('m12_test_number', $testNumber)->first();
                    if ($sampleTest) $processedTestIds[] = $sampleTest->m12_test_id;
                }
            }

            // Create placeholder result rows for tests that have custom fields only
            if (!empty($customFields)) {
                foreach ($customFields as $testNumber => $testLevelData) {
                    $existingResult = TestResult::where('tr04_reference_id', $request->registration_id)
                        ->where('m12_test_number', $testNumber)
                        ->where('tr07_is_current', 'YES')
                        ->exists();

                    if (!$existingResult) {
                        Log::info('Creating placeholder TestResult for custom-only test', ['test_number' => $testNumber]);
                        $manuscriptContent = $request->test_calculation[$testNumber] ?? null;
                        $this->saveTestResult([
                            'registration_id' => $request->registration_id,
                            'test_number' => $testNumber,
                            'result_data' => ['result' => null, 'unit' => null],
                            'manuscript_content' => $manuscriptContent,
                            'test_date' => $request->test_date,
                            'performance_date' => $request->performance_date,
                            'remarks' => $request->remarks,
                            'action' => $request->action,
                            'user_id' => $userId,
                            'ro_id' => $roId,
                            'is_under_clarification' => $isUnderClarification,
                        ]);
                    }

                    Log::info('Processing Custom Fields', ['count' => count($testLevelData), 'test_number' => $testNumber]);
                    $this->processCustomFieldLevel($testLevelData, [
                        'registration_id' => $request->registration_id,
                        'test_number' => $testNumber,
                        'test_date' => $request->test_date,
                        'performance_date' => $request->performance_date,
                        'remarks' => $request->remarks,
                        'action' => $request->action,
                        'user_id' => $userId,
                        'is_under_clarification' => $isUnderClarification,
                    ]);

                    // Track processed ID for custom-only test
                    $sampleTest = SampleTest::where('tr04_sample_registration_id', function ($q) use ($request) {
                        $q->select('tr04_sample_registration_id')->from('tr04_sample_registrations')->where('tr04_reference_id', $request->registration_id);
                    })->where('m12_test_number', $testNumber)->first();
                    if ($sampleTest && !in_array($sampleTest->m12_test_id, $processedTestIds)) {
                        $processedTestIds[] = $sampleTest->m12_test_id;
                    }
                }
            }

            if ($request->action !== 'DRAFT') {
                Log::info('Auto-completing Sample Tests for IDs: ' . implode(',', $processedTestIds));
                $this->autoCompleteSampleTests($request->registration_id, $userId, $processedTestIds);

                // Forward custody to Verification Officer when results are submitted
                $fromRole = Session::get('role') === 'DEO' ? 'DEO' : 'Analyst';
                try {
                    CustodyService::forwardOrResolve($request->registration_id, $fromRole, 'Verification Officer');
                } catch (\Throwable $e) {
                    Log::warning('Custody forward error in createResult: ' . $e->getMessage());
                }
            }

            DB::commit();
            Log::info('Transaction Committed Successfully');

            $message = $request->action === 'DRAFT'
                ? 'Test results saved as draft successfully. You can resume and complete this entry later before sending for verification.'
                : 'Test results submitted successfully.';

            Session::flash('type', 'success');
            Session::flash('message', $message);
            
            $role = Session::get('role');
            if ($role === 'Analyst') {
                return to_route('view_analyst_dashboard');
            } elseif ($role === 'DEO') {
                return to_route('view_completed_camples');
            } else {
                return to_route('test_results');
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error saving test results: ' . $e->getMessage());
            Log::error('Trace: ' . $e->getTraceAsString());
            Session::flash('type', 'error');
            Session::flash('message', 'Failed to save test results: ' . $e->getMessage());
            return back()->withInput();
        }
    }

    /**
     * Process custom fields recursively through the hierarchy
     */
    private function processCustomFieldLevel($levelData, $baseData, $primaryTestId = null, $secondaryTestId = null)
    {
        foreach ($levelData as $key => $data) {
            if (str_starts_with($key, 'primary_')) {
                // This is a primary test level
                $currentPrimaryTestId = str_replace('primary_', '', $key);
                $this->processCustomFieldLevel($data, $baseData, $currentPrimaryTestId, null);
            } elseif (str_starts_with($key, 'secondary_')) {
                // This is a secondary test level
                $currentSecondaryTestId = str_replace('secondary_', '', $key);
                $this->processCustomFieldLevel($data, $baseData, $primaryTestId, $currentSecondaryTestId);
            } else {
                // This is an actual custom field data
                if (isset($data['name']) || isset($data['label'])) {
                    $this->saveCustomField([
                        'registration_id' => $baseData['registration_id'],
                        'test_number' => $baseData['test_number'],
                        'primary_test_id' => $primaryTestId,
                        'secondary_test_id' => $secondaryTestId,
                        'field_data' => $data,
                        'test_date' => $baseData['test_date'],
                        'performance_date' => $baseData['performance_date'],
                        'remarks' => $baseData['remarks'],
                        'action' => $baseData['action'],
                        'user_id' => $baseData['user_id'],
                        'is_under_clarification' => $baseData['is_under_clarification'] ?? false,
                    ]);
                }
            }
        }
    }

    private function recordResultAudit($existing, array $newVals, $userId)
    {
        $fieldMap = [
            'tr07_result'  => 'Result Value',
            'tr07_unit'    => 'Unit',
            'tr07_remarks' => 'Remarks',
        ];

        foreach ($fieldMap as $col => $label) {
            $oldVal = trim((string)($existing->$col ?? ''));
            $newVal = trim((string)($newVals[$col] ?? ''));

            if ($oldVal !== $newVal) {
                TestResultAudit::create([
                    'tr07_test_result_id' => $existing->tr07_test_result_id,
                    'tr09_version_id'     => $existing->tr07_current_version ?? 1,
                    'tr10_action'         => 'UPDATED',
                    'tr10_field_changed'  => $label,
                    'tr10_old_value'      => $oldVal !== '' ? $oldVal : '(empty)',
                    'tr10_new_value'      => $newVal !== '' ? $newVal : '(empty)',
                    'tr10_change_reason'  => request()->input('change_reason') ?? 'Result parameter revised/updated',
                    'tr10_user_id'        => $userId ?? Session::get('user_id') ?? 1,
                    'tr10_ip_address'     => request()->ip(),
                    'tr10_user_agent'     => substr(request()->userAgent() ?? '', 0, 500),
                    'tr10_created_at'     => now(),
                ]);
            }
        }
    }

    /**
     * Save or update custom field
     */
    private function saveCustomField($data)
    {
        $fieldData = $data['field_data'];
        $val = (isset($fieldData['value']) && $fieldData['value'] !== '') ? $fieldData['value'] : null;

        $customFieldData = [
            'tr04_reference_id' => $data['registration_id'],
            'm12_test_number' => $data['test_number'],
            'm16_primary_test_id' => $data['primary_test_id'],
            'm17_secondary_test_id' => $data['secondary_test_id'],
            'tr08_field_name' => $fieldData['name'] ?? $fieldData['label'] ?? null,
            'tr08_field_value' => $val,
            'tr08_field_unit' => $fieldData['unit'] ?? null,
            'tr08_result_status' => $data['action'],
            'tr08_test_date' => $data['test_date'],
            'tr08_performance_date' => $data['performance_date'],
            'tr08_remarks' => $data['remarks'],
        ];

        // Check if we're updating an existing custom field by ID
        if (!empty($fieldData['custom_field_id'])) {
            $customField = CustomField::find($fieldData['custom_field_id']);
            if ($customField) {
                $isUnderClarification = !empty($data['is_under_clarification']);
                $hasOldCfValue = $customField->tr08_field_value !== null && trim((string)$customField->tr08_field_value) !== '';

                if (($isUnderClarification || $customField->tr08_result_status === 'REJECTED') && $hasOldCfValue) {
                    $hasHistoricalCf = CustomField::where('tr04_reference_id', $data['registration_id'])
                        ->where('m12_test_number', $data['test_number'])
                        ->where('tr08_field_name', $customFieldData['tr08_field_name'])
                        ->where('tr08_is_current', 'NO')
                        ->exists();

                    if (!$hasHistoricalCf) {
                        $histCf = $customField->replicate();
                        $histCf->tr08_is_current = 'NO';
                        $histCf->tr08_result_status = 'REJECTED';
                        $histCf->save();
                    }
                }

                $cfStatus = ($data['action'] === 'DRAFT') ? 'DRAFT' : ($isUnderClarification ? 'REVISED' : $data['action']);
                $customField->update(array_merge($customFieldData, [
                    'tr08_result_status' => $cfStatus,
                    'tr08_current_version' => ($customField->tr08_current_version ?? 1) + ($isUnderClarification ? 1 : 0),
                    'tr08_is_current' => 'YES',
                    'm06_updated_by' => $data['user_id'],
                ]));
                return;
            }
        }

        // Check if existing record with same field name exists to avoid duplicate rows on repeated drafts
        if (!empty($customFieldData['tr08_field_name'])) {
            $query = CustomField::where('tr04_reference_id', $data['registration_id'])
                ->where('m12_test_number', $data['test_number'])
                ->where('tr08_field_name', $customFieldData['tr08_field_name'])
                ->where('tr08_is_current', 'YES');

            if (!empty($data['primary_test_id'])) {
                $query->where('m16_primary_test_id', $data['primary_test_id']);
            } else {
                $query->whereNull('m16_primary_test_id');
            }

            if (!empty($data['secondary_test_id'])) {
                $query->where('m17_secondary_test_id', $data['secondary_test_id']);
            } else {
                $query->whereNull('m17_secondary_test_id');
            }

            $existingCf = $query->first();
            if ($existingCf) {
                $isUnderClarification = !empty($data['is_under_clarification']);
                $hasOldCfValue = $existingCf->tr08_field_value !== null && trim((string)$existingCf->tr08_field_value) !== '';

                if (($isUnderClarification || $existingCf->tr08_result_status === 'REJECTED') && $hasOldCfValue) {
                    $hasHistoricalCf = CustomField::where('tr04_reference_id', $data['registration_id'])
                        ->where('m12_test_number', $data['test_number'])
                        ->where('tr08_field_name', $customFieldData['tr08_field_name'])
                        ->where('tr08_is_current', 'NO')
                        ->exists();

                    if (!$hasHistoricalCf) {
                        $histCf = $existingCf->replicate();
                        $histCf->tr08_is_current = 'NO';
                        $histCf->tr08_result_status = 'REJECTED';
                        $histCf->save();
                    }
                }

                $cfStatus = ($data['action'] === 'DRAFT') ? 'DRAFT' : ($isUnderClarification ? 'REVISED' : $data['action']);
                $existingCf->update(array_merge($customFieldData, [
                    'tr08_result_status' => $cfStatus,
                    'tr08_current_version' => ($existingCf->tr08_current_version ?? 1) + ($isUnderClarification ? 1 : 0),
                    'tr08_is_current' => 'YES',
                    'm06_updated_by' => $data['user_id'],
                ]));
                return;
            }
        }

        // Create new custom field
        CustomField::create(array_merge($customFieldData, [
            'm06_created_by' => $data['user_id'],
        ]));
    }

    /**
     * Get remark suggestions for a test, ordered by current user, current RO, and recency
     */
    public function getRemarkSuggestions(Request $request)
    {
        $testId = $request->input('test_id');
        $testNumber = $request->input('test_number');

        if (!$testId && $testNumber) {
            $testObj = Test::where('m12_test_number', $testNumber)->first();
            $testId = $testObj?->m12_test_id;
        }

        if (!$testId) {
            return response()->json(['success' => false, 'suggestions' => []]);
        }

        $userId = Session::get('user_id');
        $roId = Session::get('ro_id');

        $suggestions = TestRemark::where('m12_test_id', $testId)
            ->select('m24_remark_id', 'm24_remark_text', 'm04_ro_id', 'm06_user_id', 'created_at')
            ->orderByRaw("CASE WHEN m06_user_id = ? THEN 1 ELSE 0 END DESC", [$userId ?: 0])
            ->orderByRaw("CASE WHEN m04_ro_id = ? THEN 1 ELSE 0 END DESC", [$roId ?: 0])
            ->orderBy('created_at', 'desc')
            ->get()
            ->unique('m24_remark_text')
            ->values()
            ->map(function ($item) use ($userId, $roId) {
                return [
                    'id' => $item->m24_remark_id,
                    'text' => $item->m24_remark_text,
                    'is_my_remark' => ($item->m06_user_id == $userId),
                    'is_my_ro' => ($item->m04_ro_id == $roId),
                    'created_at' => $item->created_at ? $item->created_at->format('d M Y') : '',
                ];
            });

        return response()->json(['success' => true, 'suggestions' => $suggestions]);
    }

    /**
     * Save a new remark to the library
     */
    public function saveRemarkToLibrary(Request $request)
    {
        $request->validate([
            'remark_text' => 'required|string|max:2000',
            'test_id' => 'nullable',
            'test_number' => 'nullable',
        ]);

        $testId = $request->input('test_id');
        if (!$testId && $request->input('test_number')) {
            $testObj = Test::where('m12_test_number', $request->input('test_number'))->first();
            $testId = $testObj?->m12_test_id;
        }

        $remark = TestRemark::firstOrCreate([
            'm04_ro_id' => Session::get('ro_id'),
            'm06_user_id' => Session::get('user_id'),
            'm12_test_id' => $testId,
            'm24_remark_text' => trim($request->input('remark_text')),
        ]);

        return response()->json([
            'success' => true,
            'remark_id' => $remark->m24_remark_id,
            'remark_text' => $remark->m24_remark_text,
        ]);
    }

    private function saveTestResult($data)
    {
        $resultData = $data['result_data'];

        $resultVal = (isset($resultData['result']) && $resultData['result'] !== '') ? $resultData['result'] : null;
        $unitVal = (isset($resultData['unit']) && $resultData['unit'] !== '') ? $resultData['unit'] : null;

        // Resolve test remark and memory ID
        $remarkText = isset($resultData['remarks']) && trim($resultData['remarks']) !== ''
            ? trim($resultData['remarks'])
            : (isset($data['remarks']) && trim($data['remarks']) !== '' ? trim($data['remarks']) : null);
        $remarkId = !empty($resultData['remark_id']) ? (int)$resultData['remark_id'] : null;

        // If remark ID exists but remark text is empty, auto-hydrate from library
        if (!empty($remarkId) && empty($remarkText)) {
            $libRemark = TestRemark::find($remarkId);
            if ($libRemark) {
                $remarkText = $libRemark->m24_remark_text;
            }
        }

        // If remark text exists but no library remark ID, auto-save to memory table (m24_test_remarks)
        if ($remarkText && empty($remarkId)) {
            $testObj = Test::where('m12_test_number', $data['test_number'])->first();
            $testDbId = $testObj?->m12_test_id ?? null;
            if ($testDbId) {
                $libRemark = TestRemark::firstOrCreate([
                    'm04_ro_id' => $data['ro_id'] ?? Session::get('ro_id'),
                    'm06_user_id' => $data['user_id'] ?? Session::get('user_id'),
                    'm12_test_id' => $testDbId,
                    'm24_remark_text' => $remarkText,
                ]);
                $remarkId = $libRemark->m24_remark_id;
            }
        }

        // Find existing result record by result_id or composite unique keys
        $existing = null;
        if (!empty($resultData['result_id'])) {
            $existing = TestResult::find($resultData['result_id']);
        }
        if (!$existing) {
            $query = TestResult::where('tr04_reference_id', $data['registration_id'])
                ->where('m12_test_number', $data['test_number'])
                ->where('tr07_is_current', 'YES');

            if (!empty($data['primary_test_id'])) {
                $query->where('m16_primary_test_id', $data['primary_test_id']);
            } else {
                $query->whereNull('m16_primary_test_id');
            }

            if (!empty($data['secondary_test_id'])) {
                $query->where('m17_secondary_test_id', $data['secondary_test_id']);
            } else {
                $query->whereNull('m17_secondary_test_id');
            }

            $existing = $query->first();
        }

        if ($existing) {
            $this->recordResultAudit($existing, [
                'tr07_result'  => $resultVal,
                'tr07_unit'    => $unitVal,
                'tr07_remarks' => $remarkText,
            ], $data['user_id'] ?? Session::get('user_id'));

            $isUnderClarification = !empty($data['is_under_clarification']);
            $hasOldResult = $existing->tr07_result !== null && trim((string)$existing->tr07_result) !== '';

            // In case of rejected/clarification sample, archive the old result so Verification Officer can compare old vs new
            if (($isUnderClarification || $existing->tr07_result_status === 'REJECTED') && $hasOldResult) {
                $hasHistorical = TestResult::where('tr04_reference_id', $data['registration_id'])
                    ->where('m12_test_number', $data['test_number'])
                    ->where('m16_primary_test_id', $data['primary_test_id'] ?? null)
                    ->where('m17_secondary_test_id', $data['secondary_test_id'] ?? null)
                    ->where('tr07_is_current', 'NO')
                    ->exists();

                if (!$hasHistorical) {
                    $historical = $existing->replicate();
                    $historical->tr07_is_current = 'NO';
                    $historical->tr07_result_status = 'REJECTED';
                    $historical->save();
                }
            }

            $newStatus = ($data['action'] === 'DRAFT') ? 'DRAFT' : ($isUnderClarification ? 'REVISED' : $data['action']);
            $newVersion = ($existing->tr07_current_version ?? 1) + ($isUnderClarification ? 1 : 0);

            $updateData = [
                'tr07_result' => $resultVal,
                'tr07_unit' => $unitVal,
                'tr07_result_status' => $newStatus,
                'tr07_current_version' => $newVersion,
                'tr07_is_current' => 'YES',
                'tr07_test_date' => $data['test_date'],
                'tr07_performance_date' => $data['performance_date'],
                'tr07_remarks' => $remarkText,
                'm24_remark_id' => $remarkId,
                'm06_updated_by' => $data['user_id'],
            ];

            if (isset($data['manuscript_content'])) {
                $updateData['tr07_manuscript_content'] = $this->processManuscriptImages($data['manuscript_content']);
            }

            $existing->update($updateData);
        } else {
            // Creating new result
                $createdResult = TestResult::create([
                    'm04_ro_id' => $data['ro_id'],
                    'tr04_reference_id' => $data['registration_id'],
                    'm12_test_number' => $data['test_number'],
                    'm16_primary_test_id' => $data['primary_test_id'] ?? null,
                    'm17_secondary_test_id' => $data['secondary_test_id'] ?? null,
                    'm22_manuscript_id' => $data['manuscript_id'] ?? null,
                    'tr07_result' => $resultVal,
                    'tr07_unit' => $unitVal,
                    'tr07_manuscript_content' => $this->processManuscriptImages($data['manuscript_content'] ?? null),
                    'tr07_test_date' => $data['test_date'],
                    'tr07_performance_date' => $data['performance_date'],
                    'tr07_remarks' => $remarkText,
                    'm24_remark_id' => $remarkId,
                    'tr07_current_version' => 1,
                    'tr07_result_status' => $data['action'],
                    'm06_created_by' => $data['user_id'],
                ]);

                // ISO 17025 Audit Trail logging for initial result creation
                TestResultAudit::create([
                    'tr07_test_result_id' => $createdResult->tr07_test_result_id,
                    'tr09_version_id'     => 1,
                    'tr10_action'         => 'CREATED',
                    'tr10_field_changed'  => 'Initial Result Entry',
                    'tr10_old_value'      => null,
                    'tr10_new_value'      => trim(($resultVal ?? '') . ' ' . ($unitVal ?? '')) ?: 'Recorded',
                    'tr10_change_reason'  => 'Initial test result recorded by analyst',
                    'tr10_user_id'        => $data['user_id'] ?? Session::get('user_id') ?? 1,
                    'tr10_ip_address'     => request()->ip(),
                    'tr10_user_agent'     => substr(request()->userAgent() ?? '', 0, 500),
                    'tr10_created_at'     => now(),
                ]);
        }
    }

    private function autoCompleteSampleTests($referenceId, $userId, $completedTestIds = [])
    {
        // Resolve the PK from Reference ID
        $registration = SampleRegistration::where('tr04_reference_id', $referenceId)->first();
        if (!$registration) return;
        $registrationId = $registration->tr04_sample_registration_id;

        // Find all SampleTests for this registration that are assigned to the user (or all if DEO/Manager)
        // For simplicity and robustness, we'll target tests assigned to the user or if they are DEO

        $query = SampleTest::where('tr04_sample_registration_id', $registrationId)
            ->where('tr05_status', '!=', 'COMPLETED')
            ->where('tr05_status', '!=', 'REPORTED');

        // Filter by the specific tests that were processed
        if (!empty($completedTestIds)) {
            $query->whereIn('m12_test_id', $completedTestIds);
        }

        if (Session::get('role') !== 'DEO' && Session::get('role') !== 'Manager') {
            $query->where('m06_alloted_to', $userId);
        }

        $tests = $query->get();

        foreach ($tests as $test) {
            $test->update([
                'tr05_status' => 'COMPLETED',
                'tr05_completed_at' => now(),
            ]);
        }
    }

    public function showSampleResult($id)
    {
        // Resolve sample registration by reference ID, primary key ID, tracker ID, or reference number
        $sample = SampleRegistration::where('tr04_reference_id', $id)
            ->orWhere('tr04_sample_registration_id', $id)
            ->orWhere('tr04_reference_no', $id)
            ->orWhere('tr04_tracker_id', $id)
            ->first();

        $referenceId = $sample ? $sample->tr04_reference_id : $id;
        $role = strtoupper((string) Session::get('role', ''));
        $userRoId = Session::get('ro_id');
        $isAdmin = in_array($role, ['ADMIN', 'SUPER ADMIN', 'RO ADMIN']) || Session::get('role_id') == 1;

        // Get all test results with relationships
        $query = TestResult::with([
            'test',
            'primaryTest',
            'secondaryTest',
            'creator'
        ])
            ->where('tr04_reference_id', $referenceId)
            ->whereIn('tr07_result_status', ['VERIFIED', 'REPORTED', 'RESULTED', 'SUBMITTED', 'FINALIZED'])
            ->where('tr07_is_current', 'YES');

        // Restrict by RO only for non-admin users
        if (!$isAdmin && $userRoId && (!$sample || $sample->m04_ro_id == $userRoId)) {
            $query->where('m04_ro_id', $userRoId);
        }

        $testResults = $query
            ->orderBy('m12_test_number')
            ->orderBy('m16_primary_test_id')
            ->orderBy('m17_secondary_test_id')
            ->orderBy('tr07_test_date', 'desc')
            ->get();

        // Get custom fields for this sample
        $customQuery = CustomField::with(['test', 'primaryTest', 'secondaryTest'])
            ->where('tr04_reference_id', $referenceId)
            ->where('tr08_is_current', 'YES')
            ->whereIn('tr08_result_status', ['VERIFIED', 'REPORTED', 'RESULTED', 'SUBMITTED', 'FINALIZED']);

        $customFields = $customQuery
            ->orderBy('m12_test_number')
            ->orderBy('m16_primary_test_id')
            ->orderBy('m17_secondary_test_id')
            ->get();

        if ($testResults->isEmpty() && $customFields->isEmpty()) {
            if ($sample) {
                return redirect()->back()
                    ->with('type', 'warning')
                    ->with('message', 'No verified or reported test results found yet for sample #' . $referenceId);
            }
            return redirect()->route('test_results')
                ->with('type', 'error')
                ->with('message', 'Sample not found.');
        }

        // Group test results by test number
        $groupedResults = $testResults->groupBy('m12_test_number');

        // Group custom fields by test number
        $groupedCustomFields = $customFields->groupBy('m12_test_number');

        $sampleInfo = $testResults->first() ?? $customFields->first();
        $totalTests = $groupedResults->count();

        $statusCounts = $testResults
            ->groupBy('tr07_result_status')
            ->map->count();

        return view('test-results.show_test_result', compact(
            'groupedResults',
            'groupedCustomFields',
            'testResults',
            'customFields',
            'sampleInfo',
            'totalTests',
            'statusCounts'
        ));
    }

    public function viewCompletedTests()
    {
        $allSamplesRaw = SampleTest::with(['registration', 'test', 'registration.testResult', 'registration.sampleTests'])
            ->whereNotIn('tr05_status', ['TRANSFERRED'])
            ->when(Session::get('role') !== 'ADMIN', function ($query) {
                $query->where('m04_ro_id', Session::get('ro_id'));
            })
            ->select('tr04_sample_registration_id')
            ->selectRaw("
            COUNT(*) as total_tests,
            SUM(CASE WHEN tr05_status = 'COMPLETED' THEN 1 ELSE 0 END) as completed_tests,
            SUM(CASE WHEN tr05_status != 'COMPLETED' THEN 1 ELSE 0 END) as pending_tests
        ")
            ->groupBy('tr04_sample_registration_id')
            ->get()
            ->map(function ($sample) {
                $registration = $sample->registration;
                $sample->reference_id = $registration?->tr04_reference_id ?? '-';
                $sample->sample_id = $registration?->tr04_sample_registration_id ?? '-';
                $sample->manuscript = $registration?->tr04_manuscript ?? null;
                $sample->priority = $registration?->tr04_sample_type ?? 'NORMAL';
                $sample->created_at = $registration?->created_at;
                $sample->delay_days = $registration
                    ? round(abs(now()->floatDiffInDays($registration->created_at)), 2)
                    : null;

                if ($registration) {
                    $resultedTestNumbers = $registration->testResult
                        ->whereIn('tr07_result_status', ['SUBMITTED', 'RESULTED', 'REPORTED', 'FINALIZED', 'VERIFIED'])
                        ->pluck('m12_test_number')
                        ->map(fn($n) => (string)$n)
                        ->toArray();

                    $actionableTests = $registration->sampleTests
                        ->where('tr05_status', 'COMPLETED')
                        ->filter(function ($st) use ($resultedTestNumbers) {
                            return !in_array((string)($st->m12_test_number ?? $st->test?->m12_test_number), $resultedTestNumbers);
                        });

                    $sample->actionable_tests_count = $actionableTests->count();
                    $sample->has_draft = $registration->testResult
                        ->where('tr07_result_status', 'DRAFT')
                        ->isNotEmpty();
                } else {
                    $sample->actionable_tests_count = 0;
                    $sample->has_draft = false;
                }

                return $sample;
            })
            ->filter(function ($sample) {
                if ($sample->reference_id === '-') {
                    return false;
                }
                // If sample is currently under clarification with Analyst, Manager, or RC, DEO must not see it until returned
                $reg = $sample->registration;
                if ($reg && $reg->tr04_is_under_clarification && $reg->tr04_current_custody_role !== 'DEO') {
                    return false;
                }
                return true;
            })
            ->values();

        // Default table contains only completed / ready samples
        $samples = $allSamplesRaw->filter(function ($sample) {
            return $sample->completed_tests > 0 || $sample->actionable_tests_count > 0;
        })
            ->sortByDesc(function ($s) {
                return [
                    $s->pending_tests == 0 ? 1 : 0,
                    $s->priority == 'Tatkal' ? 1 : 0,
                    $s->delay_days,
                ];
            })
            ->values();

        // All samples for search dropdown
        $allSamples = $allSamplesRaw->sortByDesc('created_at')->values();

        return view('measurement.simple.measurements', compact('samples', 'allSamples'));
    }


    /**
     * View specific version
     */
    public function viewVersion($id, $versionNumber)
    {
        $testResult = TestResult::with(['versions' => function ($query) use ($versionNumber) {
            $query->where('tr07_version_number', $versionNumber);
        }])->findOrFail($id);

        $version = $testResult->versions->first();

        if (!$version) {
            return redirect()->route('test-results.show', $id)
                ->with('error', 'Version not found.');
        }

        return view('test-results.test_result_version', compact('testResult', 'version'));
    }

    // public function generateReport($sampleId)
    // {
    //     $sample = SampleRegistration::with([
    //         'labSample',
    //         'testResult' => function ($q) {
    //             $q->where('tr07_is_current', 'YES')
    //                 ->where('tr07_result_status', 'VERIFIED')
    //                 ->with(['test.standard', 'manuscript']);
    //         }
    //     ])
    //         ->where('tr04_reference_id', $sampleId)
    //         ->where('m04_ro_id', Session::get('ro_id'))
    //         ->firstOrFail();
    //     $groupedResults = $sample->testResult->groupBy('m12_test_number');

    //     // try to find existing current report
    //     $report = TestReport::where('tr04_reference_id', $sample->tr04_reference_id)
    //         ->where('tr09_is_current', 'YES')
    //         ->first();

    //     $meta = [
    //         'customer_name'     => $sample->parties['customer']['name'],
    //         'customer_address'  => $sample->parties['customer']['address'] . ' , ' . $sample->parties['customer']['district'] . ' , ' . $sample->parties['customer']['state'] . ' , ' . $sample->parties['customer']['pincode'],
    //         'report_no'         => $sample->tr04_reference_id,
    //         'date'              => optional($report)->tr09_generated_at ? Carbon::parse($report->tr09_generated_at)->format('d M Y') : now()->format('d M Y'),
    //         'reference'        => $sample->tr04_reference_no ?? '_',
    //         'reference_date'   => Carbon::parse($sample->tr04_reference_date)->format('d M Y')  ?? '_',
    //         'buyer'             => $sample->parties['buyer']['name'] ?? '_',
    //         'sample_description' => $sample->tr04_sample_description ?? '_',
    //         'be_no'             => $sample->tr04_be_no ?? '_',
    //         'sample_characteristics'     => $sample->labSample->m14_name ?? '_',
    //         'test_performance_date'      => Carbon::parse($sample->testResult[0]->tr07_performance_date)->format('d M Y')  ?? '_',
    //     ];

    //     if (!$report) {
    //         // assemble JSON summary used for archiving
    //         $testsData = [];
    //         foreach ($groupedResults as $testNumber => $results) {
    //             $parent = $results->first();
    //             $entry = [
    //                 'test_number' => $parent->m12_test_number,
    //                 'test_name'   => $parent->test->m12_name ?? null,
    //                 'version'     => $parent->tr07_current_version,
    //                 'result'      => $parent->tr07_result,
    //                 'manuscripts' => [],
    //             ];

    //             foreach ($results as $res) {
    //                 if ($res->manuscript) {
    //                     $entry['manuscripts'][] = [
    //                         'manuscript_id' => $res->manuscript->m22_manuscript_id,
    //                         'name'          => $res->manuscript->m22_name,
    //                         'result'        => $res->tr07_result,
    //                     ];
    //                 }
    //             }
    //             $testsData[] = $entry;
    //         }

    //         // store
    //         $latestVersion = TestReport::where('tr04_reference_id', $sample->tr04_reference_id)
    //             ->max('tr09_version_number');
    //         $nextVersion = $latestVersion ? $latestVersion + 1 : 1;

    //         $report = TestReport::create([
    //             'm04_ro_id' => $sample->m04_ro_id,
    //             'tr04_reference_id' => $sample->tr04_reference_id,
    //             'tr09_version_number' => $nextVersion,
    //             'tr09_report_data' => json_encode(['tests' => $testsData]),
    //             'tr09_report_file_path' => '',
    //             'm06_generated_by' => Session::get('user_id'),
    //             'tr09_generated_at' => now(),
    //             'tr09_status' => 'FINAL',
    //             'tr09_is_current' => 'YES',
    //         ]);

    //         // === generate PDF ===
    //         $preprinted = true;

    //         $pdf = Pdf::loadView('reports.final_report_pdf', compact('sample', 'groupedResults', 'report', 'meta', 'preprinted'))
    //             ->setPaper('A4', 'portrait');
    //         $pdf->setOptions(['isPhpEnabled' => true]);
    //         $fileName = 'report_' . $sample->tr04_reference_id . '_' . now()->timestamp . '.pdf';
    //         $pdfPath = 'reports/' . $fileName;
    //         $fullPath = storage_path('app/public/' . $pdfPath);
    //         if (!file_exists(dirname($fullPath))) mkdir(dirname($fullPath), 0755, true);
    //         $pdf->save($fullPath);
    //         $report->update(['tr09_report_file_path' => $pdfPath]);
    //     }
    //     if ($report) {
    //         return view('reports.final_report', compact('sample', 'groupedResults', 'report', 'meta'));
    //     }
    //     abort(404, 'Report not found.');
    // }

    /**
     * Show audit trail
     */

    public function generateReport($sampleId)
    {

        $sample = SampleRegistration::with([
            'labSample',
            'testResult' => function ($q) {
                $q->where('tr07_is_current', 'YES')
                    ->whereIn('tr07_result_status', ['VERIFIED', 'REPORTED'])
                    ->with(['test', 'primaryTest', 'secondaryTest', 'remarkRecord']);
            },
            'sampleTests.standard'
        ])
            ->where('tr04_reference_id', $sampleId)
            ->where(function ($query) {
                $roId = Session::get('ro_id');
                $query->where('m04_ro_id', $roId)
                    ->orWhereHas('sampleTests', function ($q) use ($roId) {
                        $q->where('m04_ro_id', $roId);
                    });
            })
            ->firstOrFail();

        $sampleTestMap = $sample->sampleTests->mapWithKeys(function ($sampleTest) {
            return [(string)$sampleTest->m12_test_number => $sampleTest];
        });

        // Get custom fields
        $customFields = CustomField::with(['test', 'primaryTest', 'secondaryTest'])
            ->where('tr04_reference_id', $sampleId)
            ->where('tr08_is_current', 'YES')
            ->whereIn('tr08_result_status', ['VERIFIED', 'REPORTED'])
            ->orderBy('m12_test_number')
            ->orderBy('m16_primary_test_id')
            ->orderBy('m17_secondary_test_id')
            ->get();

        // Group results
        $groupedResults = $sample->testResult->unique(function ($item) {
            return $item->m12_test_number . '-' . $item->m16_primary_test_id . '-' . $item->m17_secondary_test_id;
        })->groupBy('m12_test_number');
        $groupedCustomFields = $customFields->unique('tr08_custom_field_id')->groupBy('m12_test_number');
        // dd($groupedCustomFields);
        // Get or create order from session
        $orderKey = 'report_order_' . $sampleId;
        $sessionOrderedItems = $this->normalizeReportOrder(Session::get($orderKey, []));

        $roId = Session::get('ro_id');
        $accreditations = \App\Models\Accreditation::where('m04_ro_id', $roId)
            ->where('m21_is_accredited', 'YES')
            ->get(['m15_standard_id', 'm12_test_id']);

        // If session is empty, auto-sort: Accredited first, Non-accredited second
        if (empty($sessionOrderedItems)) {
            $accreditedTests = [];
            $nonAccreditedTests = [];

            $allTestNumbers = collect(array_merge(
                array_keys($groupedResults->toArray()),
                array_keys($groupedCustomFields->toArray())
            ))->unique();

            foreach ($allTestNumbers as $testNumber) {
                $results = $groupedResults[$testNumber] ?? collect();
                $parent = $results->first();
                $sampleTest = $sampleTestMap[(string)$testNumber] ?? null;
                $standardId = $sampleTest->m15_standard_id ?? $parent?->test->m15_standard_id ?? null;
                $testId = $sampleTest->m12_test_id ?? $parent?->test->m12_test_id ?? null;
                $testName = $sampleTest->test->m12_name ?? $parent?->test->m12_name ?? '';
                $isAryl = (strpos(strtolower($testName), 'banned amines') !== false || strpos(strtolower($testName), 'aryl amine') !== false || strpos(strtolower($testName), 'azo') !== false || strpos(strtolower($testName), 'amine') !== false);
                $isAccredited = $isAryl || $accreditations->contains(function ($acc) use ($testId, $standardId) {
                    return $acc->m12_test_id == $testId && ($acc->m15_standard_id == $standardId || empty($acc->m15_standard_id) || empty($standardId));
                });

                $item = [
                    'type' => 'test',
                    'test_number' => $testNumber,
                    'is_accredited' => $isAccredited,
                    'sort_order' => 0
                ];

                if ($isAccredited) {
                    $accreditedTests[] = $item;
                } else {
                    $nonAccreditedTests[] = $item;
                }
            }

            $orderedItems = array_merge($accreditedTests, $nonAccreditedTests);
            foreach ($orderedItems as $index => &$item) {
                $item['sort_order'] = $index;
            }
            unset($item);
        } else {
            $orderedItems = $this->normalizeReportOrder($sessionOrderedItems);
            $existingTestNumbers = collect($orderedItems)->pluck('test_number')->map(fn($n) => (string)$n)->unique()->toArray();

            // Add missing tests (newly verified) from results or custom fields
            $allTestNumbers = collect(array_merge(
                array_keys($groupedResults->toArray()),
                array_keys($groupedCustomFields->toArray())
            ))->unique();

            foreach ($allTestNumbers as $testNumber) {
                if (!in_array((string)$testNumber, $existingTestNumbers)) {
                    $results = $groupedResults[$testNumber] ?? collect();
                    $parent = $results->first();
                    $sampleTest = $sampleTestMap[(string)$testNumber] ?? null;
                    $standardId = $sampleTest->m15_standard_id ?? $parent?->test->m15_standard_id ?? null;
                    $testId = $sampleTest->m12_test_id ?? $parent?->test->m12_test_id ?? null;
                    $testName = $sampleTest->test->m12_name ?? $parent?->test->m12_name ?? '';
                    $isAryl = (strpos(strtolower($testName), 'banned amines') !== false || strpos(strtolower($testName), 'aryl amine') !== false || strpos(strtolower($testName), 'azo') !== false || strpos(strtolower($testName), 'amine') !== false);
                    $orderedItems[] = [
                        'type' => 'test',
                        'test_number' => $testNumber,
                        'is_accredited' => $isAryl || $accreditations->contains(function ($acc) use ($testId, $standardId) {
                            return $acc->m12_test_id == $testId && ($acc->m15_standard_id == $standardId || empty($acc->m15_standard_id) || empty($standardId));
                        }),
                        'sort_order' => count($orderedItems)
                    ];
                    $existingTestNumbers[] = (string)$testNumber;
                }
            }

            // Ensure is_accredited flag is set correctly on all items
            foreach ($orderedItems as &$item) {
                $item['type'] = 'test';
                $results = $groupedResults[$item['test_number']] ?? collect();
                $sampleTest = $sampleTestMap[(string)$item['test_number']] ?? null;
                $standardId = $sampleTest->m15_standard_id ?? $results->first()?->test->m15_standard_id ?? null;
                $testId = $sampleTest->m12_test_id ?? $results->first()?->test->m12_test_id ?? null;
                $testName = $sampleTest->test->m12_name ?? $results->first()?->test->m12_name ?? '';
                $isAryl = (strpos(strtolower($testName), 'banned amines') !== false || strpos(strtolower($testName), 'aryl amine') !== false || strpos(strtolower($testName), 'azo') !== false || strpos(strtolower($testName), 'amine') !== false);
                $item['is_accredited'] = $isAryl || $accreditations->contains(function ($acc) use ($testId, $standardId) {
                    return $acc->m12_test_id == $testId && ($acc->m15_standard_id == $standardId || empty($acc->m15_standard_id) || empty($standardId));
                });
            }
            unset($item);
        }

        // Update session with potentially new items
        $orderedItems = $this->normalizeReportOrder($orderedItems);
        Session::put($orderKey, $orderedItems);

        $hasAccreditedTests = false;
        foreach ($orderedItems as $item) {
            if (!empty($item['is_accredited'])) {
                $hasAccreditedTests = true;
                break;
            }
        }
        
        // Generate ULR Number if it's missing and we have accredited tests
        if ($hasAccreditedTests && empty($sample->tr04_ulr_no)) {
            $ro = \App\Models\Ro::find($roId);
            if ($ro && $ro->certificate_no) {
                $currentYear = date('y');
                $prefix = 'ULR-' . $ro->certificate_no . $currentYear;
                
                // Find highest sequence for this prefix
                $latestUlr = SampleRegistration::where('tr04_ulr_no', 'like', $prefix . '%')
                    ->orderBy('tr04_ulr_no', 'desc')
                    ->value('tr04_ulr_no');
                
                $sequence = 1;
                if ($latestUlr) {
                    // Extract the 9 digit sequence
                    $seqString = substr($latestUlr, strlen($prefix), 9);
                    $sequence = intval($seqString) + 1;
                }
                
                $ulrNo = $prefix . str_pad($sequence, 9, '0', STR_PAD_LEFT) . 'F';
                
                $sample->tr04_ulr_no = $ulrNo;
                $sample->save();
            }
        }

        $meta = [
            'customer_name'     => $sample->parties['customer']['name'],
            'customer_address'  => $sample->parties['customer']['address'] . ' , ' . $sample->parties['customer']['district'] . ' , ' . $sample->parties['customer']['state'] . ' , ' . $sample->parties['customer']['pincode'],
            'report_no'         => $sample->tr04_reference_id,
            'date'              => now()->format('d M Y'),
            'reference'         => $sample->tr04_reference_no ?? '_',
            'reference_date'    => Carbon::parse($sample->tr04_reference_date)->format('d M Y') ?? '_',
            'buyer'             => $sample->parties['buyer']['name'] ?? '_',
            'sample_description' => $sample->tr04_sample_description ?? '_',
            'be_no'             => $sample->tr04_be_no ?? '_',
            'sample_characteristics' => $sample->labSample->m14_name ?? '_',
            'test_performance_date'  => $sample->testResult->first() ? Carbon::parse($sample->testResult->first()->tr07_performance_date)->format('d M Y') : now()->format('d M Y'),
        ];

        // Get current report for display
        $report = TestReport::where('tr04_reference_id', $sampleId)
            ->where('tr09_is_current', 'YES')
            ->first();

        if (!$report) {
            $latestVersion = TestReport::where('tr04_reference_id', $sampleId)
                ->max('tr09_version_number');
            $report = new TestReport([
                'tr09_version_number' => $latestVersion ? $latestVersion + 1 : 1,
                'm06_generated_by' => Session::get('user_id'),
            ]);
        } else {
            $report->loadMissing(['generator', 'generatedBy']);
        }

        $issuerName = Session::get('name')
            ?? optional($report->generator)->m06_name
            ?? optional($report->generatedBy)->m06_name
            ?? (!empty($report->m06_generated_by) ? \App\Models\Employee::where('m06_employee_id', $report->m06_generated_by)->value('m06_name') : null)
            ?? 'Authorized Signatory';

        // Check if we're generating PDF
        if (request()->has('generate_pdf')) {
            $isPartial = request()->has('generate_partial');
            $onLetterhead = request()->boolean('letterhead', request()->boolean('on_letterhead', false));

            if (!$isPartial) {
                $update = TestResult::where('tr04_reference_id', $sampleId)
                    ->where('m04_ro_id', Session::get('ro_id'))
                    ->where('tr07_is_current', 'YES')
                    ->update(['tr07_result_status' => 'REPORTED']);
            }
            return $this->generatePdfReport($sample, $groupedResults, $groupedCustomFields, $orderedItems, $meta, $hasAccreditedTests, $isPartial, $onLetterhead);
        }

        // Show reorder view
        return view('reports.final_report', compact(
            'sample',
            'groupedResults',
            'groupedCustomFields',
            'orderedItems',
            'meta',
            'hasAccreditedTests',
            'report',
            'issuerName'
        ));
    }

    private function generatePdfReport($sample, $groupedResults, $groupedCustomFields, $orderedItems, $meta, $hasAccreditedTests, $isPartial = false, $onLetterhead = false)
    {
        Log::info("=== Generating PDF Report for Sample: {$sample->tr04_reference_id}, Is Partial: " . ($isPartial ? 'YES' : 'NO') . ", On Letterhead: " . ($onLetterhead ? 'YES' : 'NO') . " ===");

        $paymentBy = strtolower($sample->tr04_payment_by);
        $selectedCustomerId = null;

        // Identify which customer to use based on "Payment By"
        switch ($paymentBy) {
            case 'first_party':
                $selectedCustomerId = $sample->m07_customer_id;
                break;
            case 'second_party':
                $selectedCustomerId = $sample->m07_buyer_id;
                break;
            case 'third_party':
                $selectedCustomerId = $sample->m07_third_party_id;
                break;
            case 'cha':
                $selectedCustomerId = $sample->m07_cha_id;
                break;
            default:
                $selectedCustomerId = null;
                break;
        }

        // Step 1: Check existing report (only if not partial - or maybe partials are separate?)
        // Let's assume partials are always regenerated or we check for latest partial?
        // For simplicity, partials generate a new report record with status PARTIAL.
        // If we are doing a FINAL report, we look for existing FINAL ones.

        $reportQuery = TestReport::where('tr04_reference_id', $sample->tr04_reference_id)
            ->where('tr09_is_current', 'YES');

        if ($isPartial) {
            // For partial, we might want to just always create new, or check if we already have one?
            // Usually partials are ad-hoc. Let's not strictly check for existing partial to avoid confusion with final.
            // But actually, looking for existing matching report avoids duplicates.
            $reportQuery->where('tr09_status', 'PARTIAL');
        } else {
            $reportQuery->where('tr09_status', 'FINAL');
        }

        $report = $reportQuery->first();

        if ($report) {
            $report->loadMissing(['generator', 'generatedBy']);
            Log::info("Existing report found", [
                'id' => $report->id ?? null,
                'file_path' => $report->tr09_report_file_path,
                'version' => $report->tr09_version_number,
                'status' => $report->tr09_status
            ]);
        } else {
            Log::info("No existing report found — creating a new one.");
        }

        $issuerName = Session::get('name')
            ?? optional($report?->generator)->m06_name
            ?? optional($report?->generatedBy)->m06_name
            ?? (!empty($report?->m06_generated_by) ? \App\Models\Employee::where('m06_employee_id', $report->m06_generated_by)->value('m06_name') : null)
            ?? 'Authorized Signatory';

        // Build report parts (Accredited Part A vs Non-accredited)
        $reportParts = [];
        $part1Items = [];
        $part2Items = [];
        $hasPart1Accredited = false;

        foreach ($orderedItems as $item) {
            $isArylAminesTest = false;
            $results = $groupedResults[$item['test_number']] ?? collect();
            $parent = $results->first();
            $sampleTest = $sampleTestMap[(string)$item['test_number']] ?? null;
            $testName = $sampleTest?->test?->m12_name ?? $parent?->test?->m12_name ?? '';
            $isArylAminesTest = (strpos(strtolower($testName), 'banned amines') !== false || strpos(strtolower($testName), 'aryl amine') !== false || strpos(strtolower($testName), 'azo') !== false || strpos(strtolower($testName), 'amine') !== false);

            if ($isArylAminesTest || !empty($item['is_accredited'])) {
                $part1Items[] = $item;
                $hasPart1Accredited = true;
            } else {
                $part2Items[] = $item;
            }
        }

        if (count($part1Items) > 0) {
            $reportParts[] = [
                'title' => 'Accredited tests',
                'items' => $part1Items,
                'has_accredited_tests' => $hasPart1Accredited,
                'is_aryl_amines_part' => false,
                'part_code' => 'A'
            ];
        }
        if (count($part2Items) > 0) {
            $reportParts[] = [
                'title' => 'Non-accredited tests',
                'items' => $part2Items,
                'has_accredited_tests' => false,
                'is_aryl_amines_part' => false,
                'part_code' => ''
            ];
        }

        // Step 2: Proceed only if new or file path missing
        // For partials, we might want to force regeneration if data changed? 
        // For now keep standard logic: if report record exists and file exists, download it.
        // User can regenerate if they delete or if we add a "Regenerate" button later.

        if (!$report || empty($report->tr09_report_file_path)) {
            Log::info("Proceeding to create report record and generate PDF...");

            // wallet deduction ONLY for final reports
            if (!$isPartial) {
                if (!$this->releaseHoldAndDebit($selectedCustomerId, $sample)) {
                    Log::error("Failed to release hold and debit for sample {$sample->tr04_reference_id}");
                    abort(500, 'Payment is pending or failed to process wallet transaction. Please ensure payment is completed.');
                }
            } else {
                Log::info("Partial Report: Skipping wallet transaction.");
            }

            $testsData = [];

            foreach ($orderedItems as $item) {
                $testNumber = $item['test_number'];
                $results = $groupedResults[$testNumber] ?? collect();
                $customFields = $groupedCustomFields[$testNumber] ?? collect();
                $parent = $results->first();
                $sampleTest = $sampleTestMap[(string)$testNumber] ?? null;
                $testName = $sampleTest?->test?->m12_name ?? $parent?->test?->m12_name ?? ('Test #' . $testNumber);

                Log::info("Processing item", ['type' => $item['type'], 'test_number' => $testNumber, 'test_name' => $testName]);

                $entry = [
                    'type' => 'test',
                    'test_number' => $testNumber,
                    'test_name' => $testName,
                    'version' => $parent?->tr07_current_version ?? 1,
                    'primary_tests' => [],
                    'custom_fields' => []
                ];

                if ($results->isNotEmpty()) {
                    foreach ($results->groupBy('m16_primary_test_id') as $primaryTestId => $primaryResults) {
                        $primaryTest = $primaryResults->first()->primaryTest;
                        Log::info("Processing primary test", ['id' => $primaryTestId]);

                        if ($primaryTest) {
                            $primaryEntry = [
                                'primary_test_id' => $primaryTestId,
                                'primary_test_name' => $primaryTest->m16_name,
                                'secondary_tests' => [],
                                'result' => null
                            ];

                            $hasSecondaryTests = false;
                            foreach ($primaryResults as $result) {
                                if ($result->m17_secondary_test_id) {
                                    $hasSecondaryTests = true;
                                    $primaryEntry['secondary_tests'][] = [
                                        'secondary_test_id' => $result->m17_secondary_test_id,
                                        'secondary_test_name' => $result->secondaryTest->m17_name ?? 'Secondary Test',
                                        'result' => $result->tr07_result
                                    ];
                                }
                            }

                            if (!$hasSecondaryTests && $primaryResults->first()->tr07_result) {
                                $primaryEntry['result'] = $primaryResults->first()->tr07_result;
                            }

                            $entry['primary_tests'][] = $primaryEntry;
                        }
                    }

                    if (empty($entry['primary_tests']) && $parent && $parent->tr07_result) {
                        $entry['result'] = $parent->tr07_result;
                    }
                }

                if ($customFields->isNotEmpty()) {
                    foreach ($customFields as $customField) {
                        $entry['custom_fields'][] = [
                            'field_name' => $customField->tr08_field_name,
                            'field_value' => $customField->tr08_field_value,
                            'field_unit' => $customField->tr08_field_unit
                        ];
                    }
                }

                $testsData[] = $entry;
            }

            Log::info("Total test/custom entries prepared: " . count($testsData));

            // Step 3: Create report record
            $latestVersion = TestReport::where('tr04_reference_id', $sample->tr04_reference_id)
                ->max('tr09_version_number');
            $nextVersion = $latestVersion ? $latestVersion + 1 : 1;

            Log::info("Creating report record with version {$nextVersion}");

            $report = TestReport::create([
                'm04_ro_id' => $sample->m04_ro_id,
                'tr04_reference_id' => $sample->tr04_reference_id,
                'tr09_version_number' => $nextVersion,
                'tr09_report_data' => json_encode(['tests' => $testsData]),
                'tr09_report_file_path' => '',
                'm06_generated_by' => Session::get('user_id'),
                'tr09_generated_at' => now(),
                'tr09_status' => $isPartial ? 'PARTIAL' : 'FINAL',
                'tr09_is_current' => 'YES',
            ]);

            $report->loadMissing(['generator', 'generatedBy']);

            $issuerName = Session::get('name')
                ?? optional($report->generator)->m06_name
                ?? optional($report->generatedBy)->m06_name
                ?? (!empty($report->m06_generated_by) ? \App\Models\Employee::where('m06_employee_id', $report->m06_generated_by)->value('m06_name') : null)
                ?? 'Authorized Signatory';

            Log::info("Report record created successfully with ID: {$report->id}");

            // Step 4: Generate PDF
            Log::info("Generating PDF file...");

            // Generate canonical full PDF for permanent record (plain paper version)
            $pdf = Pdf::loadView('reports.final_report_pdf', array_merge(
                compact(
                    'sample',
                    'groupedResults',
                    'groupedCustomFields',
                    'reportParts',
                    'meta',
                    'report',
                    'hasAccreditedTests',
                    'isPartial',
                    'issuerName'
                ),
                ['onLetterhead' => false]
            ))->setPaper('A4', 'portrait');

            $pdf->setOptions(['isPhpEnabled' => true, 'isRemoteEnabled' => true]);
            $fileName = ($isPartial ? 'partial_' : '') . 'report_' . $sample->tr04_reference_id . '_' . now()->timestamp . '.pdf';
            $pdfPath = 'reports/' . $fileName;
            $fullPath = storage_path('app/public/' . $pdfPath);

            if (!file_exists(dirname($fullPath))) {
                mkdir(dirname($fullPath), 0755, true);
                Log::info("Created directory: " . dirname($fullPath));
            }

            try {
                $pdf->save($fullPath);
                $report->update(['tr09_report_file_path' => $pdfPath]);
                Log::info("PDF saved and report updated with file path: {$pdfPath}");

                // Automatic Outbound NOC Push to Indian Customs SWIFT (API 2.13)
                if ($sample->tr04_sample_source === 'CUSTOMS_SWIFT' && !empty($sample->tr04_be_no)) {
                    try {
                        $microserviceUrl = config('services.swift.url', env('SWIFT_MICROSERVICE_URL', 'http://127.0.0.1:8000'));
                        $pdfBase64 = file_exists($fullPath) ? base64_encode(file_get_contents($fullPath)) : '';

                        \Illuminate\Support\Facades\Http::timeout(5)->post("{$microserviceUrl}/api/v1/internal/rlo/release-noc", [
                            'boe_no'             => $sample->tr04_be_no,
                            'site_id'            => $sample->tr04_site_id ?? 'INMAA1',
                            'noc_status'         => 'NOC',
                            'report_file_base64' => $pdfBase64,
                            'report_reference'   => $sample->tr04_reference_id,
                        ]);

                        $sample->update([
                            'tr04_swift_status'      => 'RELEASED_NOC',
                            'tr04_swift_noc_type'    => 'NOC',
                            'tr04_swift_released_at' => now(),
                        ]);
                        Log::info("Outbound SWIFT NOC Push dispatched successfully for BE #{$sample->tr04_be_no}");
                    } catch (\Throwable $swiftEx) {
                        Log::warning("SWIFT NOC push notification skipped or failed: " . $swiftEx->getMessage());
                    }
                }
            } catch (\Exception $e) {
                Log::error("PDF generation failed: " . $e->getMessage());
            }
        }

        // If letterhead format requested, generate and return letterhead PDF
        if ($onLetterhead) {
            $lhPdf = Pdf::loadView('reports.final_report_pdf', array_merge(
                compact(
                    'sample',
                    'groupedResults',
                    'groupedCustomFields',
                    'reportParts',
                    'meta',
                    'report',
                    'hasAccreditedTests',
                    'isPartial',
                    'issuerName'
                ),
                ['onLetterhead' => true]
            ))->setPaper('A4', 'portrait');

            $lhPdf->setOptions(['isPhpEnabled' => true, 'isRemoteEnabled' => true]);
            $lhFileName = ($isPartial ? 'partial_' : '') . 'letterhead_report_' . $sample->tr04_reference_id . '_' . now()->timestamp . '.pdf';
            $lhPdfPath = 'reports/' . $lhFileName;
            $lhFullPath = storage_path('app/public/' . $lhPdfPath);

            if (!file_exists(dirname($lhFullPath))) {
                mkdir(dirname($lhFullPath), 0755, true);
            }

            try {
                $lhPdf->save($lhFullPath);
                Log::info("Letterhead PDF saved: {$lhPdfPath}");
                return response()->download($lhFullPath, 'letterhead_report_' . $sample->tr04_reference_id . '.pdf');
            } catch (\Exception $e) {
                Log::error("Letterhead PDF generation failed: " . $e->getMessage());
            }
        }

        // Step 5: Return canonical report
        if (!empty($report->tr09_report_file_path)) {
            Log::info("Report ready for download: {$report->tr09_report_file_path}");
            return response()->download(storage_path('app/public/' . $report->tr09_report_file_path));
        }

        Log::error("Report file not found for sample {$sample->tr04_reference_id}");
        abort(404, 'Report not found.');
    }

    private function normalizeReportOrder(array $orderedItems): array
    {
        $unique = [];
        foreach ($orderedItems as $item) {
            if (!isset($item['test_number'])) {
                continue;
            }
            $item['type'] = 'test';
            $key = 'test_' . $item['test_number'];
            if (!isset($unique[$key])) {
                $unique[$key] = $item;
            }
        }
        return array_values($unique);
    }

    public function releaseHoldAndDebit($customerId, $sample)
    {
        DB::beginTransaction();
        try {
            // Lock wallet record for safe update
            $wallet = Wallet::where('m07_customer_id', $customerId)->lockForUpdate()->first();

            if (!$wallet) {
                // If no wallet exists, check the direct payment status on the sample registration
                if (in_array($sample->tr04_payment_status, ['PAID', 'NOT_APPLICABLE'])) {
                    Log::info("No wallet found for customer ID: {$customerId}, but payment status is {$sample->tr04_payment_status}. Proceeding.");
                    DB::rollBack();
                    return true;
                } else {
                    throw new \Exception("Wallet not found and payment status is {$sample->tr04_payment_status}");
                }
            }

            // Find existing HOLD transaction for this sample
            $heldTransaction = WalletTransaction::where('tr04_sample_registration_id', $sample->tr04_sample_registration_id)
                ->where('tr03_type', 'HOLD')
                ->where('tr03_status', 'PENDING')
                ->first();

            if (!$heldTransaction) {
                // Check if wallet deduction was already completed for this sample
                $completedDebit = WalletTransaction::where('tr04_sample_registration_id', $sample->tr04_sample_registration_id)
                    ->where('tr03_type', 'DEBIT')
                    ->where('tr03_status', 'COMPLETED')
                    ->first();

                if ($completedDebit) {
                    Log::info("Wallet deduction already completed for sample {$sample->tr04_reference_id}. Proceeding.");
                    DB::rollBack();
                    return true;
                }

                // If wallet exists but no HOLD transaction, verify if payment was done directly
                if (in_array($sample->tr04_payment_status, ['PAID', 'NOT_APPLICABLE'])) {
                    Log::info("No pending HOLD transaction found, but payment status is {$sample->tr04_payment_status}. Proceeding.");
                    DB::rollBack();
                    return true;
                } else {
                    throw new \Exception("No pending HOLD transaction found for sample {$sample->tr04_reference_id} and payment status is not PAID.");
                }
            }

            // Release hold amount and deduct from wallet balance
            $wallet->tr02_hold_amount -= $heldTransaction->tr03_amount;
            $wallet->tr02_balance -= $heldTransaction->tr03_amount;
            $wallet->save();

            // Update HOLD transaction status
            $heldTransaction->update([
                'tr03_status' => 'RELEASED',
                'tr03_description' => 'Hold released after report generation',
                'updated_at' => now(),
            ]);

            // Create DEBIT transaction
            $transactionCount = WalletTransaction::count();
            $debitTransaction = WalletTransaction::create([
                'tr03_transaction_uuid' => 'TXN-' . date('Y') . '-' . str_pad($transactionCount + 1, 4, '0', STR_PAD_LEFT),
                'tr02_wallet_id' => $wallet->tr02_wallet_id,
                'tr03_type' => 'DEBIT',
                'tr03_amount' => $heldTransaction->tr03_amount,
                'tr03_currency' => 'INR',
                'tr03_description' => 'Final deduction after report generation',
                'tr04_sample_registration_id' => $sample->tr04_sample_registration_id,
                'tr03_invoice_number' => $heldTransaction->tr03_invoice_number,
                'tr03_balance_before' => $wallet->tr02_balance + $heldTransaction->tr03_amount, // before debit
                'tr03_balance_after' => $wallet->tr02_balance,
                'tr03_status' => 'COMPLETED',
                'm07_created_by' => $customerId,
            ]);

            // Update sample payment status
            $sample->update([
                'tr04_payment_status' => 'PAID',
                'tr04_hold_amount' => 0
            ]);

            DB::commit();
            Log::info("✅ Wallet updated: HOLD released & DEBIT done for Sample {$sample->tr04_reference_id}");
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("❌ Wallet transaction failed for Sample {$sample->tr04_reference_id}: " . $e->getMessage());
            return false;
        }
    }




    public function moveTestUp($sampleId, $index)
    {
        return $this->moveTest($sampleId, $index, 'up');
    }

    public function moveTestDown($sampleId, $index)
    {
        return $this->moveTest($sampleId, $index, 'down');
    }

    private function moveTest($sampleId, $index, $direction)
    {
        $orderKey = 'report_order_' . $sampleId;
        $orderedItems = Session::get($orderKey, []);

        if ($direction === 'up' && $index > 0) {
            // Swap with previous item
            $temp = $orderedItems[$index - 1];
            $orderedItems[$index - 1] = $orderedItems[$index];
            $orderedItems[$index] = $temp;
        } elseif ($direction === 'down' && $index < count($orderedItems) - 1) {
            // Swap with next item
            $temp = $orderedItems[$index + 1];
            $orderedItems[$index + 1] = $orderedItems[$index];
            $orderedItems[$index] = $temp;
        }

        Session::put($orderKey, $orderedItems);

        return redirect()->route('generate_report', ['id' => $sampleId]);
    }

    // Add these methods to your TestResultController

    /**
     * Update test order via AJAX
     */
    public function updateOrder($sampleId, Request $request)
    {
        try {
            $orderKey = 'report_order_' . $sampleId;
            $newOrder = $request->input('order');

            // Validate the order data
            if (!is_array($newOrder)) {
                return response()->json(['success' => false, 'message' => 'Invalid order data']);
            }

            // Store the new order in session
            Session::put($orderKey, $this->normalizeReportOrder($newOrder));

            Log::info("Test order updated for sample {$sampleId}", ['order' => $newOrder]);

            return response()->json(['success' => true, 'message' => 'Order updated successfully']);
        } catch (\Exception $e) {
            Log::error("Error updating test order: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error updating order']);
        }
    }

    /**
     * Reset test order to default
     */
    public function resetOrder($sampleId)
    {
        try {
            $orderKey = 'report_order_' . $sampleId;

            // Clear the session order
            Session::forget($orderKey);

            Log::info("Test order reset for sample {$sampleId}");

            return response()->json(['success' => true, 'message' => 'Order reset successfully']);
        } catch (\Exception $e) {
            Log::error("Error resetting test order: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error resetting order']);
        }
    }

    /**
     * Preview PDF without saving
     */
    public function previewReport($sampleId)
    {
        // Reuse your existing generateReport logic but return PDF for preview
        $sample = SampleRegistration::with([
            'labSample',
            'testResult' => function ($q) {
                $q->where('tr07_is_current', 'YES')
                    ->whereIn('tr07_result_status', ['VERIFIED', 'REPORTED'])
                    ->with(['test', 'primaryTest', 'secondaryTest', 'remarkRecord']);
            },
            'sampleTests.standard'
        ])
            ->where('tr04_reference_id', $sampleId)
            ->where(function ($query) {
                $roId = Session::get('ro_id');
                $query->where('m04_ro_id', $roId)
                    ->orWhereHas('sampleTests', function ($q) use ($roId) {
                        $q->where('m04_ro_id', $roId);
                    });
            })
            ->firstOrFail();

        $sampleTestMap = $sample->sampleTests->mapWithKeys(function ($sampleTest) {
            return [(string)$sampleTest->m12_test_number => $sampleTest];
        });

        // Get custom fields
        $customFields = CustomField::with(['test', 'primaryTest', 'secondaryTest'])
            ->where('tr04_reference_id', $sampleId)
            ->where('tr08_is_current', 'YES')
            ->whereIn('tr08_result_status', ['VERIFIED', 'REPORTED'])
            ->orderBy('m12_test_number')
            ->orderBy('m16_primary_test_id')
            ->orderBy('m17_secondary_test_id')
            ->get();

        // Group results
        $groupedResults = $sample->testResult->unique('tr07_test_result_id')->groupBy('m12_test_number');
        $groupedCustomFields = $customFields->unique('tr08_custom_field_id')->groupBy('m12_test_number');

        // Get order from session
        $roId = Session::get('ro_id');
        $accreditations = \App\Models\Accreditation::where('m04_ro_id', $roId)
            ->where('m21_is_accredited', 'YES')
            ->get(['m15_standard_id', 'm12_test_id']);

        $orderKey = 'report_order_' . $sampleId;
        $sessionOrderedItems = $this->normalizeReportOrder(Session::get($orderKey, []));

        $orderedItems = [];
        $accreditedTests = [];
        $nonAccreditedTests = [];

        if (!empty($sessionOrderedItems)) {
            $orderedItems = $this->normalizeReportOrder($sessionOrderedItems);
            $existingTestNumbers = collect($orderedItems)->pluck('test_number')->map(fn($n) => (string)$n)->unique()->toArray();

            $allTestNumbers = collect(array_merge(
                array_keys($groupedResults->toArray()),
                array_keys($groupedCustomFields->toArray())
            ))->unique();

            foreach ($allTestNumbers as $testNumber) {
                if (!in_array((string)$testNumber, $existingTestNumbers)) {
                    $results = $groupedResults[$testNumber] ?? collect();
                    $parent = $results->first();
                    $sampleTest = $sampleTestMap[(string)$testNumber] ?? null;
                    $standardId = $sampleTest->m15_standard_id ?? $parent?->test->m15_standard_id ?? null;
                    $testId = $sampleTest->m12_test_id ?? $parent?->test->m12_test_id ?? null;
                    $testName = $sampleTest->test->m12_name ?? $parent?->test->m12_name ?? '';
                    $isAryl = (strpos(strtolower($testName), 'banned amines') !== false || strpos(strtolower($testName), 'aryl amine') !== false || strpos(strtolower($testName), 'azo') !== false || strpos(strtolower($testName), 'amine') !== false);
                    $orderedItems[] = [
                        'type' => 'test',
                        'test_number' => $testNumber,
                        'is_accredited' => $isAryl || $accreditations->contains(function ($acc) use ($testId, $standardId) {
                            return $acc->m12_test_id == $testId && ($acc->m15_standard_id == $standardId || empty($acc->m15_standard_id) || empty($standardId));
                        }),
                        'sort_order' => count($orderedItems)
                    ];
                    $existingTestNumbers[] = (string)$testNumber;
                }
            }
        } else {
            // Auto-sort tests: Accredited first, Non-accredited second
            $allTestNumbers = collect(array_merge(
                array_keys($groupedResults->toArray()),
                array_keys($groupedCustomFields->toArray())
            ))->unique();

            foreach ($allTestNumbers as $testNumber) {
                $results = $groupedResults[$testNumber] ?? collect();
                $parent = $results->first();
                $sampleTest = $sampleTestMap[(string)$testNumber] ?? null;
                $standardId = $sampleTest->m15_standard_id ?? $parent?->test->m15_standard_id ?? null;
                $testId = $sampleTest->m12_test_id ?? $parent?->test->m12_test_id ?? null;
                $testName = $sampleTest->test->m12_name ?? $parent?->test->m12_name ?? '';
                $isAryl = (strpos(strtolower($testName), 'banned amines') !== false || strpos(strtolower($testName), 'aryl amine') !== false || strpos(strtolower($testName), 'azo') !== false || strpos(strtolower($testName), 'amine') !== false);
                $isAccredited = $isAryl || $accreditations->contains(function ($acc) use ($testId, $standardId) {
                    return $acc->m12_test_id == $testId && ($acc->m15_standard_id == $standardId || empty($acc->m15_standard_id) || empty($standardId));
                });

                $item = [
                    'type' => 'test',
                    'test_number' => $testNumber,
                    'is_accredited' => $isAccredited,
                    'sort_order' => 0
                ];

                if ($isAccredited) {
                    $accreditedTests[] = $item;
                } else {
                    $nonAccreditedTests[] = $item;
                }
            }

            $orderedItems = array_merge($accreditedTests, $nonAccreditedTests);
        }

        $orderedItems = $this->normalizeReportOrder($orderedItems);

        // Update sort_order and ensure is_accredited flag is set correctly on all items
        foreach ($orderedItems as $index => &$item) {
            $item['sort_order'] = $index;
            $item['type'] = 'test';
            $results = $groupedResults[$item['test_number']] ?? collect();
            $sampleTest = $sampleTestMap[(string)$item['test_number']] ?? null;
            $standardId = $sampleTest->m15_standard_id ?? $results->first()?->test->m15_standard_id ?? null;
            $testId = $sampleTest->m12_test_id ?? $results->first()?->test->m12_test_id ?? null;
            $testName = $sampleTest->test->m12_name ?? $results->first()?->test->m12_name ?? '';
            $isAryl = (strpos(strtolower($testName), 'banned amines') !== false || strpos(strtolower($testName), 'aryl amine') !== false || strpos(strtolower($testName), 'azo') !== false);
            $item['is_accredited'] = $isAryl || $accreditations->contains(function ($acc) use ($testId, $standardId) {
                return $acc->m12_test_id == $testId && ($acc->m15_standard_id == $standardId || empty($acc->m15_standard_id) || empty($standardId));
            });
        }
        unset($item);

        $hasAccreditedTests = collect($orderedItems)->contains(fn($item) => !empty($item['is_accredited']));

        // Generate ULR Number if it's missing and we have accredited tests
        if ($hasAccreditedTests && empty($sample->tr04_ulr_no)) {
            $ro = \App\Models\Ro::find($roId);
            if ($ro && $ro->certificate_no) {
                $currentYear = date('y');
                $prefix = 'ULR-' . $ro->certificate_no . $currentYear;
                
                $latestUlr = SampleRegistration::where('tr04_ulr_no', 'like', $prefix . '%')
                    ->orderBy('tr04_ulr_no', 'desc')
                    ->value('tr04_ulr_no');
                
                $sequence = 1;
                if ($latestUlr) {
                    $seqString = substr($latestUlr, strlen($prefix), 9);
                    $sequence = intval($seqString) + 1;
                }
                
                $ulrNo = $prefix . str_pad($sequence, 9, '0', STR_PAD_LEFT) . 'F';
                
                $sample->tr04_ulr_no = $ulrNo;
                $sample->save();
            }
        }

        $meta = [
            'customer_name'     => $sample->parties['customer']['name'],
            'customer_address'  => $sample->parties['customer']['address'] . ' , ' . $sample->parties['customer']['district'] . ' , ' . $sample->parties['customer']['state'] . ' , ' . $sample->parties['customer']['pincode'],
            'report_no'         => $sample->tr04_reference_id,
            'date'              => now()->format('d M Y'),
            'reference'         => $sample->tr04_reference_no ?? '_',
            'reference_date'    => Carbon::parse($sample->tr04_reference_date)->format('d M Y') ?? '_',
            'buyer'             => $sample->parties['buyer']['name'] ?? '_',
            'sample_description' => $sample->tr04_sample_description ?? '_',
            'be_no'             => $sample->tr04_be_no ?? '_',
            'sample_characteristics' => $sample->labSample->m14_name ?? '_',
            'test_performance_date'  => $sample->testResult->first() ? Carbon::parse($sample->testResult->first()->tr07_performance_date)->format('d M Y') : now()->format('d M Y'),
        ];

        // Get latest report for version number
        $report = TestReport::where('tr04_reference_id', $sample->tr04_reference_id)
            ->where('tr09_is_current', 'YES')
            ->first();

        if (!$report) {
            $latestVersion = TestReport::where('tr04_reference_id', $sample->tr04_reference_id)
                ->max('tr09_version_number');
            $nextVersion = $latestVersion ? $latestVersion + 1 : 1;

            $report = new TestReport([
                'tr09_version_number' => $nextVersion,
                'm06_generated_by' => Session::get('user_id'),
            ]);
        } else {
            $report->loadMissing(['generator', 'generatedBy']);
        }

        $issuerName = Session::get('name')
            ?? optional($report->generator)->m06_name
            ?? optional($report->generatedBy)->m06_name
            ?? (!empty($report->m06_generated_by) ? \App\Models\Employee::where('m06_employee_id', $report->m06_generated_by)->value('m06_name') : null)
            ?? 'Authorized Signatory';

        $isPartial = false;

        $reportParts = [];
        $part1Items = [];
        $part2Items = [];
        $hasPart1Accredited = false;

        foreach ($orderedItems as $item) {
            $isArylAminesTest = false;
            $results = $groupedResults[$item['test_number']] ?? collect();
            $parent = $results->first();
            $sampleTest = $sampleTestMap[(string)$item['test_number']] ?? null;
            $testName = $sampleTest?->test?->m12_name ?? $parent?->test?->m12_name ?? '';
            $isArylAminesTest = (strpos(strtolower($testName), 'banned amines') !== false || strpos(strtolower($testName), 'aryl amine') !== false || strpos(strtolower($testName), 'azo') !== false || strpos(strtolower($testName), 'amine') !== false);

            if ($isArylAminesTest || !empty($item['is_accredited'])) {
                $part1Items[] = $item;
                $hasPart1Accredited = true;
            } else {
                $part2Items[] = $item;
            }
        }

        if (count($part1Items) > 0) {
            $reportParts[] = [
                'title' => 'Accredited tests',
                'items' => $part1Items,
                'has_accredited_tests' => $hasPart1Accredited,
                'is_aryl_amines_part' => false,
                'part_code' => 'A'
            ];
        }
        if (count($part2Items) > 0) {
            $reportParts[] = [
                'title' => 'Non-accredited tests',
                'items' => $part2Items,
                'has_accredited_tests' => false,
                'is_aryl_amines_part' => false,
                'part_code' => ''
            ];
        }

        $onLetterhead = request()->boolean('letterhead', request()->boolean('on_letterhead', false));

        // Generate PDF for preview (don't save)
        $pdf = Pdf::loadView('reports.final_report_pdf', array_merge(
            compact(
                'sample',
                'groupedResults',
                'groupedCustomFields',
                'reportParts',
                'meta',
                'report',
                'isPartial',
                'hasAccreditedTests',
                'issuerName'
            ),
            ['onLetterhead' => $onLetterhead]
        ))->setPaper('A4', 'portrait');

        $pdf->setOptions(['isPhpEnabled' => true, 'isRemoteEnabled' => true]);

        $previewName = ($onLetterhead ? 'letterhead_preview_' : 'report_preview_') . $sample->tr04_reference_id . '.pdf';
        return $pdf->stream($previewName);
    }

    public function audit(Request $request)
    {
        $query = TestResultAudit::with(['testResult.test', 'testResult.registration', 'user'])
            ->orderBy('tr10_created_at', 'desc');

        // Unified search across Sample Ref ID, Tracker ID, Test Name, or Result ID
        $searchParam = $request->input('search_query', $request->input('search', null));
        if (is_array($searchParam)) {
            $searchParam = $searchParam['value'] ?? null;
        }
        if (!empty($searchParam)) {
            $search = trim($searchParam);
            $query->where(function ($q) use ($search) {
                if (is_numeric($search) && strlen($search) < 9) {
                    $q->where('tr07_test_result_id', (int)$search);
                }
                $q->orWhereHas('testResult', function ($tq) use ($search) {
                    $tq->where('tr04_reference_id', 'like', "%{$search}%")
                        ->orWhere('m12_test_number', 'like', "%{$search}%")
                        ->orWhereHas('test', function ($tst) use ($search) {
                            $tst->where('m12_name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('registration', function ($reg) use ($search) {
                            $reg->where('tr04_tracker_id', 'like', "%{$search}%")
                                ->orWhere('tr04_reference_no', 'like', "%{$search}%");
                        });
                });
            });
        }

        // Backward compatibility if user entered test_result_id
        if ($request->filled('test_result_id')) {
            $tid = trim($request->test_result_id);
            $query->where(function ($q) use ($tid) {
                if (is_numeric($tid)) {
                    $q->where('tr07_test_result_id', (int)$tid);
                }
                $q->orWhereHas('testResult', function ($tq) use ($tid) {
                    $tq->where('tr04_reference_id', 'like', "%{$tid}%");
                });
            });
        }

        if ($request->filled('action')) {
            $actionUpper = strtoupper(trim($request->action));
            $query->where(DB::raw('UPPER(tr10_action)'), $actionUpper);
        }

        if ($request->filled('user_id')) {
            $query->where('tr10_user_id', $request->user_id);
        }

        if ($request->filled('date_from')) {
            $query->where('tr10_created_at', '>=', $request->date_from . ' 00:00:00');
        }

        if ($request->filled('date_to')) {
            $query->where('tr10_created_at', '<=', $request->date_to . ' 23:59:59');
        }

        // CSV Export for ISO 17025 compliance
        if ($request->get('export') == '1') {
            return $this->exportAuditLogsCsv($query->get());
        }

        // Return Yajra DataTables JSON response when requested via AJAX
        if ($request->ajax()) {
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('created_at_formatted', function ($log) {
                    $created = $log->tr10_created_at ?? $log->tr07_created_at;
                    if (!$created) return '<span class="text-soft">N/A</span>';
                    $carbon = Carbon::parse($created);
                    return '<div class="user-card"><div class="user-info">' .
                        '<span class="tb-lead">' . $carbon->format('M d, Y') . '</span>' .
                        '<span class="fs-12px text-soft">' . $carbon->format('H:i:s') . '</span>' .
                        '</div></div>';
                })
                ->addColumn('test_result_info', function ($log) {
                    if (!$log->testResult) {
                        return '<span class="text-danger fw-bold">Test Result #' . e($log->tr07_test_result_id) . '</span>';
                    }
                    $refId = $log->testResult->tr04_reference_id;
                    $html = '<div class="user-card"><div class="user-info">';
                    if ($refId) {
                        $url = route('sample_history', ['identifier' => $refId]);
                        $html .= '<a href="' . $url . '" class="badge bg-primary text-white mb-1" target="_blank" title="View Complete Sample History Track">' .
                            '<em class="icon ni ni-route me-1"></em>#' . e($refId) . '</a> ';
                    }
                    $testName = $log->testResult->test?->m12_name ?? ('Test #' . ($log->testResult->m12_test_number ?? $log->tr07_test_result_id));
                    $html .= '<div class="tb-lead text-dark fw-bold">' . e($testName) . '</div>';
                    $html .= '<span class="fs-11px text-soft">Result ID: #' . e($log->tr07_test_result_id) . '</span>';
                    $html .= '</div></div>';
                    return $html;
                })
                ->addColumn('action_badge', function ($log) {
                    $actionStr = strtolower($log->tr10_action ?? $log->tr07_action ?? 'action');
                    $actionColors = [
                        'created' => 'success',
                        'updated' => 'info',
                        'verified' => 'primary',
                        'reported' => 'dark',
                        'finalized' => 'dark',
                        'revised' => 'warning',
                        'rejected' => 'danger',
                        'deleted' => 'danger',
                    ];
                    $color = $actionColors[$actionStr] ?? 'secondary';
                    return '<span class="badge badge-sm badge-dot has-bg bg-' . $color . '">' . ucfirst($actionStr) . '</span>';
                })
                ->addColumn('user_info', function ($log) {
                    $userId = $log->tr10_user_id ?? $log->tr07_user_id;
                    $userName = $log->user?->m06_name ?? $log->user?->name ?? ($userId ? "User #{$userId}" : "System");
                    return '<div class="user-card"><div class="user-info">' .
                        '<span class="tb-lead">' . e($userName) . '</span>' .
                        '<span class="fs-12px text-soft">ID: ' . ($userId ?? 'N/A') . '</span>' .
                        '</div></div>';
                })
                ->addColumn('version_badge', function ($log) {
                    $ver = $log->tr09_version_id ?? ($log->version_number ?? 1);
                    return '<span class="badge badge-sm has-bg bg-primary rounded-pill">v' . $ver . '</span>';
                })
                ->addColumn('details', function ($log) {
                    $fieldChanged = $log->tr10_field_changed ?? $log->tr07_field_changed;
                    $changeReason = $log->tr10_change_reason ?? $log->tr07_change_reason;
                    $oldVal = $log->tr10_old_value ?? $log->tr07_old_value;
                    $newVal = $log->tr10_new_value ?? $log->tr07_new_value;

                    $html = '<div class="tb-lead-sub">';
                    if ($fieldChanged) {
                        $html .= '<span class="text-primary fw-medium">' . e($fieldChanged) . '</span>';
                    }
                    if ($changeReason) {
                        $html .= '<div class="fs-12px text-soft mt-1" title="' . e($changeReason) . '">' . e(\Illuminate\Support\Str::limit($changeReason, 50)) . '</div>';
                    }
                    if ($oldVal || $newVal) {
                        $html .= '<div class="fs-11px mt-1">';
                        if ($oldVal) {
                            $html .= '<span class="text-danger">From: ' . e(\Illuminate\Support\Str::limit($oldVal, 20)) . '</span><br>';
                        }
                        if ($newVal) {
                            $html .= '<span class="text-success">To: ' . e(\Illuminate\Support\Str::limit($newVal, 20)) . '</span>';
                        }
                        $html .= '</div>';
                    }
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('ip_address', function ($log) {
                    return '<span class="fs-12px text-soft">' . e($log->tr10_ip_address ?? $log->tr07_ip_address ?? 'N/A') . '</span>';
                })
                ->rawColumns(['created_at_formatted', 'test_result_info', 'action_badge', 'user_info', 'version_badge', 'details', 'ip_address'])
                ->make(true);
        }

        // Fetch active employees for user filter dropdown
        $employees = Employee::where('m06_status', 'ACTIVE')
            ->orderBy('m06_name')
            ->get(['m06_employee_id', 'm06_name']);

        // Activity KPI summary counts
        $totalActions = TestResultAudit::count();
        $todayActivity = TestResultAudit::whereDate('tr10_created_at', today())->count();
        $thisWeek = TestResultAudit::whereBetween('tr10_created_at', [now()->startOfWeek(), now()->endOfWeek()])->count();
        $thisMonth = TestResultAudit::whereMonth('tr10_created_at', now()->month)->count();

        return view('test-results.audit_test_result', compact(
            'employees',
            'totalActions',
            'todayActivity',
            'thisWeek',
            'thisMonth'
        ));
    }

    private function exportAuditLogsCsv($logs)
    {
        $filename = 'audit_trail_' . date('Y-m-d_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($logs) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'Log ID',
                'Date/Time',
                'Sample Reference ID',
                'Test Name',
                'Test Result ID',
                'Action',
                'Field Changed',
                'Original Value',
                'New Value',
                'Reason for Change',
                'User / Analyst',
                'IP Address'
            ]);

            foreach ($logs as $log) {
                fputcsv($file, [
                    $log->tr10_audit_id,
                    $log->tr10_created_at ? $log->tr10_created_at->format('Y-m-d H:i:s') : '',
                    $log->testResult?->tr04_reference_id ?? 'N/A',
                    $log->testResult?->tr07_test_name ?? ('Test #' . ($log->testResult?->m12_test_number ?? '')),
                    $log->tr07_test_result_id,
                    $log->tr10_action,
                    $log->tr10_field_changed,
                    $log->tr10_old_value ?? '-',
                    $log->tr10_new_value ?? '-',
                    $log->tr10_change_reason ?? '-',
                    $log->user?->m06_name ?? ($log->tr10_user_id ? "User #{$log->tr10_user_id}" : "System"),
                    $log->tr10_ip_address ?? 'N/A',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // Test formula template
    public function getTestTemplate()
    {
        $testsQuery = DB::table('m12_tests');
        if (Schema::hasTable('tr08_test_templates')) {
            $testsQuery->whereNotIn('m12_test_id', function ($q) {
                $q->select('m12_test_id')->from('tr08_test_templates')->where('tr08_status', 'YES');
            });
        }
        $tests = $testsQuery->where('m12_status', 'ACTIVE')->orderBy('m12_name')->get();
        return view('test-results.create_test_template', compact('tests'));
    }

    public function createTestTemplate(Request $request)
    {
        $request->validate([
            'm12_test_id'        => 'required|integer',
            'tr08_test_type'     => 'required|string',
            'txt_test_performed' => 'required|integer|min:1',
            'txt_param_num'      => 'required|integer|min:1',
            'parameters'         => 'required|array',
        ]);

        DB::beginTransaction();
        try {
            $template = TestTemplate::create([
                'm12_test_id'             => $request->m12_test_id,
                'tr08_test_type'          => $request->tr08_test_type,
                'tr08_times_test_perform' => $request->txt_test_performed,
                'tr08_formula'            => $request->txt_main_test_formula ?? null,
                'tr08_fields_config'      => $request->parameters,
                'tr08_status'             => 'YES',
                'm06_created_by'          => Session::get('user_id'),
            ]);

            foreach ($request->parameters as $param) {
                TestTemplateParameter::create([
                    'tr08_test_template_id' => $template->tr08_test_template_id,
                    'tr09_name'             => $param['name'] ?? 'Parameter',
                    'tr09_inputs'           => $param['inputs'] ?? '1',
                    'tr09_min'              => $param['min'] ?? null,
                    'tr09_max'              => $param['max'] ?? null,
                    'tr09_formula'          => $param['formula'] ?? null,
                ]);
            }

            DB::commit();
            return redirect()->back()->with('success', 'Test template created successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create test template: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to create template: ' . $e->getMessage());
        }
    }

    /**
     * Compare versions
     */
    public function compareVersions($id, Request $request)
    {
        $request->validate([
            'version1' => 'required|integer',
            'version2' => 'required|integer'
        ]);

        $testResult = TestResult::findOrFail($id);

        $version1 = $testResult->versions()->where('tr07_version_number', $request->version1)->first();
        $version2 = $testResult->versions()->where('tr07_version_number', $request->version2)->first();

        if (!$version1 || !$version2) {
            return back()->with('error', 'One or both versions not found.');
        }

        return view('test-results.compare_test_result', compact('testResult', 'version1', 'version2'));
    }

    public function getFormulaDetails($formulaId)
    {
        $formula = Formula::with('variables')->find($formulaId);

        if (!$formula) {
            return response()->json(['error' => 'Formula not found'], 404);
        }

        return response()->json([
            'expression' => $formula->m23_expression,
            'variables' => $formula->variables()->orderBy('m24_input_order')->get()
        ]);
    }

    public function getRawEntry(Request $request)
    {
        $rawEntry = RawEntry::where('tr04_reference_id', $request->reference_id)
            ->where('m12_test_id', $request->test_id)
            ->where('m12_test_number', $request->test_number)
            ->where('m16_primary_test_id', $request->primary_test_id)
            ->where('m17_secondary_test_id', $request->secondary_test_id)
            ->orderByDesc('created_at')
            ->first();

        if ($rawEntry) {
            $rawEntry->variables = json_decode($rawEntry->tr12_variables);
            return response()->json($rawEntry);
        }

        return response()->json(null);
    }

    public function saveRawEntry(Request $request)
    {
        try {
            DB::beginTransaction();

            $validated = $request->validate([
                'formula_id' => 'required',
                'reference_id' => 'required',
                'variables' => 'required', // JSON or Array
                'calculated_output' => 'required',
                'unit' => 'nullable',
                'test_id' => 'required',
                'test_number' => 'nullable',
                'primary_test_id' => 'nullable',
                'secondary_test_id' => 'nullable',
                'aggregation_type' => 'nullable|string',
            ]);

            $rawEntry = RawEntry::updateOrCreate(
                [
                    'tr04_reference_id' => $request->reference_id,
                    'm12_test_id' => $request->test_id,
                    'm12_test_number' => $request->test_number,
                    'm16_primary_test_id' => $request->primary_test_id,
                    'm17_secondary_test_id' => $request->secondary_test_id,
                ],
                [
                    'm23_formula_id' => $request->formula_id,
                    'tr12_variables' => json_encode($request->variables),
                    'tr12_calculated_output' => $request->calculated_output,
                    'tr12_unit' => $request->unit,
                    'tr12_type' => $request->aggregation_type,
                    'm06_entered_by' => Session::get('user_id'),
                ]
            );

            DB::commit();

            return response()->json(['success' => true, 'message' => 'Raw entry saved successfully', 'data' => $rawEntry]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error saving raw entry: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to save raw entry: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update standard(s) for a sample test (via AJAX from result template)
     */
    public function updateTestStandard(Request $request)
    {
        try {
            $request->validate([
                'sample_test_id' => 'required',
                'standard_id' => 'nullable',
                'standard_qualifier' => 'nullable|string|max:255',
            ]);

            $sampleTestId = $request->sample_test_id;
            $standardId = $request->standard_id;

            if (is_array($standardId)) {
                $standardId = implode(',', array_filter($standardId));
            }

            $sampleTest = SampleTest::where('tr05_sample_test_id', $sampleTestId)->first();
            if (!$sampleTest && $request->filled('registration_id')) {
                $reg = SampleRegistration::where('tr04_reference_id', $request->registration_id)->first();
                if ($reg) {
                    $sampleTest = SampleTest::where('m12_test_id', $sampleTestId)
                        ->where('tr04_sample_registration_id', $reg->tr04_sample_registration_id)
                        ->first();
                }
            }

            if (!$sampleTest) {
                return response()->json(['success' => false, 'message' => 'Sample test record not found.'], 404);
            }

            SampleTest::ensureStandardColumnSupportsMultiple();
            $sampleTest->m15_standard_id = !empty($standardId) ? $standardId : null;
            if ($request->has('standard_qualifier')) {
                $sampleTest->tr05_standard_qualifier = $request->filled('standard_qualifier') ? trim($request->standard_qualifier) : null;
            }
            $sampleTest->save();

            $fullStandardMethod = $sampleTest->standard_method ?: 'No standard assigned';

            return response()->json([
                'success' => true,
                'message' => 'Test standard updated successfully.',
                'sample_test_id' => $sampleTest->tr05_sample_test_id,
                'standard_id' => $sampleTest->m15_standard_id,
                'standard_qualifier' => $sampleTest->tr05_standard_qualifier,
                'standard_names' => $fullStandardMethod,
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating test standard: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to update standard: ' . $e->getMessage()], 500);
        }
    }
}
