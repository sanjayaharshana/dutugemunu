{{-- The logos Bank of Ceylon asks for wherever card payment is offered. Each shows once its file is in public/images/payments: delete a file to hide its logo. --}}
@php
    $cardLogos = [
        'visa.png' => 'Visa',
        'mastercard.png' => 'Mastercard',
        'amex.png' => 'American Express',
        'unionpay.png' => 'UnionPay',
    ];
    $logos = array_filter([
        ...$cardLogos,
        'verified-by-visa.png' => 'Verified by Visa',
        'mastercard-identity-check.png' => 'Mastercard Identity Check',
        'boc.png' => 'Bank of Ceylon',
        'boc-ipg.png' => 'BOC Internet Payment Gateway',
    ], fn (string $file) => is_file(public_path("images/payments/{$file}")), ARRAY_FILTER_USE_KEY);
    // UnionPay is always named: the bank takes it, logo or not.
    $cardNames = array_values(array_unique([...array_values(array_intersect_key($cardLogos, $logos)), 'UnionPay']));
    // The logos' widths added up (each as width ÷ height), so the CSS can size them to fit on one line.
    $widthRatio = array_sum(array_map(function (string $file): float {
        $size = @getimagesize(public_path("images/payments/{$file}"));

        return $size ? $size[0] / $size[1] : 2;
    }, array_keys($logos)));
@endphp
<div class="pay-logos">
    <p>We accept {{ \Illuminate\Support\Arr::join($cardNames, ', ', ' and ') }} cards. Payments are handled by Bank of Ceylon.</p>
    @if ($logos)
        <div class="pay-logos__row" style="--logo-count: {{ count($logos) }}; --logo-ratio: {{ round($widthRatio, 3) }}">
            @foreach ($logos as $file => $name)
                <img src="{{ asset("images/payments/{$file}") }}" alt="{{ $name }}" height="46">
            @endforeach
        </div>
    @endif
</div>
