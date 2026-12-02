@extends('layouts.app')

@section('title', 'Maths Olympiad Seminar Registration')
@section('meta_description', 'Register your child for the Dutugemunu College Old Students\' Association Maths Olympiad (Cat 1) seminar for Grade 5 scholarship students.')

@section('content')

@include('partials.page-hero', [
    'title'    => 'Maths Olympiad Seminar Registration',
    'crumb'    => 'Olympiad Registration',
    'subtitle' => 'A two-day seminar led by Mr. Ananda Sri Munasinghe for Grade 5 scholarship students, organised by the Old Students\' Association.',
])

<section class="section section--cream">
    <div class="wrap wrap--narrow">

        @if ($errors->any())
            <div class="form__note" style="background:var(--maroon-soft);color:var(--maroon);border-radius:var(--radius);padding:1rem 1.2rem;margin-bottom:1.5rem;font-weight:600">
                Please check the details below:
                <ul style="margin:.5rem 0 0;font-weight:400">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form class="form" method="POST" action="{{ route('olympiad.store') }}">
            @csrf

            <div class="field field--full">
                <label for="student_name">ශිෂ්‍යයාගේ නම (Student's Full Name)</label>
                <input type="text" id="student_name" name="student_name" value="{{ old('student_name') }}" required>
            </div>

            <div class="field field--full">
                <label for="guardian_name">දෙමාපිය / භාරකරුගේ නම (Parent / Guardian Name)</label>
                <input type="text" id="guardian_name" name="guardian_name" value="{{ old('guardian_name') }}" required>
            </div>

            <div class="field field--full">
                <label for="whatsapp_number">WhatsApp අංකය (WhatsApp Number)</label>
                <input type="tel" id="whatsapp_number" name="whatsapp_number" value="{{ old('whatsapp_number') }}" placeholder="e.g. 0771234567" required>
            </div>

            <div class="field field--full">
                <label for="address">ලිපිනය (Address)</label>
                <textarea id="address" name="address" required>{{ old('address') }}</textarea>
            </div>

            <button type="submit" class="btn btn--primary" style="width:100%;justify-content:center">Register</button>
        </form>
    </div>
</section>

@if (session('status'))
    <div class="oly-success" role="dialog" aria-modal="true" aria-label="Registration successful">
        <div class="oly-success__card">
            <button type="button" class="oly-success__close" aria-label="Close" onclick="document.querySelector('.oly-success').remove()">&times;</button>

            <img src="{{ asset('images/logo-256.png') }}" alt="" class="oly-success__logo">

            <svg class="oly-success__check" viewBox="0 0 80 80" fill="none">
                <circle class="oly-success__ring" cx="40" cy="40" r="36" stroke="currentColor" stroke-width="4"/>
                <path class="oly-success__tick" d="M24 42 L35 53 L57 29" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>

            <h3>ලියාපදිංචිය සාර්ථකයි!</h3>
            <p>{{ session('status') }}</p>

            <button type="button" class="btn btn--primary oly-success__ok" onclick="document.querySelector('.oly-success').remove()">හරි (OK)</button>
        </div>
    </div>
@endif

@endsection
