<section class="card sec">
    <div class="hd"><b>Your counsellor</b></div>
    @if ($counsellor)
        @php($phone = preg_replace('/[^0-9+]/', '', $counsellor->phone_number ?? ''))
        <b>{{ $counsellor->name }}</b>
        <div>{{ collect([$counsellor->phone_number, $counsellor->email])->filter()->implode(' · ') }}</div>
        @if ($phone)
            <div class="counsellor-actions">
                <a class="btn" href="tel:{{ $phone }}">Call</a>
                @if (str_starts_with($phone, '+'))
                    <a class="btn" href="https://wa.me/{{ ltrim($phone, '+') }}">WhatsApp</a>
                @endif
            </div>
        @endif
    @else
        <div class="empty">Counsellor details are unavailable.</div>
    @endif
</section>
