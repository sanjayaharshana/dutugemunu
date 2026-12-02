@extends('admin.layout')
@php($editing = $event->exists)
@section('title', $editing ? 'Edit '.$event->title : 'New ticketed event')
@section('heading', $editing ? $event->title : 'New ticketed event')
@section('subheading', $editing ? 'Event details shown on the booking page.' : 'Create the event first — then set its prices and seat map.')

@section('actions')
    <a href="{{ route('admin.ticket-events.index') }}" class="btn btn--ghost">← All events</a>
@endsection

@section('content')
    @if ($editing)
        @include('admin.ticket-events._tabs', ['event' => $event, 'active' => 'details'])
    @endif

    <form method="POST" enctype="multipart/form-data"
          action="{{ $editing ? route('admin.ticket-events.update', $event) : route('admin.ticket-events.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="tk-form-grid">
            <div>
                <div class="panel">
                    <h2>About the event</h2>
                    <div class="form-grid">
                        <div class="field">
                            <label for="title">Title <span class="hint">(main heading, e.g. ඔළුහැලුවෝ)</span></label>
                            <input type="text" id="title" name="title" value="{{ old('title', $event->title) }}" required maxlength="160">
                        </div>
                        <div class="field">
                            <label for="subtitle">Subtitle <span class="hint">(e.g. English title “Olu Haluwo”)</span></label>
                            <input type="text" id="subtitle" name="subtitle" value="{{ old('subtitle', $event->subtitle) }}" maxlength="160">
                        </div>
                        <div class="field">
                            <label for="kind">Type of event <span class="hint">(e.g. Stage Drama · වේදිකා නාට්‍යය)</span></label>
                            <input type="text" id="kind" name="kind" value="{{ old('kind', $event->kind) }}" maxlength="120">
                        </div>
                        <div class="field">
                            <label for="tagline">Highlight badge <span class="hint">(optional, e.g. “VIP 70%+ sold!”)</span></label>
                            <input type="text" id="tagline" name="tagline" value="{{ old('tagline', $event->tagline) }}" maxlength="200">
                        </div>
                        <div class="field field--full">
                            <label for="description">Description <span class="hint">(optional)</span></label>
                            <textarea id="description" name="description" maxlength="2000" style="min-height:90px">{{ old('description', $event->description) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <h2>When &amp; where</h2>
                    <div class="form-grid">
                        <div class="field">
                            <label for="starts_at">Starts at <span class="hint">(Sri Lanka time)</span></label>
                            <input type="datetime-local" id="starts_at" name="starts_at" required
                                   value="{{ old('starts_at', $event->starts_at?->copy()->timezone(\App\Models\TicketEvent::timezone())->format('Y-m-d\TH:i')) }}">
                            <div class="hint">Online booking closes automatically at this time.</div>
                        </div>
                        <div class="field">
                            <label for="date_label">Date as shown <span class="hint">(optional, e.g. දෙසැම්බර් 27 · සවස 6.30)</span></label>
                            <input type="text" id="date_label" name="date_label" value="{{ old('date_label', $event->date_label) }}" maxlength="120">
                        </div>
                        <div class="field">
                            <label for="venue">Venue</label>
                            <input type="text" id="venue" name="venue" value="{{ old('venue', $event->venue) }}" required maxlength="200">
                        </div>
                        <div class="field">
                            <label for="venue_note">Venue, second line <span class="hint">(optional, e.g. in English)</span></label>
                            <input type="text" id="venue_note" name="venue_note" value="{{ old('venue_note', $event->venue_note) }}" maxlength="200">
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <h2>Booking</h2>
                    <div class="form-grid">
                        <div class="field">
                            <label for="slug">Web address</label>
                            <div class="tk-prefixed"><span>/tickets/</span><input type="text" id="slug" name="slug" value="{{ old('slug', $event->slug) }}" required maxlength="80" pattern="[a-z0-9-]+" data-slug></div>
                            <div class="hint">Lowercase letters, numbers and dashes, e.g. olu-haluwo.</div>
                        </div>
                        <div class="field">
                            <label for="hotlines">Ticket hotlines <span class="hint">(separate with commas)</span></label>
                            <input type="text" id="hotlines" name="hotlines" value="{{ old('hotlines', implode(', ', $event->hotlines ?? [])) }}" maxlength="300" placeholder="071 270 38 28, 070 618 81 88">
                        </div>
                        <div class="field">
                            <label for="max_seats_per_booking">Most seats per online booking</label>
                            <input type="number" id="max_seats_per_booking" name="max_seats_per_booking" min="1" max="100" required value="{{ old('max_seats_per_booking', $event->max_seats_per_booking) }}">
                        </div>
                        <div class="field">
                            <label for="reference_prefix">Booking reference prefix <span class="hint">(1–4 letters)</span></label>
                            <input type="text" id="reference_prefix" name="reference_prefix" required maxlength="4" value="{{ old('reference_prefix', $event->reference_prefix) }}" style="text-transform:uppercase">
                            <div class="hint">References look like {{ $event->reference_prefix ?: 'TK' }}7K2P9X.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <div class="panel">
                    <h2>Visibility</h2>
                    @foreach ([
                        'is_published' => ['Published', 'Show the event on the website. Drafts are only visible to admins.'],
                        'booking_open' => ['Online booking open', 'Visitors can reserve seats online (until the event starts).'],
                        'is_featured'  => ['Feature on the website', 'Show the gold “Book seats” strip on every page and a promo on the home page.'],
                    ] as $field => [$label, $help])
                        <label class="tk-check">
                            <input type="hidden" name="{{ $field }}" value="0">
                            <input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $event->{$field}))>
                            <span><strong>{{ $label }}</strong><small>{{ $help }}</small></span>
                        </label>
                    @endforeach
                </div>

                <div class="panel">
                    <h2>Poster</h2>
                    @if ($event->poster)
                        <img src="{{ asset($event->poster) }}" alt="" class="tk-poster-preview">
                        <label class="tk-check"><input type="checkbox" name="remove_poster" value="1"><span>Remove poster</span></label>
                    @endif
                    <div class="field">
                        <label for="poster">{{ $event->poster ? 'Replace poster' : 'Upload poster' }} <span class="hint">(JPG/PNG, max 5 MB)</span></label>
                        <input type="file" id="poster" name="poster" accept="image/*">
                    </div>
                </div>

                @unless ($editing)
                    <div class="panel">
                        <h2>Seat map</h2>
                        <div class="field">
                            <label for="copy_layout_from">Start from</label>
                            <select id="copy_layout_from" name="copy_layout_from">
                                <option value="">An empty seat map</option>
                                @foreach ($copyFrom as $source)
                                    <option value="{{ $source->id }}" @selected((int) old('copy_layout_from') === $source->id)>Copy of “{{ $source->subtitle ?: $source->title }}” ({{ $source->localStartsAt()->format('M Y') }})</option>
                                @endforeach
                            </select>
                            <div class="hint">Copying brings over the ticket classes, prices and seat sections. Bookings are never copied.</div>
                        </div>
                    </div>
                @endunless
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn--primary">{{ $editing ? 'Save details' : 'Create event' }}</button>
            <a href="{{ $editing ? route('admin.ticket-events.show', $event) : route('admin.ticket-events.index') }}" class="btn btn--ghost">Cancel</a>
        </div>
    </form>

    @if ($editing)
        @php($bookingCount = $event->bookings()->count())
        <div class="panel tk-danger mt">
            <h2>Delete this event</h2>
            <p class="muted">Deletes the event, its seat map and <strong>all {{ $bookingCount }} {{ Str::plural('booking', $bookingCount) }}</strong>. This cannot be undone. To stop sales but keep the records, untick “Online booking open” or “Published” instead.</p>
            <form method="POST" action="{{ route('admin.ticket-events.destroy', $event) }}"
                  onsubmit="return confirm('Delete “{{ addslashes($event->title) }}” and its {{ $bookingCount }} bookings? This cannot be undone.')">
                @csrf @method('DELETE')
                <button class="btn btn--danger">Delete event</button>
            </form>
        </div>
    @endif
@endsection

@unless ($editing)
    @push('scripts')
        <script>
            (function () {
                // Suggest a web address from the subtitle (or title) until the admin types one.
                var slug = document.querySelector('[data-slug]');
                var touched = slug.value !== '';
                var make = function () {
                    if (touched) return;
                    var source = document.getElementById('subtitle').value || document.getElementById('title').value;
                    slug.value = source.toLowerCase().normalize('NFKD').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 80);
                };
                slug.addEventListener('input', function () { touched = slug.value !== ''; });
                document.getElementById('title').addEventListener('input', make);
                document.getElementById('subtitle').addEventListener('input', make);
            })();
        </script>
    @endpush
@endunless
