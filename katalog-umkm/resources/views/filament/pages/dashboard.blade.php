<x-filament-panels::page>
    <div class="kd">
        {{-- ================= HERO + STATS ================= --}}
        <section class="kd-card kd-hero">
            <div class="kd-hero-blob"></div>
            <div class="kd-hero-art">
                @if ($tenant?->logo)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($tenant->logo) }}" alt="">
                @else
                    <span>🛍️</span>
                @endif
            </div>

            <div class="kd-hero-text">
                <h1>{{ $greeting }}, {{ \Illuminate\Support\Str::before($user->name, ' (') }} 👋</h1>
                <p>Berikut ringkasan produk dan penjualan {{ $tenant ? 'di ' . $tenant->name : 'di seluruh platform' }} hari ini.</p>
            </div>

            <div class="kd-stats">
                @foreach ($stats as $stat)
                    <div class="kd-stat">
                        <div class="kd-stat-ico"><x-filament::icon :icon="$stat['icon']" class="kd-i" /></div>
                        <div>
                            <div class="kd-stat-label">{{ $stat['label'] }}</div>
                            <div class="kd-stat-value">{{ $stat['value'] }}</div>
                            <div class="kd-trend {{ $stat['up'] ? 'up' : 'down' }}">{{ $stat['up'] ? '↑' : '↓' }} {{ $stat['trend'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- ================= GRID UTAMA ================= --}}
        <div class="kd-grid">
            {{-- ---------- Kolom kiri ---------- --}}
            <div class="kd-col-main">
                {{-- Daftar Produk --}}
                <section class="kd-card">
                    <div class="kd-card-head">
                        <div>
                            <h2>Daftar Produk</h2>
                            <p>Kelola, edit, dan optimalkan produk di katalog Anda.</p>
                        </div>
                        <label class="kd-search">
                            <x-filament::icon icon="heroicon-o-magnifying-glass" class="kd-i-sm" />
                            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari produk / SKU…">
                        </label>
                    </div>

                    <div class="kd-tabs">
                        @foreach ($tabs as $key => $t)
                            <button type="button" wire:click="setTab('{{ $key }}')" @class(['kd-tab', 'active' => $this->tab === $key])>
                                {{ $t['label'] }} ({{ $t['count'] }})
                            </button>
                        @endforeach
                    </div>

                    <div class="kd-table-wrap">
                        <table class="kd-table">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th class="kd-hide-sm">Kategori</th>
                                    <th>Harga</th>
                                    <th class="kd-hide-sm">Stok</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody wire:loading.class="kd-loading">
                                @forelse ($products as $product)
                                    @php
                                        $status = ! $product->is_active ? ['Nonaktif', 'off']
                                            : ($product->stock === 0 ? ['Habis', 'out']
                                            : ($product->stock !== null && $product->stock <= 5 ? ['Menipis', 'low'] : ['Aktif', 'on']));
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="kd-prod">
                                                <div class="kd-thumb">
                                                    @if ($product->imageUrl())
                                                        <img src="{{ $product->imageUrl() }}" alt="">
                                                    @else
                                                        {{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}
                                                    @endif
                                                </div>
                                                <div>
                                                    <div class="kd-prod-name">{{ $product->name }}</div>
                                                    <div class="kd-muted">SKU: {{ $product->sku ?: '-' }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="kd-hide-sm kd-muted">{{ $product->category?->name ?? '-' }}</td>
                                        <td class="kd-strong">{{ \App\Models\Order::rupiah($product->price) }}</td>
                                        <td class="kd-hide-sm">{{ $product->stock ?? '∞' }}</td>
                                        <td><span class="kd-badge {{ $status[1] }}">{{ $status[0] }}</span></td>
                                        <td>
                                            <a href="{{ \App\Filament\Resources\ProductResource::getUrl('edit', ['record' => $product]) }}" class="kd-dots" title="Edit">•••</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="kd-empty">Tidak ada produk.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <a href="{{ $productsUrl }}" class="kd-link kd-mt">Lihat semua produk →</a>
                </section>

                <div class="kd-grid-2">
                    {{-- Ringkasan Stok --}}
                    <section class="kd-card">
                        <div class="kd-card-head"><h2>Ringkasan Stok</h2></div>
                        <div class="kd-donut-wrap">
                            <div class="kd-donut">
                                <svg viewBox="0 0 42 42">
                                    <circle cx="21" cy="21" r="15.915" fill="none" stroke="#e8eefb" stroke-width="5"></circle>
                                    @foreach ($inventory['segments'] as $seg)
                                        @if ($seg['dash'] > 0)
                                            <circle cx="21" cy="21" r="15.915" fill="none" stroke="{{ $seg['color'] }}" stroke-width="5"
                                                stroke-dasharray="{{ $seg['dash'] }} {{ 100 - $seg['dash'] }}" stroke-dashoffset="{{ $seg['offset'] }}"></circle>
                                        @endif
                                    @endforeach
                                </svg>
                                <div class="kd-donut-center">
                                    <b>{{ $inventory['total'] }}</b>
                                    <span>Total Produk</span>
                                </div>
                            </div>
                            <ul class="kd-legend">
                                @foreach ($inventory['segments'] as $seg)
                                    <li>
                                        <i style="background: {{ $seg['color'] }}"></i>
                                        <span>{{ $seg['label'] }}</span>
                                        <b>{{ $seg['count'] }} <small>({{ $seg['pct'] }}%)</small></b>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </section>

                    {{-- Aktivitas Terbaru --}}
                    <section class="kd-card">
                        <div class="kd-card-head">
                            <h2>Aktivitas Terbaru</h2>
                            <a href="{{ $ordersUrl }}" class="kd-link">Lihat semua →</a>
                        </div>
                        <ul class="kd-activity">
                            @forelse ($activities as $a)
                                <li>
                                    <a href="{{ $a['url'] }}">
                                        <span class="kd-act-ico"><x-filament::icon :icon="$a['icon']" class="kd-i-sm" /></span>
                                        <span class="kd-act-body">
                                            <b>{{ $a['title'] }}</b>
                                            <small>{{ $a['desc'] }}</small>
                                        </span>
                                        <span class="kd-act-time">{{ $a['time']->diffForHumans(short: true) }}</span>
                                    </a>
                                </li>
                            @empty
                                <li class="kd-empty">Belum ada aktivitas.</li>
                            @endforelse
                        </ul>
                    </section>
                </div>
            </div>

            {{-- ---------- Kolom kanan ---------- --}}
            <aside class="kd-col-side">
                {{-- Aksi Cepat --}}
                <section class="kd-card">
                    <div class="kd-card-head"><h2>Aksi Cepat</h2></div>
                    <div class="kd-quick">
                        @foreach ($quickActions as $qa)
                            <a href="{{ $qa['url'] }}" @if (! empty($qa['external'])) target="_blank" rel="noopener" @endif>
                                <span class="kd-qa-ico {{ $qa['color'] }}"><x-filament::icon :icon="$qa['icon']" class="kd-i" /></span>
                                <span class="kd-qa-body"><b>{{ $qa['title'] }}</b><small>{{ $qa['desc'] }}</small></span>
                                <span class="kd-chev">›</span>
                            </a>
                        @endforeach
                    </div>
                </section>

                {{-- Performa Penjualan --}}
                <section class="kd-card">
                    <div class="kd-card-head">
                        <h2>Performa Penjualan</h2>
                        <div class="kd-seg">
                            <button type="button" wire:click="setRange(7)" @class(['active' => $this->range === 7])>7 hari</button>
                            <button type="button" wire:click="setRange(30)" @class(['active' => $this->range === 30])>30 hari</button>
                        </div>
                    </div>
                    <div class="kd-sales-total">{{ \App\Models\Order::rupiah($sales['total']) }}</div>
                    <div class="kd-trend {{ $sales['up'] ? 'up' : 'down' }}">
                        {{ $sales['up'] ? '↑' : '↓' }} {{ $sales['change'] }}% <span class="kd-muted">vs {{ $this->range }} hari sebelumnya</span>
                    </div>
                    <svg class="kd-chart" viewBox="0 0 {{ $sales['chart']['w'] }} {{ $sales['chart']['h'] }}" preserveAspectRatio="none">
                        <defs>
                            <linearGradient id="kdArea" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#6d7cff" stop-opacity=".35" />
                                <stop offset="100%" stop-color="#6d7cff" stop-opacity="0" />
                            </linearGradient>
                        </defs>
                        <path d="{{ $sales['chart']['area'] }}" fill="url(#kdArea)" />
                        <path d="{{ $sales['chart']['line'] }}" fill="none" stroke="#5b6cf9" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                        @foreach ($sales['chart']['points'] as $p)
                            <circle cx="{{ $p[0] }}" cy="{{ $p[1] }}" r="3.5" fill="#fff" stroke="#5b6cf9" stroke-width="2" vector-effect="non-scaling-stroke" />
                        @endforeach
                    </svg>
                </section>

                {{-- Kategori Terlaris --}}
                <section class="kd-card">
                    <div class="kd-card-head">
                        <h2>Kategori Terlaris</h2>
                        <span class="kd-muted kd-xs">30 hari</span>
                    </div>
                    <ul class="kd-cats">
                        @forelse ($topCategories as $cat)
                            <li>
                                <span class="kd-cat-ico"><x-filament::icon :icon="$cat['icon']" class="kd-i-sm" /></span>
                                <div class="kd-cat-body">
                                    <div class="kd-cat-row"><span>{{ $cat['name'] }}</span><b>{{ $cat['pct'] }}%</b></div>
                                    <div class="kd-bar"><i style="width: {{ $cat['pct'] }}%"></i></div>
                                </div>
                            </li>
                        @empty
                            <li class="kd-empty">Belum ada penjualan.</li>
                        @endforelse
                    </ul>
                </section>

                {{-- Kembangkan Bisnis --}}
                @if ($tenant)
                    <section class="kd-card kd-grow">
                        <div class="kd-grow-ico">👑</div>
                        <h2>Kembangkan Bisnis Anda</h2>
                        <p>Bagikan link katalog ke status WhatsApp, Instagram, dan grup pelanggan untuk menambah pesanan.</p>
                        <button type="button" class="kd-btn"
                            x-data="{ copied: false }"
                            x-on:click="navigator.clipboard.writeText(@js($tenant->catalogUrl())); copied = true; setTimeout(() => copied = false, 2000)">
                            <span x-text="copied ? 'Link tersalin ✓' : 'Salin Link Katalog →'"></span>
                        </button>
                    </section>
                @endif
            </aside>
        </div>

        {{-- ================= BANNER BAWAH ================= --}}
        <section class="kd-card kd-banner">
            <div class="kd-banner-logo">{{ mb_strtoupper(mb_substr($tenant->name ?? 'K', 0, 1)) }}</div>
            <div class="kd-banner-text">
                <h2>Optimalkan Katalog Anda</h2>
                <p>Gunakan foto produk yang terang, deskripsi jelas, dan harga grosir untuk menarik pembeli dalam jumlah besar.</p>
            </div>
            @if ($canCreateProduct)
                <a href="{{ $createProductUrl }}" class="kd-btn-ghost">+ Tambah Produk</a>
            @else
                <a href="{{ $productsUrl }}" class="kd-btn-ghost">Lihat Produk →</a>
            @endif
        </section>
    </div>
</x-filament-panels::page>
