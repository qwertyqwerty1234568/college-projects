/* Интерфейс панели управления и API-консоли «КомфортОтдых» */
(() => {
  'use strict';

  const state = {
    section: 'dashboard',
    countries: [],
    clients: [],
    tours: [],
    bookings: [],
    lastRawJson: '',
  };

  const ICON_REFRESH = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>';
  const ICON_PLUS = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>';
  const STAR_PATH = 'M12 2.5 14.9 8.6l6.6.9-4.8 4.6 1.2 6.6L12 17.5 6.1 20.7l1.2-6.6-4.8-4.6 6.6-.9L12 2.5z';

  const SECTION_META = {
    dashboard: {
      code: 'ops-01',
      title: 'Сводка',
      subtitle: 'Оперативная картина продаж, маршрутов и загрузки рейсов',
      action: { label: 'Обновить данные', icon: ICON_REFRESH, className: 'btn-outline', onClick: () => loadDashboard() },
    },
    countries: {
      code: 'dir-02',
      title: 'Страны',
      subtitle: 'Справочник направлений, визовых правил и расчётных валют',
      action: { label: 'Добавить страну', icon: ICON_PLUS, className: 'btn-primary', onClick: () => openCountryModal() },
    },
    clients: {
      code: 'crm-03',
      title: 'Клиенты',
      subtitle: 'Реестр пассажиров, контактные данные и история бронирований',
      action: { label: 'Добавить клиента', icon: ICON_PLUS, className: 'btn-primary', onClick: () => openClientModal() },
    },
    tours: {
      code: 'cat-04',
      title: 'Туры',
      subtitle: 'Каталог программ с контролем квоты мест, тарифов и статусов',
      action: { label: 'Добавить тур', icon: ICON_PLUS, className: 'btn-primary', onClick: () => openTourModal() },
    },
    bookings: {
      code: 'bkg-05',
      title: 'Бронирования',
      subtitle: 'Журнал заявок с транзакционным пересчётом мест и выручки',
      action: { label: 'Новое бронирование', icon: ICON_PLUS, className: 'btn-navy', onClick: () => openBookingModal() },
    },
    tester: {
      code: 'api-06',
      title: 'API-консоль',
      subtitle: 'Интерактивная консоль для отладки всех REST-эндпоинтов',
      action: null,
    },
  };

  const BOOKING_STATUS_LABELS = {
    paid: 'Оплачено',
    confirmed: 'Подтверждено',
    pending: 'Ожидает',
    cancelled: 'Отменено',
  };

  const BOOKING_STATUS_COLORS = {
    paid: '#15803D',
    confirmed: '#1D4ED8',
    pending: '#A16207',
    cancelled: '#B91C1C',
  };

  const TOUR_STATUS_LABELS = {
    active: { text: 'Активный', cls: 'badge-success' },
    sold_out: { text: 'Мест нет', cls: 'badge-danger' },
    draft: { text: 'Черновик', cls: 'badge-neutral' },
    archived: { text: 'Архив', cls: 'badge-warning' },
  };

  const API_ENDPOINTS = [
    { group: 'Система', method: 'GET', url: '/api/health', desc: 'Проверка состояния API и подключения к SQLite' },
    { group: 'Система', method: 'GET', url: '/api/stats', desc: 'Сводная аналитика и выручка' },

    { group: 'Страны', method: 'GET', url: '/api/countries?limit=20', desc: 'Полный список стран' },
    { group: 'Страны', method: 'GET', url: '/api/countries?q=исп', desc: 'Поиск по кириллице (Испания)' },
    { group: 'Страны', method: 'GET', url: '/api/countries?visa_required=0', desc: 'Фильтр безвизовых направлений' },
    { group: 'Страны', method: 'GET', url: '/api/countries/1', desc: 'Карточка Испании (ES) и её туры' },
    {
      group: 'Страны', method: 'POST', url: '/api/countries', desc: 'Добавить страну (201 / 409 / 422)',
      body: { name: 'Исландия', code: 'IS', continent: 'Европа', visa_required: true, currency: 'ISK', capital: 'Рейкьявик', description: 'Ледники, гейзеры и маршруты Золотого кольца.' },
    },
    {
      group: 'Страны', method: 'PATCH', url: '/api/countries/1', desc: 'Частично обновить страну',
      body: { capital: 'Мадрид', visa_required: true },
    },
    { group: 'Страны', method: 'DELETE', url: '/api/countries/1', desc: 'Удалить страну (409 если привязаны туры)' },

    { group: 'Клиенты', method: 'GET', url: '/api/clients?limit=20', desc: 'Реестр клиентов' },
    { group: 'Клиенты', method: 'GET', url: '/api/clients?city=Казань', desc: 'Фильтр клиентов по городу' },
    { group: 'Клиенты', method: 'GET', url: '/api/clients/1', desc: 'Карточка клиента и его бронирования' },
    {
      group: 'Клиенты', method: 'POST', url: '/api/clients', desc: 'Создать клиента',
      body: { full_name: 'Соловьёв Артём Денисович', email: 'a.solovyev@komfort-mail.ru', phone: '+7 (915) 642-18-09', passport_number: '4521 884312', birth_date: '1991-07-19', city: 'Челябинск', notes: 'Новый пассажир из API-консоли' },
    },
    {
      group: 'Клиенты', method: 'PATCH', url: '/api/clients/1', desc: 'Обновить клиента',
      body: { city: 'Казань', notes: 'Приоритетное обслуживание' },
    },
    { group: 'Клиенты', method: 'DELETE', url: '/api/clients/10', desc: 'Удалить клиента (каскад броней)' },

    { group: 'Туры', method: 'GET', url: '/api/tours?limit=20', desc: 'Полный каталог туров' },
    { group: 'Туры', method: 'GET', url: '/api/tours?status=active&min_price=100000&max_price=200000&sort=price', desc: 'Фильтр активных туров по цене' },
    { group: 'Туры', method: 'GET', url: '/api/tours/6', desc: 'Тур со статусом sold_out (Тромсё, NO)' },
    {
      group: 'Туры', method: 'POST', url: '/api/tours', desc: 'Создать тур',
      body: { country_id: 2, title: 'Остров Фукуок: океан и закаты', description: 'Прямой перелёт на южный остров Вьетнама.', price: 156000, duration_days: 9, start_date: '2027-08-10', end_date: '2027-08-18', hotel_name: 'JW Marriott Phu Quoc', hotel_rating: 5, max_participants: 12, status: 'active' },
    },
    {
      group: 'Туры', method: 'PATCH', url: '/api/tours/1', desc: 'Обновить цену тура',
      body: { price: 142000 },
    },
    { group: 'Туры', method: 'DELETE', url: '/api/tours/1', desc: 'Удалить тур (409 если есть брони)' },

    { group: 'Бронирования', method: 'GET', url: '/api/bookings?limit=20', desc: 'Список всех бронирований' },
    { group: 'Бронирования', method: 'GET', url: '/api/bookings?status=paid', desc: 'Фильтр оплаченных заявок' },
    { group: 'Бронирования', method: 'GET', url: '/api/bookings/3', desc: 'Карточка бронирования (NO, Тромсё)' },
    {
      group: 'Бронирования', method: 'POST', url: '/api/bookings', desc: 'Создать бронь (транзакция мест)',
      body: { client_id: 9, tour_id: 4, persons_count: 2, status: 'confirmed', notes: 'Заявка через API-консоль' },
    },
    {
      group: 'Бронирования', method: 'PATCH', url: '/api/bookings/6', desc: 'Перевести ожидание в оплачено',
      body: { status: 'paid' },
    },
    { group: 'Бронирования', method: 'DELETE', url: '/api/bookings/8', desc: 'Удалить бронирование (возврат мест)' },
  ];

  // Вспомогательные функции
  const $ = (sel) => document.querySelector(sel);
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const money = (v) => new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 0 }).format(Number(v) || 0);
  const fmtDate = (s) => {
    if (!s) return '—';
    const d = String(s).slice(0, 10);
    const p = d.split('-');
    return p.length === 3 ? `${p[2]}.${p[1]}.${p[0]}` : d;
  };
  const pluralRecords = (n) => {
    const abs = Math.abs(Number(n) || 0) % 100;
    const n1 = abs % 10;
    if (abs > 10 && abs < 20) return `${n} записей`;
    if (n1 > 1 && n1 < 5) return `${n} записи`;
    if (n1 === 1) return `${n} запись`;
    return `${n} записей`;
  };
  const stars = (n) => {
    const count = Math.max(0, Math.min(5, Number(n) || 0));
    if (!count) return '<span class="text-muted">—</span>';
    const items = Array.from({ length: 5 }, (_, i) => {
      const filled = i < count;
      return `<svg viewBox="0 0 24 24" width="16" height="16" class="${filled ? '' : 'is-empty'}" fill="${filled ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="${STAR_PATH}"/></svg>`;
    }).join('');
    return `<span class="stars" aria-label="Рейтинг отеля: ${count} из 5">${items}</span>`;
  };
  const ratingOptionLabel = (r) => {
    if (r === 1) return '1 звезда';
    if (r >= 2 && r <= 4) return `${r} звезды`;
    return `${r} звёзд`;
  };
  const routeCode = (code, id) => `${String(code || 'KO').toUpperCase()}-${String(id).padStart(2, '0')}`;
  const isoBadge = (code, visaRequired = null) => {
    const cls = visaRequired === null ? '' : (visaRequired ? 'visa' : 'free');
    const dot = visaRequired === null ? '' : '<span class="iso-dot" aria-hidden="true"></span>';
    return `<span class="iso-code ${cls}">${dot}<span>${esc(code)}</span></span>`;
  };

  function toast(message, type = 'success') {
    const el = document.createElement('div');
    el.className = `toast ${type}`;
    el.textContent = message;
    $('#toastContainer').appendChild(el);
    setTimeout(() => el.remove(), 4200);
  }

  function formatApiError(payload, fallback = 'Произошла ошибка') {
    if (!payload || !payload.error) return fallback;
    let msg = payload.error.message || fallback;
    const fields = payload.error.details && payload.error.details.fields;
    if (fields && typeof fields === 'object') {
      const list = Object.values(fields).flat().filter(Boolean);
      if (list.length) msg = `${msg} ${list.join(' ')}`;
    }
    return msg;
  }

  async function api(url, options = {}) {
    const headers = { Accept: 'application/json', ...(options.headers || {}) };
    if (options.body !== undefined) {
      headers['Content-Type'] = 'application/json';
    }
    const resp = await fetch(url, { ...options, headers });
    if (resp.status === 204) {
      return { ok: true, status: 204, data: null };
    }
    let json = null;
    try {
      json = await resp.json();
    } catch {
      json = null;
    }
    if (!resp.ok) {
      const err = new Error(formatApiError(json, `HTTP ${resp.status}`));
      err.status = resp.status;
      err.payload = json;
      throw err;
    }
    return { ok: true, status: resp.status, data: json.data, meta: json.meta || null };
  }

  function debounce(fn, ms = 250) {
    let t;
    return (...args) => {
      clearTimeout(t);
      t = setTimeout(() => fn(...args), ms);
    };
  }

  function startClock() {
    const el = $('#opsClock');
    const tick = () => {
      const now = new Date();
      const t = now.toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
      const d = now.toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' });
      el.textContent = `${d} · ${t}`;
    };
    tick();
    setInterval(tick, 1000);
  }

  // Модальное окно
  function openModal(title, html, tag = 'Форма') {
    $('#modalTag').textContent = tag;
    $('#modalTitle').textContent = title;
    $('#modalBody').innerHTML = html;
    $('#modalBackdrop').hidden = false;
  }

  function closeModal() {
    $('#modalBackdrop').hidden = true;
    $('#modalBody').innerHTML = '';
  }

  $('#modalClose').addEventListener('click', closeModal);
  $('#modalBackdrop').addEventListener('click', (e) => {
    if (e.target === $('#modalBackdrop')) closeModal();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !$('#modalBackdrop').hidden) closeModal();
  });

  // Навигация по разделам
  function switchSection(section) {
    if (!SECTION_META[section]) return;
    state.section = section;
    document.querySelectorAll('.nav-tab').forEach((btn) => btn.classList.toggle('active', btn.dataset.section === section));
    document.querySelectorAll('.section').forEach((sec) => sec.classList.toggle('active', sec.id === `section-${section}`));

    const meta = SECTION_META[section];
    $('#sectionCode').textContent = meta.code;
    $('#pageTitle').textContent = meta.title;
    $('#pageSubtitle').textContent = meta.subtitle;

    const actions = $('#topbarActions');
    actions.innerHTML = '';
    if (meta.action) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = `btn ${meta.action.className}`;
      btn.innerHTML = `${meta.action.icon || ''}<span>${esc(meta.action.label)}</span>`;
      btn.addEventListener('click', meta.action.onClick);
      actions.appendChild(btn);
    }

    if (section === 'dashboard') loadDashboard();
    if (section === 'countries') loadCountries();
    if (section === 'clients') loadClients();
    if (section === 'tours') loadTours();
    if (section === 'bookings') loadBookings();
  }

  document.querySelectorAll('.nav-tab').forEach((btn) => {
    btn.addEventListener('click', () => switchSection(btn.dataset.section));
  });
  document.addEventListener('click', (e) => {
    const goto = e.target.closest('[data-goto]');
    if (goto) switchSection(goto.dataset.goto);
  });
  document.addEventListener('keydown', (e) => {
    const goto = e.target.closest('[data-goto][role="button"]');
    if (goto && (e.key === 'Enter' || e.key === ' ')) {
      e.preventDefault();
      switchSection(goto.dataset.goto);
    }
  });

  // Проверка доступности API
  async function checkHealth() {
    const pill = $('#healthPill');
    try {
      const res = await api('/api/health');
      pill.className = 'telemetry-pill ok';
      pill.innerHTML = '<span class="telemetry-dot"></span><span class="telemetry-text">SQLite · онлайн</span>';
      return res;
    } catch {
      pill.className = 'telemetry-pill error';
      pill.innerHTML = '<span class="telemetry-dot"></span><span class="telemetry-text">Офлайн</span>';
      return null;
    }
  }

  // Предзагрузка справочников для фильтров и форм
  async function loadRefs() {
    const [cRes, clRes, tRes] = await Promise.all([
      api('/api/countries?limit=100'),
      api('/api/clients?limit=100'),
      api('/api/tours?limit=100'),
    ]);
    state.countries = cRes.data;
    state.clients = clRes.data;
    state.tours = tRes.data;
    populateFilters();
  }

  function populateFilters() {
    const tc = $('#tourCountryFilter');
    const prevC = tc.value;
    tc.innerHTML = '<option value="">Все страны</option>' + state.countries.map((c) => `<option value="${c.id}">${esc(c.name)} (${esc(c.code)})</option>`).join('');
    tc.value = prevC;

    const bt = $('#bookingTourFilter');
    const prevT = bt.value;
    bt.innerHTML = '<option value="">Все туры</option>' + state.tours.map((t) => `<option value="${t.id}">${esc(routeCode(t.country?.code, t.id))} · ${esc(t.title)}</option>`).join('');
    bt.value = prevT;
  }

  // Сводка
  async function loadDashboard() {
    try {
      const { data } = await api('/api/stats');
      const c = data.counts;
      const rev = data.revenue;

      $('#kpiGrid').innerHTML = `
        <div class="kpi-card kpi-card-accent">
          <div class="kpi-label">Выручка (подтв. и оплач.)</div>
          <div class="kpi-value">${money(rev.total_confirmed_paid)}</div>
          <div class="kpi-sub">Ожидание: ${money(rev.pending)}</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">Оплачено</div>
          <div class="kpi-value">${money(rev.paid)}</div>
          <div class="kpi-sub">Подтверждённые платежи</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">Активные туры</div>
          <div class="kpi-value">${c.active_tours}<span class="kpi-denom"> / ${c.tours}</span></div>
          <div class="kpi-sub">Свободных мест: ${c.available_spots}</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">Клиенты</div>
          <div class="kpi-value">${c.clients}</div>
          <div class="kpi-sub">Бронирований: ${c.bookings}</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-label">Направления</div>
          <div class="kpi-value">${c.countries}</div>
          <div class="kpi-sub">Стран в справочнике</div>
        </div>
      `;

      const top = data.top_countries || [];
      const maxRev = Math.max(1, ...top.map((x) => x.revenue || 0));
      const maxUnits = Math.max(1, ...top.map((x) => Math.max(x.bookings_count, x.tours_count)));

      $('#countriesChart').innerHTML = top.length
        ? top.map((x, idx) => {
            const pct = x.revenue > 0
              ? Math.max(8, Math.round((x.revenue / maxRev) * 100))
              : Math.max(6, Math.round((Math.max(x.bookings_count, x.tours_count) / maxUnits) * 30));
            return `
              <div class="route-row">
                <div class="route-country">
                  ${isoBadge(x.code)}
                  <span class="route-country-name">${esc(x.name)}</span>
                </div>
                <div class="route-track" title="Выручка: ${money(x.revenue)}">
                  <div class="route-fill ${idx === 0 ? 'is-top' : ''}" style="width:${pct}%"></div>
                </div>
                <div class="route-counts">${x.bookings_count} бр. · ${x.tours_count} т.</div>
                <div class="route-rev">${x.revenue > 0 ? money(x.revenue) : '—'}</div>
              </div>`;
          }).join('')
        : '<div class="empty-state">Нет данных по направлениям</div>';

      const bs = data.bookings_by_status || {};
      const totalB = Object.values(bs).reduce((a, b) => a + b, 0) || 1;
      const statusOrder = ['paid', 'confirmed', 'pending', 'cancelled'];

      $('#statusBreakdown').innerHTML = `
        <div class="status-panel-body">
          <div class="status-rail">
            ${statusOrder.map((k) => {
              const cnt = bs[k] || 0;
              const pct = (cnt / totalB) * 100;
              return pct > 0 ? `<div style="width:${pct}%;background:${BOOKING_STATUS_COLORS[k]}" title="${BOOKING_STATUS_LABELS[k]}: ${cnt}"></div>` : '';
            }).join('')}
          </div>
          <div class="status-list">
            ${statusOrder.map((k) => {
              const cnt = bs[k] || 0;
              const pct = Math.round((cnt / totalB) * 100);
              return `
                <div class="status-item">
                  <span class="status-dot" style="background:${BOOKING_STATUS_COLORS[k]}" aria-hidden="true"></span>
                  <span class="status-item-label">${BOOKING_STATUS_LABELS[k]}</span>
                  <span class="status-item-count">${cnt}</span>
                  <span class="status-item-pct">${pct}%</span>
                </div>`;
            }).join('')}
          </div>
        </div>
      `;

      const rb = data.recent_bookings || [];
      $('#recentBookingsBody').innerHTML = rb.length
        ? rb.map((b) => `
            <tr>
              <td>
                <div class="cell-code-inline">
                  <span class="route-code">${esc(routeCode(b.country_code, b.tour_id))}</span>
                  <span class="cell-id-muted mono">#${b.id}</span>
                </div>
              </td>
              <td><div class="cell-title">${esc(b.client_name)}</div></td>
              <td>
                <div class="cell-title">${esc(b.tour_title)}</div>
                <div class="cell-sub">${esc(b.country_name)} <span class="mono">(${esc(b.country_code)})</span></div>
              </td>
              <td class="text-right mono">${b.persons_count}</td>
              <td class="text-right mono cell-total">${money(b.total_price)}</td>
              <td>${renderBookingStatusBadge(b.status)}</td>
              <td class="text-right mono text-muted">${fmtDate(b.booked_at)}</td>
            </tr>`).join('')
        : '<tr><td colspan="7" class="empty-state">Бронирований пока нет</td></tr>';
    } catch (err) {
      toast(`Ошибка загрузки сводки: ${err.message}`, 'error');
    }
  }

  function renderBookingStatusBadge(status) {
    const map = {
      paid: 'badge-success',
      confirmed: 'badge-info',
      pending: 'badge-warning',
      cancelled: 'badge-danger',
    };
    return `<span class="badge ${map[status] || 'badge-neutral'}">${BOOKING_STATUS_LABELS[status] || esc(status)}</span>`;
  }

  // Страны
  async function loadCountries() {
    const params = new URLSearchParams({ limit: '100' });
    const q = $('#countrySearch').value.trim();
    const continent = $('#countryContinentFilter').value;
    const visa = $('#countryVisaFilter').value;
    if (q) params.set('q', q);
    if (continent) params.set('continent', continent);
    if (visa !== '') params.set('visa_required', visa);

    try {
      const { data, meta } = await api(`/api/countries?${params}`);
      if (!q && !continent && visa === '') state.countries = data;
      $('#countriesMeta').textContent = pluralRecords(meta.total);
      $('#countriesTableBody').innerHTML = data.length
        ? data.map((c) => `
            <tr>
              <td>${isoBadge(c.code, Boolean(c.visa_required))}</td>
              <td>
                <div class="cell-title">${esc(c.name)}</div>
                ${c.description ? `<div class="cell-sub">${esc(c.description.slice(0, 72))}${c.description.length > 72 ? '…' : ''}</div>` : ''}
              </td>
              <td>${esc(c.continent)}</td>
              <td>${esc(c.capital || '—')}</td>
              <td class="mono">${esc(c.currency)}</td>
              <td>${c.visa_required ? '<span class="badge badge-warning">Нужна виза</span>' : '<span class="badge badge-success">Без визы</span>'}</td>
              <td class="text-right mono cell-total">${c.tours_count}</td>
              <td>
                <div class="row-actions">
                  <button type="button" class="btn btn-outline btn-xs" onclick="appActions.editCountry(${c.id})">Изменить</button>
                  <button type="button" class="btn btn-danger btn-xs" onclick="appActions.deleteCountry(${c.id}, '${esc(c.name).replace(/'/g, "\\'")}')">Удалить</button>
                </div>
              </td>
            </tr>`).join('')
        : '<tr><td colspan="8" class="empty-state">Направления не найдены</td></tr>';
    } catch (err) {
      toast(err.message, 'error');
    }
  }

  function openCountryModal(country = null) {
    const isEdit = Boolean(country);
    openModal(
      isEdit ? `Страна: ${country.name} (${country.code})` : 'Новое направление',
      `
      <form id="countryForm">
        <div id="formError"></div>
        <div class="form-grid">
          <div class="form-group">
            <label>Название *</label>
            <input class="input" name="name" required value="${esc(country?.name || '')}" placeholder="Например, Исландия">
          </div>
          <div class="form-group">
            <label>Код ISO-2 *</label>
            <input class="input mono" name="code" required maxlength="2" value="${esc(country?.code || '')}" placeholder="IS">
          </div>
          <div class="form-group">
            <label>Регион или континент *</label>
            <select class="select" name="continent" required>
              ${['Европа', 'Азия', 'Африка', 'Северная Америка', 'Южная Америка', 'Океания'].map((ct) => `<option value="${ct}" ${country?.continent === ct ? 'selected' : ''}>${ct}</option>`).join('')}
            </select>
          </div>
          <div class="form-group">
            <label>Валюта (ISO) *</label>
            <input class="input mono" name="currency" required maxlength="5" value="${esc(country?.currency || '')}" placeholder="EUR">
          </div>
          <div class="form-group">
            <label>Столица</label>
            <input class="input" name="capital" value="${esc(country?.capital || '')}" placeholder="Рейкьявик">
          </div>
          <div class="form-group">
            <label class="checkbox-row">
              <input type="checkbox" name="visa_required" ${country?.visa_required ? 'checked' : ''}>
              <span>Требуется виза для въезда</span>
            </label>
          </div>
          <div class="form-group full">
            <label>Описание</label>
            <textarea class="textarea" name="description" rows="3" placeholder="Краткое описание направления">${esc(country?.description || '')}</textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" id="cancelModalBtn">Отмена</button>
          <button type="submit" class="btn btn-primary">${isEdit ? 'Сохранить' : 'Создать'}</button>
        </div>
      </form>
      `,
      'Страна'
    );
    $('#cancelModalBtn').addEventListener('click', closeModal);
    $('#countryForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      const body = {
        name: fd.get('name').trim(),
        code: fd.get('code').trim().toUpperCase(),
        continent: fd.get('continent'),
        currency: fd.get('currency').trim().toUpperCase(),
        capital: fd.get('capital').trim() || null,
        visa_required: fd.get('visa_required') === 'on',
        description: fd.get('description').trim() || null,
      };
      try {
        if (isEdit) {
          await api(`/api/countries/${country.id}`, { method: 'PUT', body: JSON.stringify(body) });
          toast(`Страна «${body.name}» обновлена`);
        } else {
          await api('/api/countries', { method: 'POST', body: JSON.stringify(body) });
          toast(`Страна «${body.name}» добавлена`);
        }
        closeModal();
        await loadRefs();
        loadCountries();
      } catch (err) {
        $('#formError').innerHTML = `<div class="form-error">${esc(err.message)}</div>`;
      }
    });
  }

  // Клиенты
  async function loadClients() {
    const params = new URLSearchParams({ limit: '100' });
    const q = $('#clientSearch').value.trim();
    const city = $('#clientCityFilter').value.trim();
    if (q) params.set('q', q);
    if (city) params.set('city', city);

    try {
      const { data, meta } = await api(`/api/clients?${params}`);
      if (!q && !city) state.clients = data;
      $('#clientsMeta').textContent = pluralRecords(meta.total);
      $('#clientsTableBody').innerHTML = data.length
        ? data.map((cl) => `
            <tr>
              <td class="mono text-muted">#${String(cl.id).padStart(2, '0')}</td>
              <td>
                <button type="button" class="cell-link" onclick="appActions.viewClient(${cl.id})">${esc(cl.full_name)}</button>
                ${cl.birth_date ? `<div class="cell-sub mono">Д. р. ${fmtDate(cl.birth_date)}</div>` : ''}
              </td>
              <td>
                <div>${esc(cl.email)}</div>
                <div class="cell-sub mono">${esc(cl.phone)}</div>
              </td>
              <td class="mono">${esc(cl.passport_number)}</td>
              <td>${esc(cl.city || '—')}</td>
              <td class="text-right mono">${cl.bookings_count}</td>
              <td class="text-right mono cell-total">${money(cl.total_spent)}</td>
              <td>
                <div class="row-actions">
                  <button type="button" class="btn btn-ghost btn-xs" onclick="appActions.viewClient(${cl.id})">Брони</button>
                  <button type="button" class="btn btn-outline btn-xs" onclick="appActions.editClient(${cl.id})">Изменить</button>
                  <button type="button" class="btn btn-danger btn-xs" onclick="appActions.deleteClient(${cl.id}, '${esc(cl.full_name).replace(/'/g, "\\'")}')">Удалить</button>
                </div>
              </td>
            </tr>`).join('')
        : '<tr><td colspan="8" class="empty-state">Клиенты не найдены</td></tr>';
    } catch (err) {
      toast(err.message, 'error');
    }
  }

  function openClientModal(client = null) {
    const isEdit = Boolean(client);
    openModal(
      isEdit ? 'Редактирование пассажира' : 'Новый клиент',
      `
      <form id="clientForm">
        <div id="formError"></div>
        <div class="form-grid">
          <div class="form-group full">
            <label>ФИО *</label>
            <input class="input" name="full_name" required value="${esc(client?.full_name || '')}" placeholder="Соловьёв Артём Денисович">
          </div>
          <div class="form-group">
            <label>Email *</label>
            <input class="input" type="email" name="email" required value="${esc(client?.email || '')}" placeholder="name@komfort-mail.ru">
          </div>
          <div class="form-group">
            <label>Телефон *</label>
            <input class="input mono" name="phone" required value="${esc(client?.phone || '')}" placeholder="+7 (987) 000-00-00">
          </div>
          <div class="form-group">
            <label>Серия и номер паспорта *</label>
            <input class="input mono" name="passport_number" required value="${esc(client?.passport_number || '')}" placeholder="9216 408512">
          </div>
          <div class="form-group">
            <label>Дата рождения</label>
            <input class="input mono" type="date" name="birth_date" value="${esc(client?.birth_date || '')}">
          </div>
          <div class="form-group full">
            <label>Город</label>
            <input class="input" name="city" value="${esc(client?.city || '')}" placeholder="Казань">
          </div>
          <div class="form-group full">
            <label>Примечания</label>
            <textarea class="textarea" name="notes" rows="2">${esc(client?.notes || '')}</textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" id="cancelModalBtn">Отмена</button>
          <button type="submit" class="btn btn-primary">${isEdit ? 'Сохранить' : 'Создать'}</button>
        </div>
      </form>
      `,
      'Клиент'
    );
    $('#cancelModalBtn').addEventListener('click', closeModal);
    $('#clientForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      const body = {
        full_name: fd.get('full_name').trim(),
        email: fd.get('email').trim(),
        phone: fd.get('phone').trim(),
        passport_number: fd.get('passport_number').trim(),
        birth_date: fd.get('birth_date') || null,
        city: fd.get('city').trim() || null,
        notes: fd.get('notes').trim() || null,
      };
      try {
        if (isEdit) {
          await api(`/api/clients/${client.id}`, { method: 'PUT', body: JSON.stringify(body) });
          toast('Данные клиента обновлены');
        } else {
          await api('/api/clients', { method: 'POST', body: JSON.stringify(body) });
          toast('Клиент добавлен');
        }
        closeModal();
        await loadRefs();
        loadClients();
      } catch (err) {
        $('#formError').innerHTML = `<div class="form-error">${esc(err.message)}</div>`;
      }
    });
  }

  async function viewClient(id) {
    try {
      const { data: cl } = await api(`/api/clients/${id}`);
      const bookingsHtml = cl.bookings && cl.bookings.length
        ? `<div class="table-wrap"><table class="data-table" style="min-width:480px">
            <thead><tr><th>Код</th><th>Тур</th><th class="text-right">Чел.</th><th class="text-right">Сумма</th><th>Статус</th></tr></thead>
            <tbody>
              ${cl.bookings.map((b) => `
                <tr>
                  <td class="mono">#${b.id}</td>
                  <td><div class="cell-title">${esc(b.tour_title)}</div><div class="cell-sub mono">${esc(b.country_name)} · ${fmtDate(b.tour_start_date)}</div></td>
                  <td class="text-right mono">${b.persons_count}</td>
                  <td class="text-right mono cell-total">${money(b.total_price)}</td>
                  <td>${renderBookingStatusBadge(b.status)}</td>
                </tr>`).join('')}
            </tbody></table></div>`
        : '<div class="empty-state">У клиента пока нет бронирований</div>';

      openModal(
        cl.full_name,
        `
        <div class="detail-grid">
          <div class="detail-item"><span>Email</span>${esc(cl.email)}</div>
          <div class="detail-item"><span>Телефон</span><span class="mono">${esc(cl.phone)}</span></div>
          <div class="detail-item"><span>Паспорт</span><span class="mono">${esc(cl.passport_number)}</span></div>
          <div class="detail-item"><span>Город</span>${esc(cl.city || '—')}</div>
          <div class="detail-item"><span>Дата рождения</span><span class="mono">${fmtDate(cl.birth_date)}</span></div>
          <div class="detail-item"><span>Оборот (подтв. и оплач.)</span><span class="mono cell-total">${money(cl.total_spent)}</span></div>
        </div>
        ${cl.notes ? `<p class="text-muted" style="margin:0 0 16px">Примечание: ${esc(cl.notes)}</p>` : ''}
        <div class="detail-section-title">Бронирования (${cl.bookings.length})</div>
        ${bookingsHtml}
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" id="closeDetailBtn">Закрыть</button>
        </div>
        `,
        'Пассажир'
      );
      $('#closeDetailBtn').addEventListener('click', closeModal);
    } catch (err) {
      toast(err.message, 'error');
    }
  }

  // Туры
  async function loadTours() {
    const params = new URLSearchParams({ limit: '100' });
    const q = $('#tourSearch').value.trim();
    const countryId = $('#tourCountryFilter').value;
    const status = $('#tourStatusFilter').value;
    const minP = $('#tourMinPrice').value;
    const maxP = $('#tourMaxPrice').value;
    if (q) params.set('q', q);
    if (countryId) params.set('country_id', countryId);
    if (status) params.set('status', status);
    if (minP) params.set('min_price', minP);
    if (maxP) params.set('max_price', maxP);

    try {
      const { data, meta } = await api(`/api/tours?${params}`);
      if (!q && !countryId && !status && !minP && !maxP) state.tours = data;
      $('#toursMeta').textContent = pluralRecords(meta.total);
      $('#toursTableBody').innerHTML = data.length
        ? data.map((t) => {
            const st = TOUR_STATUS_LABELS[t.status] || { text: t.status, cls: 'badge-neutral' };
            const used = t.max_participants - t.available_spots;
            const usedPct = t.max_participants > 0 ? Math.round((used / t.max_participants) * 100) : 0;
            const meterCls = t.available_spots === 0 ? 'full' : (t.available_spots <= 3 ? 'low' : '');
            return `
              <tr>
                <td>
                  <div class="cell-code-inline">
                    <span class="route-code">${esc(routeCode(t.country.code, t.id))}</span>
                    <span class="cell-title">${esc(t.title)}</span>
                  </div>
                  <div class="cell-sub mono">#${t.id} · ${t.country.visa_required ? 'Виза' : 'Без визы'}</div>
                </td>
                <td><span class="country-inline">${isoBadge(t.country.code, Boolean(t.country.visa_required))}<span>${esc(t.country.name)}</span></span></td>
                <td class="mono" style="white-space:nowrap">
                  <div>${fmtDate(t.start_date)} — ${fmtDate(t.end_date)}</div>
                  <div class="cell-sub">${t.duration_days} дн.</div>
                </td>
                <td>
                  <div>${esc(t.hotel_name || '—')}</div>
                  ${stars(t.hotel_rating)}
                </td>
                <td class="text-right mono cell-total">${money(t.price)}</td>
                <td class="spots-cell">
                  <div class="spots-label"><span>${t.available_spots} своб.</span><span>${used}/${t.max_participants}</span></div>
                  <div class="spots-meter ${meterCls}"><div style="width:${usedPct}%"></div></div>
                </td>
                <td><span class="badge ${st.cls}">${st.text}</span></td>
                <td>
                  <div class="row-actions">
                    <button type="button" class="btn btn-outline btn-xs" onclick="appActions.editTour(${t.id})">Изменить</button>
                    <button type="button" class="btn btn-danger btn-xs" onclick="appActions.deleteTour(${t.id}, '${esc(t.title).replace(/'/g, "\\'")}')">Удалить</button>
                  </div>
                </td>
              </tr>`;
          }).join('')
        : '<tr><td colspan="8" class="empty-state">Туры не найдены</td></tr>';
    } catch (err) {
      toast(err.message, 'error');
    }
  }

  async function openTourModal(tour = null) {
    if (!state.countries.length) await loadRefs();
    const isEdit = Boolean(tour);
    openModal(
      isEdit ? `Редактирование тура #${tour.id}` : 'Новая программа',
      `
      <form id="tourForm">
        <div id="formError"></div>
        <div class="form-grid">
          <div class="form-group full">
            <label>Название тура *</label>
            <input class="input" name="title" required value="${esc(tour?.title || '')}" placeholder="Например, Остров Фукуок: океан и закаты">
          </div>
          <div class="form-group">
            <label>Страна *</label>
            <select class="select" name="country_id" required>
              ${state.countries.map((c) => `<option value="${c.id}" ${tour?.country_id === c.id ? 'selected' : ''}>${esc(c.name)} (${esc(c.code)})</option>`).join('')}
            </select>
          </div>
          <div class="form-group">
            <label>Статус *</label>
            <select class="select" name="status">
              <option value="active" ${(!tour || tour.status === 'active') ? 'selected' : ''}>Активный</option>
              <option value="sold_out" ${tour?.status === 'sold_out' ? 'selected' : ''}>Мест нет</option>
              <option value="draft" ${tour?.status === 'draft' ? 'selected' : ''}>Черновик</option>
              <option value="archived" ${tour?.status === 'archived' ? 'selected' : ''}>Архив</option>
            </select>
          </div>
          <div class="form-group">
            <label>Цена за 1 чел. (RUB) *</label>
            <input class="input mono" type="number" step="0.01" min="1" name="price" required value="${tour?.price ?? ''}">
          </div>
          <div class="form-group">
            <label>Длительность (дней) *</label>
            <input class="input mono" type="number" min="1" max="365" name="duration_days" required value="${tour?.duration_days ?? 7}">
          </div>
          <div class="form-group">
            <label>Дата начала *</label>
            <input class="input mono" type="date" name="start_date" required value="${esc(tour?.start_date || '2027-07-15')}">
          </div>
          <div class="form-group">
            <label>Дата окончания *</label>
            <input class="input mono" type="date" name="end_date" required value="${esc(tour?.end_date || '2027-07-21')}">
          </div>
          <div class="form-group">
            <label>Отель</label>
            <input class="input" name="hotel_name" value="${esc(tour?.hotel_name || '')}" placeholder="Название отеля">
          </div>
          <div class="form-group">
            <label>Рейтинг отеля</label>
            <select class="select" name="hotel_rating">
              <option value="">Без оценки</option>
              ${[5, 4, 3, 2, 1].map((r) => `<option value="${r}" ${tour?.hotel_rating === r ? 'selected' : ''}>${ratingOptionLabel(r)}</option>`).join('')}
            </select>
          </div>
          <div class="form-group">
            <label>Макс. участников *</label>
            <input class="input mono" type="number" min="1" max="500" name="max_participants" required value="${tour?.max_participants ?? 16}">
          </div>
          <div class="form-group">
            <label>Свободных мест</label>
            <input class="input mono" type="number" min="0" max="500" name="available_spots" value="${tour?.available_spots ?? ''}" placeholder="По умолчанию = макс.">
          </div>
          <div class="form-group full">
            <label>Описание</label>
            <textarea class="textarea" name="description" rows="3">${esc(tour?.description || '')}</textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" id="cancelModalBtn">Отмена</button>
          <button type="submit" class="btn btn-primary">${isEdit ? 'Сохранить' : 'Создать'}</button>
        </div>
      </form>
      `,
      'Тур'
    );
    $('#cancelModalBtn').addEventListener('click', closeModal);
    $('#tourForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      const maxP = Number(fd.get('max_participants'));
      const availRaw = fd.get('available_spots');
      const body = {
        country_id: Number(fd.get('country_id')),
        title: fd.get('title').trim(),
        description: fd.get('description').trim() || null,
        price: Number(fd.get('price')),
        duration_days: Number(fd.get('duration_days')),
        start_date: fd.get('start_date'),
        end_date: fd.get('end_date'),
        hotel_name: fd.get('hotel_name').trim() || null,
        hotel_rating: fd.get('hotel_rating') ? Number(fd.get('hotel_rating')) : null,
        max_participants: maxP,
        available_spots: availRaw === '' ? maxP : Number(availRaw),
        status: fd.get('status'),
      };
      try {
        if (isEdit) {
          await api(`/api/tours/${tour.id}`, { method: 'PUT', body: JSON.stringify(body) });
          toast('Тур обновлён');
        } else {
          await api('/api/tours', { method: 'POST', body: JSON.stringify(body) });
          toast('Тур создан');
        }
        closeModal();
        await loadRefs();
        loadTours();
      } catch (err) {
        $('#formError').innerHTML = `<div class="form-error">${esc(err.message)}</div>`;
      }
    });
  }

  // Бронирования
  async function loadBookings() {
    const params = new URLSearchParams({ limit: '100' });
    const status = $('#bookingStatusFilter').value;
    const tourId = $('#bookingTourFilter').value;
    if (status) params.set('status', status);
    if (tourId) params.set('tour_id', tourId);

    try {
      const { data, meta } = await api(`/api/bookings?${params}`);
      state.bookings = data;
      $('#bookingsMeta').textContent = pluralRecords(meta.total);
      $('#bookingsTableBody').innerHTML = data.length
        ? data.map((b) => `
            <tr>
              <td><span class="route-code">PNR-${String(b.id).padStart(3, '0')}</span></td>
              <td>
                <div class="cell-title">${esc(b.client.full_name)}</div>
                <div class="cell-sub mono">${esc(b.client.phone)}</div>
              </td>
              <td>
                <div class="cell-title">${esc(b.tour.title)}</div>
                <div class="cell-sub mono">${esc(b.tour.country_name)} (${esc(b.tour.country_code)}) · ${fmtDate(b.tour.start_date)}</div>
              </td>
              <td class="text-right mono">${b.persons_count}</td>
              <td class="text-right mono cell-total">${money(b.total_price)}</td>
              <td>
                <select class="status-select-inline ${b.status}" onchange="appActions.changeBookingStatus(${b.id}, this.value)">
                  ${['pending', 'confirmed', 'paid', 'cancelled'].map((k) => `<option value="${k}" ${b.status === k ? 'selected' : ''}>${BOOKING_STATUS_LABELS[k]}</option>`).join('')}
                </select>
              </td>
              <td class="text-right mono text-muted">${fmtDate(b.booked_at)}</td>
              <td>
                <div class="row-actions">
                  <button type="button" class="btn btn-danger btn-xs" onclick="appActions.deleteBooking(${b.id})">Удалить</button>
                </div>
              </td>
            </tr>`).join('')
        : '<tr><td colspan="8" class="empty-state">Бронирования не найдены</td></tr>';
    } catch (err) {
      toast(err.message, 'error');
    }
  }

  async function openBookingModal() {
    await loadRefs();
    const activeTours = state.tours.filter((t) => t.status === 'active' && t.available_spots > 0);
    if (!activeTours.length || !state.clients.length) {
      toast('Нет доступных активных туров или клиентов для бронирования', 'error');
      return;
    }

    openModal(
      'Оформление нового бронирования',
      `
      <form id="bookingForm">
        <div id="formError"></div>
        <div class="form-grid">
          <div class="form-group full">
            <label>Клиент *</label>
            <select class="select" name="client_id" required>
              ${state.clients.map((cl) => `<option value="${cl.id}">${esc(cl.full_name)} (${esc(cl.city || cl.email)})</option>`).join('')}
            </select>
          </div>
          <div class="form-group full">
            <label>Тур *</label>
            <select class="select" name="tour_id" id="bkTourSelect" required>
              ${activeTours.map((t) => `<option value="${t.id}" data-price="${t.price}" data-spots="${t.available_spots}">${esc(routeCode(t.country.code, t.id))} · ${esc(t.title)} (${money(t.price)}/чел., своб.: ${t.available_spots})</option>`).join('')}
            </select>
          </div>
          <div class="form-group">
            <label>Количество туристов *</label>
            <input class="input mono" type="number" name="persons_count" id="bkPersons" min="1" max="50" value="2" required>
          </div>
          <div class="form-group">
            <label>Начальный статус</label>
            <select class="select" name="status">
              <option value="pending">Ожидает</option>
              <option value="confirmed">Подтверждено</option>
              <option value="paid">Оплачено</option>
            </select>
          </div>
          <div class="form-group full">
            <div class="price-preview">
              <div>
                <div class="price-preview-label">Расчётная сумма</div>
                <div id="bkSpotsHint" style="font-size:12px;margin-top:4px">—</div>
              </div>
              <span class="price-preview-value" id="bkTotalPreview">—</span>
            </div>
          </div>
          <div class="form-group full">
            <label>Примечания</label>
            <textarea class="textarea" name="notes" rows="2" placeholder="Пожелания пассажира, трансфер, тип номера"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline" id="cancelModalBtn">Отмена</button>
          <button type="submit" class="btn btn-primary">Создать бронирование</button>
        </div>
      </form>
      `,
      'Бронь'
    );

    const updatePreview = () => {
      const sel = $('#bkTourSelect');
      const opt = sel.options[sel.selectedIndex];
      const price = Number(opt.dataset.price || 0);
      const spots = Number(opt.dataset.spots || 0);
      const persons = Math.max(1, Number($('#bkPersons').value || 1));
      $('#bkTotalPreview').textContent = money(price * persons);
      $('#bkSpotsHint').textContent = persons > spots
        ? `Недостаточно мест — доступно: ${spots}`
        : `Доступно: ${spots} · останется ${spots - persons}`;
      $('#bkSpotsHint').style.color = persons > spots ? 'var(--crimson)' : 'var(--emerald)';
    };

    $('#bkTourSelect').addEventListener('change', updatePreview);
    $('#bkPersons').addEventListener('input', updatePreview);
    updatePreview();

    $('#cancelModalBtn').addEventListener('click', closeModal);
    $('#bookingForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      const body = {
        client_id: Number(fd.get('client_id')),
        tour_id: Number(fd.get('tour_id')),
        persons_count: Number(fd.get('persons_count')),
        status: fd.get('status'),
        notes: fd.get('notes').trim() || null,
      };
      try {
        const res = await api('/api/bookings', { method: 'POST', body: JSON.stringify(body) });
        toast(`Бронирование PNR-${String(res.data.id).padStart(3, '0')} создано на ${money(res.data.total_price)}`);
        closeModal();
        await loadRefs();
        loadBookings();
      } catch (err) {
        $('#formError').innerHTML = `<div class="form-error">${esc(err.message)}</div>`;
      }
    });
  }

  // Глобальные действия для обработчиков в таблицах
  window.appActions = {
    async editCountry(id) {
      const { data } = await api(`/api/countries/${id}`);
      openCountryModal(data);
    },
    async deleteCountry(id, name) {
      if (!confirm(`Удалить страну «${name}»?`)) return;
      try {
        await api(`/api/countries/${id}`, { method: 'DELETE' });
        toast(`Страна «${name}» удалена`);
        await loadRefs();
        loadCountries();
      } catch (err) {
        toast(err.message, 'error');
      }
    },
    viewClient,
    async editClient(id) {
      const { data } = await api(`/api/clients/${id}`);
      openClientModal(data);
    },
    async deleteClient(id, name) {
      if (!confirm(`Удалить клиента «${name}»? Связанные бронирования также будут удалены, а места возвращены.`)) return;
      try {
        await api(`/api/clients/${id}`, { method: 'DELETE' });
        toast(`Клиент «${name}» удалён`);
        await loadRefs();
        loadClients();
      } catch (err) {
        toast(err.message, 'error');
      }
    },
    async editTour(id) {
      const { data } = await api(`/api/tours/${id}`);
      openTourModal(data);
    },
    async deleteTour(id, title) {
      if (!confirm(`Удалить тур «${title}»?`)) return;
      try {
        await api(`/api/tours/${id}`, { method: 'DELETE' });
        toast(`Тур «${title}» удалён`);
        await loadRefs();
        loadTours();
      } catch (err) {
        toast(err.message, 'error');
      }
    },
    async changeBookingStatus(id, status) {
      try {
        await api(`/api/bookings/${id}`, {
          method: 'PATCH',
          body: JSON.stringify({ status }),
        });
        toast(`Статус PNR-${String(id).padStart(3, '0')} изменён на «${BOOKING_STATUS_LABELS[status]}»`);
        await loadRefs();
        loadBookings();
      } catch (err) {
        toast(err.message, 'error');
        loadBookings();
      }
    },
    async deleteBooking(id) {
      if (!confirm(`Удалить бронирование PNR-${String(id).padStart(3, '0')}? Если оно активно, места вернутся в продажу.`)) return;
      try {
        await api(`/api/bookings/${id}`, { method: 'DELETE' });
        toast(`Бронирование PNR-${String(id).padStart(3, '0')} удалено`);
        await loadRefs();
        loadBookings();
      } catch (err) {
        toast(err.message, 'error');
      }
    },
  };

  // Подсветка синтаксиса JSON в ответе API
  function highlightJson(jsonText) {
    const escaped = esc(jsonText);
    return escaped.replace(
      /(&quot;(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\&]|&(?!quot;))*&quot;(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+-]?\d+)?)/g,
      (match) => {
        if (/^&quot;/.test(match)) {
          return /:$/.test(match)
            ? `<span class="tok-key">${match}</span>`
            : `<span class="tok-str">${match}</span>`;
        }
        if (/true|false/.test(match)) return `<span class="tok-bool">${match}</span>`;
        if (/null/.test(match)) return `<span class="tok-null">${match}</span>`;
        return `<span class="tok-num">${match}</span>`;
      }
    );
  }

  // API-консоль
  function initTester() {
    const list = $('#endpointList');
    $('#endpointCount').textContent = String(API_ENDPOINTS.length);

    let lastGroup = '';
    list.innerHTML = API_ENDPOINTS.map((ep, idx) => {
      let header = '';
      if (ep.group !== lastGroup) {
        const count = API_ENDPOINTS.filter((x) => x.group === ep.group).length;
        header = `<div class="endpoint-group-header"><span>${esc(ep.group)}</span><span class="mono">${count}</span></div>`;
        lastGroup = ep.group;
      }
      return `${header}
        <button type="button" class="endpoint-row" data-idx="${idx}" title="${esc(ep.desc)}">
          <span class="method-tag method-${ep.method}">${ep.method}</span>
          <span class="endpoint-path">${esc(ep.url)}</span>
        </button>`;
    }).join('');

    const toggleBody = () => {
      const m = $('#testerMethod').value;
      $('#testerBodyWrap').style.display = (m === 'POST' || m === 'PUT' || m === 'PATCH') ? 'block' : 'none';
    };

    list.addEventListener('click', (e) => {
      const btn = e.target.closest('.endpoint-row');
      if (!btn) return;
      list.querySelectorAll('.endpoint-row').forEach((x) => x.classList.remove('active'));
      btn.classList.add('active');
      const ep = API_ENDPOINTS[Number(btn.dataset.idx)];
      $('#testerMethod').value = ep.method;
      $('#testerUrl').value = ep.url;
      $('#testerDesc').textContent = ep.desc;
      $('#testerBody').value = ep.body ? JSON.stringify(ep.body, null, 2) : '';
      toggleBody();
    });

    $('#testerMethod').addEventListener('change', toggleBody);
    toggleBody();

    $('#testerFormatBtn').addEventListener('click', () => {
      try {
        const parsed = JSON.parse($('#testerBody').value);
        $('#testerBody').value = JSON.stringify(parsed, null, 2);
      } catch {
        toast('Некорректный JSON в теле запроса', 'error');
      }
    });

    $('#testerCopyBtn').addEventListener('click', async () => {
      const raw = state.lastRawJson || $('#testerResponse').textContent;
      try {
        await navigator.clipboard.writeText(raw);
        toast('JSON-ответ скопирован в буфер обмена');
      } catch {
        toast('Не удалось скопировать', 'error');
      }
    });

    $('#testerSendBtn').addEventListener('click', async () => {
      const method = $('#testerMethod').value;
      const url = $('#testerUrl').value.trim();
      const headers = { Accept: 'application/json' };
      const opts = { method, headers };

      if (method === 'POST' || method === 'PUT' || method === 'PATCH') {
        const rawBody = $('#testerBody').value.trim();
        if (rawBody) {
          headers['Content-Type'] = 'application/json';
          opts.body = rawBody;
        }
      }

      const start = performance.now();
      const statusEl = $('#testerStatus');
      const latencyEl = $('#testerLatency');
      const sizeEl = $('#testerSize');
      const respEl = $('#testerResponse');

      try {
        const resp = await fetch(url, opts);
        const ms = Math.round(performance.now() - start);
        latencyEl.textContent = `${ms} ms`;

        statusEl.textContent = `${resp.status} ${resp.statusText || ''}`.trim();
        statusEl.className = 'http-badge mono ' + (resp.ok ? 'ok' : (resp.status >= 400 && resp.status < 500 ? 'warn' : 'err'));

        if (resp.status === 204) {
          state.lastRawJson = '';
          sizeEl.textContent = '0 B';
          respEl.innerHTML = '<span class="tok-comment">// 204 No Content — пустое тело ответа</span>';
          return;
        }
        const text = await resp.text();
        sizeEl.textContent = `${new TextEncoder().encode(text).length} B`;
        try {
          const pretty = JSON.stringify(JSON.parse(text), null, 2);
          state.lastRawJson = pretty;
          respEl.innerHTML = highlightJson(pretty);
        } catch {
          state.lastRawJson = text;
          respEl.textContent = text;
        }
      } catch (err) {
        statusEl.textContent = 'Ошибка сети';
        statusEl.className = 'http-badge mono err';
        latencyEl.textContent = '— ms';
        sizeEl.textContent = '— B';
        state.lastRawJson = String(err);
        respEl.innerHTML = `<span class="tok-null">${esc(String(err))}</span>`;
      }
    });
  }

  // Привязка фильтров
  $('#countrySearch').addEventListener('input', debounce(loadCountries));
  $('#countryContinentFilter').addEventListener('change', loadCountries);
  $('#countryVisaFilter').addEventListener('change', loadCountries);

  $('#clientSearch').addEventListener('input', debounce(loadClients));
  $('#clientCityFilter').addEventListener('input', debounce(loadClients));

  $('#tourSearch').addEventListener('input', debounce(loadTours));
  $('#tourCountryFilter').addEventListener('change', loadTours);
  $('#tourStatusFilter').addEventListener('change', loadTours);
  $('#tourMinPrice').addEventListener('input', debounce(loadTours));
  $('#tourMaxPrice').addEventListener('input', debounce(loadTours));

  $('#bookingStatusFilter').addEventListener('change', loadBookings);
  $('#bookingTourFilter').addEventListener('change', loadBookings);

  // Инициализация
  (async function init() {
    startClock();
    initTester();
    switchSection('dashboard');
    await checkHealth();
    try {
      await loadRefs();
    } catch {
      // пропускаем, если сервер недоступен
    }
  })();
})();
