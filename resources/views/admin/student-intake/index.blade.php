@extends('admin.layout')
@section('title', 'New Student Intake')
@section('heading', 'New Student Intake')
@section('subheading', 'One sheet of results for each admission year. Open a year to add, edit or delete its results.')
@section('actions')
    <a href="{{ route('admin.student-intake.create', ['year' => $sheets->isEmpty() ? now()->year : $sheets->first()->year + 1]) }}" class="btn btn--primary">+ New year sheet</a>
@endsection

@section('content')
    <div class="panel">
        <h2>Year sheets</h2>
        @if ($sheets->isEmpty())
            <p class="muted">No results yet. Use &ldquo;New year sheet&rdquo; to add the first result of a year.</p>
        @else
            <div class="table-scroll">
                <table class="table">
                    <thead>
                        <tr><th>Year</th><th>Students</th><th>Last updated</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($sheets as $sheet)
                        <tr>
                            <td><a href="{{ route('admin.student-intake.index', ['year' => $sheet->year]) }}"><strong>{{ $sheet->year }}</strong></a></td>
                            <td>{{ $sheet->students }}</td>
                            <td class="muted">{{ $sheet->last_updated?->format('j M Y') ?? '—' }}</td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('student-intake', ['year' => $sheet->year]) }}" target="_blank" rel="noopener" class="btn btn--ghost btn--sm">Public page ↗</a>
                                    <a href="{{ route('admin.student-intake.index', ['year' => $sheet->year]) }}" class="btn btn--primary btn--sm">Open sheet</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
