@extends('layouts.app')

@section('title', 'Privacy Policy')
@section('meta_description', 'How the Dutugemunu College Old Students\' Association collects, uses and protects personal information submitted through this website.')

@php($c = config('association.contact'))

@section('content')

@include('partials.page-hero', [
    'title'    => 'Privacy Policy',
    'crumb'    => 'Privacy Policy',
    'subtitle' => 'How we collect, use and protect the personal information you share with the Association.',
])

<section class="section section--cream">
    <div class="wrap wrap--narrow">
        <article class="article reveal">

            <p style="color:var(--muted);font-size:.95rem">Last updated: 18 December 2026</p>

            <p>This policy explains what personal information the Dutugemunu College Old Students' Association ({{ config('association.short_name') }}) collects through this website, why we collect it, and how it is kept safe. By submitting a form on this site, you agree to the collection and use of information as described here.</p>

            <h2>1. Who we are</h2>
            <p>{{ config('association.name') }}, {{ $c['address'] }}, is the data controller for information collected through this website. Questions about this policy or your personal data can be sent to <a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a> or raised through our <a href="{{ route('contact') }}">Contact page</a>.</p>

            <h2>2. Information we collect</h2>
            <p>We only collect what is needed to run the Association and the forms on this site. Depending on which form you use, this may include:</p>
            <ul class="tick-list" style="margin-top:1rem">
                <li><strong>Membership applications</strong> &mdash; full name, permanent address, phone number, National Identity Card (NIC) number, workplace address/phone, occupation, admission number, year you left college, and a password for your member account.</li>
                <li><strong>Olympiad seminar and other event registrations</strong> &mdash; student name, parent/guardian name, WhatsApp or contact number, and address.</li>
                <li><strong>Contact form enquiries</strong> &mdash; your name, email address, subject and message.</li>
                <li><strong>Donations and membership/event payments</strong> &mdash; the name and reference you use on a bank transfer, so we can match your payment and issue a receipt (see Section 4, "Payments").</li>
                <li><strong>Ticket bookings</strong> &mdash; your name, phone number, email address (if given), the seats you book, and the payment reference, amount and result if you pay by card. Never your card number.</li>
                <li><strong>Newsletter sign-up</strong> &mdash; your email address only.</li>
            </ul>
            <p>We do not knowingly collect any information beyond what each form asks for, and we do not use cookies or third-party analytics/advertising trackers on this site, except Google reCAPTCHA where you pay by card (see Section 4).</p>

            <h2>3. How we use your information</h2>
            <p>Personal information submitted through this site is used to:</p>
            <ul class="tick-list" style="margin-top:1rem">
                <li>Process and administer membership applications, and give members access to the member dashboard;</li>
                <li>Register students for the Olympiad seminar and similar programmes, and to contact parents/guardians about them;</li>
                <li>Respond to enquiries made through the Contact page;</li>
                <li>Match bank transfers to the correct member, donor or registrant and issue receipts or acknowledgements;</li>
                <li>Keep members informed about Association news, events, the Annual General Meeting and the newsletter, where you have opted in; and</li>
                <li>Maintain the Association's records, including for its independently audited accounts.</li>
            </ul>

            <h2>4. Payments</h2>
            <p>{{ config('association.short_name') }} never asks for or stores card numbers, CVVs or online banking credentials on this website. Membership fees and donations are settled by direct bank transfer to the Association's account, using your name as the payment reference so the Committee can identify and record your payment. Bank account details are shared with members and donors directly (for example, on the member dashboard or by the Secretary) and are not published openly on this site.</p>
            <p>Where an event offers "Pay by card", you pay for your tickets on a secure payment page run by Bank of Ceylon on Mastercard Payment Gateway Services. We send it your booking reference, the event name, the number of seats and the amount; it handles your card details and tells us whether the payment succeeded. Your card and banking details never pass through this website or our servers.</p>
            <p>Before that page opens we use Google reCAPTCHA to keep automated programs out, as the bank requires. Google may set a cookie and collect details about your device and how you use the page, under its <a href="https://policies.google.com/privacy" target="_blank" rel="noopener">Privacy Policy</a> and <a href="https://policies.google.com/terms" target="_blank" rel="noopener">Terms</a>.</p>

            <h2>5. How we store and protect your information</h2>
            <p>Information you submit is stored in the Association's secure database. Account passwords are encrypted and are never visible to Committee members or site administrators in plain text. Access to membership, donation and registration records is limited to Committee officers and administrators who need it to carry out Association business.</p>

            <h2>6. Sharing of information</h2>
            <p>We do not sell, rent or trade your personal information. It is only shared:</p>
            <ul class="tick-list" style="margin-top:1rem">
                <li>Within the Association, with Committee officers and administrators who need it to process your request or maintain Association records;</li>
                <li>With Dutugemunu College, where necessary to administer scholarship, Olympiad or welfare programmes run jointly with the school; or</li>
                <li>Where required by law, audit or a lawful request from a public authority.</li>
            </ul>

            <h2>7. How long we keep your information</h2>
            <p>Membership, donation and financial records are kept for as long as needed for the Association's governance, audit and historical records. Event or seminar registration details are kept only as long as needed to run that event, after which they may be archived or deleted. You can ask us to review or delete information that is no longer needed by contacting the Secretary.</p>

            <h2>8. Your rights</h2>
            <p>You may ask us at any time to:</p>
            <ul class="tick-list" style="margin-top:1rem">
                <li>Confirm what personal information we hold about you;</li>
                <li>Correct information that is inaccurate or out of date; or</li>
                <li>Delete your information, where we are not required to keep it for membership, audit or legal reasons.</li>
            </ul>
            <p>To exercise any of these rights, use the <a href="{{ route('contact') }}">Contact page</a> or email <a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a>. Members can also update most of their own details from the <a href="{{ route('member.dashboard') }}">member dashboard</a>.</p>

            <h2>9. Children's information</h2>
            <p>Olympiad seminar registrations are submitted by a parent or guardian on behalf of a child. By submitting that form, the parent/guardian confirms they have the authority to provide the child's information for the purpose of that programme.</p>

            <h2>10. Changes to this policy</h2>
            <p>We may update this policy from time to time as the Association's website and programmes evolve. The "last updated" date above will change whenever we do. Continued use of this website after an update means you accept the revised policy.</p>

            <h2>11. Contact us</h2>
            <p>If you have any questions about this Privacy Policy, please write to us at <a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a> or visit our <a href="{{ route('contact') }}">Contact page</a>. You may also find our <a href="{{ route('refund-policy') }}">Refund &amp; Return Policy</a> relevant.</p>

        </article>
    </div>
</section>

@endsection
