<script>
    document.addEventListener('DOMContentLoaded', function () {
        const notifBadge = document.getElementById('notifBadge');
        const notifHeaderBadge = document.getElementById('notifHeaderBadge');
        const markAllReadBtn = document.getElementById('markAllReadBtn');
        const notifFilterBar = document.getElementById('notifFilterBar');
        const notifList = document.getElementById('notifList');
        if (!notifBadge || !notifList) return;

        let lastNotifFetchTime = 0;
        let notifPollingInterval = null;
        let isFetchingNotif = false;
        let cachedNotifications = [];
        let activeNotifFilter = 'all';
        const NOTIF_POLL_INTERVAL = 300000;

        function escapeNotifHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function resolveNotifTagMeta(item) {
            const id = String(item.id || '');
            const titleLower = String(item.title || '').toLowerCase();
            const meta = {
                toneClass: 'notif-tone-neutral',
                icon: 'bi-bell',
                tagLabel: '',
                tagClass: ''
            };

            if (id === 'virtual_target_awal_bulan' || id === 'virtual_target_draft_reminder') {
                meta.toneClass = 'notif-tone-primary';
                meta.icon = 'bi-bullseye';
                meta.tagLabel = 'Target';
                meta.tagClass = 'notif-tag-primary';
            } else if (id === 'virtual_target_approval_needed') {
                meta.toneClass = 'notif-tone-primary';
                meta.icon = 'bi-person-check';
                meta.tagLabel = 'Persetujuan';
                meta.tagClass = 'notif-tag-primary';
            } else if (id === 'virtual_remun_approval' || id === 'virtual_remun_returned' || titleLower.includes('tugas tambahan') || titleLower.includes('remunerasi')) {
                const needsFix = id === 'virtual_remun_returned' || titleLower.includes('perbaikan') || titleLower.includes('dikembalikan');
                meta.toneClass = needsFix ? 'notif-tone-warning' : 'notif-tone-primary';
                meta.icon = needsFix ? 'bi-pencil-square' : 'bi-award';
                meta.tagLabel = 'Tugas Tambahan';
                meta.tagClass = needsFix ? 'notif-tag-warning' : 'notif-tag-primary';
            } else if (id === 'virtual_penilaian_bulan_lalu') {
                meta.toneClass = 'notif-tone-info';
                meta.icon = 'bi-clipboard-check';
                meta.tagLabel = 'Penilaian';
                meta.tagClass = 'notif-tag-info';
            } else if (id === 'virtual_reminder') {
                meta.toneClass = 'notif-tone-warning';
                meta.icon = 'bi-journal-check';
                meta.tagLabel = 'Laporan';
                meta.tagClass = 'notif-tag-warning';
            } else if (id === 'virtual_target_deadline' || id === 'virtual_penilaian_deadline') {
                meta.toneClass = 'notif-tone-danger';
                meta.icon = 'bi-exclamation-triangle';
                meta.tagLabel = 'Mendesak';
                meta.tagClass = 'notif-tag-danger';
            } else if (titleLower.includes('nilai') || titleLower.includes('diterbitkan') || titleLower.includes('disetujui')) {
                meta.toneClass = 'notif-tone-success';
                meta.icon = 'bi-check-circle';
            } else if (titleLower.includes('revisi') || titleLower.includes('dibatalkan')) {
                meta.toneClass = 'notif-tone-warning';
                meta.icon = 'bi-pencil-square';
            } else if ((parseInt(item.is_read, 10) || 0) === 0) {
                meta.toneClass = 'notif-tone-primary';
                meta.icon = 'bi-bell';
            }

            return meta;
        }

        function countUnreadCached() {
            return cachedNotifications.reduce((total, item) => {
                return total + ((parseInt(item.is_read, 10) || 0) === 0 ? 1 : 0);
            }, 0);
        }

        function updateUnreadChrome(unreadCount) {
            if (unreadCount > 0) {
                notifBadge.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
                notifBadge.classList.remove('d-none');
                if (notifHeaderBadge) {
                    notifHeaderBadge.textContent = `${unreadCount} Baru`;
                    notifHeaderBadge.classList.remove('d-none');
                }
                if (markAllReadBtn) {
                    markAllReadBtn.classList.remove('d-none');
                }
            } else {
                notifBadge.classList.add('d-none');
                notifBadge.textContent = '0';
                if (notifHeaderBadge) {
                    notifHeaderBadge.classList.add('d-none');
                    notifHeaderBadge.textContent = '0 Baru';
                }
                if (markAllReadBtn) {
                    markAllReadBtn.classList.add('d-none');
                }
            }
        }

        function renderEmptyNotifications(isFilteredUnread) {
            const title = isFilteredUnread ? 'Semua notifikasi sudah dibaca' : 'Belum ada notifikasi';
            const desc = isFilteredUnread
                ? 'Pilih tab Semua untuk melihat riwayat notifikasi sebelumnya.'
                : 'Pembaruan tugas dan persetujuan Anda akan muncul di sini.';

            notifList.innerHTML = `
                <div class="notif-empty-state">
                    <div class="notif-empty-title">${title}</div>
                    <div class="notif-empty-desc">${desc}</div>
                </div>
            `;
        }

        function renderErrorNotifications() {
            if (notifFilterBar) {
                notifFilterBar.classList.add('d-none');
            }
            notifList.innerHTML = `
                <div class="notif-empty-state">
                    <div class="notif-empty-title text-danger">Gagal memuat notifikasi</div>
                    <div class="notif-empty-desc mb-3">Silakan coba lagi beberapa saat.</div>
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold" id="notifRetryBtn">
                        Coba Lagi
                    </button>
                </div>
            `;
            const retryBtn = document.getElementById('notifRetryBtn');
            if (retryBtn) {
                retryBtn.addEventListener('click', function () {
                    fetchNotifications();
                });
            }
        }

        function renderNotificationList() {
            const hasAny = cachedNotifications.length > 0;
            if (notifFilterBar) {
                notifFilterBar.classList.toggle('d-none', !hasAny);
            }

            if (!hasAny) {
                renderEmptyNotifications(false);
                return;
            }

            const itemsToRender = activeNotifFilter === 'unread'
                ? cachedNotifications.filter(item => (parseInt(item.is_read, 10) || 0) === 0)
                : cachedNotifications;

            if (itemsToRender.length === 0) {
                renderEmptyNotifications(activeNotifFilter === 'unread');
                return;
            }

            let html = '';
            itemsToRender.forEach(item => {
                const isUnread = (parseInt(item.is_read, 10) || 0) === 0;
                const tag = resolveNotifTagMeta(item);
                const safeLink = escapeNotifHtml(resolveAppUrl(item.link));
                const safeId = escapeNotifHtml(item.id);
                const safeTitle = escapeNotifHtml(item.title);
                const safeMessage = escapeNotifHtml(item.message);
                const safeTime = escapeNotifHtml(item.time_ago || '');
                const unreadDotHtml = isUnread
                    ? '<span class="notif-unread-dot" aria-label="Belum dibaca"></span>'
                    : '';
                const tagPillHtml = tag.tagLabel
                    ? `<span class="notif-tag-pill ${tag.tagClass}">${escapeNotifHtml(tag.tagLabel)}</span>`
                    : '';
                const itemClass = isUnread ? 'notif-item is-unread' : 'notif-item is-read';
                const titleWeight = isUnread ? 'fw-semibold text-dark' : 'fw-medium text-secondary';

                html += `
                    <a href="${safeLink}" class="list-group-item list-group-item-action border-0 d-flex align-items-start ${itemClass}" data-notif-id="${safeId}" data-notif-link="${safeLink}">
                        <div class="notif-icon-box ${tag.toneClass}" aria-hidden="true">
                            <i class="bi ${tag.icon}"></i>
                        </div>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="d-flex align-items-start justify-content-between gap-2">
                                <h6 class="notif-title ${titleWeight}">${safeTitle}</h6>
                                ${unreadDotHtml}
                            </div>
                            <p class="notif-desc">${safeMessage}</p>
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <span class="notif-time">${safeTime}</span>
                                ${tagPillHtml}
                            </div>
                        </div>
                    </a>
                `;
            });

            notifList.innerHTML = html;
        }

        function fetchNotifications() {
            if (isFetchingNotif) return;
            isFetchingNotif = true;

            fetch('<?= site_url('notifications/fetch') ?>', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (data.status !== 'success') {
                    renderErrorNotifications();
                    return;
                }

                cachedNotifications = Array.isArray(data.data) ? data.data : [];
                const unreadCount = parseInt(data.unread_count ?? data.count ?? countUnreadCached(), 10) || 0;
                updateUnreadChrome(unreadCount);
                renderNotificationList();
            })
            .catch(() => {
                renderErrorNotifications();
            })
            .finally(() => {
                isFetchingNotif = false;
                lastNotifFetchTime = Date.now();
            });
        }

        if (notifFilterBar) {
            notifFilterBar.addEventListener('click', function (event) {
                const tabBtn = event.target.closest('button[data-notif-filter]');
                if (!tabBtn) return;
                event.preventDefault();
                activeNotifFilter = tabBtn.getAttribute('data-notif-filter') || 'all';
                notifFilterBar.querySelectorAll('button[data-notif-filter]').forEach(btn => {
                    const isActive = btn === tabBtn;
                    btn.classList.toggle('active', isActive);
                    btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
                });
                renderNotificationList();
            });
        }

        notifList.addEventListener('click', function (event) {
            const anchor = event.target.closest('a[data-notif-id]');
            if (!anchor) return;
            const id = anchor.getAttribute('data-notif-id') || '';
            const link = anchor.getAttribute('data-notif-link') || '#';
            markNotifRead(id, event, anchor, link);
        });

        window.__eccNotifState = {
            markAllLocalRead: function () {
                cachedNotifications = cachedNotifications.map(item => Object.assign({}, item, { is_read: 1 }));
                updateUnreadChrome(0);
                renderNotificationList();
            },
            markOneLocalRead: function (id) {
                let changed = false;
                cachedNotifications = cachedNotifications.map(item => {
                    if (String(item.id) === String(id) && (parseInt(item.is_read, 10) || 0) === 0) {
                        changed = true;
                        return Object.assign({}, item, { is_read: 1 });
                    }
                    return item;
                });
                if (changed) {
                    updateUnreadChrome(countUnreadCached());
                }
            }
        };

        function startNotifPolling() {
            if (notifPollingInterval) {
                clearInterval(notifPollingInterval);
            }
            notifPollingInterval = setInterval(() => {
                if (!document.hidden) {
                    fetchNotifications();
                }
            }, NOTIF_POLL_INTERVAL);
        }

        function stopNotifPolling() {
            if (notifPollingInterval) {
                clearInterval(notifPollingInterval);
                notifPollingInterval = null;
            }
        }

        fetchNotifications();
        startNotifPolling();

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                stopNotifPolling();
            } else {
                if (Date.now() - lastNotifFetchTime >= NOTIF_POLL_INTERVAL) {
                    fetchNotifications();
                }
                startNotifPolling();
            }
        });

        window.addEventListener('online', function () {
            if (!document.hidden && (Date.now() - lastNotifFetchTime >= NOTIF_POLL_INTERVAL)) {
                fetchNotifications();
            }
            startNotifPolling();
        });

        const notifDropdownToggle = document.getElementById('notifDropdownToggle');
        if (notifDropdownToggle) {
            notifDropdownToggle.addEventListener('click', function () {
                if (Date.now() - lastNotifFetchTime > 60000) {
                    fetchNotifications();
                }
            });
        }
    });

    function syncCsrfHashEverywhere(newHash) {
        if (!newHash) return;
        const metaCsrf = document.querySelector('meta[name="X-CSRF-TOKEN"]');
        if (metaCsrf) metaCsrf.setAttribute('content', newHash);
        const tokenName = '<?= csrf_token() ?>';
        document.querySelectorAll(`input[name="${tokenName}"]`).forEach(input => {
            input.value = newHash;
        });
    }

    function resolveAppUrl(rawLink) {
        if (!rawLink || rawLink === '#') {
            return '#';
        }
        const trimmed = String(rawLink).trim();
        const lower = trimmed.toLowerCase();
        if (lower.startsWith('javascript:') || lower.startsWith('data:') || lower.startsWith('vbscript:')) {
            return '#';
        }
        try {
            if (lower.startsWith('http://') || lower.startsWith('https://')) {
                const parsed = new URL(trimmed);
                if (parsed.host !== window.location.host) {
                    return window.location.origin + parsed.pathname + parsed.search + parsed.hash;
                }
                return parsed.href;
            }
            if (trimmed.startsWith('/')) {
                return window.location.origin + trimmed;
            }
            return window.location.origin + '/' + trimmed;
        } catch (e) {
            return '#';
        }
    }

    function markAllNotificationsRead(e) {
        if (e) e.preventDefault();

        if (window.__eccNotifState && typeof window.__eccNotifState.markAllLocalRead === 'function') {
            window.__eccNotifState.markAllLocalRead();
        }

        const csrfTokenName = '<?= csrf_token() ?>';
        const csrfHash = document.querySelector('meta[name="X-CSRF-TOKEN"]')?.getAttribute('content') || '<?= csrf_hash() ?>';

        fetch('<?= site_url('notifications/read-all') ?>', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `${csrfTokenName}=${encodeURIComponent(csrfHash)}`
        })
        .then(response => (response.ok ? response.json() : null))
        .then(data => {
            if (data && data.csrf_hash) {
                syncCsrfHashEverywhere(data.csrf_hash);
            }
        })
        .catch(() => {});
    }

    function markNotifRead(id, event, element, link) {
        if (event) {
            event.preventDefault();
        }

        const targetLink = resolveAppUrl(link);
        const hasValidLink = targetLink && targetLink !== 'null' && targetLink !== '#';

        if (window.__eccNotifState && typeof window.__eccNotifState.markOneLocalRead === 'function') {
            window.__eccNotifState.markOneLocalRead(id);
        }

        if (element) {
            element.classList.remove('is-unread');
            element.classList.add('is-read');
            const dot = element.querySelector('.notif-unread-dot');
            if (dot) dot.remove();
            const title = element.querySelector('h6');
            if (title) {
                title.classList.remove('fw-semibold', 'text-dark');
                title.classList.add('fw-medium', 'text-secondary');
            }
        }

        if (id) {
            const csrfTokenName = '<?= csrf_token() ?>';
            const csrfHash = document.querySelector('meta[name="X-CSRF-TOKEN"]')?.getAttribute('content') || '<?= csrf_hash() ?>';

            try {
                fetch(`<?= site_url('notifications/read/') ?>${encodeURIComponent(String(id))}`, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: `${csrfTokenName}=${encodeURIComponent(csrfHash)}`,
                    keepalive: true
                })
                .then(response => (response.ok ? response.json() : null))
                .then(data => {
                    if (data && data.csrf_hash) {
                        syncCsrfHashEverywhere(data.csrf_hash);
                    }
                })
                .catch(() => {});
            } catch (e) {}
        }

        if (hasValidLink) {
            window.location.href = targetLink;
        }
    }
</script>
