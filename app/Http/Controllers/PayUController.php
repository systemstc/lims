<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Payment;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\SampleRegistration;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PayUController extends Controller
{
    /**
     * Get PayU endpoint URL based on environment mode
     */
    protected function getPayuUrl(): string
    {
        $mode = config('services.payu.mode', 'test');
        return $mode === 'live'
            ? config('services.payu.live_url', 'https://secure.payu.in/_payment')
            : config('services.payu.test_url', 'https://test.payu.in/_payment');
    }

    /**
     * Clean string for PayU parameters
     */
    protected function cleanString(?string $str, int $limit = 50): string
    {
        $clean = preg_replace('/[^a-zA-Z0-9\s\.\-_]/', '', $str ?? '');
        $clean = trim($clean);
        return Str::limit($clean ?: 'Customer', $limit, '');
    }

    /**
     * Clean and format phone number for PayU (10 digits)
     */
    protected function cleanPhone(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone ?? '');
        if (strlen($digits) > 10) {
            $digits = substr($digits, -10);
        }
        return (strlen($digits) === 10) ? $digits : '9999999999';
    }

    /**
     * Generate PayU outgoing request hash (SHA-512)
     * Sequence: key|txnid|amount|productinfo|firstname|email|udf1|udf2|udf3|udf4|udf5||||||SALT
     */
    protected function generateHash(
        string $key,
        string $txnid,
        string $amount,
        string $productinfo,
        string $firstname,
        string $email,
        string $udf1 = '',
        string $udf2 = '',
        string $udf3 = '',
        string $udf4 = '',
        string $udf5 = '',
        string $salt = ''
    ): string {
        $params = [
            $key,
            $txnid,
            $amount,
            $productinfo,
            $firstname,
            $email,
            $udf1,
            $udf2,
            $udf3,
            $udf4,
            $udf5,
            '', // udf6
            '', // udf7
            '', // udf8
            '', // udf9
            '', // udf10
            $salt
        ];

        return strtolower(hash('sha512', implode('|', $params)));
    }

    /**
     * Verify PayU response hash (Reverse Hash)
     */
    protected function verifyHash(Request $request): bool
    {
        $key = config('services.payu.key');
        $salt = config('services.payu.salt');

        $status = $request->input('status', '');
        $txnid = $request->input('txnid', '');
        $amount = $request->input('amount', '');
        $productinfo = $request->input('productinfo', '');
        $firstname = $request->input('firstname', '');
        $email = $request->input('email', '');
        $udf1 = $request->input('udf1', '');
        $udf2 = $request->input('udf2', '');
        $udf3 = $request->input('udf3', '');
        $udf4 = $request->input('udf4', '');
        $udf5 = $request->input('udf5', '');
        $receivedHash = strtolower($request->input('hash', ''));
        $additionalCharges = $request->input('additionalCharges', '');

        if (!empty($additionalCharges)) {
            $params = [
                $additionalCharges,
                $salt,
                $status,
                '', // udf10
                '', // udf9
                '', // udf8
                '', // udf7
                '', // udf6
                $udf5,
                $udf4,
                $udf3,
                $udf2,
                $udf1,
                $email,
                $firstname,
                $productinfo,
                $amount,
                $txnid,
                $key
            ];
        } else {
            $params = [
                $salt,
                $status,
                '', // udf10
                '', // udf9
                '', // udf8
                '', // udf7
                '', // udf6
                $udf5,
                $udf4,
                $udf3,
                $udf2,
                $udf1,
                $email,
                $firstname,
                $productinfo,
                $amount,
                $txnid,
                $key
            ];
        }

        $calculatedHash = strtolower(hash('sha512', implode('|', $params)));

        $isValid = hash_equals($calculatedHash, $receivedHash);

        if (!$isValid) {
            Log::warning('PayU Hash Mismatch', [
                'calculated' => $calculatedHash,
                'received' => $receivedHash,
                'txnid' => $txnid,
                'status' => $status
            ]);
        }

        return $isValid;
    }

    // =========================================================================
    // SAMPLE REGISTRATION PAYMENT FLOW
    // =========================================================================

    /**
     * Show sample payment checkout page
     */
    public function sampleCheckout(Request $request)
    {
        $ids = explode(',', $request->input('ids', ''));
        $samples = SampleRegistration::whereIn('tr04_sample_registration_id', $ids)->get();

        if ($samples->isEmpty()) {
            abort(404, 'Samples not found');
        }

        $totalAmount = $samples->sum('tr04_total_charges') 
            + $samples->sum('tr04_cgst') 
            + $samples->sum('tr04_sgst') 
            + $samples->sum('tr04_igst');

        $customer = Customer::find($samples->first()->m07_customer_id);

        return view('payments.sample_checkout', compact('samples', 'totalAmount', 'customer'));
    }

    /**
     * Initiate PayU payment for sample registration
     */
    public function initiateSamplePayment(Request $request)
    {
        try {
            $request->validate([
                'amount' => 'required|numeric|min:1',
                'sampleIds' => 'required'
            ]);

            $sampleIds = is_array($request->input('sampleIds'))
                ? $request->input('sampleIds')
                : explode(',', $request->input('sampleIds'));

            $samples = SampleRegistration::whereIn('tr04_sample_registration_id', $sampleIds)->get();
            if ($samples->isEmpty()) {
                throw new \Exception('No valid samples found for payment.');
            }

            $customer = Customer::find($samples->first()->m07_customer_id);
            $amountInRupees = (float) $request->input('amount');
            $formattedAmount = number_format($amountInRupees, 2, '.', '');

            $txnid = 'SMP_' . date('YmdHis') . '_' . mt_rand(100, 999);

            // Record initiated payment
            $payment = Payment::create([
                'tr02_order_id' => $txnid,
                'tr02_amount' => $amountInRupees,
                'tr02_currency' => 'INR',
                'tr02_status' => 'initiated',
                'm07_customer_id' => $customer ? $customer->m07_customer_id : null,
                'tr02_type' => 'sample_payment',
                'created_at' => now(),
            ]);

            $key = config('services.payu.key');
            $salt = config('services.payu.salt');
            $productinfo = 'Sample Registration Payment';
            $firstname = $this->cleanString($customer->m07_name ?? 'Customer');
            $email = filter_var($customer->m07_email ?? '', FILTER_VALIDATE_EMAIL) ? $customer->m07_email : 'accounts@lims.com';
            $phone = $this->cleanPhone($customer->m07_phone ?? '');

            $udf1 = implode(',', $sampleIds);
            $udf2 = (string) $payment->tr02_payment_id;
            $udf3 = 'sample_payment';
            $udf4 = '';
            $udf5 = '';

            $surl = route('payment.payu.sample.response');
            $furl = route('payment.payu.sample.response');

            $hash = $this->generateHash(
                $key,
                $txnid,
                $formattedAmount,
                $productinfo,
                $firstname,
                $email,
                $udf1,
                $udf2,
                $udf3,
                $udf4,
                $udf5,
                $salt
            );

            // Save in session for backup verification
            Session::put('sample_payment_' . $txnid, $sampleIds);

            $payuUrl = $this->getPayuUrl();
            $params = [
                'key' => $key,
                'txnid' => $txnid,
                'amount' => $formattedAmount,
                'productinfo' => $productinfo,
                'firstname' => $firstname,
                'email' => $email,
                'phone' => $phone,
                'surl' => $surl,
                'furl' => $furl,
                'hash' => $hash,
                'udf1' => $udf1,
                'udf2' => $udf2,
                'udf3' => $udf3,
                'udf4' => $udf4,
                'udf5' => $udf5,
                'service_provider' => 'payu_paisa'
            ];

            Log::info('PayU Sample Payment Initiated', [
                'txnid' => $txnid,
                'amount' => $formattedAmount,
                'samples' => $sampleIds
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'action' => $payuUrl,
                    'params' => $params
                ]);
            }

            return view('payments.payu_redirect', [
                'action' => $payuUrl,
                'params' => $params,
                'title' => 'Sample Registration Payment'
            ]);
        } catch (\Exception $e) {
            Log::error('PayU Sample Payment Initiate Error: ' . $e->getMessage());
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
            Session::flash('type', 'error');
            Session::flash('message', 'Failed to initiate payment: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * Handle PayU callback response for sample registration
     */
    public function handleSampleResponse(Request $request)
    {
        $status = strtolower($request->input('status', ''));
        $txnid = $request->input('txnid', '');
        $mihpayid = $request->input('mihpayid', '');
        $amount = (float) $request->input('amount', 0);
        $errorMessage = $request->input('error_Message') ?? $request->input('unmappedstatus') ?? 'Payment transaction failed.';

        Log::info('PayU Sample Response Received', [
            'status' => $status,
            'txnid' => $txnid,
            'mihpayid' => $mihpayid,
            'amount' => $amount
        ]);

        // Security hash check
        if (!$this->verifyHash($request)) {
            Log::error('PayU Sample Payment Hash Verification Failed for txnid: ' . $txnid);

            if ($txnid) {
                Payment::where('tr02_order_id', $txnid)->update([
                    'tr02_status' => 'failed',
                    'tr02_failure_reason' => 'Hash signature verification failed'
                ]);
            }

            Session::flash('type', 'error');
            Session::flash('message', 'Payment security verification failed. Please contact support.');
            return redirect()->route('registered_samples');
        }

        try {
            DB::beginTransaction();

            $payment = Payment::where('tr02_order_id', $txnid)->first();
            if (!$payment && $request->input('udf2')) {
                $payment = Payment::find($request->input('udf2'));
            }

            if ($status === 'success') {
                if ($payment) {
                    $payment->update([
                        'tr02_payment_t_id' => $mihpayid,
                        'tr02_status' => 'paid',
                        'tr02_payment_verified_at' => now(),
                    ]);
                }

                $sampleIdsRaw = $request->input('udf1') ?: Session::get('sample_payment_' . $txnid, '');
                $sampleIds = is_array($sampleIdsRaw) ? $sampleIdsRaw : explode(',', (string) $sampleIdsRaw);
                $sampleIds = array_filter(array_map('trim', $sampleIds));

                if (!empty($sampleIds)) {
                    SampleRegistration::whereIn('tr04_sample_registration_id', $sampleIds)
                        ->update([
                            'tr04_progress' => 'REGISTERED',
                            'tr04_payment_status' => 'PAID'
                        ]);

                    // Create wallet transaction record for accounting
                    foreach ($sampleIds as $sampleId) {
                        $reg = SampleRegistration::find($sampleId);
                        if ($reg) {
                            $sampleTotal = $reg->tr04_total_charges + $reg->tr04_cgst + $reg->tr04_sgst + $reg->tr04_igst;
                            WalletTransaction::create([
                                'tr03_transaction_uuid' => 'TXN-S-' . date('Y') . '-' . str_pad(WalletTransaction::count() + 1, 4, '0', STR_PAD_LEFT),
                                'tr02_wallet_id' => null,
                                'tr03_type' => 'debit',
                                'tr03_amount' => $sampleTotal,
                                'tr03_currency' => 'INR',
                                'tr03_description' => 'Payment for Sample Registration (via PayU)',
                                'tr03_payment_reference' => $mihpayid,
                                'tr03_invoice_number' => 'INV-' . $reg->tr04_reference_id,
                                'tr03_balance_before' => 0,
                                'tr03_balance_after' => 0,
                                'tr03_status' => 'completed',
                                'm07_created_by' => $reg->m07_customer_id,
                                'tr03_payment_method' => 'PayU',
                                'tr03_razorpay_order_id' => $txnid,
                                'tr03_razorpay_payment_id' => $mihpayid,
                                'tr04_sample_registration_id' => $sampleId
                            ]);
                        }
                    }

                    Session::forget('sample_payment_' . $txnid);
                }

                DB::commit();

                Session::flash('type', 'success');
                Session::flash('message', 'Payment of ₹' . number_format($amount, 2) . ' received successfully via PayU! Sample(s) registered.');
                return redirect()->route('registered_samples');
            } else {
                if ($payment) {
                    $payment->update([
                        'tr02_status' => 'failed',
                        'tr02_failure_reason' => $errorMessage
                    ]);
                }
                DB::commit();

                Session::flash('type', 'error');
                Session::flash('message', 'Sample registration payment was not completed: ' . $errorMessage);
                return redirect()->route('registered_samples');
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('PayU Sample Callback Processing Error: ' . $e->getMessage());

            Session::flash('type', 'error');
            Session::flash('message', 'Error processing payment response: ' . $e->getMessage());
            return redirect()->route('registered_samples');
        }
    }

    // =========================================================================
    // WALLET TOP-UP FLOW
    // =========================================================================

    /**
     * Initiate PayU payment for wallet recharge
     */
    public function initiateWalletTopup(Request $request)
    {
        try {
            $request->validate([
                'amount' => 'required|numeric|min:1',
                'customerId' => 'required'
            ]);

            $customerId = $request->input('customerId');
            $customer = Customer::find($customerId);
            $amountInRupees = (float) $request->input('amount');
            $formattedAmount = number_format($amountInRupees, 2, '.', '');

            $txnid = 'WLT_' . date('YmdHis') . '_' . mt_rand(100, 999);

            // Record initiated payment
            $payment = Payment::create([
                'tr02_order_id' => $txnid,
                'tr02_amount' => $amountInRupees,
                'tr02_currency' => 'INR',
                'tr02_status' => 'initiated',
                'm07_customer_id' => $customerId,
                'tr02_type' => 'wallet_topup',
                'created_at' => now(),
            ]);

            $key = config('services.payu.key');
            $salt = config('services.payu.salt');
            $productinfo = 'Wallet Topup';
            $firstname = $this->cleanString($customer->m07_name ?? Session::get('name') ?? 'Customer');
            $email = filter_var($customer->m07_email ?? Session::get('email'), FILTER_VALIDATE_EMAIL) ?: 'accounts@lims.com';
            $phone = $this->cleanPhone($customer->m07_phone ?? Session::get('phone') ?? '');

            $udf1 = (string) $customerId;
            $udf2 = (string) $payment->tr02_payment_id;
            $udf3 = 'wallet_topup';
            $udf4 = '';
            $udf5 = '';

            $surl = route('payment.payu.wallet.response');
            $furl = route('payment.payu.wallet.response');

            $hash = $this->generateHash(
                $key,
                $txnid,
                $formattedAmount,
                $productinfo,
                $firstname,
                $email,
                $udf1,
                $udf2,
                $udf3,
                $udf4,
                $udf5,
                $salt
            );

            $payuUrl = $this->getPayuUrl();
            $params = [
                'key' => $key,
                'txnid' => $txnid,
                'amount' => $formattedAmount,
                'productinfo' => $productinfo,
                'firstname' => $firstname,
                'email' => $email,
                'phone' => $phone,
                'surl' => $surl,
                'furl' => $furl,
                'hash' => $hash,
                'udf1' => $udf1,
                'udf2' => $udf2,
                'udf3' => $udf3,
                'udf4' => $udf4,
                'udf5' => $udf5,
                'service_provider' => 'payu_paisa'
            ];

            Log::info('PayU Wallet Topup Initiated', [
                'txnid' => $txnid,
                'amount' => $formattedAmount,
                'customer_id' => $customerId
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'action' => $payuUrl,
                    'params' => $params
                ]);
            }

            return view('payments.payu_redirect', [
                'action' => $payuUrl,
                'params' => $params,
                'title' => 'Wallet Recharge'
            ]);
        } catch (\Exception $e) {
            Log::error('PayU Wallet Topup Initiate Error: ' . $e->getMessage());
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
            Session::flash('type', 'error');
            Session::flash('message', 'Failed to initiate wallet topup: ' . $e->getMessage());
            return redirect()->back();
        }
    }

    /**
     * Handle PayU callback response for wallet recharge
     */
    public function handleWalletResponse(Request $request)
    {
        $status = strtolower($request->input('status', ''));
        $txnid = $request->input('txnid', '');
        $mihpayid = $request->input('mihpayid', '');
        $amount = (float) $request->input('amount', 0);
        $customerId = $request->input('udf1');
        $errorMessage = $request->input('error_Message') ?? $request->input('unmappedstatus') ?? 'Payment transaction failed.';

        Log::info('PayU Wallet Response Received', [
            'status' => $status,
            'txnid' => $txnid,
            'mihpayid' => $mihpayid,
            'amount' => $amount,
            'customer_id' => $customerId
        ]);

        $redirectCustomerId = $customerId ?: Session::get('customer_id');

        // Security hash check
        if (!$this->verifyHash($request)) {
            Log::error('PayU Wallet Payment Hash Verification Failed for txnid: ' . $txnid);

            if ($txnid) {
                Payment::where('tr02_order_id', $txnid)->update([
                    'tr02_status' => 'failed',
                    'tr02_failure_reason' => 'Hash signature verification failed'
                ]);
            }

            Session::flash('type', 'error');
            Session::flash('message', 'Payment security verification failed. Please contact support.');
            return $redirectCustomerId 
                ? redirect()->route('view_wallet', ['id' => $redirectCustomerId])
                : redirect()->route('dashboard');
        }

        try {
            DB::beginTransaction();

            $payment = Payment::where('tr02_order_id', $txnid)->first();
            if (!$payment && $request->input('udf2')) {
                $payment = Payment::find($request->input('udf2'));
            }

            if (!$customerId && $payment) {
                $customerId = $payment->m07_customer_id;
                $redirectCustomerId = $customerId;
            }

            if ($status === 'success') {
                if ($payment) {
                    $payment->update([
                        'tr02_payment_t_id' => $mihpayid,
                        'tr02_status' => 'paid',
                        'tr02_payment_verified_at' => now(),
                    ]);
                }

                // Get or create wallet
                $wallet = Wallet::firstOrCreate(
                    ['m07_customer_id' => $customerId],
                    [
                        'tr02_wallet_uuid' => (string) Str::uuid(),
                        'tr02_balance' => 0,
                        'tr02_hold_amount' => 0,
                        'tr02_currency' => 'INR',
                        'tr02_status' => 'active'
                    ]
                );

                $balanceBefore = (float) $wallet->tr02_balance;
                $wallet->tr02_balance += $amount;
                $wallet->save();

                // Create wallet credit transaction
                $transactionCount = WalletTransaction::count();
                $transaction = WalletTransaction::create([
                    'tr03_transaction_uuid' => 'TXN-' . date('Y') . '-' . str_pad($transactionCount + 1, 4, '0', STR_PAD_LEFT),
                    'tr02_wallet_id' => $wallet->tr02_wallet_id,
                    'tr03_type' => 'credit',
                    'tr03_amount' => $amount,
                    'tr03_currency' => 'INR',
                    'tr03_description' => 'Wallet Top-up via PayU',
                    'tr03_payment_reference' => $mihpayid,
                    'tr03_invoice_number' => 'RCP-' . date('Y') . '-' . str_pad(WalletTransaction::where('tr03_type', 'credit')->count() + 1, 4, '0', STR_PAD_LEFT),
                    'tr03_balance_before' => $balanceBefore,
                    'tr03_balance_after' => $wallet->tr02_balance,
                    'tr03_status' => 'completed',
                    'm07_created_by' => Auth::id() ?? $customerId,
                    'tr03_payment_method' => 'PayU',
                    'tr03_razorpay_order_id' => $txnid,
                    'tr03_razorpay_payment_id' => $mihpayid
                ]);

                if ($payment) {
                    $payment->update([
                        'tr03_wallet_transaction_id' => $transaction->tr03_transaction_id
                    ]);
                }

                DB::commit();

                Session::flash('type', 'success');
                Session::flash('message', 'Wallet topped up successfully! ₹' . number_format($amount, 2) . ' has been credited to your balance.');
            } else {
                if ($payment) {
                    $payment->update([
                        'tr02_status' => 'failed',
                        'tr02_failure_reason' => $errorMessage
                    ]);
                }
                DB::commit();

                Session::flash('type', 'error');
                Session::flash('message', 'Wallet top-up failed: ' . $errorMessage);
            }

            return $redirectCustomerId
                ? redirect()->route('view_wallet', ['id' => $redirectCustomerId])
                : redirect()->route('dashboard');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('PayU Wallet Callback Processing Error: ' . $e->getMessage());

            Session::flash('type', 'error');
            Session::flash('message', 'Error processing wallet top-up: ' . $e->getMessage());
            return $redirectCustomerId
                ? redirect()->route('view_wallet', ['id' => $redirectCustomerId])
                : redirect()->route('dashboard');
        }
    }

    /**
     * Webhook handler for PayU
     */
    public function handleWebhook(Request $request)
    {
        Log::info('PayU Webhook Notification Received', $request->all());

        if (!$this->verifyHash($request)) {
            Log::warning('PayU Webhook Hash Mismatch');
            return response()->json(['status' => 'error', 'message' => 'Invalid hash'], 400);
        }

        $txnid = $request->input('txnid');
        $status = strtolower($request->input('status', ''));
        $mihpayid = $request->input('mihpayid');

        $payment = Payment::where('tr02_order_id', $txnid)->first();
        if ($payment && $payment->tr02_status !== 'paid') {
            if ($status === 'success') {
                $payment->update([
                    'tr02_payment_t_id' => $mihpayid,
                    'tr02_status' => 'paid',
                    'tr02_payment_verified_at' => now(),
                ]);
            } else {
                $payment->update([
                    'tr02_status' => 'failed',
                    'tr02_failure_reason' => $request->input('error_Message', 'Webhook failure')
                ]);
            }
        }

        return response()->json(['status' => 'success']);
    }
}
