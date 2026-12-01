<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Payment;
use App\Models\PaymentLink;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\SampleRegistration;
use App\Models\Customer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\URL;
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
     * Get PayU transaction verification API endpoint based on environment mode
     */
    protected function getPayuVerifyUrl(): string
    {
        $mode = config('services.payu.mode', 'test');
        return $mode === 'live'
            ? 'https://info.payu.in/merchant/postservice.php?form=2'
            : 'https://test.payu.in/merchant/postservice.php?form=2';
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
        $ids = array_filter(array_map('trim', explode(',', (string) $request->input('ids', ''))));
        $samples = SampleRegistration::whereIn('tr04_sample_registration_id', $ids)->get();

        if ($samples->isEmpty()) {
            abort(404, 'Samples not found');
        }

        // tr04_total_charges already stores total amount including CGST/SGST/IGST
        $totalAmount = (float) $samples->sum('tr04_total_charges');
        $customer = $this->resolvePayingCustomer($samples);

        return view('payments.sample_checkout', compact('samples', 'totalAmount', 'customer'));
    }

    /**
     * Public 7-day payment link page opened from payer email
     */
    public function showPaymentLink(string $token)
    {
        $paymentLink = PaymentLink::where('tr06_token', $token)->firstOrFail();
        $samples = $paymentLink->samples();
        $customer = $paymentLink->customer ?: $this->resolvePayingCustomer($samples);
        $totalAmount = $samples->isNotEmpty()
            ? (float) $samples->sum('tr04_total_charges')
            : (float) $paymentLink->tr06_amount;

        $allSamplesPaid = $samples->isNotEmpty()
            && $samples->every(fn($s) => strtoupper((string) $s->tr04_payment_status) === 'PAID');

        if ($paymentLink->isPaid() || $allSamplesPaid) {
            if (!$paymentLink->isPaid()) {
                $paymentLink->update([
                    'tr06_status' => 'PAID',
                    'tr06_paid_at' => $paymentLink->tr06_paid_at ?? now(),
                ]);
            }
            $state = 'paid';
            return view('payments.payment_link', compact('paymentLink', 'samples', 'customer', 'totalAmount', 'state'));
        }

        if ($paymentLink->isExpired()) {
            if (strtoupper((string) $paymentLink->tr06_status) === 'ACTIVE') {
                $paymentLink->update(['tr06_status' => 'EXPIRED']);
            }
            $state = 'expired';
            return response()->view('payments.payment_link', compact('paymentLink', 'samples', 'customer', 'totalAmount', 'state'), 410);
        }

        $state = 'active';
        return view('payments.payment_link', compact('paymentLink', 'samples', 'customer', 'totalAmount', 'state'));
    }

    /**
     * Initiate PayU checkout from a 7-day emailed payment link
     */
    public function initiateLinkPayment(Request $request, string $token)
    {
        $paymentLink = PaymentLink::where('tr06_token', $token)->firstOrFail();
        $samples = $paymentLink->samples();

        $allSamplesPaid = $samples->isNotEmpty()
            && $samples->every(fn($s) => strtoupper((string) $s->tr04_payment_status) === 'PAID');

        if ($paymentLink->isPaid() || $allSamplesPaid) {
            Session::flash('type', 'success');
            Session::flash('message', 'This sample payment has already been completed.');
            return redirect()->route('payment.link.show', ['token' => $token]);
        }

        if ($paymentLink->isExpired()) {
            if (strtoupper((string) $paymentLink->tr06_status) === 'ACTIVE') {
                $paymentLink->update(['tr06_status' => 'EXPIRED']);
            }
            Session::flash('type', 'error');
            Session::flash('message', 'This payment link has expired (7-day validity ended).');
            return redirect()->route('payment.link.show', ['token' => $token]);
        }

        if ($samples->isEmpty()) {
            abort(404, 'No valid samples linked to this payment request.');
        }

        $customer = $paymentLink->customer ?: $this->resolvePayingCustomer($samples);
        $launch = $this->prepareSamplePayuTransaction(
            $samples,
            $customer,
            $paymentLink->tr06_payer_email,
            (int) $paymentLink->tr06_payment_link_id
        );

        return view('payments.payu_redirect', [
            'action' => $launch['action'],
            'params' => $launch['params'],
            'title' => 'Sample Registration Payment'
        ]);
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
                : explode(',', (string) $request->input('sampleIds'));
            $sampleIds = array_values(array_filter(array_map('trim', $sampleIds)));

            $samples = SampleRegistration::whereIn('tr04_sample_registration_id', $sampleIds)->get();
            if ($samples->isEmpty()) {
                throw new \Exception('No valid samples found for payment.');
            }

            $customer = $this->resolvePayingCustomer($samples);
            $originFlow = $request->input('origin_flow');
            $launch = $this->prepareSamplePayuTransaction(
                $samples,
                $customer,
                null,
                null,
                (float) $request->input('amount'),
                $originFlow ? (string) $originFlow : null
            );

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'action' => $launch['action'],
                    'params' => $launch['params']
                ]);
            }

            return view('payments.payu_redirect', [
                'action' => $launch['action'],
                'params' => $launch['params'],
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

    protected function resolvePayingCustomer($samples): ?Customer
    {
        $first = $samples->first();
        if (!$first) {
            return null;
        }

        $payingId = match (strtolower((string) ($first->tr04_payment_by ?? 'first_party'))) {
            'second_party' => $first->m07_buyer_id ?: $first->m07_customer_id,
            'third_party' => $first->m07_third_party_id ?: $first->m07_customer_id,
            'cha' => $first->m07_cha_id ?: $first->m07_customer_id,
            default => $first->m07_customer_id,
        };

        return $payingId ? Customer::find($payingId) : null;
    }

    /**
     * Create initiated Payment record and signed PayU form parameters for sample registration checkout
     */
    public function prepareSamplePayuTransaction(
        $samples,
        ?Customer $customer,
        ?string $payerEmail = null,
        ?int $paymentLinkId = null,
        ?float $fallbackAmount = null,
        ?string $originFlow = null
    ): array {
        $sampleIds = $samples->pluck('tr04_sample_registration_id')->map(fn($id) => (string) $id)->values()->all();
        $authoritativeTotal = (float) $samples->sum('tr04_total_charges');
        $amountInRupees = $authoritativeTotal > 0 ? $authoritativeTotal : (float) ($fallbackAmount ?? 0);
        if ($amountInRupees < 1) {
            throw new \Exception('Payable sample amount must be at least ₹1.00.');
        }
        $formattedAmount = number_format($amountInRupees, 2, '.', '');

        $txnid = 'SMP_' . date('YmdHis') . '_' . mt_rand(100, 999);

        $payment = Payment::create([
            'tr02_order_id' => $txnid,
            'tr02_amount' => $amountInRupees,
            'tr02_currency' => 'INR',
            'tr02_status' => 'initiated',
            'm07_customer_id' => $customer?->m07_customer_id,
            'tr02_type' => 'sample_payment',
            'created_at' => now(),
        ]);

        Cache::put('payu_sample_ids_' . $txnid, $sampleIds, now()->addHours(24));
        if ($paymentLinkId) {
            Cache::put('payu_link_id_' . $txnid, $paymentLinkId, now()->addHours(24));
        }
        if ($originFlow) {
            Cache::put('payu_origin_' . $txnid, $originFlow, now()->addHours(24));
        }

        $key = config('services.payu.key');
        $salt = config('services.payu.salt');
        $productinfo = 'Sample Registration Payment';
        $firstname = $this->cleanString($customer->m07_name ?? 'Customer');
        $email = filter_var($payerEmail ?? '', FILTER_VALIDATE_EMAIL)
            ?: (filter_var($customer->m07_email ?? '', FILTER_VALIDATE_EMAIL) ?: 'accounts@lims.com');
        $phone = $this->cleanPhone($customer->m07_phone ?? '');

        $udf1 = implode(',', $sampleIds);
        $udf2 = (string) $payment->tr02_payment_id;
        $udf3 = 'sample_payment';
        $udf4 = $paymentLinkId ? (string) $paymentLinkId : '';
        $udf5 = $originFlow ?: '';

        $surl = route('payment.payu.sample.response', ['ref_txnid' => $txnid]);
        $furl = route('payment.payu.sample.response', ['ref_txnid' => $txnid]);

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
        ];

        Log::info('PayU Sample Payment Initiated', [
            'txnid' => $txnid,
            'amount' => $formattedAmount,
            'samples' => $sampleIds,
            'payment_link_id' => $paymentLinkId,
        ]);

        return [
            'action' => $this->getPayuUrl(),
            'params' => $params,
            'payment' => $payment,
        ];
    }

    /**
     * Handle PayU callback response for sample registration
     */
    public function handleSampleResponse(Request $request)
    {
        $status = strtolower((string) $request->input('status', ''));
        $txnid = (string) ($request->input('txnid') ?: $request->query('ref_txnid', ''));
        $mihpayid = (string) $request->input('mihpayid', '');
        $amount = (float) $request->input('amount', 0);
        $errorMessage = $request->input('error_Message')
            ?? $request->input('unmappedstatus')
            ?? $request->input('error')
            ?? 'Payment transaction failed.';

        Log::info('PayU Sample Response Received', [
            'status' => $status,
            'txnid' => $txnid,
            'mihpayid' => $mihpayid,
            'amount' => $amount
        ]);

        $payment = $this->findPaymentRecord($txnid, $request->input('udf2'));
        $customerId = $payment ? $payment->m07_customer_id : null;
        $hashValid = $request->filled('hash') && $this->verifyHash($request);
        $paymentLinkId = $this->resolvePaymentLinkId((string) $request->input('udf4', ''), $txnid);
        $originFlow = (string) ($request->input('udf5') ?: Cache::get('payu_origin_' . $txnid, ''));
        $sampleIds = [];

        if (!$hashValid) {
            // Fallback: verify directly with PayU server-to-server if PayU returned an incomplete redirect
            $verifiedTxn = $txnid !== '' ? $this->verifyTransactionWithPayU($txnid) : null;
            if ($verifiedTxn && strtolower((string) ($verifiedTxn['status'] ?? '')) === 'success') {
                $status = 'success';
                $mihpayid = (string) ($verifiedTxn['mihpayid'] ?? $mihpayid);
                $amount = (float) ($verifiedTxn['amt'] ?? $verifiedTxn['transaction_amount'] ?? $amount);
                $sampleIds = $this->resolveSampleIds($verifiedTxn['udf1'] ?? '', $txnid);
                $paymentLinkId = $paymentLinkId ?: $this->resolvePaymentLinkId((string) ($verifiedTxn['udf4'] ?? ''), $txnid);
                $originFlow = $originFlow ?: (string) ($verifiedTxn['udf5'] ?? '');
            } elseif ($payment && $payment->tr02_status === 'paid') {
                $sampleIds = $this->resolveSampleIds((string) $request->input('udf1', ''), $txnid);
                return $this->renderCompleteRedirect(
                    'sample_payment',
                    'success',
                    'Payment received successfully via PayU! Sample(s) registered.',
                    $customerId,
                    $payment->tr02_payment_id,
                    $paymentLinkId,
                    $originFlow ?: null,
                    $sampleIds
                );
            } else {
                $sampleIds = $this->resolveSampleIds((string) $request->input('udf1', ''), $txnid);
                Log::error('PayU Sample Payment Verification Failed for txnid: ' . $txnid);
                $this->markPaymentFailed($payment, $request->filled('error') ? (string) $errorMessage : 'Hash signature verification failed');

                return $this->renderCompleteRedirect(
                    'sample_payment',
                    'error',
                    'Sample payment could not be verified: ' . $this->friendlyError($errorMessage),
                    $customerId,
                    $payment?->tr02_payment_id,
                    $paymentLinkId,
                    $originFlow ?: null,
                    $sampleIds
                );
            }
        } else {
            $sampleIds = $this->resolveSampleIds((string) $request->input('udf1', ''), $txnid);
        }

        try {
            if ($status === 'success') {
                if ($payment && abs($amount - (float) $payment->tr02_amount) >= 0.05) {
                    throw new \Exception('Payment amount mismatch.');
                }

                $this->fulfillSamplePayment($payment, $mihpayid, $sampleIds, $txnid, $paymentLinkId);
                $displayAmount = $amount > 0 ? $amount : (float) ($payment?->tr02_amount ?? 0);

                return $this->renderCompleteRedirect(
                    'sample_payment',
                    'success',
                    'Payment of ₹' . number_format($displayAmount, 2) . ' received successfully via PayU! Sample(s) registered.',
                    $customerId,
                    $payment?->tr02_payment_id,
                    $paymentLinkId,
                    $originFlow ?: null,
                    $sampleIds
                );
            }

            $this->markPaymentFailed($payment, (string) $errorMessage);
            return $this->renderCompleteRedirect(
                'sample_payment',
                'error',
                'Sample registration payment was not completed: ' . $this->friendlyError($errorMessage),
                $customerId,
                $payment?->tr02_payment_id,
                $paymentLinkId,
                $originFlow ?: null,
                $sampleIds
            );
        } catch (\Exception $e) {
            Log::error('PayU Sample Callback Processing Error: ' . $e->getMessage());

            return $this->renderCompleteRedirect(
                'sample_payment',
                'error',
                'Error processing payment response: ' . $e->getMessage(),
                $customerId,
                $payment?->tr02_payment_id,
                $paymentLinkId,
                $originFlow ?: null,
                $sampleIds
            );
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

            $surl = route('payment.payu.wallet.response', ['ref_txnid' => $txnid]);
            $furl = route('payment.payu.wallet.response', ['ref_txnid' => $txnid]);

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
        $status = strtolower((string) $request->input('status', ''));
        $txnid = (string) ($request->input('txnid') ?: $request->query('ref_txnid', ''));
        $mihpayid = (string) $request->input('mihpayid', '');
        $amount = (float) $request->input('amount', 0);
        $customerId = $request->input('udf1');
        $errorMessage = $request->input('error_Message')
            ?? $request->input('unmappedstatus')
            ?? $request->input('error')
            ?? 'Payment transaction failed.';

        Log::info('PayU Wallet Response Received', [
            'status' => $status,
            'txnid' => $txnid,
            'mihpayid' => $mihpayid,
            'amount' => $amount,
            'customer_id' => $customerId
        ]);

        $payment = $this->findPaymentRecord($txnid, $request->input('udf2'));
        if (!$customerId && $payment) {
            $customerId = $payment->m07_customer_id;
        }
        $redirectCustomerId = $customerId ? (int) $customerId : null;
        $hashValid = $request->filled('hash') && $this->verifyHash($request);

        if (!$hashValid) {
            $verifiedTxn = $txnid !== '' ? $this->verifyTransactionWithPayU($txnid) : null;
            if ($verifiedTxn && strtolower((string) ($verifiedTxn['status'] ?? '')) === 'success') {
                $status = 'success';
                $mihpayid = (string) ($verifiedTxn['mihpayid'] ?? $mihpayid);
                $amount = (float) ($verifiedTxn['amt'] ?? $verifiedTxn['transaction_amount'] ?? $amount);
                $customerId = $customerId ?: ($verifiedTxn['udf1'] ?? null);
                $redirectCustomerId = $customerId ? (int) $customerId : $redirectCustomerId;
            } elseif ($payment && $payment->tr02_status === 'paid') {
                return $this->renderCompleteRedirect(
                    'wallet_topup',
                    'success',
                    'Wallet topped up successfully! ₹' . number_format((float) $payment->tr02_amount, 2) . ' has been credited to your balance.',
                    $redirectCustomerId,
                    $payment->tr02_payment_id
                );
            } else {
                Log::error('PayU Wallet Payment Verification Failed for txnid: ' . $txnid);
                $this->markPaymentFailed($payment, $request->filled('error') ? (string) $errorMessage : 'Hash signature verification failed');

                return $this->renderCompleteRedirect(
                    'wallet_topup',
                    'error',
                    'Wallet top-up was not completed: ' . $this->friendlyError($errorMessage),
                    $redirectCustomerId,
                    $payment?->tr02_payment_id
                );
            }
        }

        try {
            if ($status === 'success') {
                if ($payment && abs($amount - (float) $payment->tr02_amount) >= 0.05) {
                    throw new \Exception('Payment amount mismatch.');
                }

                $creditedAmount = $this->fulfillWalletTopup($payment, $mihpayid, $amount, $redirectCustomerId);

                return $this->renderCompleteRedirect(
                    'wallet_topup',
                    'success',
                    'Wallet topped up successfully! ₹' . number_format($creditedAmount, 2) . ' has been credited to your balance.',
                    $redirectCustomerId,
                    $payment?->tr02_payment_id
                );
            }

            $this->markPaymentFailed($payment, (string) $errorMessage);
            return $this->renderCompleteRedirect(
                'wallet_topup',
                'error',
                'Wallet top-up failed: ' . $this->friendlyError($errorMessage),
                $redirectCustomerId,
                $payment?->tr02_payment_id
            );
        } catch (\Exception $e) {
            Log::error('PayU Wallet Callback Processing Error: ' . $e->getMessage());

            return $this->renderCompleteRedirect(
                'wallet_topup',
                'error',
                'Error processing wallet top-up: ' . $e->getMessage(),
                $redirectCustomerId,
                $payment?->tr02_payment_id
            );
        }
    }

    /**
     * Same-site GET endpoint to restore session flash and redirect safely without losing auth cookies
     */
    public function completeRedirect(Request $request)
    {
        if (!$request->hasValidSignature()) {
            Session::flash('type', 'error');
            Session::flash('message', 'Invalid or expired payment redirect link.');
            return Session::has('role_id')
                ? redirect()->route('dashboard')
                : redirect()->route('user_login');
        }

        $flowType = $request->query('flow', 'wallet_topup');
        $flashType = $request->query('status', 'info') === 'success' ? 'success' : 'error';
        $message = (string) $request->query('message', '');
        $customerId = $request->query('customer_id');
        $linkId = $request->query('link_id');
        $originFlow = (string) $request->query('origin', '');
        $paymentId = $request->query('payment_id');
        $sampleIdsParam = array_values(array_filter(array_map('trim', explode(',', (string) $request->query('sample_ids', '')))));

        if ($message !== '') {
            Session::flash('type', $flashType);
            Session::flash('message', $message);
        }

        if ($flowType === 'sample_payment') {
            if ($linkId) {
                $link = PaymentLink::find($linkId);
                if ($link) {
                    return redirect()->route('payment.link.show', ['token' => $link->tr06_token]);
                }
            }
            if ($originFlow === 'register_sample' && Session::has('role_id')) {
                $payment = $paymentId ? Payment::find($paymentId) : null;
                $samples = !empty($sampleIdsParam)
                    ? SampleRegistration::whereIn('tr04_sample_registration_id', $sampleIdsParam)->get()
                    : ($payment
                        ? SampleRegistration::whereIn(
                            'tr04_sample_registration_id',
                            WalletTransaction::where('tr03_razorpay_order_id', $payment->tr02_order_id)
                                ->pluck('tr04_sample_registration_id')->filter()->all()
                        )->get()
                        : collect());
                $effectiveCustomerId = $payment?->m07_customer_id ?? $customerId;
                $cust = $effectiveCustomerId ? Customer::find($effectiveCustomerId) : null;

                Session::flash('registration_payment_result', [
                    'success' => ($flashType === 'success'),
                    'mode' => 'instant',
                    'sample_references' => $samples->pluck('tr04_reference_id')->filter()->values()->all(),
                    'sample_ids' => $samples->pluck('tr04_sample_registration_id')->values()->all(),
                    'payment_reference' => $payment?->tr02_payment_t_id ?: ($payment?->tr02_order_id ?? ''),
                    'order_id' => $payment?->tr02_order_id ?? '',
                    'amount' => (float) ($payment?->tr02_amount ?? $samples->sum('tr04_total_charges')),
                    'default_email' => $cust?->m07_email ?? '',
                    'message' => $message,
                ]);

                return redirect()->route('register_sample');
            }
            if (Session::has('role_id')) {
                return redirect()->route('view_registered_samples');
            }
            if (Session::has('customer_id')) {
                return redirect()->route('customer.dashboard');
            }
            return redirect()->route('user_login');
        }

        if ($customerId) {
            return redirect()->route('view_wallet', ['id' => $customerId]);
        }
        if (Session::has('customer_id')) {
            return redirect()->route('customer.dashboard');
        }
        return Session::has('role_id')
            ? redirect()->route('dashboard')
            : redirect()->route('user_login');
    }

    /**
     * Webhook handler for PayU (server-to-server)
     */
    public function handleWebhook(Request $request)
    {
        Log::info('PayU Webhook Notification Received', $request->all());

        if (!$this->verifyHash($request)) {
            Log::warning('PayU Webhook Hash Mismatch');
            return response()->json(['status' => 'error', 'message' => 'Invalid hash'], 400);
        }

        $txnid = (string) $request->input('txnid', '');
        $status = strtolower((string) $request->input('status', ''));
        $mihpayid = (string) $request->input('mihpayid', '');
        $amount = (float) $request->input('amount', 0);

        $payment = $this->findPaymentRecord($txnid, $request->input('udf2'));
        if (!$payment) {
            return response()->json(['status' => 'ignored', 'message' => 'Payment record not found'], 200);
        }

        try {
            if ($status === 'success') {
                if (abs($amount - (float) $payment->tr02_amount) >= 0.05) {
                    return response()->json(['status' => 'error', 'message' => 'Amount mismatch'], 400);
                }

                if ($payment->tr02_type === 'sample_payment') {
                    $sampleIds = $this->resolveSampleIds((string) $request->input('udf1', ''), $txnid);
                    $paymentLinkId = $this->resolvePaymentLinkId((string) $request->input('udf4', ''), $txnid);
                    $this->fulfillSamplePayment($payment, $mihpayid, $sampleIds, $txnid, $paymentLinkId);
                } else {
                    $customerId = $payment->m07_customer_id ?? (int) $request->input('udf1');
                    $this->fulfillWalletTopup($payment, $mihpayid, $amount, $customerId ?: null);
                }
            } else {
                $this->markPaymentFailed($payment, (string) ($request->input('error_Message') ?? $request->input('unmappedstatus') ?? 'Webhook failure'));
            }

            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            Log::error('PayU Webhook Processing Error: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    protected function findPaymentRecord(?string $txnid, $paymentId = null): ?Payment
    {
        $payment = $txnid ? Payment::where('tr02_order_id', $txnid)->first() : null;
        if (!$payment && $paymentId) {
            $payment = Payment::find($paymentId);
        }
        return $payment;
    }

    protected function resolveSampleIds(string $udf1, string $txnid): array
    {
        $raw = $udf1 !== '' ? $udf1 : Cache::get('payu_sample_ids_' . $txnid, []);
        $list = is_array($raw) ? $raw : explode(',', (string) $raw);
        return array_values(array_filter(array_map('trim', $list)));
    }

    protected function resolvePaymentLinkId(string $udf4, string $txnid): ?int
    {
        $raw = $udf4 !== '' ? $udf4 : Cache::get('payu_link_id_' . $txnid);
        return $raw ? (int) $raw : null;
    }

    protected function nextTransactionSequence(): int
    {
        return ((int) WalletTransaction::max('tr03_transaction_id')) + 1;
    }

    /**
     * Idempotently credit wallet and create COMPLETED CREDIT ledger row
     */
    protected function fulfillWalletTopup(?Payment $payment, string $mihpayid, float $amount, ?int $customerId): float
    {
        return DB::transaction(function () use ($payment, $mihpayid, $amount, $customerId) {
            $lockedPayment = $payment
                ? Payment::where('tr02_payment_id', $payment->tr02_payment_id)->lockForUpdate()->first()
                : null;

            $effectiveCustomerId = $lockedPayment?->m07_customer_id ?? $customerId;
            $creditAmount = $amount > 0 ? $amount : (float) ($lockedPayment?->tr02_amount ?? 0);

            if ($lockedPayment && ($lockedPayment->tr02_status === 'paid' || $lockedPayment->tr03_wallet_transaction_id)) {
                return (float) $lockedPayment->tr02_amount;
            }

            if ($lockedPayment) {
                $lockedPayment->update([
                    'tr02_payment_t_id' => $mihpayid,
                    'tr02_status' => 'paid',
                    'tr02_payment_verified_at' => now(),
                    'tr02_failure_reason' => null,
                ]);
            }

            $wallet = Wallet::where('m07_customer_id', $effectiveCustomerId)->lockForUpdate()->first();
            if (!$wallet) {
                $wallet = Wallet::create([
                    'm07_customer_id' => $effectiveCustomerId,
                    'tr02_wallet_uuid' => (string) Str::uuid(),
                    'tr02_balance' => 0,
                    'tr02_hold_amount' => 0,
                    'tr02_currency' => 'INR',
                    'tr02_status' => 'active'
                ]);
                $wallet = Wallet::where('tr02_wallet_id', $wallet->tr02_wallet_id)->lockForUpdate()->first();
            }

            $balanceBefore = (float) $wallet->tr02_balance;
            $wallet->tr02_balance = $balanceBefore + $creditAmount;
            $wallet->save();

            $seq = $this->nextTransactionSequence();
            $transaction = WalletTransaction::create([
                'tr03_transaction_uuid' => 'TXN-' . date('Y') . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT),
                'tr02_wallet_id' => $wallet->tr02_wallet_id,
                'tr03_type' => 'CREDIT',
                'tr03_amount' => $creditAmount,
                'tr03_currency' => 'INR',
                'tr03_description' => 'Wallet Top-up via PayU',
                'tr03_payment_reference' => $mihpayid,
                'tr03_invoice_number' => 'RCP-' . date('Y') . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT),
                'tr03_balance_before' => $balanceBefore,
                'tr03_balance_after' => $wallet->tr02_balance,
                'tr03_status' => 'COMPLETED',
                'm07_created_by' => $effectiveCustomerId,
                'tr03_payment_method' => 'PayU',
                'tr03_razorpay_order_id' => $lockedPayment?->tr02_order_id,
                'tr03_razorpay_payment_id' => $mihpayid
            ]);

            if ($lockedPayment) {
                $lockedPayment->update([
                    'tr03_wallet_transaction_id' => $transaction->tr03_transaction_id
                ]);
            }

            return $creditAmount;
        });
    }

    /**
     * Idempotently mark sample registrations paid and record COMPLETED DEBIT ledger rows
     */
    protected function fulfillSamplePayment(?Payment $payment, string $mihpayid, array $sampleIds, string $txnid, ?int $paymentLinkId = null): void
    {
        DB::transaction(function () use ($payment, $mihpayid, $sampleIds, $txnid, $paymentLinkId) {
            $lockedPayment = $payment
                ? Payment::where('tr02_payment_id', $payment->tr02_payment_id)->lockForUpdate()->first()
                : null;

            if ($lockedPayment && $lockedPayment->tr02_status === 'paid') {
                return;
            }

            if ($lockedPayment) {
                $lockedPayment->update([
                    'tr02_payment_t_id' => $mihpayid,
                    'tr02_status' => 'paid',
                    'tr02_payment_verified_at' => now(),
                    'tr02_failure_reason' => null,
                ]);
            }

            if (!empty($sampleIds)) {
                SampleRegistration::whereIn('tr04_sample_registration_id', $sampleIds)
                    ->update([
                        'tr04_progress' => 'REGISTERED',
                        'tr04_payment_status' => 'PAID'
                    ]);

                foreach ($sampleIds as $sampleId) {
                    $reg = SampleRegistration::find($sampleId);
                    if (!$reg) {
                        continue;
                    }

                    $alreadyLogged = $txnid !== '' && WalletTransaction::where('tr03_razorpay_order_id', $txnid)
                        ->where('tr04_sample_registration_id', $sampleId)
                        ->exists();
                    if ($alreadyLogged) {
                        continue;
                    }

                    $seq = $this->nextTransactionSequence();
                    WalletTransaction::create([
                        'tr03_transaction_uuid' => 'TXN-S-' . date('Y') . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT),
                        'tr02_wallet_id' => null,
                        'tr03_type' => 'DEBIT',
                        'tr03_amount' => (float) $reg->tr04_total_charges,
                        'tr03_currency' => 'INR',
                        'tr03_description' => 'Payment for Sample Registration (via PayU)',
                        'tr03_payment_reference' => $mihpayid,
                        'tr03_invoice_number' => 'INV-' . $reg->tr04_reference_id,
                        'tr03_balance_before' => 0,
                        'tr03_balance_after' => 0,
                        'tr03_status' => 'COMPLETED',
                        'm07_created_by' => $reg->m07_customer_id,
                        'tr03_payment_method' => 'PayU',
                        'tr03_razorpay_order_id' => $txnid,
                        'tr03_razorpay_payment_id' => $mihpayid,
                        'tr04_sample_registration_id' => $sampleId
                    ]);
                }

                // Mark matching active PaymentLink(s) as PAID
                $paidIntIds = array_map('intval', $sampleIds);
                if ($paymentLinkId) {
                    PaymentLink::where('tr06_payment_link_id', $paymentLinkId)
                        ->where('tr06_status', '!=', 'PAID')
                        ->update([
                            'tr06_status' => 'PAID',
                            'tr06_payment_id' => $lockedPayment?->tr02_payment_id,
                            'tr06_paid_at' => now(),
                        ]);
                }

                $activeLinks = PaymentLink::where('tr06_status', 'ACTIVE')->get();
                foreach ($activeLinks as $link) {
                    $linkSampleIds = array_map('intval', $link->tr06_sample_ids ?? []);
                    if (!empty($linkSampleIds) && empty(array_diff($linkSampleIds, $paidIntIds))) {
                        $link->update([
                            'tr06_status' => 'PAID',
                            'tr06_payment_id' => $lockedPayment?->tr02_payment_id,
                            'tr06_paid_at' => now(),
                        ]);
                    }
                }

                if ($txnid !== '') {
                    Cache::forget('payu_sample_ids_' . $txnid);
                    Cache::forget('payu_link_id_' . $txnid);
                }
            }
        });
    }

    protected function markPaymentFailed(?Payment $payment, string $reason): void
    {
        if (!$payment) {
            return;
        }

        DB::transaction(function () use ($payment, $reason) {
            $locked = Payment::where('tr02_payment_id', $payment->tr02_payment_id)->lockForUpdate()->first();
            if ($locked && $locked->tr02_status !== 'paid') {
                $locked->update([
                    'tr02_status' => 'failed',
                    'tr02_failure_reason' => Str::limit($reason, 500, '...')
                ]);
            }
        });
    }

    /**
     * Authoritatively check transaction status via PayU verify_payment API
     */
    protected function verifyTransactionWithPayU(string $txnid): ?array
    {
        try {
            $key = config('services.payu.key');
            $salt = config('services.payu.salt');
            $command = 'verify_payment';
            $hash = strtolower(hash('sha512', "{$key}|{$command}|{$txnid}|{$salt}"));

            $client = Http::asForm()->timeout(8);
            if (config('services.payu.mode', 'test') !== 'live') {
                $client = $client->withoutVerifying();
            }

            $response = $client->post($this->getPayuVerifyUrl(), [
                'key' => $key,
                'command' => $command,
                'var1' => $txnid,
                'hash' => $hash,
            ]);

            if (!$response->successful()) {
                return null;
            }

            $data = $response->json();
            if (($data['status'] ?? 0) != 1 || empty($data['transaction_details'][$txnid])) {
                return null;
            }

            return $data['transaction_details'][$txnid];
        } catch (\Throwable $e) {
            Log::warning('PayU verify_payment API call failed: ' . $e->getMessage());
            return null;
        }
    }

    protected function friendlyError(string $error): string
    {
        if (str_contains($error, '<html') || strlen($error) > 200) {
            return 'Transaction was cancelled or failed at the payment gateway.';
        }
        return $error ?: 'Transaction failed.';
    }

    protected function renderCompleteRedirect(
        string $flow,
        string $status,
        string $message,
        ?int $customerId,
        ?int $paymentId,
        ?int $linkId = null,
        ?string $originFlow = null,
        array $sampleIds = []
    ) {
        $redirectUrl = URL::temporarySignedRoute('payment.payu.complete', now()->addMinutes(10), array_filter([
            'flow' => $flow,
            'status' => $status,
            'message' => $message,
            'customer_id' => $customerId,
            'payment_id' => $paymentId,
            'link_id' => $linkId,
            'origin' => $originFlow ?: null,
            'sample_ids' => !empty($sampleIds) ? implode(',', $sampleIds) : null,
        ], fn($v) => $v !== null));

        return response()->view('payments.payu_complete_redirect', [
            'redirectUrl' => $redirectUrl,
        ]);
    }
}
