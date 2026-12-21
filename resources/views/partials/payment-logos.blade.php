{{-- The logos Bank of Ceylon asks for wherever card payment is offered. Each shows once its file is in public/images/payments. --}}
@php($logos = array_filter([
    'visa.svg' => 'Visa',
    'mastercard.svg' => 'Mastercard',
    'unionpay.svg' => 'UnionPay',
    'verified-by-visa.png' => 'Verified by Visa',
    'mastercard-identity-check.png' => 'Mastercard Identity Check',
    'boc.png' => 'Bank of Ceylon',
    'boc-ipg.png' => 'BOC Internet Payment Gateway',
], fn (string $file) => is_file(public_path("images/payments/{$file}")), ARRAY_FILTER_USE_KEY))
<div class="pay-logos">
    <p>We accept Visa, Mastercard and UnionPay cards. Payments are handled by Bank of Ceylon.</p>
    @foreach ($logos as $file => $name)
        <img src="{{ asset("images/payments/{$file}") }}" alt="{{ $name }}" height="54">
    @endforeach
</div>
