@extends('admin.layout')
@section('title', $result->exists ? 'Edit result' : 'Add result')
@section('heading', $result->exists ? 'Edit result' : 'Add result')

@section('content')
    <form class="panel" method="POST"
          action="{{ $result->exists ? route('admin.student-intake.update', $result) : route('admin.student-intake.store') }}">
        @csrf
        @if ($result->exists) @method('PUT') @endif

        <div class="form-grid">
            <div class="field">
                <label for="year">Year</label>
                <input type="number" name="year" id="year" value="{{ old('year', $result->year) }}" required>
                @error('year')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="marks">Marks</label>
                <input type="number" min="0" max="100" name="marks" id="marks" value="{{ old('marks', $result->marks) }}" required>
                @error('marks')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="cert_no">Cert./OB No.</label>
                <input type="text" name="cert_no" id="cert_no" value="{{ old('cert_no', $result->cert_no) }}">
                @error('cert_no')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="gender">Gender</label>
                <input type="text" name="gender" id="gender" value="{{ old('gender', $result->gender) }}">
                @error('gender')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="field field--full">
                <label for="child_name">Child's Name</label>
                <input type="text" name="child_name" id="child_name" value="{{ old('child_name', $result->child_name) }}" required>
                @error('child_name')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="field field--full">
                <label for="parent_name">Parent's / Guardian's Name</label>
                <input type="text" name="parent_name" id="parent_name" value="{{ old('parent_name', $result->parent_name) }}">
                @error('parent_name')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label for="religion">Religion</label>
                <input type="text" name="religion" id="religion" value="{{ old('religion', $result->religion) }}">
                @error('religion')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>

        <p class="muted" style="font-size:.85rem">Home address and phone number are intentionally not collected here — they are not published on the public results page.</p>

        <div class="form-actions">
            <button class="btn btn--primary">Save</button>
            <a href="{{ route('admin.student-intake.index', ['year' => $result->year]) }}" class="btn btn--ghost">Cancel</a>
        </div>
    </form>
@endsection
