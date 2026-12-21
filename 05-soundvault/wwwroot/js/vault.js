(function () {
    const RECENT_STORAGE_KEY = 'sv_recent_items';

    function csrfToken() {
        const meta = document.querySelector('meta[name="sv-csrf"]');
        return meta ? meta.getAttribute('content') : '';
    }

    window.vaultFetch = function (url, options = {}) {
        options.headers = options.headers || {};
        // подставляем анти-CSRF токен из мета-тега в заголовок каждого POST-запроса
        if ((options.method || 'GET').toUpperCase() === 'POST') {
            const token = csrfToken();
            if (token) options.headers['X-Vault-Token'] = token;
        }
        return fetch(url, options);
    };

    window.formatRub = function (value) {
        return new Intl.NumberFormat('ru-RU').format(Math.round(value || 0)) + ' ₽';
    };

    window.escapeHtml = function (str) {
        const d = document.createElement('div');
        d.textContent = str ?? '';
        return d.innerHTML;
    };

    window.vaultToast = function (text, kind = 'ok') {
        const host = document.getElementById('svToastHost');
        if (!host) return;
        const el = document.createElement('div');
        el.className = `sv-toast ${kind}`;
        el.innerHTML = `<span class="sv-toast-msg"></span><button type="button" class="sv-btn sv-btn-ghost sv-btn-sm" aria-label="Закрыть">✕</button>`;
        el.querySelector('.sv-toast-msg').textContent = text;
        el.querySelector('button').addEventListener('click', () => el.remove());
        host.appendChild(el);
        setTimeout(() => el.remove(), 3800);
    };

    window.toggleVaultSidebar = function (forceOpen) {
        const sb = document.getElementById('svSidebar');
        const bd = document.getElementById('svSidebarBackdrop');
        if (!sb) return;
        const open = typeof forceOpen === 'boolean' ? forceOpen : !sb.classList.contains('open');
        sb.classList.toggle('open', open);
        if (bd) bd.classList.toggle('open', open);
    };

    window.syncBagBadges = function (units, sum) {
        document.querySelectorAll('.js-bag-units').forEach(el => {
            el.textContent = units;
            el.style.display = units > 0 ? 'inline-block' : 'none';
        });
        document.querySelectorAll('.js-bag-sum').forEach(el => {
            el.textContent = formatRub(sum);
        });
    };

    function syncCounterBadges(selector, count) {
        document.querySelectorAll(selector).forEach(el => {
            el.textContent = count;
            el.style.display = count > 0 ? 'inline-block' : 'none';
        });
    }

    window.addToBag = function (instrumentId, qty = 1) {
        const fd = new FormData();
        fd.append('id', instrumentId);
        fd.append('qty', qty);

        return vaultFetch('/api/bag/add', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (res.ok) {
                    syncBagBadges(res.units, res.merchandiseSum);
                    vaultToast(res.message || 'Добавлено в корзину', 'ok');
                } else {
                    vaultToast(res.message || 'Не удалось добавить', 'err');
                }
                return res;
            })
            .catch(() => vaultToast('Сбой сети при добавлении', 'err'));
    };

    window.setBagQty = function (instrumentId, qty) {
        if (qty < 1) return;
        const fd = new FormData();
        fd.append('id', instrumentId);
        fd.append('qty', qty);

        return vaultFetch('/api/bag/set-qty', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (!res.ok) return res;
                syncBagBadges(res.units, res.merchandiseSum);
                if (res.stockCapped) {
                    vaultToast(`На складе осталось ${res.lineQty} шт.`, 'info');
                }
                const lineTotalEl = document.getElementById(`bag-line-total-${instrumentId}`);
                if (lineTotalEl) lineTotalEl.textContent = formatRub(res.lineTotal);
                const qtyInput = document.getElementById(`bag-qty-${instrumentId}`);
                if (qtyInput) qtyInput.value = res.lineQty;

                const pageCount = document.getElementById('bag-summary-units');
                if (pageCount) pageCount.textContent = `${res.units} шт.`;
                const pageSum = document.getElementById('bag-summary-sum');
                if (pageSum) pageSum.textContent = formatRub(res.merchandiseSum);

                document.dispatchEvent(new CustomEvent('sv:bag-changed', { detail: res }));
                return res;
            });
    };

    window.removeBagLine = function (instrumentId) {
        const fd = new FormData();
        fd.append('id', instrumentId);

        return vaultFetch('/api/bag/remove', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (!res.ok) return res;
                syncBagBadges(res.units, res.merchandiseSum);
                const row = document.getElementById(`bag-row-${instrumentId}`);
                if (row) row.remove();
                if (res.units === 0 && document.getElementById('bag-summary-sum')) {
                    location.reload();
                } else {
                    document.dispatchEvent(new CustomEvent('sv:bag-changed', { detail: res }));
                    vaultToast(res.message || 'Позиция удалена', 'info');
                }
                return res;
            });
    };

    window.openBagDrawer = function () {
        const dr = document.getElementById('svBagDrawer');
        const bd = document.getElementById('svDrawerBackdrop');
        if (!dr) {
            window.location.href = '/Bag';
            return;
        }
        dr.classList.add('open');
        if (bd) bd.classList.add('open');
        refreshBagDrawer();
    };

    window.closeBagDrawer = function () {
        const dr = document.getElementById('svBagDrawer');
        const bd = document.getElementById('svDrawerBackdrop');
        if (dr) dr.classList.remove('open');
        if (bd) bd.classList.remove('open');
    };

    window.refreshBagDrawer = function () {
        const body = document.getElementById('svBagDrawerBody');
        const foot = document.getElementById('svBagDrawerFoot');
        const shipBox = document.getElementById('svBagShippingBox');
        const sub = document.getElementById('svBagDrawerSub');
        if (!body) return;

        fetch('/api/bag/summary')
            .then(r => r.json())
            .then(data => {
                syncBagBadges(data.units, data.merchandiseSum);
                if (!data.lines || data.lines.length === 0) {
                    if (sub) sub.textContent = 'Пока пусто';
                    if (shipBox) shipBox.style.display = 'none';
                    if (foot) foot.style.display = 'none';
                    body.innerHTML = `
                        <div style="text-align:center; padding: 36px 12px;">
                            <p style="font-weight:700; font-size:1.05rem; margin-bottom:8px;">Корзина пуста</p>
                            <p style="font-size:0.94rem; color:var(--ink-muted); margin-bottom:18px;">Выберите гитару, синтезатор или винил на витрине</p>
                            <a href="/" class="sv-btn sv-btn-primary">Открыть витрину</a>
                        </div>`;
                    return;
                }

                if (sub) sub.textContent = `${data.units} поз. на ${formatRub(data.merchandiseSum)}`;
                if (shipBox) {
                    shipBox.style.display = 'block';
                    const pct = Math.min(100, Math.round((data.merchandiseSum / (data.freeThreshold || 6000)) * 100));
                    const fill = document.getElementById('svBagShippingBar');
                    const txt = document.getElementById('svBagShippingText');
                    if (fill) fill.style.width = pct + '%';
                    if (txt) {
                        txt.innerHTML = data.missingForFree > 0
                            ? `До бесплатной доставки: <strong>${formatRub(data.missingForFree)}</strong>`
                            : `<strong style="color:var(--olive);">Бесплатная доставка открыта!</strong>`;
                    }
                }

                let html = '<div style="display:flex; flex-direction:column; gap:12px;">';
                data.lines.forEach(line => {
                    html += `
                        <div class="sv-mini-bag-item" style="display:flex; gap:12px; align-items:center; padding:12px; border:1px solid var(--line); border-radius:var(--radius-sm); background:var(--surface-soft); overflow:hidden; min-width:0;">
                            <img src="${escapeHtml(line.artworkPath)}" alt="" style="width:52px; height:52px; flex-shrink:0; object-fit:contain; background:#fff; border-radius:8px; padding:4px;" />
                            <div style="flex:1; min-width:0; overflow:hidden;">
                                <a href="/Showcase/Item/${line.instrumentId}" style="font-weight:700; font-size:0.92rem; text-decoration:none; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${escapeHtml(line.title)}</a>
                                <div style="font-size:0.84rem; color:var(--ink-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${formatRub(line.unitPrice)} × ${line.quantity}</div>
                                <div style="display:flex; align-items:center; gap:6px; margin-top:7px;">
                                    <button type="button" class="sv-btn sv-btn-outline sv-btn-sm" onclick="drawerSetQty(${line.instrumentId}, ${line.quantity - 1})">−</button>
                                    <span style="font-weight:700; font-size:0.92rem; min-width:20px; text-align:center;">${line.quantity}</span>
                                    <button type="button" class="sv-btn sv-btn-outline sv-btn-sm" onclick="drawerSetQty(${line.instrumentId}, ${line.quantity + 1})">+</button>
                                </div>
                            </div>
                            <div style="text-align:right; flex-shrink:0;">
                                <div class="sv-price" style="font-size:0.98rem; color:var(--olive);">${formatRub(line.lineTotal)}</div>
                                <button type="button" class="sv-btn sv-btn-ghost sv-btn-sm" style="color:var(--danger); margin-top:4px;" onclick="drawerRemove(${line.instrumentId})">Убрать</button>
                            </div>
                        </div>`;
                });
                html += '</div>';
                body.innerHTML = html;

                if (foot) {
                    foot.style.display = 'block';
                    const feeEl = document.getElementById('svBagDrawerFee');
                    const totEl = document.getElementById('svBagDrawerTotal');
                    if (feeEl) feeEl.textContent = data.courierFee === 0 ? 'Бесплатно' : formatRub(data.courierFee);
                    if (totEl) totEl.textContent = formatRub(data.merchandiseSum + data.courierFee);
                }
            });
    };

    window.drawerSetQty = function (id, qty) {
        if (qty <= 0) {
            drawerRemove(id);
            return;
        }
        setBagQty(id, qty).then(() => refreshBagDrawer());
    };

    window.drawerRemove = function (id) {
        removeBagLine(id).then(() => refreshBagDrawer());
    };

    window.toggleBookmark = function (btn, instrumentId) {
        const fd = new FormData();
        fd.append('id', instrumentId);
        return vaultFetch('/api/showcase/bookmark', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (!res.ok) return res;
                document.querySelectorAll(`[data-bookmark-id="${instrumentId}"]`).forEach(el => {
                    el.classList.toggle('is-fav', res.active);
                    const label = el.querySelector('.js-fav-label');
                    if (label) label.textContent = res.active ? 'В избранном' : 'В избранное';
                });
                syncCounterBadges('.js-fav-count', res.total);
                vaultToast(res.active ? 'Добавлено в избранное' : 'Убрано из избранного', res.active ? 'ok' : 'info');
                return res;
            });
    };

    window.toggleLike = function (btn, instrumentId) {
        const fd = new FormData();
        fd.append('id', instrumentId);
        return vaultFetch('/api/showcase/like', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (!res.ok) return res;
                document.querySelectorAll(`[data-like-id="${instrumentId}"]`).forEach(el => {
                    el.classList.toggle('is-liked', !!res.liked);
                    const countEl = el.querySelector('.js-like-count');
                    if (countEl) countEl.textContent = res.likesCount ?? 0;
                });
                vaultToast(res.liked ? 'Отмечено «Нравится»' : 'Отметка снята', res.liked ? 'ok' : 'info');
                return res;
            })
            .catch(() => vaultToast('Ошибка при обновлении лайка', 'err'));
    };

    function syncVersusState(res) {
        const ids = new Set((res.currentIds || []).map(Number));
        document.querySelectorAll('[data-versus-id]').forEach(el => {
            const id = parseInt(el.getAttribute('data-versus-id') || '0', 10);
            const active = ids.has(id);
            el.classList.toggle('is-cmp', active);
            const label = el.querySelector('.js-cmp-label');
            if (label) label.textContent = active ? 'В сравнении' : 'Сравнить';
        });

        syncCounterBadges('.js-cmp-count', res.total || 0);

        const metaType = document.querySelector('meta[name="sv-versus-type"]');
        if (metaType) metaType.content = res.targetGearType || '';

        const dock = document.getElementById('svVersusDock');
        if (dock) {
            dock.classList.toggle('open', (res.total || 0) > 0);
            const typeEl = dock.querySelector('.js-cmp-type-label');
            const cntEl = dock.querySelector('.js-cmp-count-inline');
            const totEl = dock.querySelector('.js-cmp-total-inline');
            const filterLink = document.getElementById('svVersusFilterSameLink');
            const openLink = document.getElementById('svVersusOpenLink');
            if (typeEl) typeEl.textContent = res.targetGearType || 'Сравнение';
            if (cntEl) cntEl.textContent = typeof res.groupCount === 'number' ? res.groupCount : (res.total || 0);
            if (totEl) totEl.textContent = res.total || 0;
            if (filterLink && res.targetGearType) {
                filterLink.href = '/?gearType=' + encodeURIComponent(res.targetGearType);
            }
            if (openLink) {
                openLink.href = res.targetGearType
                    ? '/Showcase/Versus?group=' + encodeURIComponent(res.targetGearType)
                    : '/Showcase/Versus';
            }
        }
    }

    window.toggleVersus = function (btn, instrumentId) {
        const fd = new FormData();
        fd.append('id', instrumentId);

        return vaultFetch('/api/showcase/versus', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (!res.ok) {
                    if (res.message) vaultToast(res.message, 'err');
                    return res;
                }

                syncVersusState(res);
                const groupLabel = res.targetGearType || 'Сравнение';
                const countText = `${res.groupCount} из 4`;
                vaultToast(
                    res.active
                        ? `Добавлено к сравнению: «${groupLabel}» (${countText})`
                        : `Убрано из сравнения: «${groupLabel}» (${countText})`,
                    res.active ? 'ok' : 'info'
                );
                return res;
            });
    };

    window.clearVersusGroup = function (gearType) {
        const fd = new FormData();
        fd.append('gearType', gearType);
        return vaultFetch('/api/showcase/versus/clear-group', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (!res.ok) return res;
                syncVersusState({ total: res.total || 0, currentIds: res.currentIds || [], targetGearType: '', groupCount: 0 });
                vaultToast(`Группа «${gearType}» очищена`, 'info');
                return res;
            });
    };

    window.clearVersusAll = function () {
        return vaultFetch('/api/showcase/versus/clear', { method: 'POST' })
            .then(r => r.json())
            .then(res => {
                if (!res.ok) return res;
                syncVersusState({ total: 0, currentIds: [], targetGearType: '', groupCount: 0 });
                vaultToast('Весь список сравнения очищен', 'info');
                return res;
            });
    };

    window.openWaitlistModal = function (instrumentId) {
        const modal = document.getElementById('svWaitlistModal');
        const idField = document.getElementById('svWaitlistItemId');
        const emailField = document.getElementById('svWaitlistEmail');
        if (!modal || !idField || !emailField) return;
        idField.value = instrumentId;
        const userEmail = document.querySelector('meta[name="sv-user-email"]')?.content || '';
        if (userEmail) emailField.value = userEmail;
        modal.classList.add('open');
        setTimeout(() => emailField.focus(), 80);
    };

    window.closeWaitlistModal = function () {
        document.getElementById('svWaitlistModal')?.classList.remove('open');
    };

    let _pendingConfirm = null;
    window.vaultConfirm = function (title, message, onConfirm) {
        const modal = document.getElementById('svConfirmModal');
        if (!modal) {
            onConfirm();
            return;
        }
        document.getElementById('svConfirmTitle').textContent = title || 'Подтвердите действие';
        document.getElementById('svConfirmBody').textContent = message || 'Вы уверены?';
        _pendingConfirm = onConfirm;
        modal.classList.add('open');
    };

    window.closeConfirmModal = function () {
        document.getElementById('svConfirmModal')?.classList.remove('open');
        _pendingConfirm = null;
    };

    window.confirmFormSubmit = function (ev, form, title, message) {
        if (form.dataset.svConfirmed === 'yes') {
            form.dataset.svConfirmed = 'no';
            return true;
        }
        ev.preventDefault();
        vaultConfirm(title, message, () => {
            form.dataset.svConfirmed = 'yes';
            form.submit();
        });
        return false;
    };

    window.markAlertRead = function (btn, alertId) {
        const fd = new FormData();
        fd.append('id', alertId);
        vaultFetch('/api/alerts/read', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (!res.ok) return;
                const card = document.getElementById(`alert-card-${alertId}`);
                if (card) card.style.opacity = '0.68';
                if (btn) btn.remove();
                syncCounterBadges('.js-alert-count', res.unread);
                vaultToast('Уведомление прочитано', 'ok');
            });
    };

    window.trackViewedInstrument = function (id) {
        try {
            const list = JSON.parse(localStorage.getItem(RECENT_STORAGE_KEY) || '[]').filter(x => x !== id);
            list.unshift(id);
            localStorage.setItem(RECENT_STORAGE_KEY, JSON.stringify(list.slice(0, 6)));
        } catch { }
    };

    window.renderRecentlyViewedStrip = function (targetId, excludeId = null) {
        const host = document.getElementById(targetId);
        if (!host) return;
        let ids = [];
        try {
            ids = JSON.parse(localStorage.getItem(RECENT_STORAGE_KEY) || '[]')
                .filter(x => x !== excludeId)
                .slice(0, 4);
        } catch { }
        if (ids.length === 0) return;

        fetch(`/api/showcase/batch?ids=${ids.join(',')}`)
            .then(r => r.json())
            .then(items => {
                if (!items || items.length === 0) return;
                let cards = '';
                items.forEach(p => {
                    cards += `
                        <a href="/Showcase/Item/${p.id}" class="sv-card sv-compact-card" style="padding:14px; display:flex; align-items:center; gap:12px; text-decoration:none; overflow:hidden; min-width:0;">
                            <img src="${escapeHtml(p.artworkPath)}" alt="" style="width:56px; height:56px; flex-shrink:0; object-fit:contain; background:#fff; border:1px solid var(--line); border-radius:8px; padding:4px;" />
                            <div class="sv-compact-card-text" style="flex:1; min-width:0; overflow:hidden;">
                                <div style="font-weight:700; font-size:0.92rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${escapeHtml(p.title)}</div>
                                <div class="sv-price" style="font-size:0.95rem; color:${p.hasClearanceDiscount ? 'var(--terracotta)' : 'var(--olive)'}; margin-top:3px;">${formatRub(p.finalPrice)}</div>
                            </div>
                        </a>`;
                });
                host.innerHTML = `
                    <div style="margin-top:32px;">
                        <h3 style="font-size:1.2rem; margin-bottom:14px;">Вы недавно просматривали</h3>
                        <div class="sv-grid-4">${cards}</div>
                    </div>`;
            })
            .catch(() => { });
    };

    function wireLiveSearch() {
        const input = document.getElementById('svSearchInput');
        const box = document.getElementById('svSearchDropdown');
        if (!input || !box) return;
        let timer = null;

        input.addEventListener('input', () => {
            clearTimeout(timer);
            const q = input.value.trim();
            if (q.length < 2) {
                box.classList.add('hidden');
                box.innerHTML = '';
                return;
            }
            timer = setTimeout(() => {
                fetch(`/api/showcase/search?q=${encodeURIComponent(q)}`)
                    .then(r => r.json())
                    .then(items => {
                        if (!items || items.length === 0) {
                            box.innerHTML = `<div style="padding:16px; text-align:center; font-size:0.94rem; color:var(--ink-muted);">Ничего не найдено</div>`;
                            box.classList.remove('hidden');
                            return;
                        }
                        let html = '';
                        items.forEach(it => {
                            const tag = it.hasClearanceDiscount
                                ? `<span class="sv-badge sv-badge-terracotta" style="flex-shrink:0;">−30%</span>`
                                : (it.isSoldOut ? `<span class="sv-badge sv-badge-neutral" style="flex-shrink:0;">Ожидается</span>` : '');
                            html += `
                                <a href="/Showcase/Item/${it.id}" class="sv-search-hit">
                                    <img src="${escapeHtml(it.artworkPath)}" alt="" />
                                    <div style="flex:1; min-width:0; overflow:hidden;">
                                        <div style="display:flex; align-items:center; gap:8px; min-width:0;">
                                            <span style="flex:1; min-width:0; font-weight:700; font-size:0.95rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${escapeHtml(it.title)}</span>
                                            ${tag}
                                        </div>
                                        <div style="font-size:0.84rem; color:var(--ink-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-top:2px;">${escapeHtml(it.gearType || it.section)}</div>
                                    </div>
                                    <div class="sv-price" style="flex-shrink:0; font-size:0.96rem; color:${it.hasClearanceDiscount ? 'var(--terracotta)' : 'var(--ink)'};">${formatRub(it.finalPrice)}</div>
                                </a>`;
                        });
                        html += `<a href="/?search=${encodeURIComponent(q)}" style="display:block; text-align:center; padding:12px; font-size:0.92rem; font-weight:700; color:var(--olive); background:var(--surface-soft); text-decoration:none;">Все результаты по запросу →</a>`;
                        box.innerHTML = html;
                        box.classList.remove('hidden');
                    })
                    .catch(() => { });
            }, 220);
        });

        document.addEventListener('click', e => {
            if (!input.contains(e.target) && !box.contains(e.target)) {
                box.classList.add('hidden');
            }
        });
    }

    function bumpAlertCounter() {
        document.querySelectorAll('.js-alert-count').forEach(el => {
            const val = (parseInt(el.textContent || '0', 10) || 0) + 1;
            el.textContent = val;
            el.style.display = 'inline-block';
        });
    }

    if (typeof signalR !== 'undefined') {
        const hubConn = new signalR.HubConnectionBuilder()
            .withUrl('/lounge-hub')
            .withAutomaticReconnect()
            .build();

        window.vaultHubConnection = hubConn;

        hubConn.on('OrderProgressChanged', data => {
            if (!data) return;
            const myId = document.querySelector('meta[name="sv-owner-key"]')?.content || '';
            if (!data.ownerKey || data.ownerKey === myId) {
                vaultToast(`Заказ ${data.referenceCode}: этап «${data.stage}»`, 'info');
                bumpAlertCounter();
            }
            const liveBadge = document.getElementById('svLiveOrderStage');
            if (liveBadge && liveBadge.dataset.orderId === data.orderId) {
                liveBadge.textContent = `Этап: ${data.stage}`;
            }
        });

        hubConn.on('ItemBackInStock', data => {
            if (!data) return;
            vaultToast(`Поступление: «${data.title}» снова на складе (${data.stock} шт.)!`, 'ok');
            bumpAlertCounter();
        });

        hubConn.on('FreshOrderAlert', data => {
            const staff = document.querySelector('meta[name="sv-staff"]')?.content === 'true';
            if (staff && data) {
                vaultToast(`Новый заказ ${data.referenceCode} от ${data.recipientName} (${formatRub(data.grandTotal)})`, 'info');
            }
        });

        window.vaultHubReady = hubConn.start().then(() => true).catch(() => false);
    }

    document.addEventListener('DOMContentLoaded', () => {
        wireLiveSearch();

        const waitlistForm = document.getElementById('svWaitlistForm');
        if (waitlistForm) {
            waitlistForm.addEventListener('submit', e => {
                e.preventDefault();
                const id = document.getElementById('svWaitlistItemId').value;
                const email = document.getElementById('svWaitlistEmail').value.trim();
                if (!email) return;

                const fd = new FormData();
                fd.append('id', id);
                fd.append('email', email);
                vaultFetch('/api/showcase/waitlist', { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(res => {
                        closeWaitlistModal();
                        vaultToast(res.message || 'Готово', res.ok ? (res.created ? 'ok' : 'info') : 'err');
                    });
            });
        }

        const confirmBtn = document.getElementById('svConfirmOkBtn');
        if (confirmBtn) {
            confirmBtn.addEventListener('click', () => {
                const fn = _pendingConfirm;
                closeConfirmModal();
                if (typeof fn === 'function') fn();
            });
        }
    });
})();

