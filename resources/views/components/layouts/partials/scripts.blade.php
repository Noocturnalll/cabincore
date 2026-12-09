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

    window.cbmMultiChunkDjaUploader = window.cbmMultiChunkDjaUploader || function (config) {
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
                        return q.file && q.file.name === file.name && q.file.size === file.size && q.file.lastModified === file.lastModified;
                    });
                    if (duplicate) {
                        continue;
                    }

                    this.queue.push({
                        id: 'dja-q-' + Date.now() + '-' + i + '-' + Math.random().toString(36).slice(2, 7),
                        file: file,
                        name: file.name,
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
                this.queue = this.queue.filter(function (item) {
                    return item.id !== id;
                });
            },
            clearQueue() {
                if (this.running) {
                    return;
                }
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
                var totalRonStations = 0;

                try {
                    for (var i = 0; i < targets.length; i++) {
                        var item = targets[i];
                        this.currentPosition = i + 1;
                        item.status = 'uploading';
                        item.progress = 0;
                        item.detail = 'Mengunggah ke server...';

                        try {
                            var uploaded = await this.uploadFileChunks(item.file, function (pct) {
                                item.progress = pct;
                            });

                            item.status = 'importing';
                            item.progress = 100;
                            item.detail = 'Memproses semua sheet...';

                            var res = await wire.importSingleChunk(uploaded.token, uploaded.filename);
                            if (res && res.ok) {
                                item.status = 'done';
                                item.detail = res.message || 'Berhasil diimport';
                                successFiles++;
                                totalSheets += Number(res.sheets || 0);
                                totalStored += Number(res.stored || 0);
                                totalCreated += Number(res.created || 0);
                                totalUpdated += Number(res.updated || 0);
                                totalMatched += Number(res.matched_total || 0);
                                totalReview += Number(res.review || 0);
                                totalRejected += Number(res.rejected || 0);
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
                        totalRonStations
                    );

                    if (failedFiles === 0) {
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
                var cells = tr.querySelectorAll(':scope > td');
                if (cells.length === 1 && cells[0].hasAttribute('colspan')) {
                    tr.classList.add('cbm-tcard-span-row');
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

    var mainContent = document.querySelector('main.cbm-content');
    if (mainContent && typeof MutationObserver !== 'undefined') {
        var tableObserver = new MutationObserver(function () {
            scheduleMobileTableEnhance();
        });
        tableObserver.observe(mainContent, { childList: true, subtree: true });
    }
})();
</script>
