<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LIMS Sample Payment Link</title>
    <link rel="stylesheet" href="{{ asset('backAssets/css/dashlite.css?v=1.0') }}">
    <link rel="stylesheet" href="{{ asset('backAssets/css/theme.css?v=1.0') }}">
    <style>
        body {
            background: #f5f6fa;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 12px;
        }
        .pay-link-card {
            max-width: 620px;
            width: 100%;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 12px 35px rgba(16, 25, 36, 0.08);
        }
    </style>
</head>
<body>
    <div class="card pay-link-card border-0">
        <div class="card-header bg-primary text-white py-3 px-4 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0 text-white">Textiles Committee — LIMS</h5>
                <small class="text-white-50">Sample Registration Payment Portal</small>
            </div>
            @if($state === 'paid')
                <span class="badge bg-success fs-12px px-3 py-1">PAID</span>
            @elseif($state === 'expired')
                <span class="badge bg-danger fs-12px px-3 py-1">EXPIRED</span>
            @else
                <span class="badge bg-warning text-dark fs-12px px-3 py-1">PENDING PAYMENT</span>
            @endif
        </div>

        <div class="card-body p-4">
            @if(Session::has('message'))
                <div class="alert alert-{{ Session::get('type') === 'success' ? 'success' : 'danger' }} mb-3">
                    {{ Session::get('message') }}
                </div>
            @endif

            @if($state === 'expired')
                <div class="text-center py-4">
                    <div class="mb-3">
                        <em class="icon ni ni-clock text-danger" style="font-size: 56px;"></em>
                    </div>
                    <h4 class="text-danger mb-2">Payment Link Expired</h4>
                    <p class="text-muted mb-3">
                        This payment link was valid for 7 days and expired on
                        <strong>{{ $paymentLink->tr06_expires_at->format('d M Y, h:i A') }}</strong>.
                    </p>
                    <div class="bg-light rounded p-3 text-start mb-3">
                        <div><strong>Payer Email:</strong> {{ $paymentLink->tr06_payer_email }}</div>
                        <div><strong>Sample Reference(s):</strong> {{ $samples->pluck('tr04_reference_id')->filter()->implode(', ') ?: 'N/A' }}</div>
                        <div><strong>Amount:</strong> ₹{{ number_format((float) $totalAmount, 2) }}</div>
                    </div>
                    <p class="small text-muted mb-0">Please contact the Textiles Committee laboratory office to request a new payment link.</p>
                </div>
            @elseif($state === 'paid')
                <div class="text-center py-3">
                    <div class="mb-3">
                        <em class="icon ni ni-check-circle-fill text-success" style="font-size: 56px;"></em>
                    </div>
                    <h4 class="text-success mb-2">Payment Completed</h4>
                    <p class="text-muted mb-4">
                        Thank you! Payment for your registered sample(s) has been verified and confirmed.
                    </p>
                </div>
                <div class="bg-light rounded p-3 mb-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Customer:</span>
                        <strong>{{ $customer->m07_name ?? 'N/A' }}</strong>
                    </div>
                    @if($paymentLink->tr06_reference_no)
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Payment Link Ref:</span>
                            <strong>{{ $paymentLink->tr06_reference_no }}</strong>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Payer Email:</span>
                        <span>{{ $paymentLink->tr06_payer_email }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Sample Reference(s):</span>
                        <strong>{{ $samples->pluck('tr04_reference_id')->filter()->implode(', ') ?: 'N/A' }}</strong>
                    </div>
                    @if($paymentLink->payment && $paymentLink->payment->tr02_order_id)
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Order / Transaction ID:</span>
                            <span>{{ $paymentLink->payment->tr02_order_id }}</span>
                        </div>
                    @endif
                    @if($paymentLink->payment && $paymentLink->payment->tr02_payment_t_id)
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">PayU Reference ID:</span>
                            <span>{{ $paymentLink->payment->tr02_payment_t_id }}</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Amount Paid:</span>
                        <strong class="text-success fs-16px">₹{{ number_format((float) $totalAmount, 2) }}</strong>
                    </div>
                </div>
                @if(Session::has('role_id'))
                    <div class="text-center mt-3">
                        <a href="{{ route('view_registered_samples') }}" class="btn btn-outline-primary btn-sm">Back to Registered Samples</a>
                    </div>
                @endif
            @else
                <div class="bg-light rounded p-3 mb-4">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Billing Customer:</span>
                        <strong>{{ $customer->m07_name ?? 'N/A' }}</strong>
                    </div>
                    @if($paymentLink->tr06_reference_no)
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Payment Link Ref:</span>
                            <strong>{{ $paymentLink->tr06_reference_no }}</strong>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Payer Email:</span>
                        <span>{{ $paymentLink->tr06_payer_email }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Samples ({{ $samples->count() }}):</span>
                        <strong>{{ $samples->pluck('tr04_reference_id')->filter()->implode(', ') ?: 'N/A' }}</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Link Valid Until:</span>
                        <span class="text-warning fw-bold">{{ $paymentLink->tr06_expires_at->format('d M Y, h:i A') }}</span>
                    </div>
                </div>

                @if($samples->isNotEmpty())
                    <div class="table-responsive mb-4">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Reference ID</th>
                                    <th>Description</th>
                                    <th class="text-end">Amount (Incl. GST)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($samples as $sample)
                                    <tr>
                                        <td><strong>{{ $sample->tr04_reference_id }}</strong></td>
                                        <td>{{ $sample->tr04_sample_description ?: 'Laboratory Sample' }}</td>
                                        <td class="text-end">₹{{ number_format((float) $sample->tr04_total_charges, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="text-center mb-4">
                    <span class="text-muted d-block">Total Payable Amount</span>
                    <h2 class="text-success fw-bold mb-0">₹{{ number_format((float) $totalAmount, 2) }}</h2>
                </div>

                <form id="payuLinkForm" action="{{ route('payment.link.initiate', ['token' => $paymentLink->tr06_token]) }}" method="POST">
                    @csrf
                    <button type="submit" id="payu-link-submit-btn" class="btn btn-lg btn-success w-100 py-2">
                        <em class="icon ni ni-lock-alt me-1"></em> Pay ₹{{ number_format((float) $totalAmount, 2) }} Securely with PayU
                    </button>
                </form>

                <div class="text-center mt-3">
                    <small class="text-muted">
                        <em class="icon ni ni-shield me-1"></em> Secured by PayU • Link expires automatically in 7 days ({{ $paymentLink->tr06_expires_at->format('d M Y, h:i A') }})
                    </small>
                </div>
            @endif
        </div>
    </div>

    <script>
        var linkForm = document.getElementById('payuLinkForm');
        var linkBtn = document.getElementById('payu-link-submit-btn');
        if (linkForm && linkBtn) {
            var origHtml = linkBtn.innerHTML;
            var isSubmitting = false;
            linkForm.addEventListener('submit', function(e) {
                if (isSubmitting) {
                    e.preventDefault();
                    return;
                }
                isSubmitting = true;
                linkBtn.disabled = true;
                linkBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Redirecting to PayU...';
            });
            window.addEventListener('pageshow', function(event) {
                if (event.persisted || isSubmitting) {
                    isSubmitting = false;
                    linkBtn.disabled = false;
                    linkBtn.innerHTML = origHtml;
                }
            });
        }
    </script>
</body>
</html>