document.addEventListener('click', e => {
    const btn = e.target.closest('[data-toggle-password]');
    if (!btn) return;
    const wrap = btn.closest('.sv-password-wrap');
    const input = wrap?.querySelector('input');
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
    btn.setAttribute('aria-label', show ? 'Скрыть пароль' : 'Показать пароль');
    const eye = btn.querySelector('[data-eye]');
    const eyeOff = btn.querySelector('[data-eye-off]');
    if (eye) eye.style.display = show ? 'none' : '';
    if (eyeOff) eyeOff.style.display = show ? '' : 'none';
});

(function () {
    const emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    function getOtherField(form, otherSpec) {
        if (!otherSpec) return null;
        const prop = otherSpec.replace(/^\*\./, '');
        return form.querySelector(`[name$=".${prop}"]`) || form.querySelector(`[name="${prop}"]`);
    }

    function validateField(form, field) {
        if (!field || field.type === 'hidden' || field.disabled) return true;
        if (field.dataset.val !== 'true') return true;

        let err = '';
        const isCheckbox = field.type === 'checkbox';
        const val = isCheckbox ? (field.checked ? 'true' : '') : field.value;
        const trimmed = isCheckbox ? val : val.trim();

        if (!err && field.dataset.valRequired) {
            if (isCheckbox ? !field.checked : trimmed.length === 0) {
                err = field.dataset.valRequired;
            }
        }

        if (!err && isCheckbox && field.dataset.valRange && !field.checked) {
            err = field.dataset.valRange;
        }

        if (!err && !isCheckbox && trimmed.length > 0) {
            if (field.dataset.valEmail && !emailRe.test(trimmed)) {
                err = field.dataset.valEmail;
            }
            if (!err && (field.dataset.valLengthMin || field.dataset.valLengthMax)) {
                const min = parseInt(field.dataset.valLengthMin || '0', 10);
                const max = parseInt(field.dataset.valLengthMax || '999999', 10);
                if (val.length < min || val.length > max) {
                    err = field.dataset.valLength || `Длина от ${min} до ${max} символов`;
                }
            }
            if (!err && field.dataset.valRegexPattern) {
                try {
                    const re = new RegExp(field.dataset.valRegexPattern);
                    if (!re.test(trimmed)) {
                        err = field.dataset.valRegex || 'Неверный формат';
                    }
                } catch { }
            }
            if (!err && field.dataset.valEqualtoOther) {
                const other = getOtherField(form, field.dataset.valEqualtoOther);
                if (other && val !== other.value) {
                    err = field.dataset.valEqualto || 'Значения не совпадают';
                }
            }
        }

        const msgSpan = form.querySelector(`[data-valmsg-for="${CSS.escape(field.name)}"]`);
        if (msgSpan) {
            msgSpan.textContent = err;
            msgSpan.classList.toggle('field-validation-error', !!err);
            msgSpan.classList.toggle('field-validation-valid', !err);
        }

        if (!isCheckbox) {
            field.classList.toggle('input-validation-error', !!err);
            field.classList.toggle('is-valid', !err && trimmed.length > 0);
        }

        return !err;
    }

    function formatRuPhone(raw) {
        let digits = raw.replace(/\D/g, '');
        if (!digits) return '';
        if (digits[0] === '8') digits = '7' + digits.slice(1);
        else if (digits[0] === '9') digits = '7' + digits;
        else if (digits[0] !== '7') digits = '7' + digits;
        digits = digits.slice(0, 11);

        let out = '+7';
        if (digits.length > 1) out += ' (' + digits.slice(1, 4);
        if (digits.length >= 4) out += ') ' + digits.slice(4, 7);
        if (digits.length >= 7) out += '-' + digits.slice(7, 9);
        if (digits.length >= 9) out += '-' + digits.slice(9, 11);
        return out;
    }

    function updatePasswordRules(input) {
        const targetId = input.dataset.pwRules;
        if (!targetId) return;
        const box = document.getElementById(targetId);
        if (!box) return;
        const v = input.value;
        const checks = {
            len: v.length >= 6,
            letter: /[a-zA-Zа-яА-ЯёЁ]/.test(v),
            digit: /\d/.test(v)
        };
        box.querySelectorAll('[data-rule]').forEach(el => {
            const ok = !!checks[el.dataset.rule];
            el.classList.toggle('ok', ok);
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('form[data-sv-validate]').forEach(form => {
            const fields = Array.from(form.querySelectorAll('input, select, textarea'))
                .filter(f => f.type !== 'hidden' && f.type !== 'submit');

            fields.forEach(field => {
                if (field.dataset.pwRules) {
                    updatePasswordRules(field);
                }

                field.addEventListener('blur', () => {
                    field.dataset.svTouched = '1';
                    validateField(form, field);
                });

                const onInput = () => {
                    if (field.dataset.phoneRu !== undefined) {
                        const formatted = formatRuPhone(field.value);
                        if (formatted !== field.value) field.value = formatted;
                    }
                    if (field.dataset.pwRules) {
                        updatePasswordRules(field);
                    }
                    if (field.dataset.svTouched === '1' || field.classList.contains('input-validation-error')) {
                        validateField(form, field);
                    }
                    // если изменился пароль, сразу перепроверяем поле подтверждения пароля
                    fields.forEach(other => {
                        if (other.dataset.valEqualtoOther &&
                            getOtherField(form, other.dataset.valEqualtoOther) === field &&
                            (other.dataset.svTouched === '1' || other.value.length > 0)) {
                            validateField(form, other);
                        }
                    });
                };

                field.addEventListener('input', onInput);
                if (field.type === 'checkbox') {
                    field.addEventListener('change', () => {
                        field.dataset.svTouched = '1';
                        validateField(form, field);
                    });
                }
            });

            form.addEventListener('submit', e => {
                let firstInvalid = null;
                fields.forEach(field => {
                    field.dataset.svTouched = '1';
                    const ok = validateField(form, field);
                    if (!ok && !firstInvalid) firstInvalid = field;
                });
                if (firstInvalid) {
                    e.preventDefault();
                    firstInvalid.focus();
                }
            });
        });
    });
})();
