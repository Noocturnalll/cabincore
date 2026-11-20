{{-- Ringkasan temuan ICT PI dan QAA. Data dari Dashboard::getIctSummary(). --}}
@if(!empty($ictSummary))
<div class="cbm-bottom-table" style="margin-bottom: 1rem;">
    <div class="cbm-card-header">
        <div>
            <div class="cbm-card-title">Ringkasan ICT Findings</div>
            <div class="cbm-card-sub">Kondisi saat ini, semua periode</div>
        </div>
    </div>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(17rem, 1fr)); gap:1rem;">
        @foreach($ictSummary as $item)
        <div style="border:1px solid var(--cbm-border); border-radius:.625rem; padding:1rem 1.125rem;">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:.75rem;">
                <span style="font-weight:800; font-size:.9rem; color:var(--cbm-text);">{{ $item['label'] }}</span>
                <a href="{{ route($item['route']) }}" style="font-size:.75rem; font-weight:700; color:var(--cbm-blue); text-decoration:none;">Buka →</a>
            </div>

            @if($item['total'] > 0)
            <div style="display:flex; align-items:baseline; flex-wrap:wrap; gap:.25rem .625rem; margin-top:.625rem;">
                <span style="font-size:2rem; font-weight:800; line-height:1; color:var(--cbm-text); font-variant-numeric:tabular-nums;">{{ $item['closed_percent'] }}%</span>
                <span style="font-size:.78rem; color:var(--cbm-text-muted);">selesai &middot; {{ number_format($item['closed']) }} dari {{ number_format($item['total']) }} temuan</span>
            </div>
            <div class="cbm-progress-track" style="margin-top:.625rem;">
                <div class="cbm-progress-fill" style="width:{{ $item['closed_percent'] }}%; background:#34d399;"></div>
            </div>
            <div style="display:flex; flex-wrap:wrap; gap:.375rem; margin-top:.75rem;">
                <span class="cbm-stat-chip">Open: {{ number_format($item['open']) }}</span>
                <span class="cbm-stat-chip">Dokumen terbit: {{ number_format($item['with_doc']) }}</span>
                <span class="cbm-stat-chip">Dokumen masih Open: {{ number_format($item['doc_open']) }}</span>
                <span class="cbm-stat-chip" @if($item['overdue'] > 0) style="color:#ef4444; font-weight:700;" @endif>Lewat due date: {{ number_format($item['overdue']) }}</span>
            </div>
            @else
            <div style="margin-top:.75rem; font-size:.8rem; color:var(--cbm-text-muted);">Belum ada temuan. Import file export inspeksi di halaman {{ $item['label'] }}.</div>
            @endif
        </div>
        @endforeach
    </div>
</div>
@endif
