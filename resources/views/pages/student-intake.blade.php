@extends('layouts.app')

@section('title', 'New Student Intake — Results ' . $year)
@section('meta_description', "Results of the Dutugemunu College Old Students' Association's new student intake under the old pupils' quota, published for transparency.")

@section('content')

@include('partials.page-hero', [
    'title'    => 'New Student Intake',
    'crumb'    => 'New Student Intake',
    'subtitle' => 'Results of the ' . $year . ' admission round, published for transparency to members and parents.',
])

<section class="section section--cream">
    <div class="wrap">
        <div class="form">
            <p>Results of the admission round conducted under the old pupils' quota for Grade 1 entry to Dutugemunu College. Candidates are listed in order of marks scored.</p>
            <p class="muted" style="font-size:.9rem">To protect the privacy of the children listed, home addresses and contact numbers are not published on this page. Parents/guardians with questions about a result can reach us via the <a href="{{ route('contact') }}">Contact page</a>.</p>

            @if (count($years) > 1)
                <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin:1rem 0">
                    @foreach ($years as $y)
                        <a href="{{ route('student-intake', ['year' => $y]) }}"
                           class="btn {{ $y === $year ? 'btn--primary' : 'btn--ghost' }}">{{ $y }}</a>
                    @endforeach
                </div>
            @endif

            @if ($results->isEmpty())
                <p class="muted">Results have not been published yet.</p>
            @else
                <div class="fund-history" style="overflow-x:auto">
                    <table class="fund-history__table">
                        <thead>
                            <tr>
                                <th>අනු අංකය</th>
                                <th>ලි.පො. අං.</th>
                                <th>දරුවාගේ නම</th>
                                <th>මව / පියා / භාරකරුගේ නම</th>
                                <th>ආගම</th>
                                <th>ස්ත්‍රී / පුරුෂ</th>
                                <th>ලකුණු</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($results as $i => $row)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $row->cert_no }}</td>
                                <td>{{ $row->child_name }}</td>
                                <td>{{ $row->parent_name }}</td>
                                <td>{{ $row->religion }}</td>
                                <td>{{ $row->gender }}</td>
                                <td>{{ $row->marks }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</section>

@endsection
