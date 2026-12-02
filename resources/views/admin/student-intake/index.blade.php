@extends('admin.layout')
@section('title', 'New Student Intake')
@section('heading', 'New Student Intake')
@section('subheading', 'Results published on the public "New Student Intake" page, kept separately for each admission year.')
@section('actions')
    <a href="{{ route('admin.student-intake.create', ['year' => $year]) }}" class="btn btn--primary">+ Add result</a>
@endsection

@section('content')
    <div class="panel">
        <form method="GET" class="form-grid" style="align-items:end">
            <div class="field">
                <label for="year">Year</label>
                <select name="year" id="year" onchange="this.form.submit()">
                    @foreach ($years as $y)
                        <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                    @endforeach
                    @unless (in_array($year, $years, true))
                        <option value="{{ $year }}" selected>{{ $year }}</option>
                    @endunless
                </select>
            </div>
        </form>
    </div>

    <div class="panel">
        <h2>{{ $year }} results</h2>
        @if ($results->isEmpty())
            <p class="muted">No results added for {{ $year }} yet. Use &ldquo;Add result&rdquo; to add the first one.</p>
        @else
            <div class="table-scroll">
                <table class="table">
                    <thead>
                        <tr><th>#</th><th>Cert./OB No.</th><th>Child's Name</th><th>Parent's Name</th><th>Religion</th><th>Gender</th><th>Marks</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($results as $i => $r)
                        <tr>
                            <td class="muted">{{ $i + 1 }}</td>
                            <td>{{ $r->cert_no }}</td>
                            <td><a href="{{ route('admin.student-intake.edit', $r) }}"><strong>{{ $r->child_name }}</strong></a></td>
                            <td>{{ $r->parent_name }}</td>
                            <td>{{ $r->religion }}</td>
                            <td>{{ $r->gender }}</td>
                            <td><strong>{{ $r->marks }}</strong></td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('admin.student-intake.edit', $r) }}" class="btn btn--ghost btn--sm">Edit</a>
                                    <form method="POST" action="{{ route('admin.student-intake.destroy', $r) }}" class="inline-form"
                                          onsubmit="return confirm('Delete this result? This removes it from the public page too.')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn--danger btn--sm">Delete</button>
                                    </form>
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
