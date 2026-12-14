<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $tenant->name }} — Katalog & Order Online</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit($tenant->description ?? 'Katalog produk ' . $tenant->name, 150) }}">
    <meta property="og:title" content="{{ $tenant->name }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit($tenant->description ?? 'Pesan online via WhatsApp', 150) }}">
    @if ($tenant->logo)
        <meta property="og:image" content="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($tenant->logo) }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary: {{ $tenant->theme_color }}; --text: #1f2937; --muted: #6b7280; --bg: #f6f7f9; --card: #fff; --radius: 14px; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background: var(--bg); color: var(--text); padding-bottom: 96px; }
        img { max-width: 100%; display: block; }
        button { font-family: inherit; cursor: pointer; }
        .container { max-width: 960px; margin: 0 auto; padding: 0 16px; }

        /* Header */
        .hero { background: var(--primary); color: #fff; padding: 28px 0 56px; }
        .hero-inner { display: flex; gap: 16px; align-items: center; }
        .logo { width: 72px; height: 72px; border-radius: 50%; background: #fff; object-fit: cover; flex-shrink: 0; display: grid; place-items: center; font-size: 30px; font-weight: 800; color: var(--primary); border: 3px solid rgba(255,255,255,.6); }
        .hero h1 { font-size: 1.5rem; font-weight: 800; }
        .hero p { opacity: .92; font-size: .92rem; margin-top: 4px; }
        .info { background: var(--card); border-radius: var(--radius); margin-top: -36px; padding: 14px 16px; box-shadow: 0 6px 20px rgba(0,0,0,.06); display: flex; flex-wrap: wrap; gap: 8px 20px; font-size: .85rem; color: var(--muted); }

        /* Toolbar */
        .toolbar { position: sticky; top: 0; z-index: 10; background: var(--bg); padding: 14px 0 8px; }
        .search { width: 100%; padding: 12px 16px; border-radius: 999px; border: 1px solid #e5e7eb; font: inherit; background: #fff; outline: none; }
        .search:focus { border-color: var(--primary); }
        .chips { display: flex; gap: 8px; overflow-x: auto; padding: 10px 0 4px; scrollbar-width: none; }
        .chip { white-space: nowrap; padding: 8px 14px; border-radius: 999px; border: 1px solid #e5e7eb; background: #fff; font-size: .85rem; font-weight: 600; color: var(--muted); }
        .chip.active { background: var(--primary); border-color: var(--primary); color: #fff; }

        /* Produk */
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin-top: 8px; }
        @media (min-width: 640px) { .grid { grid-template-columns: repeat(3, 1fr); } }
        @media (min-width: 900px) { .grid { grid-template-columns: repeat(4, 1fr); } }
        .card { background: var(--card); border-radius: var(--radius); overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 2px 8px rgba(0,0,0,.04); }
        .thumb { aspect-ratio: 1; background: #eef2f0; display: grid; place-items: center; font-size: 40px; overflow: hidden; }
        .thumb img { width: 100%; height: 100%; object-fit: cover; }
        .card-body { padding: 10px 12px 12px; display: flex; flex-direction: column; gap: 4px; flex: 1; }
        .card h3 { font-size: .92rem; font-weight: 700; line-height: 1.3; }
        .desc { font-size: .75rem; color: var(--muted); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .price { font-weight: 800; color: var(--primary); margin-top: auto; padding-top: 6px; }
        .grosir { font-size: .72rem; background: #fef3c7; color: #92400e; padding: 2px 8px; border-radius: 6px; align-self: flex-start; font-weight: 600; }
        .stock-low { font-size: .72rem; color: #dc2626; font-weight: 600; }
        .add-btn { margin-top: 8px; width: 100%; padding: 9px; border: none; border-radius: 10px; background: var(--primary); color: #fff; font-weight: 700; }
        .add-btn:disabled { background: #d1d5db; cursor: not-allowed; }
        .qty { display: flex; align-items: center; justify-content: space-between; margin-top: 8px; border: 1.5px solid var(--primary); border-radius: 10px; overflow: hidden; }
        .qty button { width: 38px; height: 36px; border: none; background: transparent; font-size: 1.2rem; font-weight: 700; color: var(--primary); }
        .qty span { font-weight: 700; }
        .empty { text-align: center; color: var(--muted); padding: 48px 0; grid-column: 1 / -1; }

        /* Cart bar */
        .cart-bar { position: fixed; left: 0; right: 0; bottom: 0; padding: 12px 16px calc(12px + env(safe-area-inset-bottom)); z-index: 20; transform: translateY(120%); transition: transform .25s; }
        .cart-bar.show { transform: translateY(0); }
        .cart-bar button { max-width: 928px; margin: 0 auto; width: 100%; display: flex; justify-content: space-between; align-items: center; padding: 14px 20px; background: var(--primary); color: #fff; border: none; border-radius: 14px; font-size: 1rem; font-weight: 700; box-shadow: 0 10px 30px rgba(0,0,0,.2); }

        /* Drawer */
        .overlay { position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 30; display: none; }
        .overlay.show { display: block; }
        .drawer { position: fixed; left: 0; right: 0; bottom: 0; max-height: 92vh; overflow-y: auto; background: #fff; border-radius: 20px 20px 0 0; z-index: 40; transform: translateY(100%); transition: transform .3s; }
        .drawer.show { transform: translateY(0); }
        .drawer-inner { max-width: 640px; margin: 0 auto; padding: 20px 18px 28px; }
        .drawer-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .drawer-head h2 { font-size: 1.15rem; }
        .close { border: none; background: #f3f4f6; width: 36px; height: 36px; border-radius: 50%; font-size: 1.1rem; }
        .line { display: flex; gap: 12px; align-items: center; padding: 12px 0; border-bottom: 1px solid #f1f1f1; }
        .line-info { flex: 1; }
        .line-info b { font-size: .92rem; display: block; }
        .line-info small { color: var(--muted); }
        .line .qty { margin-top: 0; width: 112px; flex-shrink: 0; }
        .total-row { display: flex; justify-content: space-between; font-weight: 800; font-size: 1.1rem; padding: 14px 0; }
        label { display: block; font-size: .85rem; font-weight: 600; margin: 12px 0 6px; }
        input, textarea { width: 100%; padding: 12px 14px; border: 1px solid #e5e7eb; border-radius: 10px; font: inherit; outline: none; }
        input:focus, textarea:focus { border-color: var(--primary); }
        .hp { position: absolute; left: -9999px; }
        .submit { width: 100%; margin-top: 18px; padding: 15px; border: none; border-radius: 12px; background: #25d366; color: #fff; font-size: 1rem; font-weight: 800; }
        .submit:disabled { opacity: .6; }
        .error { background: #fef2f2; color: #b91c1c; padding: 10px 14px; border-radius: 10px; font-size: .85rem; margin-top: 12px; display: none; }
        .note { font-size: .75rem; color: var(--muted); text-align: center; margin-top: 10px; }
        .success { text-align: center; padding: 20px 0; }
        .success .big { font-size: 56px; }
        .success h2 { margin: 8px 0; }
        .success a { display: inline-block; margin-top: 16px; padding: 14px 22px; background: #25d366; color: #fff; border-radius: 12px; font-weight: 800; text-decoration: none; }
        footer { text-align: center; color: var(--muted); font-size: .78rem; padding: 32px 0 8px; }
    </style>
</head>
<body>
    <header class="hero">
        <div class="container hero-inner">
            @if ($tenant->logo)
                <img class="logo" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($tenant->logo) }}" alt="{{ $tenant->name }}">
            @else
                <div class="logo">{{ mb_strtoupper(mb_substr($tenant->name, 0, 1)) }}</div>
            @endif
            <div>
                <h1>{{ $tenant->name }}</h1>
                @if ($tenant->description)
                    <p>{{ $tenant->description }}</p>
                @endif
            </div>
        </div>
    </header>

    <main class="container">
        @if ($tenant->address || $tenant->opening_hours)
            <div class="info">
                @if ($tenant->opening_hours) <span>🕒 {{ $tenant->opening_hours }}</span> @endif
                @if ($tenant->address) <span>📍 {{ $tenant->address }}</span> @endif
            </div>
        @endif

        <div class="toolbar">
            <input type="search" id="search" class="search" placeholder="🔍  Cari produk…" autocomplete="off">
            @if ($categories->count() > 0)
                <div class="chips" id="chips">
                    <button class="chip active" data-cat="">Semua</button>
                    @foreach ($categories as $category)
                        <button class="chip" data-cat="{{ $category->id }}">{{ $category->name }}</button>
                    @endforeach
                </div>
            @endif
        </div>

        <section class="grid" id="grid"></section>

        <footer>© {{ date('Y') }} {{ $tenant->name }} · Order online via WhatsApp</footer>
    </main>

    <div class="cart-bar" id="cartBar">
        <button type="button" id="openCart">
            <span>🛒 <span id="cartCount">0</span> item</span>
            <span id="cartTotal">Rp0</span>
        </button>
    </div>

    <div class="overlay" id="overlay"></div>
    <div class="drawer" id="drawer" role="dialog" aria-modal="true" aria-labelledby="drawerTitle">
        <div class="drawer-inner">
            <div class="drawer-head">
                <h2 id="drawerTitle">Keranjang Belanja</h2>
                <button class="close" id="closeCart" aria-label="Tutup">✕</button>
            </div>

            <div id="checkoutView">
                <div id="cartLines"></div>
                <div class="total-row"><span>Total</span><span id="drawerTotal">Rp0</span></div>

                <form id="checkoutForm" novalidate>
                    <label for="customer_name">Nama *</label>
                    <input id="customer_name" name="customer_name" required maxlength="100" autocomplete="name">

                    <label for="customer_phone">No. WhatsApp *</label>
                    <input id="customer_phone" name="customer_phone" required inputmode="tel" placeholder="081234567890" autocomplete="tel">

                    <label for="customer_address">Alamat Pengiriman</label>
                    <textarea id="customer_address" name="customer_address" rows="2" maxlength="500" autocomplete="street-address"></textarea>

                    <label for="notes">Catatan</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="500" placeholder="Contoh: tidak pedas, kirim sore"></textarea>

                    <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">

                    <div class="error" id="error"></div>
                    <button type="submit" class="submit" id="submitBtn">Pesan via WhatsApp</button>
                    <p class="note">Harga final dihitung oleh sistem saat pesanan dikirim.</p>
                </form>
            </div>

            <div class="success" id="successView" hidden>
                <div class="big">✅</div>
                <h2>Pesanan Tercatat!</h2>
                <p>Kode pesanan: <b id="orderCode"></b></p>
                <p class="note">Jika WhatsApp tidak terbuka otomatis, tekan tombol di bawah.</p>
                <a id="waLink" href="#" target="_blank" rel="noopener">Kirim ke WhatsApp</a>
            </div>
        </div>
    </div>

    <script>
    (() => {
        const PRODUCTS = @json($products);
        const ORDER_URL = @json(route('catalog.order', $tenant->slug));
        const CSRF = document.querySelector('meta[name="csrf-token"]').content;
        const STORAGE_KEY = 'cart_' + @json($tenant->slug);

        const byId = Object.fromEntries(PRODUCTS.map(p => [p.id, p]));
        let cart = {};
        try {
            cart = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
        } catch (e) { cart = {}; }
        // Buang item yang sudah tidak tersedia.
        Object.keys(cart).forEach(id => { if (!byId[id]) delete cart[id]; });

        let activeCat = '';
        let keyword = '';

        const $ = (id) => document.getElementById(id);
        const rupiah = (n) => 'Rp' + Number(n).toLocaleString('id-ID');
        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

        const unitPrice = (p, qty) => (p.wholesale_price !== null && qty >= p.wholesale_min_qty) ? p.wholesale_price : p.price;
        const maxQty = (p) => p.stock === null ? 1000 : Math.min(p.stock, 1000);

        function save() { localStorage.setItem(STORAGE_KEY, JSON.stringify(cart)); }

        function setQty(id, qty) {
            const p = byId[id];
            if (!p) return;
            qty = Math.max(0, Math.min(qty, maxQty(p)));
            if (qty === 0) delete cart[id]; else cart[id] = qty;
            save();
            render();
        }

        function qtyControl(id, qty) {
            return `<div class="qty"><button type="button" data-dec="${id}" aria-label="Kurangi">−</button><span>${qty}</span><button type="button" data-inc="${id}" aria-label="Tambah">+</button></div>`;
        }

        function renderGrid() {
            const kw = keyword.toLowerCase();
            const list = PRODUCTS.filter(p =>
                (!activeCat || String(p.category_id) === activeCat) &&
                (!kw || p.name.toLowerCase().includes(kw) || (p.description || '').toLowerCase().includes(kw))
            );

            if (!list.length) {
                $('grid').innerHTML = '<p class="empty">Produk tidak ditemukan.</p>';
                return;
            }

            $('grid').innerHTML = list.map(p => {
                const qty = cart[p.id] || 0;
                const soldOut = p.stock !== null && p.stock <= 0;
                return `<article class="card">
                    <div class="thumb">${p.image ? `<img src="${esc(p.image)}" alt="${esc(p.name)}" loading="lazy">` : '🛍️'}</div>
                    <div class="card-body">
                        <h3>${esc(p.name)}</h3>
                        ${p.description ? `<p class="desc">${esc(p.description)}</p>` : ''}
                        ${p.wholesale_price !== null ? `<span class="grosir">Grosir ${rupiah(p.wholesale_price)} (min ${p.wholesale_min_qty})</span>` : ''}
                        ${p.stock !== null && p.stock > 0 && p.stock <= 5 ? `<span class="stock-low">Sisa ${p.stock}</span>` : ''}
                        <div class="price">${rupiah(p.price)}</div>
                        ${soldOut
                            ? '<button class="add-btn" disabled>Habis</button>'
                            : (qty ? qtyControl(p.id, qty) : `<button class="add-btn" type="button" data-inc="${p.id}">+ Keranjang</button>`)}
                    </div>
                </article>`;
            }).join('');
        }

        function totals() {
            let count = 0, total = 0;
            for (const [id, qty] of Object.entries(cart)) {
                const p = byId[id];
                count += qty;
                total += unitPrice(p, qty) * qty;
            }
            return { count, total };
        }

        function renderCart() {
            const { count, total } = totals();
            $('cartCount').textContent = count;
            $('cartTotal').textContent = rupiah(total);
            $('drawerTotal').textContent = rupiah(total);
            $('cartBar').classList.toggle('show', count > 0);

            const entries = Object.entries(cart);
            $('cartLines').innerHTML = entries.length ? entries.map(([id, qty]) => {
                const p = byId[id];
                const up = unitPrice(p, qty);
                const isGrosir = up !== p.price;
                return `<div class="line">
                    <div class="line-info">
                        <b>${esc(p.name)}</b>
                        <small>${rupiah(up)} × ${qty} = ${rupiah(up * qty)}${isGrosir ? ' · harga grosir' : ''}</small>
                    </div>
                    ${qtyControl(id, qty)}
                </div>`;
            }).join('') : '<p class="empty">Keranjang kosong.</p>';
        }

        function render() { renderGrid(); renderCart(); }

        function openDrawer() { $('overlay').classList.add('show'); $('drawer').classList.add('show'); }
        function closeDrawer() { $('overlay').classList.remove('show'); $('drawer').classList.remove('show'); }

        // Event delegation untuk tombol +/−
        document.addEventListener('click', (e) => {
            const inc = e.target.closest('[data-inc]');
            const dec = e.target.closest('[data-dec]');
            if (inc) setQty(inc.dataset.inc, (cart[inc.dataset.inc] || 0) + 1);
            if (dec) setQty(dec.dataset.dec, (cart[dec.dataset.dec] || 0) - 1);
        });

        $('chips')?.addEventListener('click', (e) => {
            const chip = e.target.closest('.chip');
            if (!chip) return;
            document.querySelectorAll('.chip').forEach(c => c.classList.toggle('active', c === chip));
            activeCat = chip.dataset.cat;
            renderGrid();
        });

        $('search').addEventListener('input', (e) => { keyword = e.target.value.trim(); renderGrid(); });
        $('openCart').addEventListener('click', openDrawer);
        $('closeCart').addEventListener('click', closeDrawer);
        $('overlay').addEventListener('click', closeDrawer);

        // Ingat data pelanggan untuk order berikutnya.
        const saved = JSON.parse(localStorage.getItem('customer') || '{}');
        ['customer_name', 'customer_phone', 'customer_address'].forEach(f => { if (saved[f]) $(f).value = saved[f]; });

        $('checkoutForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const errBox = $('error');
            errBox.style.display = 'none';

            const form = new FormData(e.target);
            const payload = Object.fromEntries(form.entries());
            payload.items = Object.entries(cart).map(([product_id, quantity]) => ({ product_id: Number(product_id), quantity }));

            if (!payload.items.length) { errBox.textContent = 'Keranjang masih kosong.'; errBox.style.display = 'block'; return; }
            if (!payload.customer_name.trim() || !payload.customer_phone.trim()) {
                errBox.textContent = 'Nama dan nomor WhatsApp wajib diisi.'; errBox.style.display = 'block'; return;
            }

            const btn = $('submitBtn');
            btn.disabled = true;
            btn.textContent = 'Memproses…';

            try {
                const res = await fetch(ORDER_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify(payload),
                });
                const data = await res.json().catch(() => ({}));

                if (!res.ok) {
                    const msg = res.status === 429
                        ? 'Terlalu banyak percobaan. Coba lagi dalam 1 menit.'
                        : (data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Terjadi kesalahan. Coba lagi.'));
                    throw new Error(msg);
                }

                localStorage.setItem('customer', JSON.stringify({
                    customer_name: payload.customer_name, customer_phone: payload.customer_phone, customer_address: payload.customer_address,
                }));
                cart = {};
                save();
                renderGrid();
                renderCart();
                $('cartBar').classList.remove('show');

                $('orderCode').textContent = data.code;
                $('waLink').href = data.whatsapp_url;
                $('checkoutView').hidden = true;
                $('successView').hidden = false;
                window.location.href = data.whatsapp_url;
            } catch (err) {
                errBox.textContent = err.message;
                errBox.style.display = 'block';
            } finally {
                btn.disabled = false;
                btn.textContent = 'Pesan via WhatsApp';
            }
        });

        render();
    })();
    </script>
</body>
</html>
