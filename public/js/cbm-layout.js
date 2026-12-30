(function () {
    if (window.__cbmLayoutBound) {
        return;
    }
    window.__cbmLayoutBound = true;

    // Universal Adaptive Popup (Desktop: Hover + optional click-pin; Mobile/Touch: Tap Bottom Sheet)
    if (!window.__cbmAdaptivePopupRegistered) {
        window.__cbmAdaptivePopupRegistered = true;
        window.cbmAdaptivePopup = function (opts) {
            opts = opts || {};
            var closeTimer = null;
            return {
                open: false,
                pinned: false,
                isMobileSheet: false,
                popStyle: '',
                isHoverDevice() {
                    return !!(window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches);
                },
                positionPopup() {
                    if (!this.isHoverDevice()) {
                        this.isMobileSheet = true;
                        this.popStyle = '';
                        return;
                    }
                    this.isMobileSheet = false;
                    var trigger = this.$refs.trigger || this.$el;
                    if (!trigger) return;
                    var rect = trigger.getBoundingClientRect();
                    var maxW = Math.min(opts.maxWidth || 360, window.innerWidth - 24);
                    var left = Math.max(12, Math.min(rect.left, window.innerWidth - maxW - 12));
                    var preferAbove = rect.top > 240;
                    var top = preferAbove
                        ? Math.max(12, rect.top - 8)
                        : Math.min(window.innerHeight - 24, rect.bottom + 8);
                    var transform = preferAbove ? 'translateY(-100%)' : 'none';
                    this.popStyle = 'position:fixed;z-index:9999;left:' + Math.round(left) + 'px;top:' + Math.round(top) + 'px;width:' + Math.round(maxW) + 'px;transform:' + transform + ';';
                },
                onEnter() {
                    if (!this.isHoverDevice()) return;
                    clearTimeout(closeTimer);
                    this.positionPopup();
                    this.open = true;
                },
                onLeave() {
                    if (!this.isHoverDevice() || this.pinned) return;
                    var self = this;
                    clearTimeout(closeTimer);
                    closeTimer = setTimeout(function () {
                        self.open = false;
                    }, 140);
                },
                onPanelEnter() {
                    if (!this.isHoverDevice()) return;
                    clearTimeout(closeTimer);
                },
                onPanelLeave() {
                    if (!this.isHoverDevice() || this.pinned) return;
                    this.onLeave();
                },
                onTap(ev) {
                    if (this.isHoverDevice()) {
                        if (opts.clickPins) {
                            this.pinned = !this.pinned;
                            this.open = this.pinned;
                            if (this.open) this.positionPopup();
                        }
                        return;
                    }
                    if (ev && typeof ev.stopPropagation === 'function') ev.stopPropagation();
                    this.open = !this.open;
                    if (this.open) this.positionPopup();
                },
                close() {
                    clearTimeout(closeTimer);
                    this.open = false;
                    this.pinned = false;
                }
            };
        };

        document.addEventListener('alpine:init', function () {
            if (window.Alpine && typeof window.Alpine.data === 'function') {
                window.Alpine.data('cbmAdaptivePopup', window.cbmAdaptivePopup);
            }
        });
        if (window.Alpine && typeof window.Alpine.data === 'function') {
            window.Alpine.data('cbmAdaptivePopup', window.cbmAdaptivePopup);
        }
    }

    function eachCbmChart(callback) {
        var source = window.cbmCharts;
        if (!source) {
            return;
        }
        var list = Array.isArray(source) ? source : Object.values(source);
        list.forEach(function (chart) {
            if (!chart) {
                return;
            }
            if (chart.canvas && !chart.canvas.isConnected) {
                return;
            }
            try {
                callback(chart);
            } catch (e) {}
        });
    }

    var themeSwitchRaf = null;

    function popThemeIcon(el) {
        if (!el) return;
        el.classList.remove('cbm-theme-icon-pop');
        void el.offsetWidth;
        el.classList.add('cbm-theme-icon-pop');
    }

    function applyTheme(theme, animateIcon) {
        var root = document.documentElement;
        var sun  = document.getElementById('cbm-app-sun');
        var moon = document.getElementById('cbm-app-moon');

        var wantLight = theme === 'light';
        var isCurrentlyLight = root.classList.contains('cbm-light');
        var sunAlreadySynced = !sun || (sun.style.display === (wantLight ? 'none' : 'block'));
        var moonAlreadySynced = !moon || (moon.style.display === (wantLight ? 'block' : 'none'));
        if (!animateIcon && isCurrentlyLight === wantLight && sunAlreadySynced && moonAlreadySynced) {
            return;
        }

        if (themeSwitchRaf) {
            cancelAnimationFrame(themeSwitchRaf);
            themeSwitchRaf = null;
        }

        // Instant zero-delay flip: freeze transitions for 1 synchronous paint frame
        root.classList.add('cbm-theme-switching');

        if (theme === 'light') {
            root.classList.add('cbm-light');
            if (sun)  sun.style.display  = 'none';
            if (moon) moon.style.display = 'block';
        } else {
            root.classList.remove('cbm-light');
            if (sun)  sun.style.display  = 'block';
            if (moon) moon.style.display = 'none';
        }

        // Force immediate style/paint commit before re-enabling hover transitions
        void root.offsetHeight;

        themeSwitchRaf = requestAnimationFrame(function () {
            root.classList.remove('cbm-theme-switching');
            themeSwitchRaf = null;
            if (animateIcon) {
                popThemeIcon(theme === 'light' ? moon : sun);
            }
        });

        var isLight = theme === 'light';
        var muted = isLight ? '#475569' : '#94a3b8';
        var gridColor = isLight ? 'rgba(203,213,225,.5)' : 'rgba(148,163,184,.18)';

        eachCbmChart(function (c) {
            if (c.options && c.options.scales) {
                Object.values(c.options.scales).forEach(function (scale) {
                    if (scale.ticks) scale.ticks.color = muted;
                    if (scale.grid) scale.grid.color = gridColor;
                });
            }
            if (c.options && c.options.plugins && c.options.plugins.legend && c.options.plugins.legend.labels) {
                c.options.plugins.legend.labels.color = muted;
            }
            if (typeof c.update === 'function') {
                c.update('none');
            }
        });

        try {
            window.dispatchEvent(new CustomEvent('cbm-theme-changed', { detail: { theme: theme } }));
        } catch (e) {}
    }

    function syncThemeFromStorage() {
        var saved = null;
        try {
            saved = localStorage.getItem('cbm-theme');
        } catch (e) {}

        if (saved) {
            applyTheme(saved, false);
        } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) {
            applyTheme('light', false);
        } else {
            applyTheme('dark', false);
        }
    }

    function syncSidebarCollapsedState() {
        var collapsed = false;
        try {
            collapsed = localStorage.getItem('cbm-sidebar-collapsed') === 'true' && window.innerWidth >= 1024;
        } catch (e) {}
        document.documentElement.classList.toggle('cbm-sidebar-collapsed', collapsed);
        if (document.body) {
            document.body.classList.toggle('cbm-sidebar-collapsed', collapsed);
        }
    }

    syncThemeFromStorage();
    syncSidebarCollapsedState();

    window.cbmToggleTheme = function () {
        var isLight = document.documentElement.classList.contains('cbm-light');
        var next = isLight ? 'dark' : 'light';
        try {
            localStorage.setItem('cbm-theme', next);
        } catch (e) {}
        applyTheme(next, true);
        if (window.cbmInitCharts) {
            requestAnimationFrame(function () { window.cbmInitCharts(); });
        }
    };

    // Animated SVG Approval Checkmark Overlay Controller
    var approveHideTimer = null;
    var approveCleanTimer = null;

    window.cbmShowApprovedAnim = function (title, message, durationMs) {
        var el = document.getElementById('cbm-approve-anim');
        if (!el) return;

        var titleEl = document.getElementById('cbm-approve-title');
        var msgEl = document.getElementById('cbm-approve-msg');
        var dur = typeof durationMs === 'number' && durationMs >= 1200 ? durationMs : 2600;

        clearTimeout(approveHideTimer);
        clearTimeout(approveCleanTimer);

        if (titleEl) {
            titleEl.textContent = title || 'Approved';
        }
        if (msgEl) {
            msgEl.textContent = message || '';
            msgEl.style.display = message ? 'block' : 'none';
        }

        el.style.setProperty('--cbm-approve-dur', dur + 'ms');
        el.classList.remove('is-visible', 'is-leaving');

        // Clone SVG icon wrapper & progress bar so stroke animations replay cleanly every time
        var iconWrap = el.querySelector('.cbm-approve-icon-wrap');
        if (iconWrap && iconWrap.parentNode) {
            var clonedIcon = iconWrap.cloneNode(true);
            iconWrap.parentNode.replaceChild(clonedIcon, iconWrap);
        }
        var bar = el.querySelector('.cbm-approve-bar');
        if (bar && bar.parentNode) {
            var clonedBar = bar.cloneNode(true);
            bar.parentNode.replaceChild(clonedBar, bar);
        }

        void el.offsetWidth;
        el.classList.add('is-visible');

        approveHideTimer = setTimeout(function () {
            el.classList.remove('is-visible');
            el.classList.add('is-leaving');
            approveCleanTimer = setTimeout(function () {
                el.classList.remove('is-leaving');
            }, 260);
        }, dur);
    };

    window.cbmOpenSidebar = function () {
        var sidebar = document.getElementById('cbm-sidebar');
        if (sidebar) sidebar.classList.add('cbm-open');
        if (document.body) document.body.classList.add('cbm-sidebar-open');
        var overlay = document.getElementById('cbm-overlay');
        if (overlay) {
            overlay.style.display = 'block';
            requestAnimationFrame(function () { overlay.classList.add('cbm-visible'); });
        }
    };

    window.cbmCloseSidebar = function () {
        var sidebar = document.getElementById('cbm-sidebar');
        if (sidebar) sidebar.classList.remove('cbm-open');
        if (document.body) document.body.classList.remove('cbm-sidebar-open');
        var overlay = document.getElementById('cbm-overlay');
        if (overlay) {
            overlay.classList.remove('cbm-visible');
            setTimeout(function () { overlay.style.display = 'none'; }, 300);
        }
    };

    // Keep drawer/sidebar state clean across orientation & viewport switches (mobile <-> tablet <-> desktop)
    var resizeTimer = null;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            if (window.innerWidth >= 1024) {
                window.cbmCloseSidebar();
            } else if (window.innerWidth < 768) {
                scheduleMobileTableEnhance();
            }
            syncSidebarCollapsedState();
            eachCbmChart(function (c) {
                if (typeof c.resize === 'function') {
                    c.resize();
                }
            });
        }, 120);
    }, { passive: true });

    // ESC closes mobile sidebar drawer cleanly
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && window.innerWidth < 1024) {
            var sidebar = document.getElementById('cbm-sidebar');
            if (sidebar && sidebar.classList.contains('cbm-open')) {
                window.cbmCloseSidebar();
            }
        }
    });

    window.cbmToggleSidebar = function () {
        var isMobile = window.innerWidth < 1024;
        if (isMobile) {
            var sidebar = document.getElementById('cbm-sidebar');
            var isOpen = sidebar && sidebar.classList.contains('cbm-open');
            if (isOpen) {
                window.cbmCloseSidebar();
            } else {
                window.cbmOpenSidebar();
            }
        } else {
            var isCollapsed = document.documentElement.classList.toggle('cbm-sidebar-collapsed');
            if (document.body) {
                document.body.classList.toggle('cbm-sidebar-collapsed', isCollapsed);
            }
            try {
                localStorage.setItem('cbm-sidebar-collapsed', isCollapsed ? 'true' : 'false');
            } catch (e) {}

            if (window.cbmCharts) {
                setTimeout(function () {
                    eachCbmChart(function (c) {
                        if (typeof c.resize === 'function') {
                            c.resize();
                        }
                    });
                }, 320);
            }
        }
    };

    // Keyboard shortcut: [ or Ctrl+B to toggle sidebar
    document.addEventListener('keydown', function (e) {
        if (e.target && (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName) || e.target.isContentEditable)) {
            return;
        }
        if (e.key === '[' || ((e.ctrlKey || e.metaKey) && (e.key === 'b' || e.key === 'B'))) {
            e.preventDefault();
            window.cbmToggleSidebar();
        }
    });

    // Sidebar scroll persistence across Livewire navigation
    function getSidebarNav() {
        return document.querySelector('.cbm-sidebar-nav');
    }

    function saveSidebarScroll() {
        var nav = getSidebarNav();
        if (nav) {
            try {
                sessionStorage.setItem('cbm-sidebar-scroll', nav.scrollTop);
            } catch (e) {}
        }
    }

    function restoreSidebarScroll() {
        var nav = getSidebarNav();
        if (!nav) return;
        var saved = null;
        try {
            saved = sessionStorage.getItem('cbm-sidebar-scroll');
        } catch (e) {}
        if (saved !== null) {
            var top = parseInt(saved, 10);
            nav.scrollTop = top;
            requestAnimationFrame(function () {
                nav.scrollTop = top;
            });
        } else {
            var active = nav.querySelector('.cbm-nav-item.cbm-active');
            if (active) {
                active.scrollIntoView({ block: 'nearest' });
            }
        }
    }

    document.addEventListener('scroll', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('cbm-sidebar-nav')) {
            try {
                sessionStorage.setItem('cbm-sidebar-scroll', e.target.scrollTop);
            } catch (err) {}
        }
    }, { capture: true, passive: true });

    // Global Skeleton Mask Controller (Livewire full-page navigation only; never blocks AJAX/lazy loads)
    var skelTimer = null;
    var skelSafetyTimer = null;

    function showPageSkeleton(delayMs) {
        clearTimeout(skelTimer);
        clearTimeout(skelSafetyTimer);
        skelTimer = setTimeout(function () {
            var el = document.getElementById('cbm-page-skeleton');
            if (el) {
                el.classList.add('is-active');
                skelSafetyTimer = setTimeout(hidePageSkeleton, 4500);
            }
        }, typeof delayMs === 'number' ? delayMs : 220);
    }

    function hidePageSkeleton() {
        clearTimeout(skelTimer);
        clearTimeout(skelSafetyTimer);
        var el = document.getElementById('cbm-page-skeleton');
        if (el) {
            el.classList.remove('is-active');
        }
    }

    document.addEventListener('livewire:navigate', function () {
        showPageSkeleton(220);
    });

    document.addEventListener('livewire:navigating', function (event) {
        saveSidebarScroll();
        window.cbmCharts = null;
        showPageSkeleton(220);

        if (event && event.detail && typeof event.detail.onSwap === 'function') {
            event.detail.onSwap(function () {
                syncThemeFromStorage();
                syncSidebarCollapsedState();
            });
        }
    });

    // Lightweight Scroll Reveal (never hides above-the-fold elements)
    var revealObserver = null;
    var revealSafetyTimer = null;

    function revealAllPending() {
        var pending = document.querySelectorAll('.cbm-reveal-pending');
        pending.forEach(function (el) {
            el.classList.remove('cbm-reveal-pending');
            el.classList.add('cbm-reveal-visible');
            el.setAttribute('data-cbm-revealed', '1');
        });
    }

    function initScrollReveal() {
        var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced || typeof window.IntersectionObserver !== 'function') {
            return;
        }

        if (revealObserver) {
            revealObserver.disconnect();
        }
        clearTimeout(revealSafetyTimer);

        var targets = document.querySelectorAll('.cbm-kpi-card, .mod-card, .la-stat, .la-sta-panel, [data-reveal]');
        var foldY = window.innerHeight * 0.96;
        var pendingCount = 0;

        revealObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    var el = entry.target;
                    el.classList.remove('cbm-reveal-pending');
                    el.classList.add('cbm-reveal-visible');
                    el.setAttribute('data-cbm-revealed', '1');
                    revealObserver.unobserve(el);
                }
            });
        }, { threshold: 0.04, rootMargin: '0px 0px -20px 0px' });

        targets.forEach(function (el) {
            if (el.getAttribute('data-cbm-revealed') === '1') {
                return;
            }
            var rect = el.getBoundingClientRect();
            if (rect.top > foldY && rect.height > 0) {
                el.classList.add('cbm-reveal-pending');
                revealObserver.observe(el);
                pendingCount++;
            } else {
                el.setAttribute('data-cbm-revealed', '1');
            }
        });

        if (pendingCount > 0) {
            revealSafetyTimer = setTimeout(revealAllPending, 1800);
        }
    }

    document.addEventListener('livewire:navigated', function () {
        hidePageSkeleton();
        syncThemeFromStorage();
        syncSidebarCollapsedState();
        if (window.innerWidth < 1024) {
            window.cbmCloseSidebar();
        }
        restoreSidebarScroll();
        requestAnimationFrame(initScrollReveal);
    });

    window.addEventListener('beforeunload', saveSidebarScroll);

    document.addEventListener('click', function (e) {
        if (e.target && e.target.closest && e.target.closest('.cbm-sidebar-nav')) {
            saveSidebarScroll();
        }
    }, { capture: true, passive: true });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            syncThemeFromStorage();
            syncSidebarCollapsedState();
            restoreSidebarScroll();
            initScrollReveal();
        });
    } else {
        restoreSidebarScroll();
        initScrollReveal();
    }

    function bindLivewireAlerts() {
        if (window.__cbmLivewireAlertsBound || typeof window.Livewire === 'undefined') {
            return;
        }
        window.__cbmLivewireAlertsBound = true;

        Livewire.on('cbm-approved', function (event) {
            const data = Array.isArray(event) ? event[0] : event;
            const title = (data && data.title) || 'Approved';
            const message = (data && (data.message || data.text)) || '';
            const timer = (data && data.timer) || 2600;
            if (typeof window.cbmShowApprovedAnim === 'function') {
                window.cbmShowApprovedAnim(title, message, timer);
            }
        });

        Livewire.on('notify', function (event) {
            const data = Array.isArray(event) ? event[0] : event;
            const icon = (data && data.icon) || 'success';
            const text = (data && (data.title || data.message)) || 'Berhasil';
            const isApprovalMsg = icon === 'success'
                && /(approv|disetujui|setujui|di-acc|\bacc\b|diterima|dikonfirmasi|divalidasi)/i.test(text)
                && !/(ditolak|reject|dibatalkan|cancel|menunggu\s+acc)/i.test(text);

            if (isApprovalMsg && typeof window.cbmShowApprovedAnim === 'function') {
                window.cbmShowApprovedAnim((data && data.approvedTitle) || 'Approved', text, (data && data.timer) || 2600);
                return;
            }

            if (!window.Swal) {
                return;
            }
            const isLight = document.documentElement.classList.contains('cbm-light');
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: (data && data.timer) || 3000,
                timerProgressBar: true,
                background: isLight ? '#FFFFFF' : '#1E2238',
                color: isLight ? '#1E2238' : '#F1F3FA',
                didOpen: function (toast) {
                    toast.onmouseenter = Swal.stopTimer;
                    toast.onmouseleave = Swal.resumeTimer;
                },
            });

            Toast.fire({
                icon: icon,
                title: text,
            });
        });

        Livewire.on('swal:modal', function (event) {
            const data = Array.isArray(event) ? event[0] : event;
            if (window.Swal) {
                const isLight = document.documentElement.classList.contains('cbm-light');
                Swal.fire({
                    icon: (data && data.icon) || 'info',
                    title: (data && data.title) || '',
                    text: (data && (data.text || data.message)) || '',
                    confirmButtonText: (data && data.confirmButtonText) || 'Mengerti',
                    confirmButtonColor: isLight ? '#252943' : '#3A56F0',
                    background: isLight ? '#FFFFFF' : '#1E2238',
                    color: isLight ? '#1E2238' : '#F1F3FA',
                });
            }
        });

        Livewire.on('swal:error', function (event) {
            const data = Array.isArray(event) ? event[0] : event;
            if (window.Swal) {
                const isLight = document.documentElement.classList.contains('cbm-light');
                Swal.fire({
                    icon: 'error',
                    title: (data && data.title) || 'Error',
                    text: (data && (data.text || data.message)) || '',
                    confirmButtonText: 'Tutup',
                    confirmButtonColor: '#DC2626',
                    background: isLight ? '#FFFFFF' : '#1E2238',
                    color: isLight ? '#1E2238' : '#F1F3FA',
                });
            }
        });
    }

    document.addEventListener('livewire:initialized', bindLivewireAlerts);
    bindLivewireAlerts();

    function extractLivewireErrorMessage(status, body) {
        var parsedMessage = '';
        if (typeof body === 'string' && body.trim() !== '') {
            try {
                var parsed = JSON.parse(body);
                if (parsed && typeof parsed.message === 'string' && parsed.message.trim() !== '') {
                    parsedMessage = parsed.message.trim();
                }
            } catch (e) {}
        }

        if (status === 403) {
            return parsedMessage || 'Anda tidak memiliki izin untuk melakukan aksi ini.';
        }
        if (status === 413) {
            return 'Ukuran file atau permintaan melebihi batas maksimal server (413).';
        }
        if (status === 422) {
            return parsedMessage || 'Data atau file yang dikirim tidak valid (422).';
        }
        if (status === 429) {
            return 'Terlalu banyak permintaan dalam waktu singkat. Silakan tunggu sebentar lalu coba lagi.';
        }
        if (status >= 500) {
            return 'Terjadi kesalahan pada server (HTTP ' + status + '). Silakan muat ulang halaman atau hubungi administrator.';
        }

        return parsedMessage || ('Permintaan gagal diproses (HTTP ' + status + ').');
    }

    function handleLivewireHttpError(status, body, preventDefault) {
        if (typeof preventDefault === 'function') {
            preventDefault();
        }

        var staleDialog = document.getElementById('livewire-error');
        if (staleDialog) {
            try {
                if (typeof staleDialog.close === 'function') {
                    staleDialog.close();
                }
            } catch (e) {}
            staleDialog.remove();
            document.body.style.overflow = '';
        }

        var isLight = document.documentElement.classList.contains('cbm-light');

        if (status === 419) {
            if (window.__cbmSessionExpiredPrompted) {
                return;
            }
            window.__cbmSessionExpiredPrompted = true;

            if (window.Swal) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Sesi Halaman Berakhir',
                    text: 'Halaman perlu dimuat ulang agar token keamanan tetap valid.',
                    showCancelButton: true,
                    confirmButtonText: 'Muat Ulang',
                    cancelButtonText: 'Tutup',
                    confirmButtonColor: isLight ? '#252943' : '#3A56F0',
                    background: isLight ? '#FFFFFF' : '#1E2238',
                    color: isLight ? '#1E2238' : '#F1F3FA',
                }).then(function (res) {
                    if (res && res.isConfirmed) {
                        window.location.reload();
                    } else {
                        window.__cbmSessionExpiredPrompted = false;
                    }
                });
            } else if (window.confirm('Sesi halaman telah berakhir. Muat ulang halaman sekarang?')) {
                window.location.reload();
            } else {
                window.__cbmSessionExpiredPrompted = false;
            }
            return;
        }

        var msg = extractLivewireErrorMessage(status, body);
        if (window.Swal) {
            Swal.fire({
                icon: 'error',
                title: 'Gagal Memproses Permintaan',
                text: msg,
                confirmButtonText: 'Tutup',
                confirmButtonColor: '#DC2626',
                background: isLight ? '#FFFFFF' : '#1E2238',
                color: isLight ? '#1E2238' : '#F1F3FA',
            });
        } else {
            window.alert(msg);
        }
    }

    function bindLivewireErrorInterceptor() {
        if (window.__cbmLivewireErrorBound || typeof window.Livewire === 'undefined') {
            return;
        }
        window.__cbmLivewireErrorBound = true;

        var lastUserInteractionAt = 0;
        var lastTriggerEl = null;
        var lastTriggerAt = 0;
        var inFlightUserRequests = 0;
        var showBarTimer = null;
        var hideBarTimer = null;
        var progressBar = null;

        function ensureProgressBar() {
            if (progressBar && progressBar.isConnected) {
                return progressBar;
            }
            var existing = document.getElementById('cbm-livewire-bar');
            if (existing) {
                progressBar = existing;
                return progressBar;
            }
            if (!document.body) {
                return null;
            }
            var bar = document.createElement('div');
            bar.id = 'cbm-livewire-bar';
            bar.setAttribute('aria-hidden', 'true');
            document.body.appendChild(bar);
            progressBar = bar;
            return bar;
        }

        function startProgressBar() {
            var bar = ensureProgressBar();
            if (!bar) {
                return;
            }
            clearTimeout(hideBarTimer);
            if (bar.classList.contains('is-active')) {
                return;
            }
            clearTimeout(showBarTimer);
            showBarTimer = setTimeout(function () {
                if (inFlightUserRequests > 0) {
                    bar.classList.remove('is-done');
                    bar.classList.add('is-active');
                }
            }, 90);
        }

        function finishProgressBar() {
            clearTimeout(showBarTimer);
            var bar = ensureProgressBar();
            if (!bar) {
                return;
            }
            if (bar.classList.contains('is-active')) {
                bar.classList.remove('is-active');
                bar.classList.add('is-done');
                clearTimeout(hideBarTimer);
                hideBarTimer = setTimeout(function () {
                    bar.classList.remove('is-done');
                }, 180);
            } else {
                bar.classList.remove('is-done');
            }
        }

        function clearAllPending() {
            inFlightUserRequests = 0;
            lastTriggerEl = null;
            clearTimeout(showBarTimer);
            clearTimeout(hideBarTimer);
            var nodes = document.querySelectorAll('[data-cbm-pending="1"]');
            for (var i = 0; i < nodes.length; i++) {
                nodes[i].removeAttribute('data-cbm-pending');
                nodes[i].removeAttribute('aria-busy');
            }
            if (progressBar) {
                progressBar.classList.remove('is-active', 'is-done');
            }
        }

        function hasAttrPrefix(el, prefix) {
            if (!el || !el.attributes) {
                return false;
            }
            for (var i = 0; i < el.attributes.length; i++) {
                var name = el.attributes[i].name;
                if (name === prefix || name.indexOf(prefix + '.') === 0) {
                    return true;
                }
            }
            return false;
        }

        function findWireTrigger(target) {
            if (!target || !target.closest) {
                return null;
            }
            var node = target;
            while (node && node !== document.body && node !== document.documentElement) {
                if (node.nodeType === 1) {
                    if (
                        node.disabled ||
                        node.getAttribute('aria-disabled') === 'true' ||
                        node.hasAttribute('data-cbm-no-busy') ||
                        hasAttrPrefix(node, 'wire:confirm')
                    ) {
                        return null;
                    }
                    if (hasAttrPrefix(node, 'wire:click')) {
                        return node;
                    }
                    var tag = (node.tagName || '').toUpperCase();
                    if (tag === 'BUTTON' && (node.getAttribute('type') || 'submit').toLowerCase() === 'submit') {
                        var form = node.closest('form');
                        if (form && hasAttrPrefix(form, 'wire:submit')) {
                            return node;
                        }
                    }
                }
                node = node.parentNode;
            }
            return null;
        }

        function bindActivityListeners() {
            if (window.__cbmLivewireActivityBound) {
                return;
            }
            window.__cbmLivewireActivityBound = true;

            var markInteraction = function () {
                lastUserInteractionAt = Date.now();
            };
            document.addEventListener('change', markInteraction, { capture: true, passive: true });
            document.addEventListener('input', markInteraction, { capture: true, passive: true });
            document.addEventListener('keydown', markInteraction, { capture: true, passive: true });
            document.addEventListener('click', function (e) {
                lastUserInteractionAt = Date.now();
                var trigger = findWireTrigger(e.target);
                if (trigger) {
                    lastTriggerEl = trigger;
                    lastTriggerAt = Date.now();
                } else {
                    lastTriggerEl = null;
                }
            }, { capture: true, passive: true });
            document.addEventListener('submit', function (e) {
                lastUserInteractionAt = Date.now();
                var submitter = e.submitter || (e.target && e.target.querySelector ? e.target.querySelector('button[type="submit"]') : null);
                if (submitter && e.target && hasAttrPrefix(e.target, 'wire:submit') && !submitter.hasAttribute('data-cbm-no-busy') && !submitter.disabled) {
                    lastTriggerEl = submitter;
                    lastTriggerAt = Date.now();
                }
            }, { capture: true, passive: true });
            document.addEventListener('livewire:navigated', clearAllPending);
        }

        function beginRequestTracker() {
            var isUserInitiated = (Date.now() - lastUserInteractionAt) < 1200;
            var pendingEl = null;
            var failsafeTimer = null;
            var finished = false;

            if (isUserInitiated) {
                inFlightUserRequests++;
                startProgressBar();
            }

            if (
                lastTriggerEl &&
                lastTriggerEl.isConnected &&
                (Date.now() - lastTriggerAt) < 400 &&
                lastTriggerEl.getAttribute('data-cbm-pending') !== '1'
            ) {
                pendingEl = lastTriggerEl;
                lastTriggerEl = null;
                pendingEl.setAttribute('data-cbm-pending', '1');
                pendingEl.setAttribute('aria-busy', 'true');
            }

            var finish = function () {
                if (finished) {
                    return;
                }
                finished = true;
                clearTimeout(failsafeTimer);
                if (pendingEl && pendingEl.isConnected) {
                    pendingEl.removeAttribute('data-cbm-pending');
                    pendingEl.removeAttribute('aria-busy');
                }
                pendingEl = null;
                if (isUserInitiated) {
                    inFlightUserRequests = Math.max(0, inFlightUserRequests - 1);
                    if (inFlightUserRequests === 0) {
                        finishProgressBar();
                    }
                }
            };

            failsafeTimer = setTimeout(finish, 15000);

            return finish;
        }

        bindActivityListeners();

        if (typeof window.Livewire.interceptRequest === 'function') {
            window.Livewire.interceptRequest(function ({ onSend, onCancel, onFailure, onError, onFinish }) {
                var finish = null;
                if (typeof onSend === 'function') {
                    onSend(function () {
                        if (!finish) {
                            finish = beginRequestTracker();
                        }
                    });
                }
                if (typeof onFinish === 'function') {
                    onFinish(function () {
                        if (finish) {
                            finish();
                        }
                    });
                }
                if (typeof onCancel === 'function') {
                    onCancel(function () {
                        if (finish) {
                            finish();
                        }
                    });
                }
                if (typeof onFailure === 'function') {
                    onFailure(function () {
                        if (finish) {
                            finish();
                        }
                    });
                }
                if (typeof onError === 'function') {
                    onError(function ({ response, body, preventDefault }) {
                        if (finish) {
                            finish();
                        }
                        if (response && response.aborted) {
                            return;
                        }
                        var status = response && typeof response.status === 'number' ? response.status : 500;
                        handleLivewireHttpError(status, body, preventDefault);
                    });
                }
            });
        } else if (typeof window.Livewire.hook === 'function') {
            window.Livewire.hook('request', function ({ succeed, fail }) {
                var finish = beginRequestTracker();
                if (typeof succeed === 'function') {
                    succeed(function () {
                        finish();
                    });
                }
                if (typeof fail === 'function') {
                    fail(function ({ status, content, preventDefault }) {
                        finish();
                        handleLivewireHttpError(typeof status === 'number' ? status : 500, content, preventDefault);
                    });
                }
            });
        }
    }

    document.addEventListener('livewire:initialized', bindLivewireErrorInterceptor);
    bindLivewireErrorInterceptor();

    window.cbmChunkUploader = window.cbmChunkUploader || function (config) {
        return {
            uploading: false,
            progress: 0,
            ready: false,
            readyName: '',
            uploadError: '',
            async syncWireProps(wire, tokenVal, nameVal) {
                await wire.set(config.tokenProp, tokenVal);
                if (config.nameProp) {
                    await wire.set(config.nameProp, nameVal);
                }
            },
            async handleFileChange(event, wire) {
                var input = event && event.target ? event.target : null;
                var file = input && input.files ? input.files[0] : null;
                var hadReady = this.ready;
                this.uploadError = '';
                this.ready = false;
                this.readyName = '';
                this.progress = 0;

                if (!file) {
                    if (hadReady) {
                        try {
                            await this.syncWireProps(wire, '', '');
                        } catch (clearErr) {}
                    }
                    return;
                }

                var ext = (file.name.split('.').pop() || '').toLowerCase();
                if (['xlsx', 'xls', 'xlsm', 'csv'].indexOf(ext) === -1) {
                    this.uploadError = 'Format file harus xlsx, xls, xlsm, atau csv.';
                    input.value = '';
                    return;
                }

                var maxBytes = 55 * 1024 * 1024;
                if (file.size > maxBytes) {
                    this.uploadError = 'Ukuran file melebihi batas maksimal 55 MB.';
                    input.value = '';
                    return;
                }

                var chunkSize = 750 * 1024;
                var totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
                var uploadId = (window.crypto && typeof window.crypto.randomUUID === 'function')
                    ? window.crypto.randomUUID()
                    : ('chk-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12));

                this.uploading = true;
                if (hadReady) {
                    try {
                        await this.syncWireProps(wire, '', '');
                    } catch (resetErr) {}
                }

                try {
                    var finalResult = null;
                    for (var idx = 0; idx < totalChunks; idx++) {
                        var start = idx * chunkSize;
                        var end = Math.min(file.size, start + chunkSize);
                        var blob = file.slice(start, end);

                        var formData = new FormData();
                        formData.append('upload_id', uploadId);
                        formData.append('chunk_index', String(idx));
                        formData.append('total_chunks', String(totalChunks));
                        formData.append('filename', file.name);
                        formData.append('chunk', blob, file.name);

                        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
                        var csrf = (csrfMeta && csrfMeta.getAttribute('content')) ? csrfMeta.getAttribute('content') : (config.csrfToken || '');

                        var response = await fetch(config.uploadUrl, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrf,
                                'Accept': 'application/json',
                            },
                            credentials: 'same-origin',
                            body: formData,
                        });

                        var payload = null;
                        try {
                            payload = await response.json();
                        } catch (parseErr) {
                            payload = null;
                        }

                        if (!response.ok) {
                            var msg = (payload && payload.message)
                                ? payload.message
                                : ('Gagal mengunggah potongan file ke server HTTP ' + response.status);
                            throw new Error(msg);
                        }

                        this.progress = Math.round(((idx + 1) / totalChunks) * 100);
                        finalResult = payload;
                    }

                    if (!finalResult || !finalResult.done || !finalResult.token) {
                        throw new Error('Server belum menyelesaikan penggabungan file unggahan.');
                    }

                    await this.syncWireProps(wire, finalResult.token, finalResult.filename || file.name);
                    this.ready = true;
                    this.readyName = finalResult.filename || file.name;
                } catch (err) {
                    this.uploadError = (err && err.message) ? err.message : 'Gagal mengunggah file ke server.';
                    try {
                        await this.syncWireProps(wire, '', '');
                    } catch (rollbackErr) {}
                    input.value = '';
                } finally {
                    this.uploading = false;
                }
            },
            resetState() {
                this.uploading = false;
                this.progress = 0;
                this.ready = false;
                this.readyName = '';
                this.uploadError = '';
            },
        };
    };

    window.cbmDirectChunkUploader = window.cbmDirectChunkUploader || function (el) {
        return {
            uploadUrl: (el && el.dataset && el.dataset.uploadUrl) ? el.dataset.uploadUrl : '',
            csrfToken: (el && el.dataset && el.dataset.csrf) ? el.dataset.csrf : '',
            importMethod: (el && el.dataset && el.dataset.method) ? el.dataset.method : '',
            uploading: false,
            importing: false,
            importStatus: '',
            progress: 0,
            ready: false,
            readyName: '',
            chunkToken: '',
            uploadError: '',
            clearFileInput() {
                if (this.$refs && this.$refs.fileInput) {
                    this.$refs.fileInput.value = '';
                }
            },
            async handleFileChange(event) {
                var input = event && event.target ? event.target : null;
                var file = input && input.files ? input.files[0] : null;
                this.uploadError = '';
                this.ready = false;
                this.readyName = '';
                this.chunkToken = '';
                this.progress = 0;

                if (!file) {
                    return;
                }

                var ext = (file.name.split('.').pop() || '').toLowerCase();
                if (['xlsx', 'xls', 'xlsm', 'csv'].indexOf(ext) === -1) {
                    this.uploadError = 'Format file harus xlsx, xls, xlsm, atau csv.';
                    input.value = '';
                    return;
                }

                var maxBytes = 55 * 1024 * 1024;
                if (file.size > maxBytes) {
                    this.uploadError = 'Ukuran file melebihi batas maksimal 55 MB.';
                    input.value = '';
                    return;
                }

                var chunkSize = 750 * 1024;
                var totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
                var uploadId = (window.crypto && typeof window.crypto.randomUUID === 'function')
                    ? window.crypto.randomUUID()
                    : ('chk-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12));

                this.uploading = true;
                try {
                    var targetUrl = this.uploadUrl || (this.$root && this.$root.dataset && this.$root.dataset.uploadUrl) || '/uploads/chunk';
                    var finalResult = null;
                    for (var idx = 0; idx < totalChunks; idx++) {
                        var start = idx * chunkSize;
                        var end = Math.min(file.size, start + chunkSize);
                        var blob = file.slice(start, end);

                        var formData = new FormData();
                        formData.append('upload_id', uploadId);
                        formData.append('chunk_index', String(idx));
                        formData.append('total_chunks', String(totalChunks));
                        formData.append('filename', file.name);
                        formData.append('chunk', blob, file.name);

                        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
                        var csrf = (csrfMeta && csrfMeta.getAttribute('content'))
                            ? csrfMeta.getAttribute('content')
                            : (this.csrfToken || (this.$root && this.$root.dataset && this.$root.dataset.csrf) || '');

                        var response = await fetch(targetUrl, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrf,
                                'Accept': 'application/json',
                            },
                            credentials: 'same-origin',
                            body: formData,
                        });

                        var payload = null;
                        try {
                            payload = await response.json();
                        } catch (parseErr) {
                            payload = null;
                        }

                        if (!response.ok) {
                            var msg = (payload && payload.message)
                                ? payload.message
                                : ('Gagal mengunggah potongan file ke server HTTP ' + response.status);
                            throw new Error(msg);
                        }

                        this.progress = Math.round(((idx + 1) / totalChunks) * 100);
                        finalResult = payload;
                    }

                    if (!finalResult || !finalResult.done || !finalResult.token) {
                        throw new Error('Server belum menyelesaikan penggabungan file unggahan.');
                    }

                    this.chunkToken = finalResult.token;
                    this.readyName = finalResult.filename || file.name;
                    this.ready = true;
                } catch (err) {
                    this.uploadError = (err && err.message) ? err.message : 'Gagal mengunggah file ke server.';
                    this.chunkToken = '';
                    this.ready = false;
                    this.readyName = '';
                    input.value = '';
                } finally {
                    this.uploading = false;
                }
            },
            async submitImport(wire) {
                if (this.uploading || this.importing || !this.chunkToken || !this.importMethod) {
                    return;
                }
                this.uploadError = '';
                this.importing = true;
                this.importStatus = 'Memulai import...';
                try {
                    if (this.importMethod === 'importCbmExcel' && typeof wire.prepareCbmImport === 'function') {
                        this.importStatus = 'Membaca daftar sheet...';
                        var prep = await wire.prepareCbmImport(this.chunkToken, this.readyName);
                        if (!prep || prep.ok === false) {
                            throw new Error((prep && prep.error) ? prep.error : 'Gagal membaca file Excel CBM.');
                        }
                        var sheets = Array.isArray(prep.sheets) ? prep.sheets : [];
                        for (var i = 0; i < sheets.length; i++) {
                            this.importStatus = 'Sheet ' + (i + 1) + '/' + sheets.length + ': ' + sheets[i] + '...';
                            var step = await wire.processCbmImportSheet(this.chunkToken, i);
                            if (!step || step.ok === false) {
                                throw new Error((step && step.error) ? step.error : 'Gagal memproses sheet ' + sheets[i] + '.');
                            }
                        }
                        this.importStatus = 'Menyelesaikan import...';
                        await wire.finishCbmImport(this.chunkToken);
                    } else {
                        await wire[this.importMethod](this.chunkToken, this.readyName);
                    }
                    this.chunkToken = '';
                    this.ready = false;
                    this.readyName = '';
                    this.progress = 0;
                    this.clearFileInput();
                } catch (err) {
                    this.uploadError = (err && err.message) ? err.message : 'Gagal memproses import file ke database.';
                } finally {
                    this.importing = false;
                    this.importStatus = '';
                }
            },
        };
    };

    window.cbmRotationChunkUploader = window.cbmRotationChunkUploader || function (el) {
        return {
            chunkUrl: (el && el.dataset && el.dataset.chunkUrl) ? el.dataset.chunkUrl : '/uploads/chunk',
            importUrl: (el && el.dataset && el.dataset.importUrl) ? el.dataset.importUrl : '/import/aircraft-rotation',
            csrfToken: (el && el.dataset && el.dataset.csrf) ? el.dataset.csrf : '',
            uploading: false,
            importing: false,
            progress: 0,
            ready: false,
            readyName: '',
            chunkToken: '',
            uploadError: '',
            successMessage: '',
            statusText: '',
            init() {
                var self = this;
                window.addEventListener('pageshow', function () {
                    self.uploading = false;
                    self.importing = false;
                });
            },
            getCsrf() {
                var meta = document.querySelector('meta[name="csrf-token"]');
                if (meta && meta.getAttribute('content')) {
                    return meta.getAttribute('content');
                }
                return this.csrfToken || (this.$root && this.$root.dataset && this.$root.dataset.csrf) || '';
            },
            pickFile() {
                if (this.uploading || this.importing) {
                    return;
                }
                if (this.$refs && this.$refs.fileInput) {
                    this.$refs.fileInput.value = '';
                    this.$refs.fileInput.click();
                }
            },
            clearFileInput() {
                if (this.$refs && this.$refs.fileInput) {
                    this.$refs.fileInput.value = '';
                }
            },
            async detectExtensionAndName(file) {
                var rawName = (file && file.name) ? String(file.name) : '';
                var parts = rawName.split('.');
                var ext = parts.length > 1 ? (parts.pop() || '').toLowerCase() : '';
                var allowed = ['xlsx', 'xls', 'xlsm', 'csv', 'pdf'];
                if (allowed.indexOf(ext) !== -1) {
                    return { ext: ext, filename: rawName };
                }

                try {
                    var buf = await file.slice(0, 8).arrayBuffer();
                    var bytes = new Uint8Array(buf);
                    var detected = '';
                    if (bytes.length >= 5 && bytes[0] === 0x25 && bytes[1] === 0x50 && bytes[2] === 0x44 && bytes[3] === 0x46 && bytes[4] === 0x2D) {
                        detected = 'pdf';
                    } else if (bytes.length >= 4 && bytes[0] === 0x50 && bytes[1] === 0x4B && ((bytes[2] === 0x03 && bytes[3] === 0x04) || (bytes[2] === 0x05 && bytes[3] === 0x06))) {
                        detected = 'xlsx';
                    } else if (bytes.length >= 4 && bytes[0] === 0xD0 && bytes[1] === 0xCF && bytes[2] === 0x11 && bytes[3] === 0xE0) {
                        detected = 'xls';
                    }
                    if (detected !== '') {
                        var safeBase = (rawName || 'aircraft-rotation').replace(/\.+$/, '');
                        return { ext: detected, filename: safeBase + '.' + detected };
                    }
                } catch (sniffErr) {}

                return null;
            },
            friendlyStatusMessage(status, serverMsg) {
                if (status === 401 || status === 419) {
                    return 'Sesi atau token keamanan habis. Silakan muat ulang halaman lalu coba lagi.';
                }
                if (status === 403) {
                    return serverMsg || 'Anda tidak memiliki izin mengunggah file Aircraft Rotation.';
                }
                if (status === 413) {
                    return 'Ukuran file melebihi batas maksimal server (413).';
                }
                if (status === 422) {
                    return serverMsg || 'Format atau isi file rotasi tidak valid.';
                }
                if (status === 429) {
                    return 'Terlalu banyak percobaan unggah. Tunggu sebentar lalu coba lagi.';
                }
                if (status >= 500) {
                    return serverMsg || ('Terjadi gangguan pada server (HTTP ' + status + '). Silakan coba lagi.');
                }
                return serverMsg || ('Gagal mengunggah file (HTTP ' + status + ').');
            },
            async uploadChunkWithRetry(url, formData, csrf) {
                var delays = [800, 1600];
                for (var attempt = 0; attempt <= delays.length; attempt++) {
                    try {
                        var response = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrf,
                                'Accept': 'application/json',
                            },
                            credentials: 'same-origin',
                            body: formData,
                        });
                        if ((response.status === 502 || response.status === 503 || response.status === 504) && attempt < delays.length) {
                            await new Promise(function (resolve) { setTimeout(resolve, delays[attempt]); });
                            continue;
                        }
                        return response;
                    } catch (err) {
                        if (attempt < delays.length && err && err.name === 'TypeError') {
                            await new Promise(function (resolve) { setTimeout(resolve, delays[attempt]); });
                            continue;
                        }
                        throw err;
                    }
                }
            },
            async handleFileChange(event) {
                var input = event && event.target ? event.target : null;
                var file = input && input.files ? input.files[0] : null;
                this.uploadError = '';
                this.successMessage = '';
                this.ready = false;
                this.readyName = '';
                this.chunkToken = '';
                this.progress = 0;
                this.statusText = '';

                if (!file) {
                    return;
                }

                var detected = await this.detectExtensionAndName(file);
                if (!detected) {
                    this.uploadError = 'Format file tidak didukung. Pilih file Excel (.xlsx, .xls, .xlsm), .csv, atau .pdf.';
                    if (input) {
                        input.value = '';
                    }
                    return;
                }

                var maxBytes = 55 * 1024 * 1024;
                if (file.size > maxBytes) {
                    this.uploadError = 'Ukuran file melebihi batas maksimal 55 MB.';
                    if (input) {
                        input.value = '';
                    }
                    return;
                }

                var chunkSize = 750 * 1024;
                var totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
                var uploadId = (window.crypto && typeof window.crypto.randomUUID === 'function')
                    ? window.crypto.randomUUID()
                    : ('rot-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12));

                this.uploading = true;
                this.statusText = 'Mengunggah ke server...';
                try {
                    var targetUrl = this.chunkUrl || (this.$root && this.$root.dataset && this.$root.dataset.chunkUrl) || '/uploads/chunk';
                    var finalResult = null;
                    for (var idx = 0; idx < totalChunks; idx++) {
                        var start = idx * chunkSize;
                        var end = Math.min(file.size, start + chunkSize);
                        var blob = file.slice(start, end);

                        var formData = new FormData();
                        formData.append('scope', 'rotation');
                        formData.append('upload_id', uploadId);
                        formData.append('chunk_index', String(idx));
                        formData.append('total_chunks', String(totalChunks));
                        formData.append('filename', detected.filename);
                        formData.append('chunk', blob, detected.filename);

                        var response = await this.uploadChunkWithRetry(targetUrl, formData, this.getCsrf());
                        var payload = null;
                        try {
                            payload = await response.json();
                        } catch (parseErr) {
                            payload = null;
                        }

                        if (!response.ok) {
                            throw new Error(this.friendlyStatusMessage(response.status, payload && payload.message ? payload.message : ''));
                        }

                        this.progress = Math.round(((idx + 1) / totalChunks) * 100);
                        finalResult = payload;
                    }

                    if (!finalResult || !finalResult.done || !finalResult.token) {
                        throw new Error('Server belum menyelesaikan penggabungan file unggahan.');
                    }

                    this.chunkToken = finalResult.token;
                    this.readyName = finalResult.filename || detected.filename;
                    this.ready = true;
                } catch (err) {
                    this.uploadError = (err && err.message) ? err.message : 'Gagal mengunggah file ke server. Periksa koneksi lalu coba lagi.';
                    this.chunkToken = '';
                    this.ready = false;
                    this.readyName = '';
                    if (input) {
                        input.value = '';
                    }
                } finally {
                    this.uploading = false;
                    this.statusText = '';
                }
            },
            async submitImport(wire) {
                if (this.uploading || this.importing || !this.chunkToken) {
                    return;
                }
                this.uploadError = '';
                this.successMessage = '';
                this.importing = true;
                this.statusText = 'Merender file rotasi...';
                try {
                    var targetUrl = this.importUrl || (this.$root && this.$root.dataset && this.$root.dataset.importUrl) || '/import/aircraft-rotation';
                    var response = await fetch(targetUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.getCsrf(),
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            chunk_token: this.chunkToken,
                            filename: this.readyName,
                        }),
                    });

                    var payload = null;
                    try {
                        payload = await response.json();
                    } catch (parseErr) {
                        payload = null;
                    }

                    if (!response.ok || !payload || !payload.ok) {
                        throw new Error(this.friendlyStatusMessage(response.status, payload && payload.message ? payload.message : ''));
                    }

                    var msg = payload.message || 'File Rotasi berhasil diunggah.';
                    this.chunkToken = '';
                    this.ready = false;
                    this.readyName = '';
                    this.progress = 0;
                    this.successMessage = msg;
                    this.clearFileInput();

                    if (wire && typeof wire.onRotationUploaded === 'function') {
                        await wire.onRotationUploaded(payload.rotation_id, msg);
                    }
                } catch (err) {
                    this.uploadError = (err && err.message) ? err.message : 'Gagal memproses file rotasi.';
                } finally {
                    this.importing = false;
                    this.statusText = '';
                }
            },
        };
    };

    window.cbmMultiChunkDjaUploader = window.cbmMultiChunkDjaUploader || function (config) {
        var rawFiles = Object.create(null);
        return {
            queue: [],
            running: false,
            currentPosition: 0,
            runTotal: 0,
            uploadError: '',
            formatSize(bytes) {
                if (!bytes || bytes < 1024) {
                    return (bytes || 0) + ' B';
                }
                if (bytes < 1024 * 1024) {
                    return Math.round(bytes / 1024) + ' KB';
                }
                return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
            },
            handleFilesChange(event) {
                if (this.running) {
                    return;
                }
                var input = event && event.target ? event.target : null;
                var files = input && input.files ? Array.from(input.files) : [];
                this.uploadError = '';

                if (files.length === 0) {
                    return;
                }

                var maxBytes = 55 * 1024 * 1024;
                var rejected = [];

                for (var i = 0; i < files.length; i++) {
                    var file = files[i];
                    var ext = (file.name.split('.').pop() || '').toLowerCase();
                    if (['xlsx', 'xls', 'xlsm', 'csv'].indexOf(ext) === -1) {
                        rejected.push(file.name + ' (format bukan xlsx/xls/xlsm/csv)');
                        continue;
                    }
                    if (file.size > maxBytes) {
                        rejected.push(file.name + ' (melebihi batas 55 MB)');
                        continue;
                    }

                    var duplicate = this.queue.some(function (q) {
                        return q.name === file.name && q.size === file.size && q.lastModified === file.lastModified;
                    });
                    if (duplicate) {
                        continue;
                    }

                    var id = 'dja-q-' + Date.now() + '-' + i + '-' + Math.random().toString(36).slice(2, 7);
                    rawFiles[id] = file;
                    this.queue.push({
                        id: id,
                        name: file.name,
                        size: file.size,
                        lastModified: file.lastModified,
                        sizeLabel: this.formatSize(file.size),
                        status: 'pending',
                        progress: 0,
                        detail: 'Siap diunggah & diimport',
                    });
                }

                if (rejected.length > 0) {
                    this.uploadError = 'Sebagian file dilewati: ' + rejected.join(', ');
                }
                if (input) {
                    input.value = '';
                }
            },
            removeFile(id) {
                if (this.running) {
                    return;
                }
                delete rawFiles[id];
                this.queue = this.queue.filter(function (item) {
                    return item.id !== id;
                });
            },
            clearQueue() {
                if (this.running) {
                    return;
                }
                rawFiles = Object.create(null);
                this.queue = [];
                this.uploadError = '';
            },
            hasRunnable() {
                return this.queue.some(function (item) {
                    return item.status === 'pending' || item.status === 'error';
                });
            },
            async uploadFileChunks(file, onProgress) {
                var chunkSize = 750 * 1024;
                var totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
                var uploadId = (window.crypto && typeof window.crypto.randomUUID === 'function')
                    ? window.crypto.randomUUID()
                    : ('chk-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12));

                var csrfMeta = document.querySelector('meta[name="csrf-token"]');
                var csrf = csrfMeta ? csrfMeta.getAttribute('content') : (config.csrfToken || '');
                var finalResult = null;

                for (var idx = 0; idx < totalChunks; idx++) {
                    var start = idx * chunkSize;
                    var end = Math.min(file.size, start + chunkSize);
                    var blob = file.slice(start, end);

                    var formData = new FormData();
                    formData.append('upload_id', uploadId);
                    formData.append('chunk_index', String(idx));
                    formData.append('total_chunks', String(totalChunks));
                    formData.append('filename', file.name);
                    formData.append('chunk', blob, file.name);

                    var response = await fetch(config.uploadUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json',
                        },
                        credentials: 'same-origin',
                        body: formData,
                    });

                    var payload = null;
                    try {
                        payload = await response.json();
                    } catch (parseErr) {
                        payload = null;
                    }

                    if (!response.ok) {
                        var msg = (payload && payload.message)
                            ? payload.message
                            : ('Gagal mengunggah potongan file ke server HTTP ' + response.status);
                        throw new Error(msg);
                    }

                    if (typeof onProgress === 'function') {
                        onProgress(Math.round(((idx + 1) / totalChunks) * 100));
                    }
                    finalResult = payload;
                }

                if (!finalResult || !finalResult.done || !finalResult.token) {
                    throw new Error('Server belum menyelesaikan penggabungan file unggahan.');
                }

                return {
                    token: finalResult.token,
                    filename: finalResult.filename || file.name,
                };
            },
            async submitQueue(wire) {
                if (this.running) {
                    return;
                }

                var targets = this.queue.filter(function (item) {
                    return item.status === 'pending' || item.status === 'error';
                });
                if (targets.length === 0) {
                    return;
                }

                this.running = true;
                this.uploadError = '';
                this.runTotal = targets.length;
                this.currentPosition = 0;

                var successFiles = 0;
                var failedFiles = 0;
                var totalSheets = 0;
                var totalStored = 0;
                var totalCreated = 0;
                var totalUpdated = 0;
                var totalMatched = 0;
                var totalReview = 0;
                var totalRejected = 0;
                var totalUnplanned = 0;
                var totalRonStations = 0;

                try {
                    for (var i = 0; i < targets.length; i++) {
                        var item = targets[i];
                        var rawFile = rawFiles[item.id];
                        this.currentPosition = i + 1;
                        item.status = 'uploading';
                        item.progress = 0;
                        item.detail = 'Mengunggah ke server...';

                        try {
                            if (!rawFile) {
                                throw new Error('File lokal tidak ditemukan. Silakan pilih ulang.');
                            }
                            var uploaded = await this.uploadFileChunks(rawFile, function (pct) {
                                item.progress = pct;
                            });

                            item.status = 'importing';
                            item.progress = 100;
                            item.detail = 'Memproses semua sheet...';

                            var res = await wire.importSingleChunk(uploaded.token, uploaded.filename);
                            if (res && res.ok) {
                                item.status = 'done';
                                item.detail = res.message || 'Berhasil diimport';
                                delete rawFiles[item.id];
                                successFiles++;
                                totalSheets += Number(res.sheets || 0);
                                totalStored += Number(res.stored || 0);
                                totalCreated += Number(res.created || 0);
                                totalUpdated += Number(res.updated || 0);
                                totalMatched += Number(res.matched_total || 0);
                                totalReview += Number(res.review || 0);
                                totalRejected += Number(res.rejected || 0);
                                totalUnplanned += Number(res.unplanned_created || 0) + Number(res.unplanned_updated || 0);
                                totalRonStations += Number(res.ron_stations || 0);
                            } else {
                                item.status = 'error';
                                item.detail = (res && res.message) ? res.message : 'Gagal mengimport workbook.';
                                failedFiles++;
                            }
                        } catch (err) {
                            item.status = 'error';
                            item.detail = (err && err.message) ? err.message : 'Gagal mengunggah atau memproses file.';
                            failedFiles++;
                        }
                    }

                    await wire.finishBatchImport(
                        targets.length,
                        successFiles,
                        failedFiles,
                        totalSheets,
                        totalStored,
                        totalCreated,
                        totalUpdated,
                        totalMatched,
                        totalReview,
                        totalRejected,
                        totalRonStations,
                        totalUnplanned
                    );

                    if (failedFiles === 0) {
                        rawFiles = Object.create(null);
                        this.queue = [];
                    }
                } finally {
                    this.running = false;
                    this.currentPosition = 0;
                    this.runTotal = 0;
                }
            },
        };
    };

    // Global Automatic Responsive Table-to-Card Enhancer for Mobile Viewports
    var enhanceRaf = null;
    window.cbmEnhanceMobileTables = function () {
        if (window.innerWidth >= 768) {
            return;
        }
        var tables = document.querySelectorAll(
            'table.mod-table, table.cbm-table, table.kd-table, table.as-mini-table, .mod-table-wrap > table, .cbm-table-scroll > table, .cbm-table-wrapper > table'
        );
        tables.forEach(function (table) {
            if (!table || table.closest('.mcard-desktop-table')) {
                return;
            }
            if (table.hasAttribute('data-no-mobile-card') || table.classList.contains('np-table') || table.classList.contains('roster-matrix-table') || table.classList.contains('cbm-matrix-table')) {
                return;
            }
            var thead = table.querySelector('thead');
            var tbody = table.querySelector('tbody');
            if (!thead || !tbody) {
                return;
            }
            var headRows = thead.querySelectorAll('tr');
            if (headRows.length > 1) {
                return;
            }
            var ths = thead.querySelectorAll('tr:last-child th');
            if (!ths.length || ths.length > 16) {
                return;
            }

            var headers = Array.from(ths).map(function (th) {
                return (th.textContent || '').replace(/\s+/g, ' ').trim();
            });

            table.classList.add('cbm-auto-card-table');
            var wrap = table.closest('.mod-table-wrap, .cbm-table-scroll, .cbm-table-wrapper, .kd-wrap');
            if (wrap) {
                wrap.classList.add('cbm-auto-card-wrap');
            }

            var rows = tbody.querySelectorAll(':scope > tr');
            rows.forEach(function (tr) {
                if (tr.dataset.cbmCardReady === '1') {
                    return;
                }
                var cells = tr.querySelectorAll(':scope > td');
                if (cells.length === 1 && cells[0].hasAttribute('colspan')) {
                    tr.classList.add('cbm-tcard-span-row');
                    tr.dataset.cbmCardReady = '1';
                    return;
                }
                tr.classList.remove('cbm-tcard-span-row');
                cells.forEach(function (td, idx) {
                    var label = headers[idx] || '';
                    td.setAttribute('data-label', label);

                    var hasCheckboxOnly = idx === 0 && label === '' && td.querySelector('input[type="checkbox"]') && (td.textContent || '').trim() === '';
                    if (hasCheckboxOnly) {
                        td.classList.add('cbm-tcard-check');
                    } else {
                        td.classList.remove('cbm-tcard-check');
                    }

                    var isActionHeader = /^(aksi|action|actions)$/i.test(label);
                    var isEmptyLastWithButtons = idx === cells.length - 1 && label === '' && td.querySelector('button, a');
                    if (isActionHeader || isEmptyLastWithButtons) {
                        td.classList.add('cbm-tcard-actions');
                    } else {
                        td.classList.remove('cbm-tcard-actions');
                    }
                });
                tr.dataset.cbmCardReady = '1';
            });
        });
    };

    // Global Infinite Scroll Pagination Engine (Cumulative Scroll Without Page Tabs)
    window.cbmTriggerScrollLoad = function (el) {
        var sentinel = el && el.closest ? el.closest('[data-cbm-scroll-sentinel]') : null;
        if (!sentinel || !sentinel.isConnected) {
            return;
        }
        if (sentinel.dataset.loading === '1') {
            return;
        }
        var wireRoot = sentinel.closest('[wire\\:id]');
        if (!wireRoot || typeof window.Livewire === 'undefined' || typeof window.Livewire.find !== 'function') {
            return;
        }
        var wireId = wireRoot.getAttribute('wire:id');
        var comp = wireId ? window.Livewire.find(wireId) : null;
        if (!comp || typeof comp.call !== 'function') {
            return;
        }

        sentinel.dataset.loading = '1';
        sentinel.classList.add('is-loading');

        var scrollMethod = sentinel.getAttribute('data-scroll-method');
        var scrollArg = sentinel.getAttribute('data-scroll-arg');
        var pageName = sentinel.getAttribute('data-page-name') || 'page';

        var release = function () {
            if (sentinel) {
                delete sentinel.dataset.loading;
                sentinel.classList.remove('is-loading');
            }
        };
        var safetyTimer = setTimeout(release, 6000);

        try {
            var promise = scrollMethod
                ? comp.call(scrollMethod, Number(scrollArg))
                : comp.call('nextPage', pageName);

            if (promise && typeof promise.finally === 'function') {
                promise.finally(function () {
                    clearTimeout(safetyTimer);
                    release();
                });
            }
        } catch (err) {
            clearTimeout(safetyTimer);
            release();
        }
    };

    var scrollObserver = null;
    window.cbmInitScrollSentinels = function () {
        var sentinels = document.querySelectorAll('[data-cbm-scroll-sentinel]');
        if (!sentinels.length) {
            return;
        }

        if (!scrollObserver && typeof IntersectionObserver !== 'undefined') {
            scrollObserver = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting && entry.target && entry.target.isConnected) {
                        window.cbmTriggerScrollLoad(entry.target);
                    }
                });
            }, { rootMargin: '220px 0px' });
        }

        sentinels.forEach(function (sentinel) {
            if (scrollObserver && sentinel.dataset.ioBound !== '1') {
                sentinel.dataset.ioBound = '1';
                scrollObserver.observe(sentinel);
            }

            var container = sentinel.closest('.mod-card, .cbm-card, .kd-panel, .wf-wrap') || sentinel.parentElement;
            if (container) {
                var wraps = container.querySelectorAll('.mod-table-wrap, .cbm-table-scroll, .cbm-table-wrapper, .kd-wrap');
                wraps.forEach(function (wrap) {
                    if (wrap.dataset.cbmScrollBound === '1') {
                        return;
                    }
                    wrap.dataset.cbmScrollBound = '1';
                    wrap.addEventListener('scroll', function () {
                        if (wrap.scrollHeight <= wrap.clientHeight + 20) {
                            return;
                        }
                        if (wrap.scrollTop + wrap.clientHeight >= wrap.scrollHeight - 140) {
                            var activeSentinel = container.querySelector('[data-cbm-scroll-sentinel]');
                            if (activeSentinel) {
                                window.cbmTriggerScrollLoad(activeSentinel);
                            }
                        }
                    }, { passive: true });
                });
            }
        });
    };

    function scheduleMobileTableEnhance() {
        if (enhanceRaf) {
            cancelAnimationFrame(enhanceRaf);
        }
        enhanceRaf = requestAnimationFrame(function () {
            enhanceRaf = null;
            if (typeof window.cbmEnhanceMobileTables === 'function') {
                window.cbmEnhanceMobileTables();
            }
            if (typeof window.cbmInitScrollSentinels === 'function') {
                window.cbmInitScrollSentinels();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scheduleMobileTableEnhance);
    } else {
        scheduleMobileTableEnhance();
    }
    document.addEventListener('livewire:navigated', scheduleMobileTableEnhance);

    function bindLivewireEnhancers() {
        if (window.__cbmEnhancersBound || typeof window.Livewire === 'undefined' || typeof window.Livewire.hook !== 'function') {
            return;
        }
        window.__cbmEnhancersBound = true;
        window.Livewire.hook('commit', function ({ succeed }) {
            succeed(function () {
                scheduleMobileTableEnhance();
            });
        });
    }
    document.addEventListener('livewire:initialized', bindLivewireEnhancers);
    bindLivewireEnhancers();

    // Prevent any whitespace inside document-number inputs (leading, middle, trailing)
    if (!window.__cbmNoDocInputBound) {
        window.__cbmNoDocInputBound = true;
        var NO_DOC_WS_RE = /[\s\u00A0\u200B-\u200D\uFEFF]+/g;

        document.addEventListener('keydown', function (e) {
            var el = e.target;
            if (!el || !el.matches || !el.matches('[data-nodoc-input]')) {
                return;
            }
            if (e.key === ' ' || e.code === 'Space') {
                e.preventDefault();
            }
        }, true);

        document.addEventListener('paste', function (e) {
            var el = e.target;
            if (!el || !el.matches || !el.matches('[data-nodoc-input]')) {
                return;
            }
            var pasted = (e.clipboardData || window.clipboardData)
                ? (e.clipboardData || window.clipboardData).getData('text')
                : '';
            if (typeof pasted !== 'string') {
                return;
            }
            var cleaned = pasted.replace(NO_DOC_WS_RE, '').toUpperCase();
            e.preventDefault();
            var start = typeof el.selectionStart === 'number' ? el.selectionStart : el.value.length;
            var end = typeof el.selectionEnd === 'number' ? el.selectionEnd : el.value.length;
            var next = (el.value.slice(0, start) + cleaned + el.value.slice(end)).replace(NO_DOC_WS_RE, '').toUpperCase();
            el.value = next;
            var caret = Math.min(next.length, start + cleaned.length);
            try {
                el.setSelectionRange(caret, caret);
            } catch (err) {}
            el.dataset.nodocSync = '1';
            el.dispatchEvent(new Event('input', { bubbles: true }));
            delete el.dataset.nodocSync;
        }, true);

        document.addEventListener('input', function (e) {
            var el = e.target;
            if (!el || !el.matches || !el.matches('[data-nodoc-input]')) {
                return;
            }
            if (el.dataset.nodocSync === '1') {
                return;
            }
            var original = el.value;
            if (typeof original !== 'string') {
                return;
            }
            var cleaned = original.replace(NO_DOC_WS_RE, '').toUpperCase();
            if (cleaned === original) {
                return;
            }
            var pos = typeof el.selectionStart === 'number' ? el.selectionStart : cleaned.length;
            var removedBefore = original.slice(0, pos).length - original.slice(0, pos).replace(NO_DOC_WS_RE, '').length;
            el.value = cleaned;
            var caret = Math.max(0, Math.min(cleaned.length, pos - removedBefore));
            try {
                el.setSelectionRange(caret, caret);
            } catch (err) {}
            el.dataset.nodocSync = '1';
            el.dispatchEvent(new Event('input', { bubbles: true }));
            delete el.dataset.nodocSync;
        }, true);
    }

    // Auto-upgrade long native title="..." hints into adaptive popups (desktop hover + mobile tap)
    if (!window.__cbmAutoTitlePopupBound) {
        window.__cbmAutoTitlePopupBound = true;
        var autoPopEl = null;
        var autoPopTimer = null;
        var isHoverDev = function () {
            return !!(window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches);
        };
        var ensureAutoPop = function () {
            if (autoPopEl && autoPopEl.isConnected) return autoPopEl;
            autoPopEl = document.createElement('div');
            autoPopEl.className = 'cbm-auto-apop';
            autoPopEl.setAttribute('role', 'tooltip');
            autoPopEl.style.display = 'none';
            autoPopEl.innerHTML = '<div class="cbm-auto-apop-card"><div class="cbm-auto-apop-text"></div><button type="button" class="cbm-auto-apop-close" aria-label="Tutup">Tutup</button></div>';
            autoPopEl.addEventListener('click', function (ev) {
                if (ev.target === autoPopEl || ev.target.classList.contains('cbm-auto-apop-close')) {
                    hideAutoPop();
                }
            });
            document.body.appendChild(autoPopEl);
            return autoPopEl;
        };
        var hideAutoPop = function () {
            clearTimeout(autoPopTimer);
            if (autoPopEl) {
                autoPopEl.style.display = 'none';
                autoPopEl.classList.remove('is-sheet', 'is-floating');
            }
        };
        var showAutoPop = function (target, text) {
            if (!text) return;
            var pop = ensureAutoPop();
            var txt = pop.querySelector('.cbm-auto-apop-text');
            if (txt) txt.textContent = text;
            if (!isHoverDev()) {
                pop.classList.remove('is-floating');
                pop.classList.add('is-sheet');
                pop.style.left = '';
                pop.style.top = '';
                pop.style.transform = '';
                pop.style.display = 'flex';
                return;
            }
            var rect = target.getBoundingClientRect();
            var maxW = Math.min(340, window.innerWidth - 24);
            var left = Math.max(12, Math.min(rect.left, window.innerWidth - maxW - 12));
            var preferAbove = rect.top > 120;
            var top = preferAbove ? Math.max(12, rect.top - 8) : Math.min(window.innerHeight - 24, rect.bottom + 8);
            pop.classList.remove('is-sheet');
            pop.classList.add('is-floating');
            pop.style.width = maxW + 'px';
            pop.style.left = Math.round(left) + 'px';
            pop.style.top = Math.round(top) + 'px';
            pop.style.transform = preferAbove ? 'translateY(-100%)' : 'none';
            pop.style.display = 'block';
        };
        var upgradeTitles = function (root) {
            var scope = root && root.querySelectorAll ? root : document;
            var nodes = scope.querySelectorAll('[title]');
            nodes.forEach(function (el) {
                if (el.closest('[x-data*="cbmAdaptivePopup"]') || el.closest('.cbm-auto-apop')) return;
                var raw = (el.getAttribute('title') || '').trim();
                if (raw.length < 18) return;
                var tag = (el.tagName || '').toUpperCase();
                if (tag === 'IFRAME' || tag === 'SVG' || tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
                el.setAttribute('data-cbm-apop-title', raw);
                el.removeAttribute('title');
            });
        };
        document.addEventListener('mouseover', function (e) {
            if (!isHoverDev()) return;
            var el = e.target && e.target.closest ? e.target.closest('[data-cbm-apop-title]') : null;
            if (!el) return;
            clearTimeout(autoPopTimer);
            showAutoPop(el, el.getAttribute('data-cbm-apop-title'));
        });
        document.addEventListener('mouseout', function (e) {
            if (!isHoverDev()) return;
            var el = e.target && e.target.closest ? e.target.closest('[data-cbm-apop-title]') : null;
            if (!el) return;
            autoPopTimer = setTimeout(hideAutoPop, 120);
        });
        var isInteractiveTarget = function (node) {
            if (!node || !node.closest) return false;
            if (node.closest('a,button,input,select,textarea,label,[role="button"],[role="tab"],[onclick]')) {
                return true;
            }
            var cur = node;
            while (cur && cur !== document.body && cur !== document.documentElement) {
                if (cur.nodeType === 1 && cur.attributes) {
                    for (var i = 0; i < cur.attributes.length; i++) {
                        var attrName = cur.attributes[i].name;
                        if (
                            attrName === 'wire:click' || attrName.indexOf('wire:click.') === 0 ||
                            attrName === 'wire:submit' || attrName.indexOf('wire:submit.') === 0 ||
                            attrName === 'x-on:click' || attrName.indexOf('x-on:click.') === 0 ||
                            attrName === '@click' || attrName.indexOf('@click.') === 0
                        ) {
                            return true;
                        }
                    }
                }
                cur = cur.parentNode;
            }
            return false;
        };
        document.addEventListener('click', function (e) {
            if (isHoverDev()) return;
            var el = e.target && e.target.closest ? e.target.closest('[data-cbm-apop-title]') : null;
            if (!el) return;
            if (isInteractiveTarget(e.target) || isInteractiveTarget(el)) return;
            e.stopPropagation();
            showAutoPop(el, el.getAttribute('data-cbm-apop-title'));
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') hideAutoPop();
        });
        document.addEventListener('scroll', hideAutoPop, { passive: true, capture: true });
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function () { upgradeTitles(document); });
        } else {
            upgradeTitles(document);
        }
        document.addEventListener('livewire:navigated', function () { upgradeTitles(document); });
        var upgradeTitlesRaf = null;
        var scheduleUpgradeTitles = function () {
            if (upgradeTitlesRaf !== null) return;
            upgradeTitlesRaf = window.requestAnimationFrame(function () {
                upgradeTitlesRaf = null;
                upgradeTitles(document);
            });
        };
        document.addEventListener('livewire:init', function () {
            if (window.Livewire && typeof window.Livewire.hook === 'function') {
                window.Livewire.hook('morphed', scheduleUpgradeTitles);
            }
        });
    }
})();
