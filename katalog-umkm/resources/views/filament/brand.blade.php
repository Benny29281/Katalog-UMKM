<div style="display:flex;flex-direction:column;line-height:1.1">
    <span style="font-size:1.25rem;font-weight:800;color:#1e293b;letter-spacing:-.02em">katalog<span style="color:#3b82f6">umkm</span></span>
    <span style="font-size:.7rem;color:#7b8aa5;font-weight:500;margin-top:2px">{{ auth()->user()?->tenant?->name ?? 'Seller Central' }}</span>
</div>
