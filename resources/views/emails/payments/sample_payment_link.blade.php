@component('mail::message')
# Sample Registration Payment Request

Dear {{ $customer->m07_name ?? 'Valued Customer' }},

Your sample registration has been recorded with **Pending Payment** status. Please complete the payment using the secure link below to proceed with laboratory testing.

### Payment Summary
- **Payment Reference No:** {{ $paymentLink->tr06_reference_no ?? ('LNK-' . $paymentLink->tr06_payment_link_id) }}
- **Customer:** {{ $customer->m07_name ?? 'N/A' }}
- **Payer Email:** {{ $paymentLink->tr06_payer_email }}
- **Total Samples:** {{ $samples->count() }}
- **Sample Reference ID(s):** {{ $samples->pluck('tr04_reference_id')->filter()->implode(', ') ?: 'N/A' }}
- **Total Payable Amount (Incl. GST):** ₹{{ number_format((float) $paymentLink->tr06_amount, 2) }}
- **Link Expires On:** {{ $paymentLink->tr06_expires_at->format('d M Y, h:i A') }} (**Valid for 7 days**)

@component('mail::button', ['url' => $paymentUrl])
Pay ₹{{ number_format((float) $paymentLink->tr06_amount, 2) }} Now
@endcomponent

If the button above does not work, copy and paste this URL into your browser:
{{ $paymentUrl }}

Please note that this payment link will expire automatically after **7 days** ({{ $paymentLink->tr06_expires_at->format('d M Y, h:i A') }}).

Thanks,
{{ config('app.name') }}
@endcomponent
