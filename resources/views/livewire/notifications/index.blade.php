<div>
    <div class="cbm-page-header" style="margin-bottom: 1.5rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 3.5rem; height: 3.5rem; border-radius: 1rem; background: linear-gradient(135deg, var(--cbm-yellow), var(--cbm-red)); display: flex; align-items: center; justify-content: center; color: white; flex-shrink: 0; box-shadow: 0 8px 1rem rgba(245,158,11,0.3);">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 1.75rem; height: 1.75rem;" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>
                </div>
                <div>
                    <h1 class="cbm-greeting" style="font-size: 1.5rem;">Notification Center</h1>
                    <p class="cbm-greeting-sub">Automated 3–2–1 month expiry alerts (Training, Airport Pass, Contract, ID Card) and operational approval updates.</p>
                </div>
            </div>

            <button type="button" wire:click="markAllAsRead" class="cbm-btn-outline" style="display: flex; align-items: center; gap: 0.5rem;" wire:loading.attr="disabled">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 1.125rem; height: 1.125rem;" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
                Mark All Read
            </button>
        </div>
    </div>

    <div class="notif-tabs" role="tablist" aria-label="Notification category filters">
        <button type="button" role="tab" aria-selected="{{ $domainFilter === 'all' ? 'true' : 'false' }}" wire:click="setDomainFilter('all')" class="notif-tab {{ $domainFilter === 'all' ? 'on' : '' }}">
            All Notifications
        </button>
        <button type="button" role="tab" aria-selected="{{ $domainFilter === 'unread' ? 'true' : 'false' }}" wire:click="setDomainFilter('unread')" class="notif-tab {{ $domainFilter === 'unread' ? 'on' : '' }}">
            Unread <span>{{ number_format($unreadCount) }}</span>
        </button>
        <button type="button" role="tab" aria-selected="{{ $domainFilter === 'training' ? 'true' : 'false' }}" wire:click="setDomainFilter('training')" class="notif-tab {{ $domainFilter === 'training' ? 'on' : '' }}">
            Training (3–2–1 Mo)
        </button>
        <button type="button" role="tab" aria-selected="{{ $domainFilter === 'documents' ? 'true' : 'false' }}" wire:click="setDomainFilter('documents')" class="notif-tab {{ $domainFilter === 'documents' ? 'on' : '' }}">
            Employee Documents (PAS / Contract / ID Card)
        </button>
        <button type="button" role="tab" aria-selected="{{ $domainFilter === 'workforce' ? 'true' : 'false' }}" wire:click="setDomainFilter('workforce')" class="notif-tab {{ $domainFilter === 'workforce' ? 'on' : '' }}">
            Workforce &amp; Roster
        </button>
    </div>

    <style>
        .notif-tabs { display:flex; gap:.45rem; overflow-x:auto; padding-bottom:.5rem; margin-bottom:1rem; scrollbar-width:none; }
        .notif-tabs::-webkit-scrollbar { display:none; }
        .notif-tab { position:relative; flex:0 0 auto; border:1px solid var(--cbm-input-border); background:var(--cbm-input-bg); color:var(--cbm-text-muted); border-radius:999px; padding:.42rem .9rem; font-size:.81rem; font-weight:600; cursor:pointer; transition:all .15s; white-space:nowrap; }
        .notif-tab span { margin-left:.3rem; font-size:.73rem; font-weight:700; background:rgba(148,163,184,.18); padding:1px 6px; border-radius:999px; }
        .notif-tab.on { background:var(--cbm-nav-active); color:var(--cbm-nav-active-t); border-color:transparent; }
        .notif-tab[role="tab"][aria-selected="true"]::after { content:''; position:absolute; inset-inline:20%; bottom:2px; border-block-end:3px solid currentColor; border-radius:999px; }

        .cbm-btn-outline {
            background: transparent;
            color: var(--cbm-text-muted);
            border: 1px solid var(--cbm-input-border);
            border-radius: 0.75rem;
            padding: 0.5rem 1rem;
            font-size: 0.8125rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--cbm-transition);
        }
        .cbm-btn-outline:hover {
            border-color: var(--cbm-blue);
            color: var(--cbm-blue);
            background: var(--cbm-nav-hover);
        }

        .notif-list {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .notif-card {
            background: var(--cbm-card-bg);
            border: 1px solid var(--cbm-card-border);
            border-radius: 1rem;
            padding: 1.25rem;
            display: flex;
            gap: 1.25rem;
            transition: var(--cbm-transition), transform 0.2s;
            position: relative;
            overflow: hidden;
        }
        .notif-card:hover {
            transform: translateX(4px);
            border-color: var(--cbm-input-border);
        }
        .notif-card.unread {
            background: var(--cbm-nav-hover);
            border-left: 4px solid var(--cbm-blue);
        }

        .notif-icon {
            width: 2.75rem;
            height: 2.75rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .icon-success { background: rgba(16,185,129,0.15); color: #10b981; }
        .icon-warning { background: rgba(245,158,11,0.15); color: #f59e0b; }
        .icon-error   { background: rgba(244,63,94,0.15); color: #f43f5e; }
        .icon-info    { background: rgba(59,130,246,0.15); color: #3b82f6; }

        .notif-content {
            flex: 1;
            min-width: 0;
        }
        .notif-title {
            font-size: 0.9375rem;
            font-weight: 700;
            color: var(--cbm-text);
            margin-bottom: 0.25rem;
        }
        .notif-message {
            font-size: 0.875rem;
            color: var(--cbm-text-muted);
            line-height: 1.5;
            margin-bottom: 0.5rem;
            word-break: break-word;
            overflow-wrap: anywhere;
            white-space: pre-line;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .notif-time {
            font-size: 0.75rem;
            color: var(--cbm-text-sub);
            font-weight: 500;
        }
    </style>

    <div class="notif-list">
        @forelse($notifications as $notif)
            @php
                $domain = $notif->data['domain'] ?? null;
                $targetUrl = $urlResolver(is_array($notif->data) ? $notif->data : []);
                $domainLabel = match ($domain) {
                    'training' => 'Training',
                    'documents' => 'Employee Documents',
                    'workforce' => 'Workforce',
                    default => null,
                };
            @endphp
            <div class="notif-card {{ !$notif->read_at ? 'unread' : '' }}" @if(!$notif->read_at) wire:click="markAsRead('{{ $notif->id }}')" style="cursor: pointer;" title="Mark as read" @endif x-data>
                <div class="notif-icon icon-{{ $notif->data['type'] ?? 'info' }}">
                    @if(($notif->data['type'] ?? 'info') === 'success')
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 1.25rem; height: 1.25rem;"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                    @elseif(($notif->data['type'] ?? 'info') === 'warning')
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 1.25rem; height: 1.25rem;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    @elseif(($notif->data['type'] ?? 'info') === 'error')
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 1.25rem; height: 1.25rem;"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    @else
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 1.25rem; height: 1.25rem;"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" /></svg>
                    @endif
                </div>
                <div class="notif-content">
                    <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:.2rem;">
                        <div class="notif-title" style="margin-bottom:0;">{{ $notif->data['title'] ?? 'System Notification' }}</div>
                        @if($domainLabel)
                            <span style="font-size:.69rem;font-weight:700;padding:1px 7px;border-radius:999px;background:rgba(56,189,248,.14);color:#38bdf8;border:1px solid rgba(56,189,248,.28);">{{ $domainLabel }}</span>
                        @endif
                    </div>
                    <div class="notif-message">{{ $notif->data['message'] ?? 'No details provided.' }}</div>

                    <div style="display:flex;align-items:center;gap:.85rem;flex-wrap:wrap;">
                        @if(strlen($notif->data['message'] ?? '') > 100)
                            <a href="#" @click.prevent.stop="Swal.fire({
                                title: {{ json_encode($notif->data['title'] ?? 'System Notification') }},
                                text: {{ json_encode($notif->data['message'] ?? '') }},
                                icon: '{{ ($notif->data['type'] ?? 'info') === 'error' ? 'error' : (($notif->data['type'] ?? 'info') === 'success' ? 'success' : 'info') }}',
                                confirmButtonColor: '#3b82f6',
                                customClass: { popup: 'cbm-swal' }
                            })" style="font-size: 0.75rem; color: var(--cbm-blue); text-decoration: none; font-weight: 600;">View Detail</a>
                        @endif

                        @if($targetUrl)
                            <a href="{{ $targetUrl }}" wire:navigate @click.stop style="font-size: 0.75rem; color: #38bdf8; text-decoration: none; font-weight: 600;">
                                Open Module &rarr;
                            </a>
                        @endif

                        @if(!$notif->read_at)
                            <button type="button" wire:click.stop="markAsRead('{{ $notif->id }}')" class="cbm-btn-outline" style="padding:.2rem .6rem;font-size:.72rem;">
                                Mark Read
                            </button>
                        @endif

                        <span class="notif-time">{{ $notif->created_at->diffForHumans() }}</span>
                    </div>
                </div>

                @if(!$notif->read_at)
                    <div style="position: absolute; right: 1.5rem; top: 1.5rem; width: 0.5rem; height: 0.5rem; background: var(--cbm-blue); border-radius: 50%; box-shadow: 0 0 8px rgba(59,130,246,0.5);"></div>
                @endif
            </div>
        @empty
            <div class="cbm-card" style="text-align: center; padding: 4rem 2rem;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor" style="width: 4rem; height: 4rem; margin: 0 auto 1rem; color: var(--cbm-text-muted); opacity: 0.5;" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                </svg>
                <h3 style="font-size: 1.125rem; font-weight: 700; color: var(--cbm-text); margin-bottom: 0.5rem;">No Notifications in This Filter</h3>
                <p style="color: var(--cbm-text-sub); font-size: 0.875rem;">All notifications have been read or no alerts match the selected filter.</p>
            </div>
        @endforelse
    </div>

    @if($notifications->hasPages())
        <div style="margin-top: 2rem;">
            {{ $notifications->links() }}
        </div>
    @endif
</div>
