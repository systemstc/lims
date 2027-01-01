<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerType;
use App\Models\Department;
use App\Models\LabSample;
use App\Models\Ro;
use App\Models\SampleCustodyLog;
use App\Models\SampleRegistration;
use App\Models\SampleTest;
use App\Models\Standard;
use App\Models\Test;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Models\PaymentLink;
use Yajra\DataTables\Facades\DataTables;

class CustomsInwardController extends Controller
{
    /**
     * Display the Customs Physical Inward Sample Receipt & Dual-Bucket Registration page.
     */
    public function index(Request $request)
    {
        $roId = Session::get('ro_id') ?? 1;

        $departments = Department::where('m13_status', 'ACTIVE')->orderBy('m13_name')->get();
        $labSamples = LabSample::where('m14_status', 'ACTIVE')->orderBy('m14_name')->get();
        $customerTypes = CustomerType::where('m09_status', 'ACTIVE')->get();
        $standards = Standard::where('m15_status', 'ACTIVE')->orderBy('m15_method')->get();

        // Top 50 commonly used active tests for quick initial bucket population
        $availableTests = Test::where('m12_status', 'ACTIVE')
            ->select('m12_test_id', 'm12_test_number', 'm12_name', 'm12_category', 'm15_standard_id')
            ->orderBy('m12_name')
            ->limit(100)
            ->get();

        return view('customs.inward_register', compact(
            'departments',
            'labSamples',
            'customerTypes',
            'standards',
            'availableTests'
        ));
    }

