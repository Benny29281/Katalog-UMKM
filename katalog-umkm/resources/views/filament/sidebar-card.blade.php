@php($tenant = auth()->user()?->tenant)
@if ($tenant)
    <div class="kd-side-card">
        <span style="font-size:18px">👑</span>
        <b>Bagikan Toko Anda</b>
        Katalog online siap dibagikan ke pelanggan.
        <br>
        <a href="{{ $tenant->catalogUrl() }}" target="_blank" rel="noopener">Buka Katalog →</a>
    </div>
@endif
