@extends('layouts.app')

@section('title', 'Refund & Return Policy')
@section('meta_description', 'The Dutugemunu College Old Students\' Association\'s refund policy for membership fees, event/ticket payments and donations.')

@php($c = config('association.contact'))

@section('content')

@include('partials.page-hero', [
    'title'    => 'Refund & Return Policy',
    'crumb'    => 'Refund & Return Policy',
    'subtitle' => 'How we handle cancellations and refunds for membership fees, event tickets and donations.',
])

<section class="section section--cream">
    <div class="wrap wrap--narrow">
        <article class="article reveal">

            <p style="color:var(--muted);font-size:.95rem">Last updated: 18 November 2026</p>

            <p>{{ config('association.name') }} ({{ config('association.short_name') }}) is a non-profit alumni body, and every rupee we receive goes toward scholarships, college facilities and student welfare. This policy explains how refunds are handled for the three kinds of payment made to the Association: membership fees, event/ticket payments, and donations. As this website does not use an online payment gateway, all of these are settled by direct bank transfer and any refund is likewise returned by bank transfer, not automatically reversed online.</p>

            <h2>1. Membership payments</h2>
            <p>Life membership is a single, one-time payment that grants permanent membership of the Association. Because membership is processed manually by the Committee after your application and payment are matched:</p>
            <ul class="tick-list" style="margin-top:1rem">
                <li>You may cancel your application and request a full refund <strong>before</strong> your membership has been approved and activated by the Committee.</li>
                <li>Once membership has been approved and activated, the fee is <strong>non-refundable</strong>, as membership benefits (voting rights, the newsletter, access to branches and the mentoring network) take effect immediately.</li>
                <li>If you paid in error, paid twice, or your application was rejected, you are entitled to a full refund of the amount paid.</li>
            </ul>
            <p>To request a membership refund, contact the Secretary through the <a href="{{ route('contact') }}">Contact page</a> with your name and the bank reference used, within 14 days of payment.</p>

            <h2>2. Event and ticket payments</h2>
            <p>This covers payments for seats or places at Association events, such as the Annual Dinner, reunions, or the Olympiad seminar.</p>
            <ul class="tick-list" style="margin-top:1rem">
                <li><strong>Cancelling with notice:</strong> if you cancel at least 7 days before the event, you are entitled to a full refund, less any non-recoverable costs already committed on your behalf (such as catering or printed materials ordered in your name).</li>
                <li><strong>Cancelling late:</strong> cancellations made within 7 days of the event may not be refundable, since catering, venue and material costs are finalised with the venue/vendors by then.</li>
                <li><strong>Event postponed or cancelled by the Association:</strong> if the Association postpones or cancels an event, you may choose either a full refund or to carry your payment forward to the rescheduled date.</li>
                <li><strong>No-shows:</strong> if you do not attend an event you registered and paid for, without prior cancellation, the payment is not refundable.</li>
            </ul>
            <p>To request an event refund, contact the organising sub-committee or the Secretary via the <a href="{{ route('contact') }}">Contact page</a>, quoting the event name and your bank reference.</p>

            <h2>3. Donations</h2>
            <p>Donations to the Scholarship, Building &amp; Development, General or Welfare Funds are, in general, <strong>non-refundable</strong>, as they are often applied to a specific project or student soon after they are received.</p>
            <ul class="tick-list" style="margin-top:1rem">
                <li>If you made a donation in error (for example, the wrong amount or a duplicate transfer), please contact us within 14 days and we will refund the erroneous amount once verified against our bank records.</li>
                <li>If you asked for your donation to be applied to a particular fund or purpose and that is genuinely not possible, we will contact you to agree an alternative use or, failing agreement, a refund.</li>
            </ul>

            <h2>4. How refunds are paid</h2>
            <p>Because all payments to the Association are received by direct bank transfer, all refunds are returned the same way &mdash; by bank transfer to the account the payment was made from (or another account you nominate in writing). Refunds are normally processed within 14 working days of a refund request being approved by the Committee. No fee or deduction is applied to a refund beyond the non-recoverable costs described in Section 2.</p>

            <h2>5. How to request a refund</h2>
            <p>To request a refund of any kind, please contact the Secretary through our <a href="{{ route('contact') }}">Contact page</a> or by emailing <a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a>, including:</p>
            <ul class="tick-list" style="margin-top:1rem">
                <li>Your full name and the name used as the payment reference;</li>
                <li>The date and amount of the payment, and whether it was for membership, an event, or a donation; and</li>
                <li>The reason for the refund request.</li>
            </ul>
            <p>The Committee will review each request and respond within a reasonable time. See also our <a href="{{ route('privacy-policy') }}">Privacy Policy</a> for how we handle the information you provide.</p>

        </article>
    </div>
</section>

@endsection
