<script data-navigate-once="true">
(function () {
    if (window.__cbmLayoutBound) {
        return;
    }
    window.__cbmLayoutBound = true;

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

    document.addEventListener('livewire:navigated', function () {
        hidePageSkeleton();
        syncThemeFromStorage();
        syncSidebarCollapsedState();
        if (window.innerWidth < 1024) {
            window.cbmCloseSidebar();
        }
        restoreSidebarScroll();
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
        });
    } else {
        restoreSidebarScroll();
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
                background: isLight ? '#FFFFFF' : '#222127',
                color: isLight ? '#17161B' : '#F5F5F7',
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
                    confirmButtonColor: isLight ? '#17161B' : '#355BF5',
                    background: isLight ? '#FFFFFF' : '#222127',
                    color: isLight ? '#17161B' : '#F5F5F7',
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
                    background: isLight ? '#FFFFFF' : '#222127',
                    color: isLight ? '#17161B' : '#F5F5F7',
                });
            }
        });
    }

    document.addEventListener('livewire:initialized', bindLivewireAlerts);
    bindLivewireAlerts();

    window.cbmChunkUploader = window.cbmChunkUploader || function (config) {
        return {
            uploading: false,
            progress: 0,
            ready: false,
            readyName: '',
            uploadError: '',
            async handleFileChange(event, wire) {
                var input = event && event.target ? event.target : null;
                var file = input && input.files ? input.files[0] : null;
                this.uploadError = '';
                this.ready = false;
                this.readyName = '';
                this.progress = 0;

                if (!file) {
                    await wire.set(config.tokenProp, '');
                    if (config.nameProp) {
                        await wire.set(config.nameProp, '');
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
                await wire.set(config.tokenProp, '');
                if (config.nameProp) {
                    await wire.set(config.nameProp, '');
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
                        var csrf = csrfMeta ? csrfMeta.getAttribute('content') : (config.csrfToken || '');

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

                    await wire.set(config.tokenProp, finalResult.token);
                    if (config.nameProp) {
                        await wire.set(config.nameProp, finalResult.filename || file.name);
                    }
                    this.ready = true;
                    this.readyName = finalResult.filename || file.name;
                } catch (err) {
                    this.uploadError = (err && err.message) ? err.message : 'Gagal mengunggah file ke server.';
                    await wire.set(config.tokenProp, '');
                    if (config.nameProp) {
                        await wire.set(config.nameProp, '');
                    }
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
})();
</script>
