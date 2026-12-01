<?php

namespace App\Mail;

use App\Models\PaymentLink;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SamplePaymentLinkMail extends Mailable
{
    use Queueable, SerializesModels;

    public PaymentLink $paymentLink;
    public $samples;
    public $customer;
    public string $paymentUrl;

    public function __construct(PaymentLink $paymentLink, $samples, $customer, string $paymentUrl)
    {
        $this->paymentLink = $paymentLink;
        $this->samples = collect($samples);
        $this->customer = $customer;
        $this->paymentUrl = $paymentUrl;
    }

    public function build()
    {
        $firstRef = $this->samples->first()?->tr04_reference_id;
        $subjectSuffix = $this->samples->count() > 1
            ? ($firstRef . ' (+' . ($this->samples->count() - 1) . ' more)')
            : ($firstRef ?? 'Sample Registration');

        return $this->subject('Payment Link for Sample Registration - ' . $subjectSuffix)
            ->markdown('emails.payments.sample_payment_link');
    }
}
