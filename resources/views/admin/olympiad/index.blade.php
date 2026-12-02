@extends('admin.layout')
@section('title', 'Olympiad Registrations')
@section('heading', 'Olympiad Registrations')
@section('subheading', 'Everything submitted through the Maths Olympiad seminar registration form.')

@section('content')
    <div class="panel">
        @if ($registrations->isEmpty())
            <p class="muted">No registrations yet.</p>
        @else
            <div class="table-scroll">
                <table class="table">
                    <thead>
                        <tr><th>Submitted</th><th>Student</th><th>Parent / Guardian</th><th>WhatsApp</th><th>Address</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($registrations as $r)
                        <tr>
                            <td class="muted">{{ $r->created_at->format('j M Y, g:ia') }}</td>
                            <td><strong>{{ $r->student_name }}</strong></td>
                            <td>{{ $r->guardian_name }}</td>
                            <td><a href="https://wa.me/{{ preg_replace('/\D/', '', $r->whatsapp_number) }}" target="_blank" rel="noopener">{{ $r->whatsapp_number }}</a></td>
                            <td class="muted">{{ $r->address }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.olympiad.destroy', $r) }}" class="inline-form"
                                      onsubmit="return confirm('Delete this registration?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn--danger btn--sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
