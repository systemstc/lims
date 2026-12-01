@extends('layouts.app_back')

@section('content')
<div class="container mt-5">
    <div class="card w-50 mx-auto shadow-sm">
        <div class="card-header text-center bg-primary text-white py-3">
            <h4 class="mb-0 text-white"><em class="icon ni ni-shield-check me-2"></em>Sample Registration Payment</h4>
        </div>
        <div class="card-body p-4 text-center">
            <div class="mb-3 text-start bg-light p-3 rounded">
                <p class="mb-1"><strong>Customer:</strong> {{ $customer->m07_name ?? 'N/A' }}</p>
                @if(!empty($customer->m07_email))
                    <p class="mb-1"><strong>Email:</strong> {{ $customer->m07_email }}</p>
                @endif
                <p class="mb-1"><strong>Total Samples:</strong> {{ $samples->count() }}</p>
                <p class="mb-0"><strong>Sample Reference(s):</strong> {{ $samples->pluck('tr04_reference_id')->filter()->implode(', ') ?: 'N/A' }}</p>
            </div>

            <h5 class="text-muted mb-1">Payable Amount</h5>
            <h2 class="text-success fw-bold mb-4">₹{{ number_format($totalAmount, 2) }}</h2>

            <form id="payuSampleForm" action="{{ route('payment.payu.sample.initiate') }}" method="POST">
                @csrf
                <input type="hidden" name="amount" value="{{ $totalAmount }}">
                @foreach($samples as $sample)
                    <input type="hidden" name="sampleIds[]" value="{{ $sample->tr04_sample_registration_id }}">
                @endforeach

                <button type="submit" id="payu-submit-btn" class="btn btn-lg btn-success w-100 py-2">
                    <em class="icon ni ni-lock-alt me-1"></em> Pay ₹{{ number_format($totalAmount, 2) }} with PayU
                </button>
            </form>
            
            <div class="text-center mt-3">
                <small class="text-muted"><em class="icon ni ni-shield"></em> Secured by PayU 256-bit SSL Encryption</small>
            </div>
        </div>
    </div>
</div>

<script>
    var sampleForm = document.getElementById('payuSampleForm');
    var submitBtn = document.getElementById('payu-submit-btn');
    var defaultBtnHtml = submitBtn.innerHTML;
    var isSampleSubmitting = false;

    sampleForm.addEventListener('submit', function(e) {
        if (isSampleSubmitting) {
            e.preventDefault();
            return;
        }
        isSampleSubmitting = true;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Processing with PayU...';
        if (typeof showLoader === 'function') {
            showLoader();
        }
    });

    window.addEventListener('pageshow', function(event) {
        if (event.persisted || isSampleSubmitting) {
            isSampleSubmitting = false;
            submitBtn.disabled = false;
            submitBtn.innerHTML = defaultBtnHtml;
            if (typeof hideLoader === 'function') {
                hideLoader();
            }
        }
    });
</script>
@endsection
