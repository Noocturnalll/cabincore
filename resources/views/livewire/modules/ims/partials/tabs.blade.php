<div style="display: flex; gap: 0.35rem; margin-bottom: 1.25rem; overflow-x: auto; padding: 0.5rem 0.75rem; background: var(--cbm-card-bg, #222127); border-radius: 0.75rem; border: 1px solid var(--cbm-card-border, #34333C); white-space: nowrap;">
    @canany(['ims.catalog.view', 'menu.inventory'])
    <a href="{{ route('ims.catalog') }}" wire:navigate 
       style="padding: 0.45rem 0.95rem; font-weight: 600; font-size: 0.82rem; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; {{ request()->routeIs('ims.catalog') ? 'background: var(--cbm-lime, #D2FC59); color: #17161B; border: 1px solid #D2FC59; font-weight: 800;' : 'color: var(--cbm-text-muted, #A09FAB); border: 1px solid transparent;' }}">
        Katalog Barang
    </a>
    @endcanany

    @canany(['ims.request.create', 'menu.inventory'])
    <a href="{{ route('ims.requests') }}" wire:navigate 
       style="padding: 0.45rem 0.95rem; font-weight: 600; font-size: 0.82rem; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; {{ request()->routeIs('ims.requests') ? 'background: var(--cbm-lime, #D2FC59); color: #17161B; border: 1px solid #D2FC59; font-weight: 800;' : 'color: var(--cbm-text-muted, #A09FAB); border: 1px solid transparent;' }}">
        Permintaan / Picklist
    </a>
    @endcanany

    @canany(['ims.stock.in', 'menu.inventory'])
    <a href="{{ route('ims.penerimaan') }}" wire:navigate 
       style="padding: 0.45rem 0.95rem; font-weight: 600; font-size: 0.82rem; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; {{ request()->routeIs('ims.penerimaan*') ? 'background: var(--cbm-lime, #D2FC59); color: #17161B; border: 1px solid #D2FC59; font-weight: 800;' : 'color: var(--cbm-text-muted, #A09FAB); border: 1px solid transparent;' }}">
        Penerimaan
    </a>
    @endcanany

    @canany(['ims.stock.adjust', 'menu.inventory'])
    <a href="{{ route('ims.opname') }}" wire:navigate 
       style="padding: 0.45rem 0.95rem; font-weight: 600; font-size: 0.82rem; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; {{ request()->routeIs('ims.opname*') ? 'background: var(--cbm-lime, #D2FC59); color: #17161B; border: 1px solid #D2FC59; font-weight: 800;' : 'color: var(--cbm-text-muted, #A09FAB); border: 1px solid transparent;' }}">
        Stok Opname
    </a>
    @endcanany

    @canany(['ims.stock.transfer', 'menu.inventory'])
    <a href="{{ route('ims.transfer') }}" wire:navigate 
       style="padding: 0.45rem 0.95rem; font-weight: 600; font-size: 0.82rem; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; {{ request()->routeIs('ims.transfer*') ? 'background: var(--cbm-lime, #D2FC59); color: #17161B; border: 1px solid #D2FC59; font-weight: 800;' : 'color: var(--cbm-text-muted, #A09FAB); border: 1px solid transparent;' }}">
        Transfer Lokasi
    </a>
    @endcanany

    @canany(['ims.approval.view', 'menu.inventory'])
    <a href="{{ route('ims.approvals') }}" wire:navigate 
       style="padding: 0.45rem 0.95rem; font-weight: 600; font-size: 0.82rem; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; {{ request()->routeIs('ims.approvals*') ? 'background: var(--cbm-lime, #D2FC59); color: #17161B; border: 1px solid #D2FC59; font-weight: 800;' : 'color: var(--cbm-text-muted, #A09FAB); border: 1px solid transparent;' }}">
        Approvals
    </a>
    @endcanany

    @canany(['ims.repair.manage', 'menu.inventory'])
    <a href="{{ route('ims.repairs') }}" wire:navigate 
       style="padding: 0.45rem 0.95rem; font-weight: 600; font-size: 0.82rem; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; {{ request()->routeIs('ims.repairs*') ? 'background: var(--cbm-lime, #D2FC59); color: #17161B; border: 1px solid #D2FC59; font-weight: 800;' : 'color: var(--cbm-text-muted, #A09FAB); border: 1px solid transparent;' }}">
        Repair &amp; Service
    </a>
    @endcanany

    @canany(['ims.report.view', 'menu.inventory'])
    <a href="{{ route('ims.reports') }}" wire:navigate 
       style="padding: 0.45rem 0.95rem; font-weight: 600; font-size: 0.82rem; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; {{ request()->routeIs('ims.reports*') ? 'background: var(--cbm-lime, #D2FC59); color: #17161B; border: 1px solid #D2FC59; font-weight: 800;' : 'color: var(--cbm-text-muted, #A09FAB); border: 1px solid transparent;' }}">
        Laporan
    </a>
    @endcanany

    @canany(['ims.master.manage', 'menu.inventory'])
    <a href="{{ route('ims.master.items') }}" wire:navigate 
       style="padding: 0.45rem 0.95rem; font-weight: 600; font-size: 0.82rem; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; {{ request()->routeIs('ims.master.*') ? 'background: var(--cbm-lime, #D2FC59); color: #17161B; border: 1px solid #D2FC59; font-weight: 800;' : 'color: var(--cbm-text-muted, #A09FAB); border: 1px solid transparent;' }}">
        Master Data
    </a>
    @endcanany
</div>
