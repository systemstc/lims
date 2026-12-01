<?php

namespace App\Http\Controllers;

use App\Mail\SamplePaymentLinkMail;
use App\Mail\SampleRegisteredMail;
use App\Models\Accreditation;
use App\Models\Customer;
use App\Models\CustomerType;
use App\Models\Department;
use App\Models\Group;
use App\Models\LabSample;
use App\Models\Package;
use App\Models\PaymentLink;
use App\Models\Sample;
use Illuminate\Support\Str;
use App\Models\SampleRegistration;
use App\Models\SampleTest;
use App\Models\Standard;
use App\Models\State;
use App\Models\Test;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;
use App\Models\Ro;
use Illuminate\Support\Facades\Mail;

class RegistrationController extends Controller
{
    public function preRegistration(Request $request)
    {
        if ($request->isMethod(method: 'POST')) {
            // dd($request);
            $validator = Validator::make($request->all(), [
                "dd_customer_type" => "required|exists:m09_customer_types,m09_customer_type_id",
                "commercial_type" => "required|in:1,2",
                "txt_customer_name" => "required|string",
                "txt_buyer_name" => "nullable|string",
                "txt_third_party" => "nullable|string",
                "txt_cha" => "nullable|string",
                "txt_payment_by" => "required",
                "txt_report_to" => "required",
                "txt_reference" => "required|string",
                "txt_ref_date" => "required|date",
                "txt_received_via" => "required",
                "txt_details" => "nullable|string",
                "dd_department" => "required|exists:m13_departments,m13_department_id",
                "dd_sample_type" => "required|exists:m14_lab_samples,m14_lab_sample_id",
                "dd_priority_type" => "required|in:Normal,Tatkal",
                'txt_number_of_samples' => 'nullable|integer|min:1',
                'txt_unknown_sample' => 'nullable|boolean',
                "txt_description" => "nullable|string",
                "txt_sample_mark" => "nullable|string",
                'txt_sample_image' => 'nullable|string',
                "txt_due_date" => "required|date",
                'txt_be_no' => "nullable|string",
                "txt_testing_charges" => "required|numeric",
                "txt_aditional_charges" => "nullable|numeric",
                "txt_total_charges" => "required|numeric",
                "tests" => "required|array",
                "tests.*.test_id" => "required|exists:m12_tests,m12_test_id",
                "tests.*.test_number" => "required|exists:m12_tests,m12_test_number",
                "tests.*.standard_id" => "nullable|exists:m15_standards,m15_standard_id",
                "payment_option" => "nullable|in:instant,later",
                "payer_email" => "nullable|email|max:191",
            ]);

            $wantsJson = $request->expectsJson() || $request->ajax();

            if ($validator->fails()) {
                if ($wantsJson) {
                    return response()->json([
                        'success' => false,
                        'message' => $validator->errors()->first(),
                        'errors' => $validator->errors(),
                    ], 422);
                }
                return redirect()->back()->withErrors($validator)->withInput();
            }

            $isNonCommercial = $request->commercial_type == 2;
            $paymentOption = $request->input('payment_option', 'instant');
            $payerEmail = trim((string) $request->input('payer_email', ''));

            if (!$isNonCommercial && $paymentOption === 'later' && !filter_var($payerEmail, FILTER_VALIDATE_EMAIL)) {
                if ($wantsJson) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Please provide a valid payer email address to send the 7-day payment link.',
                        'errors' => ['payer_email' => ['Please provide a valid payer email address.']],
                    ], 422);
                }
                return redirect()->back()
                    ->withErrors(['payer_email' => 'Please provide a valid payer email address to send the 7-day payment link.'])
                    ->withInput();
            }

            DB::beginTransaction();
            try {
                $numSamples = $request->txt_number_of_samples != '' ? (int)$request->txt_number_of_samples : 1;
                $totalCharges = (float)$request->txt_total_charges;

                // 1. Identify which customer is paying
                $paymentBy = strtolower($request->txt_payment_by);
                $payingCustomerId = null;
                switch ($paymentBy) {
                    case 'first_party':
                        $payingCustomerId = $request->selected_customer_id;
                        break;
                    case 'second_party':
                        $payingCustomerId = $request->selected_buyer_id;
                        break;
                    case 'third_party':
                        $payingCustomerId = $request->selected_third_party_id;
                        break;
                    case 'cha':
                        $payingCustomerId = $request->selected_cha_id;
                        break;
                }

                if (!$payingCustomerId) {
                    throw new \Exception('Paying customer not selected');
                }

                $payingCustomer = Customer::find($payingCustomerId);

                $registrations = [];
                // 3. Loop to register each sample
                for ($i = 0; $i < $numSamples; $i++) {
                    $refId = generateReferenceId($request->dd_department, $request->commercial_type, $request->dd_customer_type, $request->dd_sample_type);
                    $tracId = generateTrackerId($refId);
                    
                    $data = [
                        'm04_ro_id' => Session::get('ro_id') ?? -1,
                        'tr04_reference_id' => $refId,
                        'tr04_tracker_id' => $tracId,
                        'm09_customer_type_id' => $request->dd_customer_type,
                        'tr04_commercial_type' => $request->commercial_type,
                        'm07_customer_id' => $request->selected_customer_id,
                        'm08_customer_location_id' => $request->selected_customer_address_id == 'default' ? 0 : $request->selected_customer_address_id,
                        'm07_buyer_id' => $request->selected_buyer_id,
                        'm08_buyer_location_id' => $request->selected_buyer_address_id == 'default' ? 0 : $request->selected_buyer_address_id,
                        'm07_third_party_id' => $request->selected_third_party_id,
                        'm08_third_party_location_id' => $request->selected_third_party_address_id == 'default' ? 0 : $request->selected_third_party_address_id,
                        'm07_cha_id' => $request->selected_cha_id,
                        'm08_cha_location_id' => $request->selected_cha_address_id == 'default' ? 0 : $request->selected_cha_address_id,
                        'tr04_payment_by' => $request->txt_payment_by,
                        'tr04_report_to' => json_encode($request->txt_report_to),
                        'tr04_reference_no' => $request->txt_reference,
                        'tr04_reference_date' => $request->txt_ref_date,
                        'tr04_received_via' => $request->txt_received_via,
                        'tr04_details' => $request->txt_details,
                        'm13_department_id' => $request->dd_department,
                        'm14_lab_sample_id' => $request->dd_sample_type,
                        'tr04_sample_type' => $request->dd_priority_type,
                        'tr04_number_of_samples' => 1, // Store 1 for internal record as it's a separate entry
                        'tr04_sample_description' => $request->txt_description,
                        'tr04_sample_mark' => $request->txt_sample_mark,
                        'tr04_be_no' => $request->txt_be_no,
                        'm19_package_id' => $request->dd_contracts,
                        'tr04_charge_type' => $request->dd_charge_type,
                        'm12_test_ids' => json_encode($request->tests),
                        'tr04_testing_charges' => $request->txt_testing_charges,
                        'tr04_additional_charges' => $request->txt_aditional_charges,
                        'tr04_total_charges' => $isNonCommercial ? 0 : ($totalCharges / $numSamples),
                        'tr04_expected_date' => $request->txt_due_date,
                        'tr04_test_type' => $request->dd_test_type,
                        'tr04_progress' => 'REGISTERED',
                        'tr04_created_by' => Session::get('user_id') ?? -1,
                    ];

                    // === GST Calculation Logic (Unit basis) ===
                    $roGstNo = Session::get('ro_gst_no', '');
                    if (!$roGstNo) {
                        $ro = Ro::find($data['m04_ro_id']);
                        $roGstNo = $ro ? $ro->gst_no : '';
                    }

                    $customerGstNo = '';
                    $payingCustomer = Customer::find($payingCustomerId);
                    $customerGstNo = $payingCustomer ? $payingCustomer->m07_gst : '';

                    $roStateCode = substr($roGstNo, 0, 2);
                    $custStateCode = substr($customerGstNo, 0, 2);

                    $taxAmount = 0; $cgstAmount = 0; $sgstAmount = 0; $igstAmount = 0;
                    $ro = Ro::find($data['m04_ro_id']);
                    $unitSubTotal = (floatval($request->txt_testing_charges) + floatval($request->txt_aditional_charges));

                    if (!$isNonCommercial) {
                        if ($roStateCode && $custStateCode && $roStateCode === $custStateCode) {
                            $cgstRate = $ro->cgst ?? 9;
                            $sgstRate = $ro->sgst ?? 9;
                            $cgstAmount = ($unitSubTotal * $cgstRate) / 100;
                            $sgstAmount = ($unitSubTotal * $sgstRate) / 100;
                            $taxAmount = $cgstAmount + $sgstAmount;
                        } else {
                            $igstRate = $ro->igst ?? 18;
                            if ($igstRate == 0 && ($ro->cgst > 0 || $ro->sgst > 0)) {
                                $igstRate = ($ro->cgst + $ro->sgst);
                            }
                            $igstAmount = ($unitSubTotal * $igstRate) / 100;
                            $taxAmount = $igstAmount;
                        }
                    }

                    $data['tr04_cgst'] = $cgstAmount;
                    $data['tr04_sgst'] = $sgstAmount;
                    $data['tr04_igst'] = $igstAmount;

                    // Image handling (can reuse same image for all)
                    $base64Image = $request->input('txt_sample_image');
                    if ($i == 0 && preg_match('/^data:image\/(\w+);base64,/', $base64Image, $type)) {
                        $imageData = substr($base64Image, strpos($base64Image, ',') + 1);
                        $type = strtolower($type[1]);
                        $imageData = base64_decode($imageData);
                        $fileName = 'sample_' . time() . '.' . $type;
                        Storage::disk('public')->put("samples/{$fileName}", $imageData);
                        Session::put('last_sample_image', "samples/{$fileName}");
                    }
                    $data['tr04_attachment'] = Session::get('last_sample_image');

                    $registration = SampleRegistration::create($data);

                    // Additional Items
                    if ($request->has('additional_items') && is_array($request->additional_items)) {
                        $totalAdditional = 0;
                        $insertData = [];
                        foreach ($request->additional_items as $item) {
                            $price = isset($item['charge']) ? (float)$item['charge'] : 0;
                            $totalAdditional += $price;
                            $insertData[] = [
                                'sample_id'   => $registration->tr04_sample_registration_id,
                                'item'        => $item['item'] ?? null,
                                'price'       => $price,
                                'full_amount' => 0,
                            ];
                        }
                        if (!empty($insertData)) {
                            DB::table('tr04_sample_additional_charges')->insert($insertData);
                            DB::table('tr04_sample_additional_charges')
                                ->where('sample_id', $registration->tr04_sample_registration_id)
                                ->update(['full_amount' => $totalAdditional]);
                        }
                    }

                    // Tests
                    foreach ($request->tests as $test) {
                        $testId = $test['test_id'] ?? null;
                        $testRow = Test::find($testId);
                        SampleTest::create([
                            'tr04_sample_registration_id' => $registration->tr04_sample_registration_id,
                            'm12_test_id' => $testId,
                            'm12_test_number' => $test['test_number'] ?? null,
                            'm04_ro_id' => Session::get('ro_id') ?? -1,
                            'm16_primary_test_id' => $testRow->m16_primary_test_id ?? null,
                            'm17_secondary_test_id' => $testRow->m17_secondary_test_id ?? null,
                            'm15_standard_id' => $test['standard_id'] ?? null,
                            'tr05_status' => 'PENDING',
                        ]);
                    }

                    // Payment Status Setup (Unit basis)
                    if (!$isNonCommercial) {
                        if ($request->input('manual_payment_action') === 'done') {
                            $registration->update([
                                'tr04_progress' => 'REGISTERED',
                                'tr04_payment_status' => 'PAID'
                            ]);
                            $unitTotal = $totalCharges / $numSamples;
                            \App\Models\Payment::create([
                                'tr02_order_id' => $registration->tr04_reference_id,
                                'tr02_amount' => $unitTotal,
                                'tr02_currency' => 'INR',
                                'tr02_status' => 'paid',
                                'tr02_payment_t_id' => 'MANUAL_' . time() . '_' . $i,
                                'm07_customer_id' => $payingCustomerId,
                                'tr02_type' => 'MANUAL',
                                'tr02_payment_verified_at' => now(),
                            ]);
                        } else {
                            $registration->update([
                                'tr04_progress' => 'PENDING_PAYMENT',
                                'tr04_payment_status' => 'PENDING'
                            ]);
                        }
                    }

                    $registrations[] = $registration;
                }

                $registrationIds = array_map(fn($r) => $r->tr04_sample_registration_id, $registrations);
                $sampleReferences = array_map(fn($r) => $r->tr04_reference_id, $registrations);
                $customer = $payingCustomer ?: Customer::find($payingCustomerId);

                if ($isNonCommercial || $request->input('manual_payment_action') === 'done') {
                    if (!empty($customer?->m07_email)) {
                        foreach ($registrations as $reg) {
                            try {
                                Mail::to($customer->m07_email)->send(new SampleRegisteredMail($reg));
                            } catch (\Exception $e) {
                                Log::error("Mail fail for reg: " . $reg->tr04_reference_id . ' - ' . $e->getMessage());
                            }
                        }
                    }

                    DB::commit();
                    Session::forget('last_sample_image');
                    $resultPayload = [
                        'success' => true,
                        'mode' => $isNonCommercial ? 'non_commercial' : 'manual',
                        'sample_references' => $sampleReferences,
                        'sample_ids' => $registrationIds,
                        'payment_reference' => $isNonCommercial ? 'Not Applicable' : ('MANUAL-' . $registrations[0]->tr04_reference_id),
                        'amount' => $isNonCommercial ? 0 : round((float) collect($registrations)->sum('tr04_total_charges'), 2),
                        'message' => 'Sample(s) Registered Successfully!',
                    ];

                    if ($wantsJson) {
                        return response()->json($resultPayload);
                    }

                    Session::flash('type', 'success');
                    Session::flash('message', 'Sample(s) Registered Successfully!');
                    Session::flash('registration_id', $registrations[0]->tr04_reference_id);
                    Session::flash('registration_payment_result', $resultPayload);
                    return redirect()->back();
                }

                if ($paymentOption === 'later') {
                    $batchTotalAmount = round((float) collect($registrations)->sum('tr04_total_charges'), 2);
                    $paymentRefNo = 'PLK-' . date('YmdHis') . '-' . mt_rand(100, 999);
                    $paymentLink = PaymentLink::create([
                        'tr06_token' => Str::random(64),
                        'tr06_reference_no' => $paymentRefNo,
                        'm07_customer_id' => $payingCustomerId,
                        'tr06_sample_ids' => $registrationIds,
                        'tr06_payer_email' => $payerEmail,
                        'tr06_amount' => $batchTotalAmount,
                        'tr06_status' => 'ACTIVE',
                        'tr06_created_by' => Session::get('user_id'),
                        'tr06_expires_at' => now()->addDays(7),
                        'tr06_sent_at' => now(),
                    ]);

                    DB::commit();
                    Session::forget('last_sample_image');

                    $paymentUrl = route('payment.link.show', ['token' => $paymentLink->tr06_token]);
                    $mailSent = true;
                    try {
                        Mail::to($payerEmail)->send(new SamplePaymentLinkMail($paymentLink, $registrations, $customer, $paymentUrl));
                    } catch (\Throwable $e) {
                        $mailSent = false;
                        Log::error('Failed sending sample payment link email to ' . $payerEmail . ': ' . $e->getMessage());
                    }

                    $laterMessage = $mailSent
                        ? "Sample(s) registered with Pending Payment! A 7-day payment link has been sent to {$payerEmail}."
                        : "Sample(s) registered and payment link generated (expires in 7 days), though email delivery to {$payerEmail} could not be confirmed.";

                    $resultPayload = [
                        'success' => true,
                        'mode' => 'later',
                        'sample_references' => $sampleReferences,
                        'sample_ids' => $registrationIds,
                        'payment_reference' => $paymentRefNo,
                        'payer_email' => $payerEmail,
                        'amount' => $batchTotalAmount,
                        'expires_at' => $paymentLink->tr06_expires_at->format('d M Y, h:i A'),
                        'payment_url' => $paymentUrl,
                        'mail_sent' => $mailSent,
                        'message' => $laterMessage,
                    ];

                    if ($wantsJson) {
                        return response()->json($resultPayload);
                    }

                    Session::flash('type', $mailSent ? 'success' : 'warning');
                    Session::flash('message', $laterMessage);
                    Session::flash('registration_id', $registrations[0]->tr04_reference_id);
                    Session::flash('registration_payment_result', $resultPayload);
                    return redirect()->back();
                }

                DB::commit();
                Session::forget('last_sample_image');

                $launch = app(PayUController::class)->prepareSamplePayuTransaction(
                    collect($registrations),
                    $customer,
                    null,
                    null,
                    null,
                    'register_sample'
                );

                if ($wantsJson) {
                    return response()->json([
                        'success' => true,
                        'mode' => 'instant',
                        'sample_references' => $sampleReferences,
                        'sample_ids' => $registrationIds,
                        'payment_reference' => $launch['params']['txnid'],
                        'payu_action' => $launch['action'],
                        'payu_params' => $launch['params'],
                    ]);
                }

                return view('payments.payu_redirect', [
                    'action' => $launch['action'],
                    'params' => $launch['params'],
                    'title' => 'Sample Registration Payment',
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Sample Registration Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
                if ($wantsJson) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Sample Registration Failed: ' . $e->getMessage(),
                    ], 500);
                }
                Session::flash('type', 'error');
                Session::flash('message', 'Sample Registration Failed: ' . $e->getMessage());
                return redirect()->back()->withInput();
            }
        }
        $customerTypes = CustomerType::where('m09_status', 'ACTIVE')->get(['m09_customer_type_id', 'm09_name']);
        $labSamples = LabSample::where('m14_status', 'ACTIVE')->get(['m14_lab_sample_id', 'm14_name']);
        $groups = Group::where('m11_status', 'ACTIVE')->get(['m11_group_id', 'm11_group_code', 'm11_name']);
        $states = State::where('m01_status', 'ACTIVE')->get(['m01_state_id', 'm01_name']);
        $departments = Department::where('m13_status', 'ACTIVE')->get(['m13_department_id', 'm13_name']);
        $roGst = Ro::where('m04_ro_id', Session::get('ro_id'))->first();
        // $roGst = $ro->ro;
        // dd($roGst);
        return view('registration.preRegistration.register_sample', compact('customerTypes', 'labSamples', 'groups', 'states', 'departments', 'roGst'));
    }
    public function createHoldTransaction($customerId, $sampleId, $sampleRegistrationId, $amount, $invoiceNumber)
    {
        try {
            DB::beginTransaction();

            $wallet = Wallet::where('m07_customer_id', $customerId)->lockForUpdate()->first();

            if (!$wallet) {
                throw new \Exception('Wallet not found');
            }

            // Increase hold amount
            $balanceBefore = $wallet->tr02_balance;
            $wallet->tr02_hold_amount += $amount;
            $wallet->save();

            // Create hold transaction
            $transactionCount = WalletTransaction::count();
            $transaction = WalletTransaction::create([
                'tr03_transaction_uuid' => 'TXN-' . date('Y') . '-' . str_pad($transactionCount + 1, 4, '0', STR_PAD_LEFT),
                'tr02_wallet_id' => $wallet->tr02_wallet_id,
                'tr03_type' => 'HOLD',
                'tr03_amount' => $amount,
                'tr03_currency' => 'INR',
                'tr03_description' => 'Hold for Sample Registration',
                'tr04_sample_registration_id' => $sampleRegistrationId,
                'tr03_invoice_number' => $invoiceNumber,
                'tr03_balance_before' => $balanceBefore,
                'tr03_balance_after' => $wallet->tr02_balance,
                'tr03_status' => 'PENDING',
                'm07_created_by' => $customerId
            ]);

            DB::commit();

            return [
                'success' => true,
                'transaction_id' => $transaction->tr03_transaction_id,
                'hold_amount' => $amount
            ];
        } catch (\Exception $e) {
            DB::rollBack();

            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function searchCustomer(Request $request)
    {
        Log::info('Search customer request', [
            'query' => $request->input('query'),
            'type' => $request->input('type'),
            'all_data' => $request->all()
        ]);

        try {
            $query = trim((string) $request->input('query', ''));
            $type  = $request->input('type');
            $roId  = Session::get('ro_id');

            if ($query !== '') {
                $matchedIds = [];
                try {
                    // Execute fuzzy logic stored procedure to match by Name and GST
                    $results = DB::select('CALL find_similar_names(?)', [$query]);
                    if (!empty($results)) {
                        if ($roId) {
                            $results = array_filter($results, function ($item) use ($roId) {
                                return empty($item->ro_id) || $item->ro_id == $roId;
                            });
                        }
                        $matchedIds = array_values(array_unique(array_filter(array_column($results, 'id'))));
                    }
                } catch (\Exception $procEx) {
                    Log::warning('find_similar_names failed, falling back to standard query', [
                        'error' => $procEx->getMessage()
                    ]);
                }

                if (!empty($matchedIds)) {
                    // Fetch customers while preserving stored procedure relevance order
                    $customerModels = Customer::with(['locations', 'state', 'district'])
                        ->whereIn('m07_customer_id', array_slice($matchedIds, 0, 15))
                        ->get()
                        ->keyBy('m07_customer_id');

                    $customers = collect();
                    foreach ($matchedIds as $cid) {
                        if (isset($customerModels[$cid])) {
                            $customers->push($customerModels[$cid]);
                        }
                    }
                } else {
                    // Fallback to standard LIKE search across name and gst
                    $customers = Customer::with(['locations', 'state', 'district'])
                        ->when($roId, fn($q) => $q->where('m04_ro_id', $roId))
                        ->where(function ($q) use ($query) {
                            $q->where('m07_name', 'like', "%{$query}%")
                              ->orWhere('m07_gst', 'like', "%{$query}%");
                        })
                        ->take(10)
                        ->get();
                }

                $customers = $customers->take(10)->map(function ($customer) {
                    return [
                        'id' => $customer->m07_customer_id,
                        'name' => $customer->m07_name,
                        'gst' => $customer->m07_gst,
                        'default_address' => [
                            'id' => 'default_' . $customer->m07_customer_id,
                            'customer_id' => $customer->m07_customer_id,
                            'address' => $customer->m07_address,
                            'state' => $customer->state?->m01_state_name,
                            'district' => $customer->district?->m02_district_name,
                            'pincode' => $customer->m07_pincode,
                            'contact_person' => $customer->m07_contact_person,
                            'email' => $customer->m07_email,
                            'phone' => $customer->m07_phone,
                            'gst' => $customer->m07_gst,
                            'is_default' => true
                        ],
                        'other_addresses' => $customer->locations->map(function ($loc) use ($customer) {
                            return [
                                'id' => $loc->m08_customer_location_id,
                                'customer_id' => $customer->m07_customer_id,
                                'address' => $loc->m08_address,
                                'state' => $loc->state?->m01_state_name,
                                'district' => $loc->district?->m02_district_name,
                                'pincode' => $loc->m08_pincode,
                                'contact_person' => $loc->m08_contact_person,
                                'email' => $loc->m08_email,
                                'phone' => $loc->m08_phone,
                                'gst' => $loc->m08_gst,
                                'is_default' => false
                            ];
                        })->values(),
                    ];
                });
            } else {
                $customers = collect();
            }

            return response()->json($customers);
        } catch (\Exception $e) {
            Log::error('Error in searchCustomer', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json(['error' => 'Server error'], 500);
        }
    }
    public function searchTest(Request $request)
    {
        $query = $request->get('query');
        $groupId = $request->get('group_id');

        $tests = Test::query()
            ->when($groupId, function ($q) use ($groupId) {
                $q->where('m11_group_code', $groupId);
            })
            ->where(function ($q) use ($query) {
                $q->where('m12_name', 'LIKE', "%{$query}%")
                    ->orWhere('m12_test_number', 'LIKE', "%{$query}%");
            })
            ->limit(10)
            ->get();

        $results = $tests->map(function ($test) {
            $standard = null;

            if (!empty($test->m15_standard_id)) {
                $ids = explode(',', $test->m15_standard_id);

                $standard = Standard::whereIn('m15_standard_id', $ids)
                    ->where('m15_method', 'LIKE', 'IS%')
                    ->first(['m15_standard_id as standard_id', 'm15_method as name']);
            }

            return [
                'id'            => $test->m12_test_id,
                'test_number'   => $test->m12_test_number,
                'test_name'     => $test->m12_name,
                'charge'        => $test->m12_charge,
                'remark'        => $test->m12_remark,
                'standard'      => $standard
            ];
        });
        return response()->json($results);
    }

    public function getGroupTestsModal(Request $request)
    {
        try {
            $groupId = $request->get('group_id');
            $tests = Test::query()
            ->where('m11_group_code', $groupId)
            ->where('m12_status', 'ACTIVE')
            ->get();

            $results = $tests->map(function ($test) {
                $standard = null;

                if (!empty($test->m15_standard_id)) {
                    $ids = explode(',', $test->m15_standard_id);

                    $standard = Standard::whereIn('m15_standard_id', $ids)
                        ->where('m15_method', 'LIKE', 'IS%')
                        ->first(['m15_standard_id as standard_id', 'm15_method as name']);
                }

                return [
                    'id'            => $test->m12_test_id,
                    'test_number'   => $test->m12_test_number,
                    'test_name'     => $test->m12_name,
                    'charge'        => $test->m12_charge,
                    'remark'        => $test->m12_remark,
                    'standard'      => $standard
                ];
            });
            return response()->json($results->values()->all());
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()], 500);
        }
    }

    public function getStandardByTest(Request $request)
    {
        $testId = $request->test_id;
        $test = Test::where('m12_test_id', $testId)->first();
        if (!$test || empty($test->m15_standard_id)) {
            return response()->json([]);
        }
        $standardIds = explode(',', $test->m15_standard_id);
        $standards = Standard::whereIn('m15_standard_id', $standardIds)
            ->select('m15_standard_id as id', 'm15_method as name')
            ->get();
        return response()->json($standards);
    }

    public function getPackages(Request $request)
    {
        $type = $request->type;
        $data = [];

        // Get all selected customer IDs from the session or request
        $customerIds = [];
        if ($request->customer_id) $customerIds[] = $request->customer_id;
        if ($request->buyer_id) $customerIds[] = $request->buyer_id;
        if ($request->third_party_id) $customerIds[] = $request->third_party_id;
        if ($request->cha_id) $customerIds[] = $request->cha_id;

        $roId = Session::get('ro_id');
        $role = Session::get('role');

        switch ($type) {
            case 'CONTRACT':
                $query = Package::where('m19_status', 'ACTIVE')
                    ->whereDate('m19_exp_date', '>=', Carbon::today())
                    ->where('m19_type', 'CONTRACT')
                    ->when($role !== 'ADMIN', function($q) use ($roId) {
                        return $q->where(function($sub) use ($roId) {
                            $sub->where('m04_ro_id', $roId)->orWhere('m04_ro_id', -1)->orWhereNull('m04_ro_id');
                        });
                    });

                // Filter by customer contracts if customer IDs provided
                if (!empty($customerIds)) {
                    $query->whereIn('m07_contract_with', $customerIds);
                }

                $data = $query->get(['m19_package_id as id', 'm19_name as name']);
                break;

            case 'CUSTOM':
                $query = Package::where('m19_status', 'ACTIVE')
                    ->whereDate('m19_exp_date', '>=', Carbon::today())
                    ->where('m19_type', 'CUSTOM')
                    ->when($role !== 'ADMIN', function($q) use ($roId) {
                        return $q->where(function($sub) use ($roId) {
                            $sub->where('m04_ro_id', $roId)->orWhere('m04_ro_id', -1)->orWhereNull('m04_ro_id');
                        });
                    });

                // Filter by customer contracts if customer IDs provided
                if (!empty($customerIds)) {
                    $query->whereIn('m07_contract_with', $customerIds);
                }

                $data = $query->get(['m19_package_id as id', 'm19_name as name']);
                break;

            case 'PACKAGE':
                $data = Package::where('m19_status', 'ACTIVE')
                    ->where('m19_type', 'PACKAGE')
                    ->when($role !== 'ADMIN', function($q) use ($roId) {
                        return $q->where(function($sub) use ($roId) {
                            $sub->where('m04_ro_id', $roId)->orWhere('m04_ro_id', -1)->orWhereNull('m04_ro_id');
                        });
                    })
                    ->get(['m19_package_id as id', 'm19_name as name']);
                break;

            case 'SPECIFICATION':
                $data = Package::where('m19_status', 'ACTIVE')
                    ->where('m19_type', 'SPECIFICATION')
                    ->when($role !== 'ADMIN', function($q) use ($roId) {
                        return $q->where(function($sub) use ($roId) {
                            $sub->where('m04_ro_id', $roId)->orWhere('m04_ro_id', -1)->orWhereNull('m04_ro_id');
                        });
                    })
                    ->get(['m19_package_id as id', 'm19_name as name']);
                break;
        }

        return response()->json(['data' => $data]);
    }
    public function getTestByPackage(Request $request)
    {
        $roId = Session::get('ro_id');
        $role = Session::get('role');

        $package = Package::where('m19_package_id', $request->contract_id)
            ->when($role !== 'ADMIN', function ($q) use ($roId) {
                return $q->where(function ($sub) use ($roId) {
                    $sub->where('m04_ro_id', $roId)->orWhere('m04_ro_id', -1)->orWhereNull('m04_ro_id');
                });
            })
            ->with('packageTests.test', 'packageTests.standard')
            ->firstOrFail();
        $tests = [
            'id' => $package->m19_package_id,
            'name' => $package->m19_name,
            'charge' => $package->m19_charges,
            'type' => $package->m19_type,
            'tests' => $package->packageTests->map(function ($pt) {
                return [
                    'id' => $pt->m20_package_test_id,
                    'test' => $pt->test ? [
                        'id' => $pt->test->m12_test_id,
                        'test_number' => $pt->test->m12_test_number,
                        'name' => $pt->test->m12_name,
                        'description' => $pt->test->m12_description,
                        'charge' => $pt->test->m12_charge,
                    ] : null,
                    'standard' => $pt->standard ? [
                        'id' => $pt->standard->m15_standard_id,
                        'method' => $pt->standard->m15_method,
                        'accredited' => $pt->standard->m15_accredited,
                    ] : null,
                ];
            }),
        ];
        return response()->json($tests);
    }

    public function viewRegSamples(Request $request)
    {
        if ($request->ajax()) {
            $samples = SampleRegistration::with([
                'labSample',
                'sampleTests.test',
                'sampleTests.standard',
                'customerType',
                'customer',
            ])->select('tr04_sample_registrations.*');

            if (Session::get('role') !== 'ADMIN') {
                $samples->where('m04_ro_id', Session::get('ro_id'));
            }

            return DataTables::of($samples)

                ->addIndexColumn()
                ->addColumn('sample_id', function ($row) {
                    return $row->tr04_sample_registration_id ?? 'N/A';
                })
                ->addColumn('registration_id', function ($row) {
                    $ref = '<b>' . e($row->tr04_reference_id ?? 'N/A') . '</b>';
                    $reviewStatus = strtoupper($row->tr04_contract_review_status ?? 'PENDING');
                    $reviewBadge = match ($reviewStatus) {
                        'ACCEPTED' => '<span class="badge bg-success-dim text-success fs-10px py-0 px-1 mt-1 d-block"><em class="icon ni ni-check-circle me-1"></em>Review: Accepted</span>',
                        'ACCEPTED_WITH_DEVIATION', 'ACCEPTED_DEVIATION' => '<span class="badge bg-info-dim text-info fs-10px py-0 px-1 mt-1 d-block"><em class="icon ni ni-alert-circle me-1"></em>Review: Deviation</span>',
                        'CLARIFICATION_REQUIRED' => '<span class="badge bg-warning-dim text-warning fs-10px py-0 px-1 mt-1 d-block"><em class="icon ni ni-help-circle me-1"></em>Review: Clarification</span>',
                        'REJECTED' => '<span class="badge bg-danger-dim text-danger fs-10px py-0 px-1 mt-1 d-block"><em class="icon ni ni-cross-circle me-1"></em>Review: Rejected</span>',
                        default => '<span class="badge bg-light text-secondary border fs-10px py-0 px-1 mt-1 d-block"><em class="icon ni ni-clock me-1"></em>Review: Pending</span>',
                    };
                    $ref .= $reviewBadge;
                    if ($row->tr04_is_under_clarification) {
                        $ref .= '<br><span class="badge bg-warning text-dark mt-1" title="' . e($row->tr04_latest_clarification_remark) . '"><em class="icon ni ni-undo me-1"></em>Returned: ' . e($row->tr04_sent_back_by_role) . '</span>';
                    }
                    return $ref;
                })
                ->addColumn('customer_name', function ($row) {
                    $name = $row->customer?->m07_name;
                    return $name ? '<span class="fw-bold text-dark">' . e($name) . '</span>' : '<span class="text-muted">N/A</span>';
                })
                ->addColumn('be_no', function ($row) {
                    $beNo = $row->tr04_be_no;
                    return $beNo ? '<span class="badge bg-light text-dark border fw-medium">' . e($beNo) . '</span>' : '<span class="text-muted">N/A</span>';
                })
                ->addColumn('sample_description', function ($row) {
                    return $row->tr04_sample_description ?? 'N/A';
                })
                // ->addColumn('sanple_image', function ($row) {
                //     return $row->tr04_attachment ? asset('public/storage/' . $row->tr04_attachment) : null;
                // })
                ->addColumn('sample_type', function ($row) {
                    $color = $row->tr04_sample_type === 'Tatkal' ? 'danger badge badge-dot blink' : 'info';
                    return '<strong class="text-' . $color . '">' . strtoupper($row->tr04_sample_type) . '</strong>';
                })
                ->addColumn('payment_status', function ($row) {
                    $status = $row->tr04_payment_status ?? 'PENDING';
                    $color = match (strtoupper($status)) {
                        'PAID' => 'success',
                        'HOLD' => 'warning',
                        'PENDING' => 'primary',
                        'NOT_APPLICABLE' => 'secondary',
                        'REFUNDED' => 'info',
                        default => 'danger'
                    };
                    return '<span class="fw-bold text-' . $color . '">' . strtoupper($status) . '</span>';
                })

                // ->addColumn('total_tests', function ($row) {
                //     return $row->sampleTests->count();
                // })
                ->addColumn('status', function ($row) {
                    $statusClass = '';
                    $statusText = $row->tr04_progress ?? 'REGISTERED';

                    switch (strtolower($statusText)) {
                        case 'reported':
                            $statusClass = 'bg-success';
                            break;
                        case 'in_progress':
                            $statusClass = 'bg-warning';
                            break;
                        case 'dispatched':
                            $statusClass = 'bg-info';
                            break;
                        case 'analysed':
                            $statusClass = 'bg-danger';
                            break;
                        case 'registered':
                            $statusClass = 'bg-primary';
                            break;
                        case 'verified':
                            $statusClass = 'bg-success';
                            break;
                        default:
                            $statusClass = 'bg-secondary';
                    }
                    return '<span class="badge badge-dot ' . $statusClass . '">' . ucfirst($statusText) . '</span>';
                })
                ->addColumn('amount', function ($row) {
                    $amount = $row->tr04_total_charges ?? 0;
                    return '<span class="amount">&#8377; ' . number_format($amount, 2) . '</span>';
                })
                ->addColumn('created_date', function ($row) {
                    return $row->created_at ? $row->created_at->format('d M Y, h:ia') : 'N/A';
                })
                ->addColumn('action', function ($row) {
                    $isDispatched = isset($row->tr04_progress) && strtoupper($row->tr04_progress) === 'DISPATCHED';
                    $actions = '<td class="nk-tb-col nk-tb-col-tools">
                    <ul class="nk-tb-actions gx-1 my-n1">
                        <li class="me-n1">
                            <div class="dropdown">
                                <a href="#" class="dropdown-toggle btn btn-icon btn-trigger" data-bs-toggle="dropdown">
                                    <em class="icon ni ni-more-h"></em>
                                </a>
                                <div class="dropdown-menu dropdown-menu-end">
                                    <ul class="link-list-opt no-bdr">';

                    // Contract Review (ISO/IEC 17025)
                    // $actions .= '<li>
                    //     <a href="' . route('show_contract', $row->tr04_sample_registration_id) . '" class="text-primary fw-bold">
                    //         <em class="icon ni ni-shield-check"></em><span>Contract Review</span>
                    //     </a>
                    // </li>';

                    // // Edit Details
                    // $actions .= '<li>
                    //     <a href="' . route('edit_contract_details', $row->tr04_sample_registration_id) . '" class="text-dark">
                    //         <em class="icon ni ni-edit-alt"></em><span>Edit Sample & Tests</span>
                    //     </a>
                    // </li>';

                    if (!$isDispatched) {
                        // Print Acknowledgement
                        $actions .= '<li>
                            <a href="' . route('print_sample_acknowledgement', $row->tr04_sample_registration_id) . '" target="_blank">
                                <em class="icon ni ni-printer-fill"></em><span>Acknowledgement</span>
                            </a>
                        </li>';
                    }

                    // View Registration PDF (Always visible)
                    $actions .= '<li>
                    <a href="' . route('view_registration_pdf', $row->tr04_sample_registration_id) . '">
                        <em class="icon ni ni-eye"></em><span>View Sample</span>
                    </a>
                </li>';

                    if (!$isDispatched) {
                        // View Invoice
                        $actions .= '<li>
                            <a href="' . route('view_invoice', $row->tr04_sample_registration_id) . '">
                                <em class="icon ni ni-file-text"></em><span>View Invoice</span>
                            </a>
                        </li>';
                        // View All Invoice
                        $actions .= '<li>
                        <a href="' . route('view_all_invoice', $row->m07_customer_id) .
                            '?location_id=' . $row->m08_customer_location_id .
                            '&payment_by=' . $row->tr04_payment_by . '">
                            <em class="icon ni ni-files"></em><span>Invoice All</span>
                        </a>
                    </li>';
                        // Instant Payment / Send 7-day Payment Link for Pending Samples
                        if (
                            strtoupper((string) ($row->tr04_payment_status ?? 'PENDING')) !== 'PAID'
                            && strtoupper((string) ($row->tr04_payment_status ?? '')) !== 'NOT_APPLICABLE'
                        ) {
                            $payingId = $this->resolvePayingCustomerIdFromSample($row);
                            $payingCust = $payingId ? Customer::find($payingId) : $row->customer;
                            $defaultEmail = e($payingCust?->m07_email ?? '');
                            $actions .= '<li>
                                <a href="' . route('payment.sample_checkout', ['ids' => $row->tr04_sample_registration_id]) . '" class="text-success fw-bold">
                                    <em class="icon ni ni-cc-alt2"></em><span>Pay Now (PayU)</span>
                                </a>
                            </li>';
                            $actions .= '<li>
                                <a href="#" class="send-payment-link-btn text-primary" data-id="' . $row->tr04_sample_registration_id . '" data-ref="' . e($row->tr04_reference_id) . '" data-email="' . $defaultEmail . '" data-amount="' . number_format((float) ($row->tr04_total_charges ?? 0), 2) . '">
                                    <em class="icon ni ni-mail"></em><span>Send Payment Link</span>
                                </a>
                            </li>';
                        }

                        // Upgrade to Tatkal (conditional)
                        if ($row->tr04_sample_type !== 'Tatkal' && $row->tr04_progress === 'REGISTERED') {
                            $actions .= '<li>
                            <a href="#" class="upgrade-to-tatkal text-danger" data-id="' . $row->tr04_sample_registration_id . '" title="Upgrade to Tatkal">
                                <em class="icon ni ni-speed"></em><span>Upgrade to Tatkal</span>
                            </a>
                        </li>';
                        }

                        // Dispatch Button (Conditional: Only if REPORTED)
                        if (strtoupper($row->tr04_progress) === 'REPORTED') {
                            $actions .= '<li>
                            <a href="#" class="dispatch-btn text-primary" data-id="' . $row->tr04_sample_registration_id . '" title="Dispatch Sample">
                                <em class="icon ni ni-truck"></em><span>Dispatch</span>
                            </a>
                        </li>';
                        }

                        // Clarify and Send to Manager action if under clarification
                        if ($row->tr04_is_under_clarification) {
                            $escapedRemark = htmlspecialchars($row->tr04_latest_clarification_remark ?? '', ENT_QUOTES, 'UTF-8');
                            $actions .= '<li>
                            <a href="javascript:void(0)" class="text-success" onclick="openForwardToManagerModal(' . $row->tr04_sample_registration_id . ', \'' . e($row->tr04_reference_id) . '\', \'' . $escapedRemark . '\')">
                                <em class="icon ni ni-send text-success"></em><span>Clarify & Send to Manager</span>
                            </a>
                        </li>';
                        }
                    }

                    $actions .= '</ul>
                            </div>
                        </div>
                    </li>
                </ul>
            </td>';
                    return $actions;
                })
                ->filterColumn('customer_name', function ($query, $keyword) {
                    $query->whereHas('customer', function ($q) use ($keyword) {
                        $q->where('m07_name', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('be_no', function ($query, $keyword) {
                    $query->where('tr04_be_no', 'like', "%{$keyword}%");
                })
                ->rawColumns(['status', 'amount', 'action', 'sample_type', 'payment_status', 'registration_id', 'customer_name', 'be_no'])
                ->make(true);
        }
        return view('registration.view_registered_samples');
    }

    /**
     * Resolve the paying customer ID for a sample registration based on tr04_payment_by
     */
    private function resolvePayingCustomerIdFromSample(SampleRegistration $sample): ?int
    {
        return match (strtolower((string) ($sample->tr04_payment_by ?? 'first_party'))) {
            'second_party' => $sample->m07_buyer_id ? (int) $sample->m07_buyer_id : (int) $sample->m07_customer_id,
            'third_party' => $sample->m07_third_party_id ? (int) $sample->m07_third_party_id : (int) $sample->m07_customer_id,
            'cha' => $sample->m07_cha_id ? (int) $sample->m07_cha_id : (int) $sample->m07_customer_id,
            default => $sample->m07_customer_id ? (int) $sample->m07_customer_id : null,
        };
    }

    /**
     * Generate and email a 7-day expiring PayU payment link for an unpaid registered sample
     */
    public function sendSamplePaymentLink(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'payer_email' => 'required|email|max:191',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $requestedIds = $request->filled('sample_ids')
            ? array_values(array_filter(array_map('intval', is_array($request->input('sample_ids')) ? $request->input('sample_ids') : explode(',', (string) $request->input('sample_ids')))))
            : [(int) $id];

        $samples = SampleRegistration::whereIn('tr04_sample_registration_id', $requestedIds)->get();
        $sample = $samples->first();
        if (!$sample) {
            return response()->json(['status' => 'error', 'message' => 'Sample not found.'], 404);
        }

        $unpaidSamples = $samples->filter(fn($s) => !in_array(strtoupper((string) $s->tr04_payment_status), ['PAID', 'NOT_APPLICABLE'], true));
        if ($unpaidSamples->isEmpty()) {
            return response()->json(['status' => 'error', 'message' => 'This sample does not require payment.'], 400);
        }

        $payingCustomerId = $this->resolvePayingCustomerIdFromSample($sample);
        $customer = $payingCustomerId ? Customer::find($payingCustomerId) : $sample->customer;
        $payerEmail = trim((string) $request->input('payer_email'));
        $paymentRefNo = 'PLK-' . date('YmdHis') . '-' . mt_rand(100, 999);

        $paymentLink = PaymentLink::create([
            'tr06_token' => Str::random(64),
            'tr06_reference_no' => $paymentRefNo,
            'm07_customer_id' => $payingCustomerId,
            'tr06_sample_ids' => $unpaidSamples->pluck('tr04_sample_registration_id')->map(fn($sid) => (int) $sid)->values()->all(),
            'tr06_payer_email' => $payerEmail,
            'tr06_amount' => round((float) $unpaidSamples->sum('tr04_total_charges'), 2),
            'tr06_status' => 'ACTIVE',
            'tr06_created_by' => Session::get('user_id'),
            'tr06_expires_at' => now()->addDays(7),
            'tr06_sent_at' => now(),
        ]);

        $paymentUrl = route('payment.link.show', ['token' => $paymentLink->tr06_token]);

        try {
            Mail::to($payerEmail)->send(new SamplePaymentLinkMail($paymentLink, $unpaidSamples, $customer, $paymentUrl));
            return response()->json([
                'status' => 'success',
                'message' => "Payment link sent to {$payerEmail} (valid until {$paymentLink->tr06_expires_at->format('d M Y, h:i A')}).",
                'payment_reference' => $paymentRefNo,
                'payment_url' => $paymentUrl,
                'expires_at' => $paymentLink->tr06_expires_at->format('d M Y, h:i A'),
            ]);
        } catch (\Throwable $e) {
            Log::error('Manual payment link email failed: ' . $e->getMessage());
            return response()->json([
                'status' => 'warning',
                'message' => "Payment link generated, though email sending failed. You can copy and share the link directly.",
                'payment_reference' => $paymentRefNo,
                'payment_url' => $paymentUrl,
                'expires_at' => $paymentLink->tr06_expires_at->format('d M Y, h:i A'),
            ]);
        }
    }

    public function showSampleDetails($id)
    {
        $sample = SampleRegistration::with([
            'labSample',
            'package',
            'sampleTests.test',
            'sampleTests.standard.accreditationForCurrentRo',
            'customerType',
            'ro'
        ])->where('tr04_sample_registration_id', $id)->first();

        $sample->each(function ($sample) {
            $sample->sampleTests->each(function ($test) {
                $test->append(['primary_tests', 'secondary_tests']);
            });
        });
        $roGst = Ro::where('m04_ro_id', Session::get('ro_id'))->first();
        // dd($roGst);
        return view('registration.registration_details', compact('sample', 'roGst'));
    }

    public function printSampleDetails($id)
    {
        $sample = SampleRegistration::with([
            'labSample',
            'package',
            'sampleTests.test',
            'sampleTests.standard.accreditationForCurrentRo',
            'customerType',
            'ro'
        ])->where('tr04_sample_registration_id', $id)->firstOrFail();

        $sample->sampleTests->each(function ($test) {
            $test->append(['primary_tests', 'secondary_tests']);
        });
        $roGst = Ro::where('m04_ro_id', Session::get('ro_id'))->first();

        return view('registration.print_pdf_acknowledgement', compact('sample', 'roGst'));
    }

    public function upgradeToTatkal(Request $request)
    {
        if ($request->isMethod('POST')) {
            try {
                $sample = SampleRegistration::findOrFail($request->id);
                if ($sample->tr04_sample_type === 'Tatkal') {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Sample is already marked as Tatkal.'
                    ], 400);
                }
                $total = $sample->tr04_testing_charges + ($sample->tr04_testing_charges * 0.50) + $sample->tr04_additional_charges;

                $roGstAndRates = Ro::where('m04_ro_id', $sample->m04_ro_id)->first();

                // Fetch Customer GST based on payment_by logic preserved from registration
                $customerGstNo = '';
                // We need to re-determine who is paying to get their GST. 
                // Assuming logic similar to registration:
                $payingCustomerId = null;
                if ($sample->tr04_payment_by == 'first_party') $payingCustomerId = $sample->m07_customer_id;
                elseif ($sample->tr04_payment_by == 'second_party') $payingCustomerId = $sample->m07_buyer_id;
                elseif ($sample->tr04_payment_by == 'third_party') $payingCustomerId = $sample->m07_third_party_id;
                elseif ($sample->tr04_payment_by == 'cha') $payingCustomerId = $sample->m07_cha_id;

                if ($payingCustomerId) {
                    $payingCustomer = Customer::find($payingCustomerId);
                    $customerGstNo = $payingCustomer ? $payingCustomer->m07_gst : '';
                }

                $roStateCode = substr($roGstAndRates->gst_no, 0, 2);
                $custStateCode = substr($customerGstNo, 0, 2);

                $cgstAmount = 0;
                $sgstAmount = 0;
                $igstAmount = 0;
                $taxAmount = 0;

                if ($roStateCode && $custStateCode && $roStateCode === $custStateCode) {
                    // Intra-state
                    $cgstRate = $roGstAndRates->cgst ?? 9;
                    $sgstRate = $roGstAndRates->sgst ?? 9;
                    $cgstAmount = ($total * $cgstRate) / 100;
                    $sgstAmount = ($total * $sgstRate) / 100;
                    $taxAmount = $cgstAmount + $sgstAmount;
                } else {
                    // Inter-state
                    $igstRate = $roGstAndRates->igst ?? 18;
                    if ($igstRate == 0 && ($roGstAndRates->cgst > 0 || $roGstAndRates->sgst > 0)) {
                        $igstRate = ($roGstAndRates->cgst + $roGstAndRates->sgst);
                    }
                    $igstAmount = ($total * $igstRate) / 100;
                    $taxAmount = $igstAmount;
                }

                $newTotal = $total + $taxAmount;

                $sample->update([
                    'tr04_total_charges' => $newTotal,
                    'tr04_sample_type'   => 'Tatkal',
                    'tr04_cgst' => $cgstAmount,
                    'tr04_sgst' => $sgstAmount,
                    'tr04_igst' => $igstAmount,
                ]);

                DB::commit();

                return response()->json([
                    'status' => 'success',
                    'message' => 'Sample priority upgraded to Tatkal successfully. Charges updated.',
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Upgrade to Tatkal Error: ' . $e->getMessage());
                return response()->json([
                    'status' => 'error',
                    'message' => 'Failed to upgrade sample priority.'
                ], 500);
            }
        }
    }

    public function dispatchSample(Request $request)
    {
        $request->validate([
            'sample_id' => 'required|exists:tr04_sample_registrations,tr04_sample_registration_id',
            'mode' => 'required|string',
            'person_name' => 'nullable|string',
            'dispatch_date' => 'required|date',
            'post_article_no' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $sample = SampleRegistration::findOrFail($request->sample_id);

            // Ensure status is REPORTED before dispatching
            // if (strtoupper($sample->tr04_progress) !== 'REPORTED') {
            //     return response()->json([
            //         'status' => 'error',
            //         'message' => 'Sample must be in REPORTED status to be dispatched.'
            //     ], 400);
            // }

            $sample->update([
                'tr04_progress' => 'DISPATCHED',
                'tr04_dispatch_mode' => $request->mode,
                'tr04_dispatch_person' => $request->person_name,
                'tr04_dispatch_date' => $request->dispatch_date,
                'tr04_post_article_no' => $request->post_article_no,
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Sample dispatched successfully!'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Dispatch Sample Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to dispatch sample.'
            ], 500);
        }
    }



    public function blankRegistration(Request $request)
    {
        if ($request->isMethod('POST')) {
            $validator = Validator::make($request->all(), [
                "dd_customer_type" => "required|integer|exists:m09_customer_types,m09_customer_type_id",
                "commercial_type" => "required|in:1,2",
                "selected_customer_id" => "required|integer|exists:m07_customers,m07_customer_id",
                "dd_department" => "required|exists:m13_departments,m13_department_id",
                "dd_sample_type" => "required|exists:m14_lab_samples,m14_lab_sample_id",
                "dd_priority_type" => "required|in:Normal,Tatkal",
                "txt_reference" => "required|string",
                "txt_ref_date" => "required|date",
            ]);

            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput();
            }

            DB::beginTransaction();
            try {
                $refId = generateReferenceId($request->dd_department, $request->commercial_type, $request->dd_customer_type, $request->dd_sample_type);
                $tracId = generateTrackerId($refId);

                $data = [
                    'm04_ro_id' => Session::get('ro_id') ?? -1,
                    'tr04_reference_id' => $refId,
                    'tr04_tracker_id' => $tracId,
                    'm09_customer_type_id' => $request->dd_customer_type,
                    'm07_customer_id' => $request->selected_customer_id,
                    'm08_customer_location_id' => $request->selected_customer_address_id == 'default' ? 0 : $request->selected_customer_address_id,
                    'm13_department_id' => $request->dd_department,
                    'm14_lab_sample_id' => $request->dd_sample_type,
                    'tr04_sample_type' => $request->dd_priority_type,
                    'tr04_reference_no' => $request->txt_reference,
                    'tr04_reference_date' => $request->txt_ref_date,
                    'tr04_progress' => 'BLANK',
                    'tr04_created_by' => Session::get('user_id') ?? -1,
                ];

                $registration = SampleRegistration::create($data);

                DB::commit();
                Session::flash('type', 'success');
                Session::flash('message', 'Instant Sample Registered Successfully!');
                return redirect()->route('blank_registration');
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Instant Registration Error: ' . $e->getMessage(), [
                    'trace' => $e->getTraceAsString()
                ]);
                Session::flash('type', 'error');
                Session::flash('message', 'Instant Registration Failed! Please try again.');
                return redirect()->back()->withInput();
            }
        }
        $customerTypes = CustomerType::where('m09_status', 'ACTIVE')->get(['m09_customer_type_id', 'm09_name']);
        $labSamples = LabSample::where('m14_status', 'ACTIVE')->get(['m14_lab_sample_id', 'm14_name']);
        $groups = Group::where('m11_status', 'ACTIVE')->get(['m11_group_id', 'm11_name']);
        $departments = Department::where('m13_status', 'ACTIVE')->get(['m13_department_id', 'm13_name']);

        return view('registration.preRegistration.blank_registration', compact('customerTypes', 'labSamples', 'groups', 'departments'));
    }
}