    /**
     * Search Customs BE or ARN from swift_middleware database or microservice API.
     */
    public function searchBeOrArn(Request $request): JsonResponse
    {
        $search = trim($request->input('query', ''));

        if (empty($search)) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide a valid Bill of Entry (BE) Number or ARN.',
            ], 422);
        }

        try {
            $beItem = null;
            $beHeader = null;
            $allBeItems = collect();
            $supportingDocs = [];

            // 1. Try querying via direct DB connection 'swift'
            try {
                $itemQuery = DB::connection('swift')->table('swift_be_items')
                    ->where(function ($q) use ($search) {
                        $q->where('boe_no', $search)
                          ->orWhere('arn', $search);
                    })
                    ->orderBy('item_no', 'asc')
                    ->orderBy('invoice_sr_no', 'asc');

                $matchedItems = $itemQuery->get();
                $beItem = $matchedItems->first();

                if ($beItem) {
                    $beHeader = DB::connection('swift')->table('swift_be_headers')
                        ->where('id', $beItem->be_header_id)
                        ->first();

                    // Fetch ALL items belonging to this BE header so user can pick item/ARN
                    $allBeItems = DB::connection('swift')->table('swift_be_items')
                        ->where('be_header_id', $beItem->be_header_id)
                        ->orderBy('item_no', 'asc')
                        ->orderBy('invoice_sr_no', 'asc')
                        ->get();

                    $supportingDocs = DB::connection('swift')->table('swift_supporting_docs')
                        ->where('boe_no', $beItem->boe_no)
                        ->get()
                        ->toArray();
                } else {
                    // Try finding by header boe_no directly
                    $beHeader = DB::connection('swift')->table('swift_be_headers')
                        ->where('boe_no', $search)
                        ->orderBy('id', 'desc')
                        ->first();

                    if ($beHeader) {
                        $allBeItems = DB::connection('swift')->table('swift_be_items')
                            ->where('be_header_id', $beHeader->id)
                            ->orderBy('item_no', 'asc')
                            ->orderBy('invoice_sr_no', 'asc')
                            ->get();
                        $beItem = $allBeItems->first();
                    }
                }
            } catch (\Throwable $dbEx) {
                Log::warning('Direct swift DB connection failed, attempting microservice fallback: ' . $dbEx->getMessage());
            }

            // 2. Microservice HTTP API fallback if direct DB returned nothing or wasn't reachable
            if (!$beItem && !$beHeader) {
                $microserviceUrl = config('services.swift.url', env('SWIFT_MICROSERVICE_URL', 'https://uat.tclims.in/swift-api'));
                try {
                    $response = Http::timeout(5)->get("{$microserviceUrl}/api/v1/pga/be-search", [
                        'query' => $search,
                    ]);

                    if ($response->successful() && $response->json('data')) {
                        $remoteData = $response->json('data');
                        $beItem = (object) ($remoteData['item'] ?? []);
                        $beHeader = (object) ($remoteData['header'] ?? []);
                        $supportingDocs = $remoteData['documents'] ?? [];
                        $allBeItems = collect([$beItem]);
                    }
                } catch (\Throwable $httpEx) {
                    Log::info('Microservice HTTP lookup omitted or unreachable: ' . $httpEx->getMessage());
                }
            }

            // 3. If found in database or microservice:
            if ($beHeader || $beItem) {
                $rawPayload = [];
                if ($beHeader && !empty($beHeader->raw_payload)) {
                    $rawPayload = is_string($beHeader->raw_payload) ? json_decode($beHeader->raw_payload, true) : (array) $beHeader->raw_payload;
                }

                $beMast = $rawPayload['beMast'][0] ?? $rawPayload;
                $rawBeItems = $rawPayload['beItem'] ?? [];

                $findItemPayload = function ($itemNo, $invSrNo) use ($rawBeItems, $rawPayload) {
                    foreach ($rawBeItems as $ri) {
                        if ((string) ($ri['itemNo'] ?? '') === (string) $itemNo && (string) ($ri['invoiceSrNo'] ?? '1') === (string) $invSrNo) {
                            return $ri;
                        }
                    }
                    return $rawBeItems[0] ?? $rawPayload;
                };

                $beItemPayload = $findItemPayload($beItem->item_no ?? 1, $beItem->invoice_sr_no ?? '1');

                $boeNo = $beItem->boe_no ?? $beHeader->boe_no ?? $search;
                $boeDate = $beItem->boe_date ?? $beHeader->boe_date ?? date('Y-m-d');
                $siteId = $beItem->site_id ?? $beHeader->site_id ?? 'INMAA1';
                $arn = $beItem->arn ?? null;
                $itemNo = $beItem->item_no ?? ($beItemPayload['itemNo'] ?? 1);
                $cthNo = $beItem->cth_no ?? ($beItemPayload['cth'] ?? $rawPayload['cthNo'] ?? null);

                $importerName = $beMast['importerName'] ?? $rawPayload['importerName'] ?? $rawPayload['traderName'] ?? 'Customs Importer';
                $importerIec = $beMast['ieCode'] ?? $rawPayload['iecCode'] ?? $rawPayload['importerIec'] ?? '';
                $importerAddress = trim(implode(', ', array_filter([
                    $beMast['address1'] ?? '',
                    $beMast['address2'] ?? '',
                    $beMast['city'] ?? '',
                ])));
                $importerPin = trim((string) ($beMast['pin'] ?? ''));
                $chaName = $beMast['chaNo'] ?? $rawPayload['chaName'] ?? $rawPayload['cbName'] ?? 'Customs Broker';
                $customerName = 'Dy. Commissioner of Customs';

                $testMemos = $rawPayload['testMemoDetails'] ?? [];
                $findTestMemo = function ($itemNo, $invSrNo) use ($testMemos) {
                    foreach ($testMemos as $m) {
                        if ((string) ($m['itemNo'] ?? '') === (string) $itemNo && (string) ($m['invNo'] ?? '1') === (string) $invSrNo) {
                            return $m;
                        }
                    }
                    return $testMemos[0] ?? null;
                };
                $firstMemo = $findTestMemo($itemNo, $beItem->invoice_sr_no ?? '1');
                $testMemoNo = trim((string) ($firstMemo['testMemoNO'] ?? ''));

                $goodsDescription = trim(($beItemPayload['itemDesc1'] ?? '') . ' ' . ($beItemPayload['itemDesc2'] ?? ''))
                    ?: ($rawPayload['goodsDescription'] ?? $rawPayload['itemDescription'] ?? 'Textile consignment under Customs Clearance');

                // Check existing LIMS registrations for this BE (by BE+TestMemo, ARN, or BE+Item)
                $existingRegs = SampleRegistration::where('tr04_be_no', $boeNo)
                    ->get(['tr04_arn', 'tr04_reference_id', 'tr04_reference_no', 'tr04_item_seq_no']);
                $regByArn = $existingRegs->filter(fn ($r) => !empty($r->tr04_arn))->keyBy('tr04_arn');
                $regByMemo = $existingRegs->filter(fn ($r) => !empty($r->tr04_reference_no))->keyBy('tr04_reference_no');
                $regByItemNo = $existingRegs->keyBy(fn ($r) => (string) $r->tr04_item_seq_no);

                $beItemsList = $allBeItems->map(function ($it) use ($findItemPayload, $findTestMemo, $rawPayload, $regByArn, $regByMemo, $regByItemNo) {
                    $p = $findItemPayload($it->item_no ?? 1, $it->invoice_sr_no ?? '1');
                    $memo = $findTestMemo($it->item_no ?? 1, $it->invoice_sr_no ?? '1');
                    $memoNo = trim((string) ($memo['testMemoNO'] ?? ''));
                    $desc = trim(($p['itemDesc1'] ?? '') . ' ' . ($p['itemDesc2'] ?? ''))
                        ?: ($rawPayload['goodsDescription'] ?? 'Textile consignment under Customs Clearance');
                    $existing = (!empty($it->arn) ? ($regByArn[$it->arn] ?? null) : null)
                        ?? ($memoNo !== '' ? ($regByMemo[$memoNo] ?? null) : null)
                        ?? ($regByItemNo[(string) ($it->item_no ?? '')] ?? null);
                    $limsRef = $existing?->tr04_reference_id ?: ($it->lims_sample_id ?? null);

                    return [
                        'arn'               => $it->arn ?? null,
                        'item_no'           => $it->item_no ?? 1,
                        'invoice_sr_no'     => $it->invoice_sr_no ?? '1',
                        'cth_no'            => $it->cth_no ?? ($p['cth'] ?? ''),
                        'test_memo_no'      => $memoNo,
                        'status'            => $it->status ?? 'PENDING',
                        'lims_sample_id'    => $limsRef,
                        'is_registered'     => !empty($limsRef),
                        'goods_description' => $desc,
                    ];
                })->values()->toArray();

                // Extract suggested tests from payload (testMemoDetails.testInstruction, suggestedTests, testParameters)
                $suggestedTestNames = [];
                if (!empty($rawPayload['suggestedTests']) && is_array($rawPayload['suggestedTests'])) {
                    $suggestedTestNames = $rawPayload['suggestedTests'];
                } elseif (!empty($rawPayload['testParameters']) && is_array($rawPayload['testParameters'])) {
                    $suggestedTestNames = array_column($rawPayload['testParameters'], 'testName');
                } elseif (!empty($rawPayload['testMemoDetails']) && is_array($rawPayload['testMemoDetails'])) {
                    $ignorePlaceholders = ['TEST ENTRY', 'TEST REQUIRED', 'CHECK', 'TESTING', 'NA', 'N/A'];
                    foreach ($rawPayload['testMemoDetails'] as $memo) {
                        $instr = trim((string) ($memo['testInstruction'] ?? ''));
                        if ($instr === '' || in_array(strtoupper($instr), $ignorePlaceholders, true)) {
                            continue;
                        }
                        foreach (preg_split('/[,;\n]+/', $instr) as $part) {
                            $clean = trim($part);
                            if ($clean !== '' && !in_array(strtoupper($clean), $ignorePlaceholders, true)) {
                                $suggestedTestNames[] = $clean;
                            }
                        }
                    }
                    $suggestedTestNames = array_values(array_unique($suggestedTestNames));
                }

                // Match suggested tests against LIMS m12_tests
                $mappedSuggestedTests = $this->matchTestsWithLims($suggestedTestNames);

                return response()->json([
                    'success' => true,
                    'is_found' => true,
                    'data' => [
                        'boe_no'            => $boeNo,
                        'boe_date'          => $boeDate,
                        'site_id'           => $siteId,
                        'arn'               => $arn,
                        'item_no'           => $itemNo,
                        'cth_no'            => $cthNo,
                        'customer_name'     => $customerName,
                        'test_memo_no'      => $testMemoNo,
                        'buyer_name'        => $importerName,
                        'buyer_iec'         => $importerIec,
                        'buyer_address'     => $importerAddress,
                        'buyer_pin'         => $importerPin,
                        'cha_name'          => $chaName,
                        'goods_description' => $goodsDescription,
                        'supporting_docs'   => $supportingDocs,
                        'suggested_tests'   => $mappedSuggestedTests,
                        'lims_sample_id'    => $beItemsList[0]['lims_sample_id'] ?? ($beItem->lims_sample_id ?? null),
                        'be_items'          => $beItemsList,
                    ],
                ]);
            }

            // 4. Not yet ingested into swift_middleware (e.g. physical sample arrived prior to EDI):
            // Return placeholder template with no default tests; user selects real tests from Bucket A.
            $mappedDefaults = [];

            return response()->json([
                'success' => true,
                'is_found' => false,
                'message' => "BE #{$search} not yet in electronic queue. Pre-populating form for physical counter receipt.",
                'data' => [
                    'boe_no'            => $search,
                    'boe_date'          => date('Y-m-d'),
                    'site_id'           => 'INMAA1',
                    'arn'               => 'ARN-' . date('Y') . '-' . substr(md5($search . time()), 0, 8),
                    'item_no'           => 1,
                    'cth_no'            => '',
                    'importer_name'     => '',
                    'importer_iec'      => '',
                    'cha_name'          => '',
                    'goods_description' => 'Imported Textile Goods under Customs SWIFT Clearance',
                    'supporting_docs'   => [],
                    'suggested_tests'   => $mappedDefaults,
                    'lims_sample_id'    => null,
                ],
            ]);

        } catch (\Throwable $e) {
            Log::error('CustomsInwardController@searchBeOrArn error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error querying Customs database: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Search active LIMS tests for auto-complete or live filtering.
     */
    public function searchLimsTests(Request $request): JsonResponse
    {
        $term = trim($request->input('term', ''));

        $query = Test::where('m12_status', 'ACTIVE');

        if (!empty($term)) {
            $query->where(function ($q) use ($term) {
                $q->where('m12_name', 'like', "%{$term}%")
                  ->orWhere('m12_test_number', 'like', "%{$term}%")
                  ->orWhere('m12_alias', 'like', "%{$term}%");
            });
        }

        $tests = $query->select('m12_test_id', 'm12_test_number', 'm12_name', 'm12_category', 'm15_standard_id')
            ->orderBy('m12_name')
            ->limit(50)
            ->get();

        return response()->json([
            'success' => true,
            'tests'   => $tests,
        ]);
    }

    /**
     * Process sample registration from Bucket B and link to Customs SWIFT.
     */
    public function registerSample(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'boe_no'            => 'required|string|max:50',
            'boe_date'          => 'required|date',
            'site_id'           => 'required|string|max:20',
            'arn'               => 'nullable|string|max:60',
            'item_no'           => 'nullable|integer',
            'test_memo_no'      => 'nullable|string|max:100',
            'customer_name'     => 'required|string|max:255',
            'buyer_name'        => 'nullable|string|max:255',
            'buyer_iec'         => 'nullable|string|max:30',
            'buyer_address'     => 'nullable|string|max:500',
            'buyer_pin'         => 'nullable|string|max:20',
            'cha_name'          => 'nullable|string|max:255',
            'goods_description' => 'nullable|string',
            'department_id'     => 'required|exists:m13_departments,m13_department_id',
            'lab_sample_id'     => 'required|exists:m14_lab_samples,m14_lab_sample_id',
            'priority'          => 'required|in:Normal,Tatkal',
            'due_date'          => 'required|date',
            'selected_tests'    => 'required|array|min:1',
            'selected_tests.*.test_name' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $roId = Session::get('ro_id') ?? 1;
            $rawUserId = Session::get('user_id');
            $userId = ($rawUserId && $rawUserId > 0) ? (int)$rawUserId : 1;
            $custodyUserId = ($rawUserId && $rawUserId > 0) ? (int)$rawUserId : null;

            // 0. Prevent duplicate registration by (BE No + Test Memo No), ARN, or (BE No + Item Seq No)
            $inputArn = trim((string) $request->input('arn', ''));
            $testMemoNo = trim((string) $request->input('test_memo_no', ''));

            $duplicate = SampleRegistration::where(function ($q) use ($inputArn, $testMemoNo, $request) {
                if ($testMemoNo !== '') {
                    $q->where('tr04_be_no', $request->boe_no)
                      ->where('tr04_reference_no', $testMemoNo);
                } elseif ($inputArn !== '') {
                    $q->where('tr04_arn', $inputArn);
                } else {
                    $q->where('tr04_be_no', $request->boe_no)
                      ->where('tr04_item_seq_no', $request->item_no ?? 1);
                }
            })->first();

            if ($duplicate) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => "Duplicate blocked: BE #{$request->boe_no}" . ($testMemoNo !== '' ? " / Test Memo #{$testMemoNo}" : '') . " is already registered in LIMS (Reference ID: {$duplicate->tr04_reference_id}).",
                ], 409);
            }

            // 1. Resolve or create Customer in m07_customers (default: Dy. Commissioner of Customs, editable)
            $customerName = trim((string) $request->input('customer_name', 'Dy. Commissioner of Customs')) ?: 'Dy. Commissioner of Customs';
            $customer = Customer::where('m07_name', $customerName)->first()
                ?? Customer::create([
                    'm04_ro_id'            => $roId,
                    'm09_customer_type_id' => 1, // Commercial
                    'm07_name'             => $customerName,
                    'm07_status'           => 'ACTIVE',
                ]);

            // 1b. Resolve or create Buyer (Importer from beMast) -> m07_buyer_id
            $buyerId = null;
            $buyerName = trim((string) $request->input('buyer_name', ''));
            $buyerIec = trim((string) $request->input('buyer_iec', ''));
            $buyerAddress = trim((string) $request->input('buyer_address', ''));
            $buyerPin = trim((string) $request->input('buyer_pin', ''));
            if ($buyerName !== '') {
                $buyer = ($buyerIec !== '' ? Customer::where('m07_iec_code', $buyerIec)->first() : null)
                    ?? Customer::where('m07_name', $buyerName)->first();

                if (!$buyer) {
                    $buyer = Customer::create([
                        'm04_ro_id'            => $roId,
                        'm09_customer_type_id' => 1,
                        'm07_name'             => $buyerName,
                        'm07_iec_code'         => $buyerIec ?: null,
                        'm07_address'          => $buyerAddress ?: null,
                        'm07_pincode'          => $buyerPin ?: null,
                        'm07_status'           => 'ACTIVE',
                    ]);
                } else {
                    $updates = array_filter([
                        'm07_iec_code' => empty($buyer->m07_iec_code) && $buyerIec !== '' ? $buyerIec : null,
                        'm07_address'  => empty($buyer->m07_address) && $buyerAddress !== '' ? $buyerAddress : null,
                        'm07_pincode'  => empty($buyer->m07_pincode) && $buyerPin !== '' ? $buyerPin : null,
                    ]);
                    if (!empty($updates)) {
                        $buyer->update($updates);
                    }
                }
                $buyerId = $buyer->m07_customer_id;
            }

            // 1c. Resolve or create CHA / Customs Broker (beMast.chaNo) -> m07_cha_id
            $chaId = null;
            $chaName = trim((string) $request->input('cha_name', ''));
            if ($chaName !== '' && strcasecmp($chaName, 'Customs Broker') !== 0) {
                $cha = Customer::where('m07_name', $chaName)->first()
                    ?? Customer::create([
                        'm04_ro_id'            => $roId,
                        'm09_customer_type_id' => 1,
                        'm07_name'             => $chaName,
                        'm07_status'           => 'ACTIVE',
                    ]);
                $chaId = $cha->m07_customer_id;
            }

            // 2. Process tests in Bucket B: Match or auto-create in m12_tests
            $processedTests = [];
            $m12TestIdsArray = [];

            foreach ($request->input('selected_tests') as $testItem) {
                $testName = trim($testItem['test_name']);
                $testId = !empty($testItem['test_id']) ? (int) $testItem['test_id'] : null;
                $isCustomsSuggested = !empty($testItem['is_customs_suggested']);

                $testRecord = null;
                if ($testId) {
                    $testRecord = Test::find($testId);
                }

                if (!$testRecord) {
                    // Try exact name match
                    $testRecord = Test::where('m12_name', $testName)->first();
                }

                // If still not found in LIMS, auto-create it in m12_tests!
                if (!$testRecord) {
                    $testRecord = Test::create([
                        'm10_sample_id'     => 1, // Textiles
                        'm12_name'          => $testName,
                        'm12_category'      => 'NUMERIC',
                        'm12_input_mode'    => 'SINGLE',
                        'm12_status'        => 'ACTIVE',
                        'm13_department_id' => $request->department_id,
                        'm14_lab_sample_id' => (string) $request->lab_sample_id,
                        'm12_charge'        => 0,
                        'tr01_created_by'   => $userId,
                    ]);
                    Log::info("CustomsInward: Auto-created new test in m12_tests: [ID: {$testRecord->m12_test_id}] {$testName}");
                }

                $processedEntry = [
                    'test_id'               => $testRecord->m12_test_id,
                    'test_number'           => $testRecord->m12_test_number,
                    'test_name'             => $testRecord->m12_name,
                    'standard_id'           => $testItem['standard_id'] ?? $testRecord->m15_standard_id ?? null,
                    'is_customs_suggested'  => $isCustomsSuggested,
                ];

                $processedTests[] = $processedEntry;
                $m12TestIdsArray[] = [
                    'test_id'     => $testRecord->m12_test_id,
                    'test_number' => $testRecord->m12_test_number,
                    'standard_id' => $processedEntry['standard_id'],
                ];
            }

            // 3. Generate standard LIMS Reference ID and Tracker ID
            $refId = generateReferenceId($request->department_id, 1, 1, $request->lab_sample_id);
            $tracId = generateTrackerId($refId);

            // 4. Create SampleRegistration in tr04_sample_registrations
            $arn = $request->arn ?: ('ARN-' . date('Y') . '-' . substr(md5($request->boe_no . $refId), 0, 8));

            $registration = SampleRegistration::create([
                'm04_ro_id'                 => $roId,
                'tr04_reference_id'         => $refId,
                'tr04_tracker_id'           => $tracId,
                'm09_customer_type_id'      => 1,
                'tr04_commercial_type'      => 1,
                'm07_customer_id'           => $customer->m07_customer_id,
                'm08_customer_location_id'  => 0,
                'm07_buyer_id'              => $buyerId,
                'm07_cha_id'                => $chaId,
                'tr04_payment_by'           => 'first_party',
                'tr04_report_to'            => json_encode(['first_party']),
                'tr04_reference_no'         => $testMemoNo !== '' ? $testMemoNo : $arn,
                'tr04_reference_date'       => $request->boe_date,
                'tr04_received_via'         => 'Customs Physical Inward',
                'tr04_details'              => "Customs SWIFT BE: {$request->boe_no}" . ($testMemoNo !== '' ? ", Test Memo: {$testMemoNo}" : '') . ", Port: {$request->site_id}, Item: " . ($request->item_no ?? 1),
                'm13_department_id'         => $request->department_id,
                'm14_lab_sample_id'         => $request->lab_sample_id,
                'tr04_sample_type'          => $request->priority,
                'tr04_number_of_samples'    => 1,
                'tr04_sample_description'   => $request->goods_description ?: 'Customs Inward Textile Consignment',
                'tr04_sample_mark'          => 'BE/' . $request->boe_no . '/ITM' . ($request->item_no ?? 1),
                'tr04_be_no'                => $request->boe_no,
                'tr04_sample_source'        => 'CUSTOMS_SWIFT',
                'tr04_arn'                  => $arn,
                'tr04_site_id'              => $request->site_id,
                'tr04_item_seq_no'          => $request->item_no ?? 1,
                'tr04_swift_status'         => 'IN_PROGRESS',
                'm12_test_ids'              => json_encode($m12TestIdsArray),
                'tr04_testing_charges'      => 0,
                'tr04_additional_charges'   => 0,
                'tr04_total_charges'        => 0,
                'tr04_payment_status'       => 'NOT_APPLICABLE',
                'tr04_expected_date'        => $request->due_date,
                'tr04_progress'             => 'REGISTERED',
                'tr04_current_custody_role' => 'Manager',
                'tr04_created_by'           => $userId,
            ]);

            // 5. Create SampleTest rows in tr05_sample_tests
            foreach ($processedTests as $testInfo) {
                SampleTest::create([
                    'tr04_sample_registration_id' => $registration->tr04_sample_registration_id,
                    'm12_test_id'                 => $testInfo['test_id'],
                    'm12_test_number'             => $testInfo['test_number'],
                    'm04_ro_id'                   => $roId,
                    'm15_standard_id'             => $testInfo['standard_id'],
                    'tr05_status'                 => 'PENDING',
                    'tr05_customs_suggested'      => $testInfo['is_customs_suggested'],
                ]);
            }

            // 6. Record Initial Custody Log
            SampleCustodyLog::create([
                'tr04_sample_registration_id' => $registration->tr04_sample_registration_id,
                'tr04_reference_id'           => $registration->tr04_reference_id,
                'm04_ro_id'                   => $roId,
                'from_role'                   => 'Customs Gate',
                'from_user_id'                => $custodyUserId,
                'from_name'                   => Session::get('name') ?? 'Reception Gate',
                'to_role'                     => 'Manager',
                'action_type'                 => 'REGISTRATION',
                'clarification_remark'        => "Customs SWIFT sample inward confirmed. BE: {$request->boe_no}, Tests: " . count($processedTests),
                'is_resolved'                 => true,
            ]);

            // 7. Update swift_middleware records if accessible
            try {
                $swiftItemQuery = DB::connection('swift')->table('swift_be_items');
                if (!empty($arn)) {
                    $swiftItemQuery->where('arn', $arn);
                } else {
                    $swiftItemQuery->where('boe_no', $request->boe_no)
                        ->where('item_no', $request->item_no ?? 1);
                }
                $swiftItemQuery->update([
                    'lims_sample_id' => $registration->tr04_sample_registration_id,
                    'updated_at'     => now(),
                ]);
            } catch (\Throwable $swiftEx) {
                Log::info("Could not update swift_middleware DB directly: " . $swiftEx->getMessage());
            }

            DB::commit();

            return response()->json([
                'success'       => true,
                'message'       => "Customs Sample registered successfully into LIMS with Reference ID: {$refId}",
                'reference_id'  => $refId,
                'arn'           => $arn,
                'redirect_url'  => route('view_registered_samples'),
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('CustomsInwardController@registerSample error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to register Customs sample: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Raise a clarification query to Indian Customs SWIFT (API 2.11).
     */
    public function raiseSwiftQuery(Request $request): JsonResponse
    {
        $request->validate([
            'sample_id'    => 'required',
            'query_reason' => 'required|string|min:5|max:1000',
            'query_scope'  => 'required|in:SAMPLE_CLARIFICATION,TEST_AMENDMENT,DOCUMENTS_REQUIRED,OTHER',
        ]);

        try {
            $sample = SampleRegistration::where('tr04_sample_registration_id', $request->sample_id)
                ->orWhere('tr04_reference_id', $request->sample_id)
                ->firstOrFail();

            $cleanRemark = trim($request->query_reason);

            // Log query in swift_middleware if connected
            try {
                DB::connection('swift')->table('swift_queries')->insert([
                    'boe_no'          => $sample->tr04_be_no,
                    'site_id'         => $sample->tr04_site_id ?? 'INMAA1',
                    'query_text'      => $cleanRemark,
                    'query_type'      => $request->query_scope,
                    'status'          => 'RAISED',
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            } catch (\Throwable $ex) {}

            // Update sample custody and clarification flags
            $sample->update([
                'tr04_is_under_clarification'      => 1,
                'tr04_latest_clarification_remark' => "[SWIFT Query: {$request->query_scope}] {$cleanRemark}",
                'tr04_swift_status'                => 'QUERY_RAISED',
            ]);

            // Dispatch to microservice API (API 2.11 Query Push)
            $microserviceUrl = config('services.swift.url', env('SWIFT_MICROSERVICE_URL', 'https://uat.tclims.in/swift-api'));
            $swiftResponse = null;
            if (!empty($sample->tr04_arn)) {
                $res = Http::withoutVerifying()->timeout(15)->post("{$microserviceUrl}/api/v1/internal/query/raise", [
                    'arn'               => $sample->tr04_arn,
                    'query_description' => $cleanRemark,
                    'officer_id'        => (string) (Session::get('user_id') ?? 'TC001'),
                    'officer_name'      => (string) (Session::get('name') ?? 'TC Lab Officer'),
                ]);

                if ($res->failed()) {
                    return response()->json([
                        'success'        => false,
                        'message'        => 'SWIFT Query Push failed: ' . ($res->json('message') ?? $res->body()),
                        'swift_response' => $res->json(),
                    ], $res->status() ?: 502);
                }

                $swiftResponse = $res->json();
            }

            return response()->json([
                'success'        => true,
                'message'        => "Clarification query dispatched to Indian Customs SWIFT for ARN {$sample->tr04_arn}.",
                'swift_response' => $swiftResponse,
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to raise SWIFT query: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Customs Queue view listing all active customs samples in LIMS.
     */
    public function customsQueue(Request $request)
    {
        $roId = Session::get('ro_id') ?? 1;

        if ($request->ajax()) {
            $samples = SampleRegistration::where('tr04_sample_source', 'CUSTOMS_SWIFT')
                ->where('m04_ro_id', $roId)
                ->with(['customer', 'sampleTests.test'])
                ->orderBy('tr04_sample_registration_id', 'desc');

            return DataTables::of($samples)
                ->addColumn('be_info', function ($row) {
                    return "<strong>BE: {$row->tr04_be_no}</strong><br><small class='text-muted'>Port: {$row->tr04_site_id} | ARN: {$row->tr04_arn}</small>";
                })
                ->addColumn('importer', function ($row) {
                    return $row->customer->m07_name ?? 'N/A';
                })
                ->addColumn('tests_count', function ($row) {
                    return $row->sampleTests->count() . ' Tests';
                })
                ->addColumn('lims_stage', function ($row) {
                    $badgeClass = match ($row->tr04_progress) {
                        'REGISTERED' => 'bg-info',
                        'ALLOTED'    => 'bg-primary',
                        'TESTED'     => 'bg-warning text-dark',
                        'VERIFIED'   => 'bg-purple',
                        'REPORTED'   => 'bg-success',
                        default      => 'bg-secondary'
                    };
                    return "<span class='badge {$badgeClass}'>" . ($row->tr04_progress ?: 'REGISTERED') . "</span>";
                })
                ->addColumn('swift_status_badge', function ($row) {
                    $badgeClass = match ($row->tr04_swift_status) {
                        'RELEASED_NOC' => 'bg-success',
                        'QUERY_RAISED' => 'bg-danger',
                        'QUERY_REPLIED'=> 'bg-info',
                        default        => 'bg-light text-dark border'
                    };
                    return "<span class='badge {$badgeClass}'>" . ($row->tr04_swift_status ?: 'IN_PROGRESS') . "</span>";
                })
                ->addColumn('actions', function ($row) {
                    $queryBtn = "<button type='button' class='btn btn-xs btn-outline-warning query-btn' data-id='{$row->tr04_sample_registration_id}' data-be='{$row->tr04_be_no}' data-arn='{$row->tr04_arn}'>Query</button>";
                    $repliesBtn = "<button type='button' class='btn btn-xs btn-outline-secondary ms-1 replies-btn' data-arn='{$row->tr04_arn}'>Replies</button>";
                    $docsBtn = "<button type='button' class='btn btn-xs btn-outline-secondary ms-1 docs-btn' data-be='{$row->tr04_be_no}'>Docs</button>";
                    $payBtn = "<button type='button' class='btn btn-xs btn-outline-success ms-1 pay-btn' data-id='{$row->tr04_sample_registration_id}' data-arn='{$row->tr04_arn}' data-amount='{$row->tr04_total_charges}'>Pay Link</button>";
                    $invBtn = "<button type='button' class='btn btn-xs btn-outline-dark ms-1 inv-btn' data-id='{$row->tr04_sample_registration_id}' data-arn='{$row->tr04_arn}' data-amount='{$row->tr04_total_charges}'>Invoice</button>";
                    $rloBtn = "<button type='button' class='btn btn-xs btn-outline-info ms-1 rlo-btn' data-id='{$row->tr04_sample_registration_id}' data-arn='{$row->tr04_arn}'>Push Report</button>";
                    $viewBtn = "<a href='" . route('sample_history', ['id' => $row->tr04_sample_registration_id]) . "' class='btn btn-xs btn-outline-primary ms-1'>Track</a>";
                    return $queryBtn . $repliesBtn . $docsBtn . $payBtn . $invBtn . $rloBtn . $viewBtn;
                })
                ->rawColumns(['be_info', 'lims_stage', 'swift_status_badge', 'actions'])
                ->make(true);
        }

        return view('customs.queue');
    }

    /**
     * Return pre-filled real BE/Sample payment details for UI review/edit before pushing API 2.16.
     */
    public function getPaymentPreview(Request $request): JsonResponse
    {
        $sample = SampleRegistration::with('ro')
            ->where('tr04_sample_registration_id', $request->sample_id)
            ->orWhere('tr04_reference_id', $request->sample_id)
            ->firstOrFail();

        $hsnCode = '';
        $boeNo = (string) ($sample->tr04_be_no ?? '');
        try {
            $beItem = DB::connection('swift')->table('swift_be_items')
                ->where('arn', trim((string) $sample->tr04_arn))
                ->first();
            if ($beItem) {
                $hsnCode = (string) ($beItem->cth_no ?? '');
                $boeNo = $boeNo ?: (string) ($beItem->boe_no ?? '');
            }
        } catch (\Throwable $e) {
        }

        $totalAmount = round((float) ($sample->tr04_total_charges ?: 1500), 2);
        $baseAmount = $sample->tr04_testing_charges > 0
            ? round((float) $sample->tr04_testing_charges, 2)
            : round($totalAmount / 1.18, 2);
        $gstAmount = round($totalAmount - $baseAmount, 2);
        $region = strtoupper(trim((string) ($sample->ro->m04_ro_name ?? 'MUMBAI')));
        $region = preg_replace('/[^A-Z0-9_ ]/', '', $region) ?: 'MUMBAI';

        return response()->json([
            'success' => true,
            'data'    => [
                'sample_id'           => $sample->tr04_sample_registration_id,
                'boe_no'              => $boeNo,
                'arn'                 => trim((string) $sample->tr04_arn),
                'base_amount'         => number_format($baseAmount, 2, '.', ''),
                'gst_amount'          => number_format($gstAmount, 2, '.', ''),
                'amount'              => number_format($totalAmount, 2, '.', ''),
                'region'              => $region,
                'payment_purpose'     => 'For clearing the payment details from PGA',
                'application_status'  => 'Approved for the payment of Item',
                'hsn_code'            => $hsnCode,
                'product_description' => trim((string) ($sample->tr04_sample_description ?? '')),
                'no_of_sample'        => (string) ($sample->tr04_number_of_samples ?: 1),
                'total_amount'        => number_format($totalAmount, 2, '.', ''),
            ],
        ]);
    }

    /**
     * Push payment details to SWIFT (API 2.16 nocPaymentDetails + PayGov baseAmount/gstAmount/region).
     */
    public function pushPaymentRequest(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'sample_id'           => 'required',
            'amount'              => 'required|numeric|min:0.01',
            'base_amount'         => 'nullable|numeric|min:0',
            'gst_amount'          => 'nullable|numeric|min:0',
            'region'              => 'nullable|string|max:60',
            'boe_no'              => 'nullable|string',
            'payment_purpose'     => 'nullable|string',
            'application_status'  => 'nullable|string',
            'hsn_code'            => 'nullable|string',
            'product_description' => 'nullable|string',
            'no_of_sample'        => 'nullable|string',
            'total_amount'        => 'nullable|numeric|min:0.01',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            $sample = SampleRegistration::with('customer')
                ->where('tr04_sample_registration_id', $request->sample_id)
                ->orWhere('tr04_reference_id', $request->sample_id)
                ->firstOrFail();

            if (empty($sample->tr04_arn)) {
                return response()->json([
                    'success' => false,
                    'message' => 'This sample does not have a valid SWIFT ARN.',
                ], 422);
            }

            $baseAmount = $request->filled('base_amount') ? round((float) $request->base_amount, 2) : null;
            $gstAmount = $request->filled('gst_amount') ? round((float) $request->gst_amount, 2) : null;
            $amount = ($baseAmount !== null && $gstAmount !== null)
                ? round($baseAmount + $gstAmount, 2)
                : round((float) $request->amount, 2);

            if ($baseAmount !== null && $gstAmount !== null && abs(($baseAmount + $gstAmount) - (float) $request->amount) >= 0.01) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment Amount must equal Base Amount + GST Amount.',
                ], 422);
            }

            $region = strtoupper(trim((string) ($request->region ?? '')));
            $totalAmount = round((float) ($request->total_amount ?: $amount), 2);
            $boeNo = trim((string) ($request->boe_no ?: $sample->tr04_be_no));
            $paymentPurpose = trim((string) ($request->payment_purpose ?: 'For clearing the payment details from PGA'));
            $applicationStatus = trim((string) ($request->application_status ?: 'Approved for the payment of Item'));
            $hsnCode = trim((string) ($request->hsn_code ?? ''));
            $productDesc = trim((string) ($request->product_description ?: $sample->tr04_sample_description));
            $noOfSample = trim((string) ($request->no_of_sample ?: ($sample->tr04_number_of_samples ?: 1)));

            $microserviceUrl = config('services.swift.url', env('SWIFT_MICROSERVICE_URL', 'https://uat.tclims.in/swift-api'));
            $response = Http::withoutVerifying()->acceptJson()->timeout(15)->post("{$microserviceUrl}/api/v1/internal/payment/request", [
                'arn'                 => trim($sample->tr04_arn),
                'boe_no'              => $boeNo ?: null,
                'amount'              => $amount,
                'base_amount'         => $baseAmount,
                'gst_amount'          => $gstAmount,
                'region'              => $region ?: null,
                'payment_purpose'     => $paymentPurpose,
                'application_status'  => $applicationStatus,
                'hsn_code'            => $hsnCode ?: null,
                'product_description' => $productDesc ?: null,
                'no_of_sample'        => $noOfSample,
                'payment_details_array' => [[
                    'hsnCode'            => $hsnCode,
                    'productDescription' => $productDesc,
                    'noOfSample'         => $noOfSample,
                    'totalAmount'        => number_format($totalAmount, 2, '.', ''),
                ]],
            ]);

            if ($response->failed()) {
                return response()->json([
                    'success'        => false,
                    'message'        => 'SWIFT Payment Push failed: ' . ($response->json('message') ?? ($response->json('swift_body.errors.0') ?? $response->body())),
                    'swift_response' => $response->json(),
                ], $response->status() ?: 502);
            }

            $sample->update([
                'tr04_total_charges' => $amount,
                'tr04_swift_status'  => 'PAYMENT_REQUESTED',
            ]);

            return response()->json([
                'success'        => true,
                'message'        => "Payment details pushed to SWIFT for ARN {$sample->tr04_arn} (API 2.16). Awaiting GST details (API 2.17) to issue PayU link.",
                'swift_response' => $response->json(),
            ]);
        } catch (\Throwable $e) {
            Log::error('CustomsInwardController@pushPaymentRequest error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to push payment request: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate/fetch the actual LIMS Test Report PDF for a sample and push it to SWIFT (API 2.13).
     */
    public function pushTestReport(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'sample_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $sample = SampleRegistration::with(['customer', 'ro', 'sampleTests.test'])
                ->where('tr04_sample_registration_id', $request->sample_id)
                ->orWhere('tr04_reference_id', $request->sample_id)
                ->firstOrFail();

            if (empty($sample->tr04_arn)) {
                return response()->json(['success' => false, 'message' => 'This sample does not have a valid SWIFT ARN.'], 422);
            }

            // Generate the actual LIMS Test Report PDF using TestResultController (expects tr04_reference_id and matching Session ro_id)
            $previousRoId = Session::get('ro_id');
            Session::put('ro_id', $sample->m04_ro_id);
            try {
                $pdfResponse = app(TestResultController::class)->generateReport($sample->tr04_reference_id);
            } finally {
                if ($previousRoId === null) {
                    Session::forget('ro_id');
                } else {
                    Session::put('ro_id', $previousRoId);
                }
            }
            // Extract PDF bytes (TestResultController returns BinaryFileResponse, StreamedResponse, or Response)
            $pdfBytes = '';
            if ($pdfResponse instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse) {
                $pdfBytes = (string) file_get_contents($pdfResponse->getFile()->getPathname());
            } elseif ($pdfResponse instanceof \Symfony\Component\HttpFoundation\StreamedResponse) {
                ob_start();
                $pdfResponse->sendContent();
                $pdfBytes = (string) ob_get_clean();
            } elseif (method_exists($pdfResponse, 'getContent')) {
                $pdfBytes = (string) $pdfResponse->getContent();
            }

            if (!str_starts_with($pdfBytes, '%PDF')) {
                $report = \App\Models\TestReport::where('tr04_reference_id', $sample->tr04_reference_id)
                    ->where('tr09_is_current', 'YES')
                    ->first();
                if ($report && !empty($report->tr09_report_file_path) && file_exists(storage_path('app/public/' . $report->tr09_report_file_path))) {
                    $pdfBytes = (string) file_get_contents(storage_path('app/public/' . $report->tr09_report_file_path));
                }
            }

            if (!str_starts_with($pdfBytes, '%PDF')) {
                Session::put('ro_id', $sample->m04_ro_id);
                try {
                    $previewResp = app(TestResultController::class)->previewReport($sample->tr04_reference_id);
                    if ($previewResp instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse) {
                        $pdfBytes = (string) file_get_contents($previewResp->getFile()->getPathname());
                    } elseif ($previewResp instanceof \Symfony\Component\HttpFoundation\StreamedResponse) {
                        ob_start();
                        $previewResp->sendContent();
                        $pdfBytes = (string) ob_get_clean();
                    } elseif (method_exists($previewResp, 'getContent')) {
                        $pdfBytes = (string) $previewResp->getContent();
                    }
                } finally {
                    if ($previousRoId === null) {
                        Session::forget('ro_id');
                    } else {
                        Session::put('ro_id', $previousRoId);
                    }
                }
            }

            if (!str_starts_with((string) $pdfBytes, '%PDF')) {
                return response()->json([
                    'success' => false,
                    'message' => 'LIMS Test Report PDF is not ready yet. Please complete test result entry & verification for this sample first.',
                ], 422);
            }

            $testResults = DB::table('tr07_test_results')
                ->where('tr04_reference_id', $sample->tr04_reference_id)
                ->get();

            $testParameters = [];
            foreach ($testResults as $tr) {
                $testParameters[] = [
                    'testParameterName'  => $tr->tr07_test_name ?? $tr->m12_test_number ?? 'Test Parameter',
                    'testParameterValue' => (string) ($tr->tr07_result_value ?? $tr->tr07_remarks ?? 'Completed'),
                ];
            }
            if (empty($testParameters)) {
                $testParameters[] = [
                    'testParameterName'  => 'Lab Analysis',
                    'testParameterValue' => 'Completed',
                ];
            }

            $microserviceUrl = config('services.swift.url', env('SWIFT_MICROSERVICE_URL', 'https://uat.tclims.in/swift-api'));
            $response = Http::withoutVerifying()->timeout(20)->post("{$microserviceUrl}/api/v1/internal/rlo/release-noc", [
                'arn'                         => $sample->tr04_arn,
                'test_report_no'              => $sample->tr04_reference_id,
                'release_order_date'          => date('Y-m-d'),
                'customer_name'               => $sample->customer->m07_name ?? 'Customs Importer',
                'customer_address'            => $sample->customer->m07_address ?? 'India',
                'sample_forwarding_letter_no' => $sample->tr04_reference_no ?? $sample->tr04_reference_id,
                'sample_forwarding_date'      => $sample->tr04_reference_date ? date('Y-m-d', strtotime($sample->tr04_reference_date)) : date('Y-m-d'),
                'date_of_receipt_of_sample'   => $sample->created_at ? $sample->created_at->format('Y-m-d') : date('Y-m-d'),
                'sample_description'          => $sample->tr04_sample_description ?? 'Textile Sample',
                'lab_sample_no'               => $sample->tr04_reference_id,
                'sample_characteristics'      => $sample->tr04_sample_description ?? 'Textile Fabric',
                'date_of_performance_of_test' => date('d M Y'),
                'ro_office_code_name'         => $sample->ro->m04_ro_code ?? 'AO000061',
                'document_type'               => 'Final NOC',
                'document_base64'             => base64_encode($pdfBytes),
                'test_parameters'             => $testParameters,
            ]);

            if ($response->failed()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Middleware rejected Test Report push: ' . $response->body(),
                ], $response->status());
            }

            $sample->update(['tr04_swift_status' => 'RELEASED_NOC']);

            return response()->json([
                'success'        => true,
                'message'        => "Actual LIMS Test Report PDF queued for SWIFT (ARN: {$sample->tr04_arn}).",
                'swift_response' => $response->json(),
            ]);
        } catch (\Throwable $e) {
            Log::error('CustomsInwardController@pushTestReport error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to push test report: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Internal webhook (called by SWIFT middleware for API 2.17 GST Detail API):
     * Saves GST details and generates a real PayU payment link + uniqueTransactionId.
     */
    public function swiftInitiateGstPayment(Request $request): JsonResponse
    {
        $expectedSecret = env('SWIFT_LIMS_SECRET', 'tc_lims_secret_key_2026');
        if ($expectedSecret === '' || !hash_equals((string) $expectedSecret, (string) $request->header('X-LIMS-KEY', ''))) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $arn = trim((string) $request->input('arn', ''));
        $sample = SampleRegistration::with('customer')
            ->where('tr04_arn', $arn)
            ->first();

        $amount = (float) ($sample?->tr04_total_charges ?: ($request->input('amount') ?: 1500));

        if ($sample) {
            if ($request->filled('gst_number') && $sample->customer) {
                $sample->customer->update([
                    'm07_gst_no' => trim((string) $request->input('gst_number')),
                ]);
            }

            // Idempotent reuse if an active, unexpired PENDING link already exists for this sample
            $existingLink = PaymentLink::where('tr06_status', 'PENDING')
                ->where('tr06_expires_at', '>', now())
                ->whereJsonContains('tr06_sample_ids', $sample->tr04_sample_registration_id)
                ->orderByDesc('created_at')
                ->first();

            if ($existingLink && str_starts_with((string) $existingLink->tr06_reference_no, 'TXN')) {
                return response()->json([
                    'success'             => true,
                    'paymentlink'         => route('payment.link.show', ['token' => $existingLink->tr06_token]),
                    'uniqueTransactionId' => $existingLink->tr06_reference_no,
                    'amount'              => (float) $existingLink->tr06_amount,
                ]);
            }

            $token = Str::random(40);
            $uniqueTransactionId = null;

            for ($attempt = 0; $attempt < 5; $attempt++) {
                $candidateTxn = 'TXN' . date('YmdHis') . strtoupper(bin2hex(random_bytes(4)));
                try {
                    PaymentLink::create([
                        'tr06_token'        => $token,
                        'tr06_reference_no' => $candidateTxn,
                        'm07_customer_id'   => $sample->m07_customer_id,
                        'tr06_sample_ids'   => [$sample->tr04_sample_registration_id],
                        'tr06_payer_email'  => $sample->customer->m07_email ?: 'customs-swift@textilescommittee.nic.in',
                        'tr06_amount'       => $amount,
                        'tr06_status'       => 'PENDING',
                        'tr06_created_by'   => 1,
                        'tr06_expires_at'   => now()->addDays(7),
                        'tr06_sent_at'      => now(),
                    ]);
                    $uniqueTransactionId = $candidateTxn;
                    break;
                } catch (\Illuminate\Database\QueryException $e) {
                    if ($e->getCode() !== '23000' || $attempt === 4) {
                        throw $e;
                    }
                }
            }

            $sample->update(['tr04_swift_status' => 'PAYMENT_LINK_ISSUED']);

            return response()->json([
                'success'             => true,
                'paymentlink'         => route('payment.link.show', ['token' => $token]),
                'uniqueTransactionId' => $uniqueTransactionId,
                'amount'              => $amount,
            ]);
        }

        $token = Str::random(40);
        $uniqueTransactionId = 'TXN' . date('YmdHis') . strtoupper(bin2hex(random_bytes(4)));

        return response()->json([
            'success'             => true,
            'paymentlink'         => route('payment.link.show', ['token' => $token]),
            'uniqueTransactionId' => $uniqueTransactionId,
            'amount'              => $amount,
        ]);
    }

    /**
     * Internal webhook (called by SWIFT middleware for API 2.18 Payment Verification API):
     * Returns PayU/LIMS payment transaction status for a given uniqueTransactionId / ARN.
     */
    public function swiftVerifyPayment(Request $request): JsonResponse
    {
        $expectedSecret = env('SWIFT_LIMS_SECRET', 'tc_lims_secret_key_2026');
        if ($expectedSecret === '' || !hash_equals((string) $expectedSecret, (string) $request->header('X-LIMS-KEY', ''))) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $txnId = trim((string) $request->input('unique_transaction_id', ''));
        $arn = trim((string) $request->input('arn', ''));

        $link = PaymentLink::where('tr06_reference_no', $txnId)->first();
        if (!$link && $arn !== '') {
            $link = PaymentLink::where('tr06_reference_no', 'PAY-' . $arn)->orderByDesc('created_at')->first();
        }

        $rawStatus = strtoupper((string) ($link?->tr06_status ?? 'PENDING'));
        $status = match ($rawStatus) {
            'PAID', 'SUCCESS', 'CAPTURED' => 'SUCCESS',
            'FAILED', 'FAILURE', 'CANCELLED', 'EXPIRED' => 'FAILED',
            default => 'PENDING',
        };

        // Server-to-server PayU verify_payment fallback if still PENDING
        if ($status === 'PENDING' && $txnId !== '') {
            $gatewayStatus = $this->verifyTransactionWithPayu($txnId);
            if ($gatewayStatus !== null) {
                $status = $gatewayStatus;
                if ($link && $status !== 'PENDING') {
                    $link->update([
                        'tr06_status'  => $status === 'SUCCESS' ? 'PAID' : 'FAILED',
                        'tr06_paid_at' => $status === 'SUCCESS' ? now() : null,
                    ]);
                }
            }
        }

        return response()->json([
            'success'                  => true,
            'paymentTransactionStatus' => $status,
        ]);
    }

    /**
     * Query PayU verify_payment API directly so API 2.18 doesn't rely solely on browser redirects.
     */
    private function verifyTransactionWithPayu(string $txnId): ?string
    {
        $key = (string) config('services.payu.key', '');
        $salt = (string) config('services.payu.salt', '');
        if ($key === '' || $salt === '') {
            return null;
        }

        $verifyUrl = config('services.payu.mode', 'test') === 'live'
            ? 'https://info.payu.in/merchant/postservice.php?form=2'
            : 'https://test.payu.in/merchant/postservice.php?form=2';

        try {
            $hash = hash('sha512', "{$key}|verify_payment|{$txnId}|{$salt}");
            $response = Http::asForm()->timeout(10)->post($verifyUrl, [
                'key'     => $key,
                'command' => 'verify_payment',
                'var1'    => $txnId,
                'hash'    => $hash,
            ]);

            if ($response->successful()) {
                $body = $response->json();
                $txStatus = strtolower((string) ($body['transaction_details'][$txnId]['status'] ?? ''));
                if ($txStatus === 'success') {
                    return 'SUCCESS';
                }
                if (in_array($txStatus, ['failure', 'failed', 'dropped', 'bounced', 'auto_refund'], true)) {
                    return 'FAILED';
                }
            }
        } catch (\Throwable $e) {
            Log::warning("PayU verify_payment fallback failed for {$txnId}: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Internal webhook (called by SWIFT middleware when PayGov pushes transaction outcome):
     * Updates SampleRegistration payment & SWIFT status.
     */
    public function swiftPayGovCallback(Request $request): JsonResponse
    {
        $expectedSecret = env('SWIFT_LIMS_SECRET', 'tc_lims_secret_key_2026');
        if ($expectedSecret === '' || !hash_equals((string) $expectedSecret, (string) $request->header('X-LIMS-KEY', ''))) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $arn = trim((string) $request->input('arn', ''));
        $status = strtoupper(trim((string) $request->input('payment_status', '')));
        $sample = SampleRegistration::where('tr04_arn', $arn)->first();

        if ($sample) {
            if ($status === 'SUCCESS') {
                $sample->update([
                    'tr04_payment_status' => 'PAID',
                    'tr04_swift_status'   => 'PAYMENT_SUCCESS',
                    'tr04_total_charges'  => (float) ($request->input('total_amount') ?: $sample->tr04_total_charges),
                ]);
            } elseif ($status === 'FAILED') {
                $sample->update([
                    'tr04_swift_status' => 'PAYMENT_FAILED',
                ]);
            }
        }

        return response()->json(['success' => true]);
    }

    /**
     * Load captured GST details & transaction ID for Accounts Invoice Upload modal (API 2.19).
     */
    public function getInvoicePreview(Request $request): JsonResponse
    {
        $sample = SampleRegistration::where('tr04_sample_registration_id', $request->sample_id)
            ->orWhere('tr04_reference_id', $request->sample_id)
            ->firstOrFail();

        $payment = null;
        try {
            $payment = DB::connection('swift')->table('swift_payments')
                ->where('arn', trim((string) $sample->tr04_arn))
                ->orderByDesc('id')
                ->first();
        } catch (\Throwable $e) {
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'sample_id'             => $sample->tr04_sample_registration_id,
                'arn'                   => trim((string) $sample->tr04_arn),
                'boe_no'                => (string) ($payment?->boe_no ?? $sample->tr04_be_no ?? ''),
                'unique_transaction_id' => (string) ($payment?->sure_pay_txn_id ?? $payment?->order_id ?? $payment?->unique_transaction_id ?? $payment?->transaction_id ?? ''),
                'gst_number'            => (string) ($payment?->gst_number ?? ''),
                'gst_holder_name'       => (string) ($payment?->gst_holder_name ?? ''),
                'gst_holder_address'    => (string) ($payment?->gst_holder_address ?? ''),
                'payment_status'        => (string) ($payment?->payment_status ?? 'INITIATED'),
            ],
        ]);
    }

    /**
     * Upload Accounts-prepared GST Invoice PDF and push it to SWIFT (API 2.19 nocGstInvoiceArray).
     */
    public function pushInvoice(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'sample_id'                  => 'required',
            'transaction_id'             => 'required|string',
            'boe_no'                     => 'nullable|string',
            'payment_transaction_status' => 'nullable|string',
            'invoice_pdf'                => 'required|file|mimes:pdf|max:10240',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $sample = SampleRegistration::with('customer')
                ->where('tr04_sample_registration_id', $request->sample_id)
                ->orWhere('tr04_reference_id', $request->sample_id)
                ->firstOrFail();

            if (empty($sample->tr04_arn)) {
                return response()->json(['success' => false, 'message' => 'Sample has no SWIFT ARN.'], 422);
            }

            $invoiceNo = 'INV-' . $sample->tr04_reference_id;
            $pdfBytes = file_get_contents($request->file('invoice_pdf')->getRealPath());

            $microserviceUrl = config('services.swift.url', env('SWIFT_MICROSERVICE_URL', 'https://uat.tclims.in/swift-api'));
            $response = Http::withoutVerifying()->acceptJson()->timeout(20)->post("{$microserviceUrl}/api/v1/internal/invoice/send", [
                'arn'                        => trim($sample->tr04_arn),
                'boe_no'                     => trim((string) ($request->boe_no ?: $sample->tr04_be_no)),
                'transaction_id'             => trim((string) $request->transaction_id),
                'payment_transaction_status' => trim((string) ($request->payment_transaction_status ?: 'Success')),
                'invoice_no'                 => $invoiceNo,
                'document_base64'            => base64_encode($pdfBytes),
            ]);

            return response()->json([
                'success'        => $response->successful(),
                'message'        => $response->successful() ? "Invoice {$invoiceNo} pushed to SWIFT." : ('SWIFT error: ' . $response->body()),
                'swift_response' => $response->json(),
            ], $response->successful() ? 200 : $response->status());
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Invoice push failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Fetch ICEGATE Query Replies (API 2.12) & Raised Queries for an ARN.
     */
    public function viewQueryReplies(Request $request): JsonResponse
    {
        $arn = trim((string) $request->input('arn', ''));
        if ($arn === '') {
            return response()->json(['success' => false, 'message' => 'ARN is required.'], 422);
        }

        try {
            $queries = DB::connection('swift')->table('swift_queries')
                ->where('arn', $arn)
                ->orderByDesc('id')
                ->get();

            $replies = DB::connection('swift')->table('swift_query_replies')
                ->where('arn', $arn)
                ->orderByDesc('id')
                ->get();

            return response()->json([
                'success' => true,
                'queries' => $queries,
                'replies' => $replies,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Could not load replies: ' . $e->getMessage()], 500);
        }
    }

    /**
     * List SWIFT Supporting Documents (API 2.5 / 2.7) for a BE No.
     */
    public function viewSupportingDocs(Request $request): JsonResponse
    {
        $boeNo = trim((string) $request->input('be_no', ''));
        if ($boeNo === '') {
            return response()->json(['success' => false, 'message' => 'BE No is required.'], 422);
        }

        try {
            $docs = DB::connection('swift')->table('swift_supporting_docs')
                ->where('boe_no', $boeNo)
                ->select('id', 'boe_no', 'boe_date', 'site_id', 'irn_num', 'doc_type', 'doc_name', 'file_size_bytes', 'created_at')
                ->orderByDesc('id')
                ->get();

            return response()->json(['success' => true, 'docs' => $docs]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Could not load supporting documents: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Stream a supporting document PDF from SWIFT middleware to the browser.
     */
    public function downloadSupportingDoc(int $id)
    {
        $microserviceUrl = config('services.swift.url', env('SWIFT_MICROSERVICE_URL', 'https://uat.tclims.in/swift-api'));
        $response = Http::withoutVerifying()->timeout(30)->get("{$microserviceUrl}/api/v1/internal/doc/download/{$id}");

        if ($response->failed()) {
            abort($response->status() ?: 404, 'Supporting document not found.');
        }

        return response($response->body(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => $response->header('Content-Disposition') ?: 'inline; filename="document_' . $id . '.pdf"',
        ]);
    }

    /**
     * Trigger SWIFT Reconciliation / Pull APIs (2.3, 2.4, 2.6, 2.7, 2.20) from LIMS UI.
     */
    public function swiftReconcile(Request $request): JsonResponse
    {
        $action = $request->input('action');
        $microserviceUrl = config('services.swift.url', env('SWIFT_MICROSERVICE_URL', 'https://uat.tclims.in/swift-api'));

        $endpointMap = [
            'be_reconcile'       => '/api/v1/internal/be/reconcile',
            'be_repush_missing'  => '/api/v1/internal/be/repush-missing',
            'doc_reconcile'      => '/api/v1/internal/doc/reconcile',
            'doc_repush_missing' => '/api/v1/internal/doc/repush-missing',
            'payment_pull'       => '/api/v1/internal/payment/pull',
        ];

        if (!isset($endpointMap[$action])) {
            return response()->json(['success' => false, 'message' => 'Unknown reconciliation action.'], 422);
        }

        try {
            $payload = $request->except(['_token', 'action']);
            if ($action === 'doc_repush_missing' && is_string($payload['irns'] ?? null)) {
                $payload['irns'] = array_values(array_filter(array_map('trim', explode(',', $payload['irns']))));
            }

            $response = Http::withoutVerifying()->acceptJson()->timeout(30)->post("{$microserviceUrl}{$endpointMap[$action]}", $payload);

            return response()->json([
                'success'        => $response->successful(),
                'swift_response' => $response->json() ?? $response->body(),
            ], $response->successful() ? 200 : $response->status());
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'SWIFT request failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Helper to match an array of test names against m12_tests.
     */
    private function matchTestsWithLims(array $testNames): array
    {
        $allTests = Test::where('m12_status', 'ACTIVE')
            ->select('m12_test_id', 'm12_test_number', 'm12_name', 'm12_alias', 'm15_standard_id')
            ->get();

        $matched = [];

        foreach ($testNames as $name) {
            $cleanName = trim($name);
            $found = null;

            // 1. Exact match on name
            $found = $allTests->first(function ($t) use ($cleanName) {
                return strcasecmp($t->m12_name, $cleanName) === 0;
            });

            // 2. Partial / substring match
            if (!$found) {
                $found = $allTests->first(function ($t) use ($cleanName) {
                    return stripos($t->m12_name, $cleanName) !== false || stripos($cleanName, $t->m12_name) !== false;
                });
            }

            // 3. Match on alias
            if (!$found) {
                $found = $allTests->first(function ($t) use ($cleanName) {
                    return !empty($t->m12_alias) && stripos($t->m12_alias, $cleanName) !== false;
                });
            }

            $matched[] = [
                'test_name'            => $cleanName,
                'is_mapped'            => $found ? true : false,
                'test_id'              => $found ? $found->m12_test_id : null,
                'test_number'          => $found ? $found->m12_test_number : null,
                'matched_lims_name'    => $found ? $found->m12_name : null,
                'standard_id'          => $found ? $found->m15_standard_id : null,
                'is_customs_suggested' => true,
            ];
        }

        return $matched;
    }
}
