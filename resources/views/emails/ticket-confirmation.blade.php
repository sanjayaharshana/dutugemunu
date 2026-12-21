@php
    /*
     * The e-ticket email. Email clients ignore most CSS, so this is built from tables with
     * inline styles; colours follow the website (maroon, gold, cream).
     */
    $tz = \App\Models\TicketEvent::timezone();
    $startsAt = $event->localStartsAt();
    $name = $event->subtitle ?: $event->title;
    $sans = "-apple-system, 'Segoe UI', Roboto, 'Noto Sans Sinhala', 'Iskoola Pota', Helvetica, Arial, sans-serif";
    $serif = "Georgia, 'Noto Serif Sinhala', 'Times New Roman', serif";
    $tones = [
        'gold' => ['#f6e7bf', '#c19a4b', '#6b4c10'],
        'silver' => ['#eceff2', '#9ba4ae', '#3c444d'],
        'bronze' => ['#f4dfcd', '#c07a48', '#6a3713'],
        'blue' => ['#dfeaf7', '#5f8fc7', '#1f3f66'],
        'teal' => ['#d9f0ec', '#4aa597', '#17524a'],
        'purple' => ['#ece2f6', '#9070bd', '#45276e'],
    ];
    $label = "font-family: {$sans}; font-size: 11px; line-height: 16px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: #857a75;";
    $byCard = $booking->payment_method === 'online';
    $isFree = $booking->payment_method === 'complimentary' || $booking->total_amount === 0;
    $callLinks = collect($hotlines)->map(fn ($number) => '<a href="'.e(\App\Models\TicketEvent::telLink($number)).'" style="color: #6a1b2a; font-weight: 700; text-decoration: none; white-space: nowrap;">'.e($number).'</a>')->join(' / ');
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>Your tickets · {{ $booking->reference }}</title>
    <style>
        @media (max-width: 620px) {
            .container { width: 100% !important; }
            .px { padding-left: 20px !important; padding-right: 20px !important; }
            .ticket-pad { padding-left: 16px !important; padding-right: 16px !important; }
            .stack { display: block !important; width: 100% !important; }
            .stack-gap { display: none !important; }
            .event-cell { padding-top: 16px !important; }
            .poster { width: 120px !important; }
            .ref { font-size: 30px !important; letter-spacing: 5px !important; }
            .hide-sm { display: none !important; }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f4ede3; -webkit-text-size-adjust: 100%;">
    <div style="display: none; max-height: 0; overflow: hidden; opacity: 0; mso-hide: all;">
        Booking {{ $booking->reference }} is confirmed: {{ $booking->seat_count }} {{ Str::plural('seat', $booking->seat_count) }} for {{ $name }}.&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f4ede3" style="background-color: #f4ede3;">
        <tr>
            <td align="center" style="padding: 28px 12px;">
                <table role="presentation" class="container" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 600px; max-width: 600px;">

                    {{-- Association header --}}
                    <tr>
                        <td class="px" bgcolor="#6a1b2a" style="background-color: #6a1b2a; border-radius: 16px 16px 0 0; padding: 22px 32px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="56" valign="middle">
                                        @if (isset($message) && is_file($crest))
                                            <img src="{{ $message->embed($crest) }}" width="56" height="56" alt="Dutugemunu College crest" style="display: block; width: 56px; height: 56px; border: 0;">
                                        @endif
                                    </td>
                                    <td valign="middle" style="padding-left: 14px;">
                                        <div style="font-family: {{ $serif }}; font-size: 20px; line-height: 26px; font-weight: 700; color: #ffffff;">{{ config('association.college') }}</div>
                                        <div style="font-family: {{ $sans }}; font-size: 11px; line-height: 16px; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: #e7d4a8;">Old Students' Association &middot; {{ config('association.location') }}</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td bgcolor="#c19a4b" style="background-color: #c19a4b; height: 4px; line-height: 4px; font-size: 0;">&nbsp;</td>
                    </tr>

                    {{-- Greeting --}}
                    <tr>
                        <td class="px" bgcolor="#ffffff" align="center" style="background-color: #ffffff; padding: 36px 40px 8px; text-align: center;">
                            <table role="presentation" align="center" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="60" height="60" align="center" valign="middle" bgcolor="#e8f4ec" style="width: 60px; height: 60px; background-color: #e8f4ec; border-radius: 30px; font-family: {{ $sans }}; font-size: 30px; line-height: 60px; font-weight: 700; color: #2f7a4b;">&#10003;</td>
                                </tr>
                            </table>
                            <p lang="si" style="margin: 18px 0 2px; font-family: {{ $sans }}; font-size: 18px; line-height: 26px; font-weight: 700; color: #6a1b2a;">{{ $isFree ? 'ඔබේ ආසන වෙන්කර ඇත!' : 'ගෙවීම සාර්ථකයි!' }}</p>
                            <h1 style="margin: 0; font-family: {{ $serif }}; font-size: 30px; line-height: 38px; font-weight: 700; color: #241f20;">Your tickets are confirmed</h1>
                            <p style="margin: 14px 0 0; font-family: {{ $sans }}; font-size: 15px; line-height: 24px; color: #514845;">
                                Thank you, {{ $booking->customer_name }}.
                                @if ($isFree)
                                    Your complimentary {{ Str::plural('seat', $booking->seat_count) }} {{ $booking->seat_count === 1 ? 'is' : 'are' }} reserved for you.
                                @else
                                    We received your {{ $byCard ? 'card ' : '' }}payment of
                                    <strong style="color: #241f20; white-space: nowrap;">Rs. {{ number_format($booking->total_amount) }}</strong>
                                    and your {{ Str::plural('seat', $booking->seat_count) }} {{ $booking->seat_count === 1 ? 'is' : 'are' }} yours.
                                @endif
                            </p>
                        </td>
                    </tr>

                    {{-- The ticket --}}
                    <tr>
                        <td class="px" bgcolor="#ffffff" style="background-color: #ffffff; padding: 26px 32px 8px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#faf6f0" style="background-color: #faf6f0; border: 1px solid #e7d4a8; border-radius: 14px;">

                                {{-- Event --}}
                                <tr>
                                    <td class="ticket-pad" style="padding: 22px 22px 20px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                @if ($poster && isset($message))
                                                    <td class="stack" width="130" valign="top" style="width: 130px;">
                                                        <img class="poster" src="{{ $message->embedData($poster, 'poster.jpg', 'image/jpeg') }}" width="130" alt="{{ $name }} poster" style="display: block; width: 130px; height: auto; border: 0; border-radius: 8px;">
                                                    </td>
                                                    <td class="stack-gap" width="18" style="width: 18px; font-size: 0; line-height: 0;">&nbsp;</td>
                                                @endif
                                                <td class="stack event-cell" valign="top">
                                                    @if ($event->kind)
                                                        <div style="{{ $label }} color: #a5803a;">{{ $event->kind }}</div>
                                                    @endif
                                                    <div style="margin-top: 4px; font-family: {{ $serif }}; font-size: 26px; line-height: 32px; font-weight: 700; color: #6a1b2a;">{{ $event->title }}</div>
                                                    @if ($event->subtitle && $event->subtitle !== $event->title)
                                                        <div style="font-family: {{ $serif }}; font-size: 17px; line-height: 24px; font-style: italic; color: #241f20;">{{ $event->subtitle }}</div>
                                                    @endif

                                                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top: 14px;">
                                                        <tr>
                                                            <td valign="top" style="{{ $label }} padding: 2px 12px 8px 0; white-space: nowrap;">When</td>
                                                            <td valign="top" style="font-family: {{ $sans }}; font-size: 14px; line-height: 20px; color: #241f20; padding-bottom: 8px;">
                                                                <strong>{{ $startsAt->format('l, j F Y') }}</strong><br>
                                                                {{ $startsAt->format('g.i a') }}@if ($event->date_label) <span style="color: #857a75;">&middot; {{ $event->date_label }}</span>@endif
                                                            </td>
                                                        </tr>
                                                        @if ($event->venue)
                                                            <tr>
                                                                <td valign="top" style="{{ $label }} padding: 2px 12px 0 0; white-space: nowrap;">Where</td>
                                                                <td valign="top" style="font-family: {{ $sans }}; font-size: 14px; line-height: 20px; color: #241f20;">
                                                                    <strong>{{ $event->venue }}</strong>
                                                                    @if ($event->venue_note)<br><span style="color: #514845;">{{ $event->venue_note }}</span>@endif
                                                                </td>
                                                            </tr>
                                                        @endif
                                                    </table>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>

                                {{-- Tear line --}}
                                <tr>
                                    <td style="padding: 0 22px; font-size: 0; line-height: 0;">
                                        <div style="border-top: 2px dashed #dcc596; height: 0; line-height: 0; font-size: 0;">&nbsp;</div>
                                    </td>
                                </tr>

                                {{-- Booking reference --}}
                                <tr>
                                    <td align="center" style="padding: 22px 22px 4px; text-align: center;">
                                        <div style="{{ $label }}"><span lang="si" style="letter-spacing: 0; text-transform: none;">වෙන්කිරීම් අංකය</span> &middot; Booking reference</div>
                                        <div class="ref" style="margin: 6px 0 10px; font-family: 'Courier New', Courier, monospace; font-size: 38px; line-height: 44px; font-weight: 700; letter-spacing: 8px; color: #6a1b2a;">{{ $booking->reference }}</div>
                                        <span style="display: inline-block; padding: 5px 14px; border-radius: 999px; background-color: #e8f4ec; font-family: {{ $sans }}; font-size: 12px; line-height: 16px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: #2f7a4b;">{{ $booking->statusLabel() }}</span>
                                    </td>
                                </tr>

                                {{-- Seats --}}
                                <tr>
                                    <td class="ticket-pad" style="padding: 20px 22px 4px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td style="{{ $label }} padding-bottom: 8px; border-bottom: 1px solid #e7d4a8;">Ticket</td>
                                                <td style="{{ $label }} padding-bottom: 8px; border-bottom: 1px solid #e7d4a8;">Seats</td>
                                                <td align="right" style="{{ $label }} padding-bottom: 8px; border-bottom: 1px solid #e7d4a8; text-align: right;">Amount</td>
                                            </tr>
                                            @foreach ($seats as $group)
                                                @php
                                                    [$chipBg, $chipBorder, $chipText] = $tones[$group['tone']] ?? $tones['gold'];
                                                @endphp
                                                <tr>
                                                    <td valign="top" style="padding: 12px 10px 10px 0; border-bottom: 1px solid #efe4d2; font-family: {{ $sans }}; font-size: 14px; line-height: 20px; color: #241f20;">
                                                        <strong>{{ $group['label'] }}</strong><br>
                                                        <span style="font-size: 12px; color: #857a75; white-space: nowrap;">{{ $group['count'] }} &times; Rs. {{ number_format($group['price']) }}</span>
                                                    </td>
                                                    <td valign="top" style="padding: 10px 10px 6px 0; border-bottom: 1px solid #efe4d2;">
                                                        @foreach ($group['codes'] as $code)
                                                            <span style="display: inline-block; margin: 2px 4px 4px 0; padding: 3px 9px; border: 1px solid {{ $chipBorder }}; border-radius: 6px; background-color: {{ $chipBg }}; font-family: {{ $sans }}; font-size: 13px; line-height: 18px; font-weight: 700; color: {{ $chipText }}; white-space: nowrap;">{{ $code }}</span>
                                                        @endforeach
                                                    </td>
                                                    <td valign="top" align="right" style="padding: 12px 0 10px; border-bottom: 1px solid #efe4d2; font-family: {{ $sans }}; font-size: 14px; line-height: 20px; color: #241f20; text-align: right; white-space: nowrap;">Rs. {{ number_format($group['subtotal']) }}</td>
                                                </tr>
                                            @endforeach
                                            <tr>
                                                <td colspan="2" style="padding: 14px 10px 0 0; font-family: {{ $sans }}; font-size: 15px; line-height: 22px; font-weight: 700; color: #241f20;">
                                                    <span lang="si">මුළු මුදල</span> &middot; {{ $isFree ? 'Total' : 'Total paid' }} ({{ $booking->seat_count }} {{ Str::plural('seat', $booking->seat_count) }})
                                                </td>
                                                <td align="right" style="padding: 12px 0 0; font-family: {{ $serif }}; font-size: 22px; line-height: 26px; font-weight: 700; color: #6a1b2a; text-align: right; white-space: nowrap;">Rs. {{ number_format($booking->total_amount) }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>

                                {{-- Buyer and payment --}}
                                <tr>
                                    <td class="ticket-pad" style="padding: 20px 22px 22px;">
                                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff" style="background-color: #ffffff; border: 1px solid #efe4d2; border-radius: 10px;">
                                            @php
                                                $rows = array_filter([
                                                    'Name' => $booking->customer_name,
                                                    'Phone' => $booking->phone,
                                                    'Paid by' => $byCard ? 'Card, through Bank of Ceylon' : $booking->paymentMethodLabel(),
                                                    'Receipt no.' => $byCard ? $payment?->receipt : null,
                                                    'Payment ref.' => $booking->payment_reference,
                                                    'Paid on' => $booking->paid_at?->timezone($tz)->format('j M Y, g:i a'),
                                                ]);
                                            @endphp
                                            @foreach ($rows as $title => $value)
                                                <tr>
                                                    <td style="{{ $label }} padding: {{ $loop->first ? '14px' : '6px' }} 12px {{ $loop->last ? '14px' : '6px' }} 16px; white-space: nowrap;" width="110">{{ $title }}</td>
                                                    <td style="font-family: {{ $sans }}; font-size: 14px; line-height: 20px; color: #241f20; padding: {{ $loop->first ? '13px' : '5px' }} 16px {{ $loop->last ? '13px' : '5px' }} 0; word-break: break-word;">{{ $value }}</td>
                                                </tr>
                                            @endforeach
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Button --}}
                    <tr>
                        <td class="px" bgcolor="#ffffff" align="center" style="background-color: #ffffff; padding: 26px 32px 6px; text-align: center;">
                            <table role="presentation" align="center" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td bgcolor="#6a1b2a" style="background-color: #6a1b2a; border-radius: 10px;">
                                        <a href="{{ $bookingUrl }}" target="_blank" style="display: inline-block; padding: 15px 30px; font-family: {{ $sans }}; font-size: 15px; line-height: 20px; font-weight: 700; letter-spacing: 0.5px; color: #ffffff; text-decoration: none; border-radius: 10px;">View or print your ticket &rarr;</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin: 12px 0 0; font-family: {{ $sans }}; font-size: 12px; line-height: 18px; color: #857a75;">Keep this email: the button opens your ticket at any time.</p>
                        </td>
                    </tr>

                    {{-- At the entrance --}}
                    <tr>
                        <td class="px" bgcolor="#ffffff" style="background-color: #ffffff; padding: 22px 32px 34px; border-radius: 0 0 16px 16px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#fdf6e6" style="background-color: #fdf6e6; border-left: 4px solid #c19a4b; border-radius: 8px;">
                                <tr>
                                    <td style="padding: 16px 18px; font-family: {{ $sans }}; font-size: 14px; line-height: 22px; color: #514845;">
                                        <strong style="color: #241f20;">At the entrance</strong><br>
                                        Show this email on your phone, or a printout, or simply quote your booking reference
                                        <strong style="color: #6a1b2a;">{{ $booking->reference }}</strong>.
                                        @if ($callLinks)
                                            <br><span style="display: inline-block; margin-top: 8px;">Questions? Call {!! $callLinks !!}.</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td class="px" align="center" style="padding: 24px 32px 8px; text-align: center; font-family: {{ $sans }}; font-size: 12px; line-height: 19px; color: #857a75;">
                            <strong style="color: #6a1b2a;">{{ config('association.name') }}</strong><br>
                            <span lang="si">{{ config('association.motto_si') }}</span> &middot; {{ config('association.motto') }}<br>
                            <a href="{{ url('/') }}" style="color: #6a1b2a; text-decoration: underline;">{{ preg_replace('#^https?://#', '', rtrim(url('/'), '/')) }}</a>
                            <br><span class="hide-sm">You received this email because you booked tickets on our website.</span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
