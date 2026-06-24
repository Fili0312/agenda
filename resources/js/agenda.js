/* =========================================================================
   Agenda Medica — frontend (JavaScript vanilla)
   Organizzato in funzioni separate. Stato centralizzato in `state`.
   ========================================================================= */

// Px per minuto: deve combaciare con --px-per-min nel CSS.
const PX_PER_MIN = 4;
// Intervallo delle fasce orarie selezionabile dall'utente (minuti).
const SLOT_OPTIONS = [5, 10];
const DEFAULT_SLOT_MINUTES = 10;

const state = {
    selectedDate: null,   // "YYYY-MM-DD" (giorno mostrato o ancora della settimana)
    viewMode: 'day',      // 'day' | 'week'
    slotMinutes: DEFAULT_SLOT_MINUTES, // passo delle fasce orarie (5 o 10)
    selectedService: null, // oggetto prestazione o null
    services: [],
    locations: [],
    shifts: [],           // giorno corrente: [{start_time, end_time}]
    appointments: [],     // giorno corrente: vedi AgendaController::serialize
    weekStart: null,      // "YYYY-MM-DD" (lunedì) in vista settimana
    weekEnd: null,        // "YYYY-MM-DD" (domenica) in vista settimana
    weekDays: [],         // vista settimana: [{date, shifts, appointments, dayNotice}]
    movingAppointment: null, // appuntamento in fase di spostamento, o null
    dayNotice: null,      // {type, text} per giorni chiusi / orari speciali
    // Contesto del giorno per cui è aperto il pannello di prenotazione,
    // così la pre-validazione usa turni/appuntamenti corretti anche in settimana.
    bookingContext: { shifts: [], appointments: [] },
};

// Cache elementi DOM usati spesso.
const el = {};

/* ---------------------------------------------------------------------------
   Helpers temporali
--------------------------------------------------------------------------- */
function timeToMinutes(hhmm) {
    const [h, m] = hhmm.split(':').map(Number);
    return h * 60 + m;
}
function minutesToTime(min) {
    const h = Math.floor(min / 60);
    const m = min % 60;
    return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
}
function calculateEndTime(startTime, durationMinutes) {
    return minutesToTime(timeToMinutes(startTime) + durationMinutes);
}
/** Crea una Date locale da "YYYY-MM-DD" senza scivolamenti di fuso. */
function parseDate(iso) {
    const [y, m, d] = iso.split('-').map(Number);
    return new Date(y, m - 1, d);
}
function formatDateIso(date) {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}
function formatDateLabel(iso) {
    const f = new Intl.DateTimeFormat('it-IT', {
        weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
    });
    return f.format(parseDate(iso));
}
/**
 * Età del paziente da "YYYY-MM-DD" in forma leggibile (es. "3 anni, 5 mesi").
 * I giorni si mostrano solo per i più piccoli (< 2 anni), utili in pediatria.
 * Restituisce '' se la data manca o è futura.
 */
function formatAge(birthIso) {
    if (!birthIso) return '';
    const b = parseDate(birthIso);
    if (isNaN(b.getTime())) return '';
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    if (b > today) return '';

    let years = today.getFullYear() - b.getFullYear();
    let months = today.getMonth() - b.getMonth();
    let days = today.getDate() - b.getDate();
    if (days < 0) {
        months--;
        days += new Date(today.getFullYear(), today.getMonth(), 0).getDate();
    }
    if (months < 0) {
        years--;
        months += 12;
    }

    const parts = [];
    if (years > 0) parts.push(years + (years === 1 ? ' anno' : ' anni'));
    if (months > 0) parts.push(months + (months === 1 ? ' mese' : ' mesi'));
    if (days > 0 && years < 2) parts.push(days + (days === 1 ? ' giorno' : ' giorni'));
    return parts.length ? parts.join(', ') : 'neonato';
}

/* ---------------------------------------------------------------------------
   Init
--------------------------------------------------------------------------- */
function initAgenda() {
    const boot = window.__AGENDA__ || {};
    state.selectedDate = boot.selectedDate;
    state.services = boot.services || [];
    state.locations = boot.locations || [];
    state.shifts = boot.shifts || [];
    state.appointments = boot.appointments || [];
    state.dayNotice = boot.dayNotice || null;

    // Ripristina la preferenza di vista (giorno/settimana).
    state.viewMode = localStorage.getItem('agendaViewMode') === 'week' ? 'week' : 'day';

    // Ripristina la preferenza di passo delle fasce orarie (5/10 min).
    const savedSlot = Number(localStorage.getItem('agendaSlotMinutes'));
    state.slotMinutes = SLOT_OPTIONS.includes(savedSlot) ? savedSlot : DEFAULT_SLOT_MINUTES;

    cacheDom();
    bindEvents();
    initMobileMenu();
    initServicesToggle();

    updateViewSwitch();
    applySlotMinutes();
    renderServices();
    renderTopBar();

    if (state.viewMode === 'week') {
        // I dati di bootstrap sono solo del giorno: carico la settimana.
        loadWeek(state.selectedDate);
    } else {
        renderSchedule();
    }
}

/* ---------------------------------------------------------------------------
   Mobile: menu ☰ (drawer azioni) + tendina prestazioni
--------------------------------------------------------------------------- */
const isMobile = () => window.matchMedia('(max-width: 768px)').matches;

function initMobileMenu() {
    const btn = document.getElementById('nav-menu-btn');
    const menu = document.getElementById('topbar-menu');
    const backdrop = document.getElementById('menu-backdrop');
    if (!btn || !menu) return;

    const close = () => {
        menu.classList.remove('is-open');
        if (backdrop) backdrop.hidden = true;
        btn.setAttribute('aria-expanded', 'false');
    };
    const open = () => {
        menu.classList.add('is-open');
        if (backdrop) backdrop.hidden = false;
        btn.setAttribute('aria-expanded', 'true');
    };

    btn.addEventListener('click', () => (menu.classList.contains('is-open') ? close() : open()));
    backdrop?.addEventListener('click', close);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
}

function initServicesToggle() {
    const sidebar = document.getElementById('services-sidebar');
    const title = document.getElementById('sidebar-title');
    if (!sidebar || !title) return;

    // Su mobile parte chiusa, per dare spazio all'agenda.
    if (isMobile()) {
        sidebar.classList.add('is-collapsed');
        title.setAttribute('aria-expanded', 'false');
    }

    const toggle = () => {
        if (!isMobile()) return; // su desktop resta sempre aperta
        const collapsed = sidebar.classList.toggle('is-collapsed');
        title.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    };
    title.addEventListener('click', toggle);
    title.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(); }
    });
}

function cacheDom() {
    el.dateLabel = document.getElementById('current-date-label');
    el.dateDisplay = document.getElementById('date-display');
    el.shifts = document.getElementById('schedule-shifts');
    el.empty = document.getElementById('schedule-empty');
    el.panel = document.getElementById('booking-panel');
    el.backdrop = document.getElementById('panel-backdrop');
    el.form = document.getElementById('booking-form');
    el.toast = document.getElementById('toast-container');
    el.servicesList = document.getElementById('services-list');
    el.patientResults = document.getElementById('patient-results');
    el.viewDay = document.getElementById('view-day');
    el.viewWeek = document.getElementById('view-week');
    el.slotSelect = document.getElementById('slot-size');
}

function bindEvents() {
    document.getElementById('prev-day').addEventListener('click', goToPreviousPeriod);
    document.getElementById('next-day').addEventListener('click', goToNextPeriod);
    document.getElementById('today-btn').addEventListener('click', goToToday);

    // Selettore vista giorno / settimana.
    el.viewDay.addEventListener('click', () => setViewMode('day'));
    el.viewWeek.addEventListener('click', () => setViewMode('week'));

    // Menu intervallo fasce orarie (5 / 10 min).
    el.slotSelect?.addEventListener('change', (e) => setSlotMinutes(Number(e.target.value)));

    // Al cambio di viewport la settimana passa griglia <-> agenda mobile.
    let resizeT;
    window.addEventListener('resize', () => {
        clearTimeout(resizeT);
        resizeT = setTimeout(() => { if (state.viewMode === 'week') renderWeek(); }, 150);
    });
    el.dateDisplay.addEventListener('click', toggleCalendar);
    el.dateDisplay.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleCalendar(); }
    });

    // Selezione prestazione dalla sidebar.
    el.servicesList.querySelectorAll('.service-card').forEach((card) => {
        card.addEventListener('click', () => selectService(Number(card.dataset.serviceId)));
    });

    // Pannello.
    document.getElementById('panel-close').addEventListener('click', closeBookingPanel);
    document.getElementById('cancel-booking').addEventListener('click', closeBookingPanel);
    el.backdrop.addEventListener('click', closeBookingPanel);
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        closeCalendar();
        closeAppointmentMenu();
        if (state.movingAppointment) cancelMove();
        closeBookingPanel();
    });

    // Cambio prestazione/within panel -> ricalcola ora fine.
    document.getElementById('f-service').addEventListener('change', refreshEndTime);

    // Submit form.
    el.form.addEventListener('submit', (e) => { e.preventDefault(); saveAppointment(); });

    // Ricerca paziente (debounce).
    let t;
    const searchInput = document.getElementById('f-patient-search');
    searchInput.addEventListener('input', (e) => {
        clearTimeout(t);
        const q = e.target.value;
        t = setTimeout(() => searchPatient(q), 250);
    });
    // Apri l'elenco anche al focus se c'è già del testo.
    searchInput.addEventListener('focus', (e) => {
        if (e.target.value.trim().length >= 2) searchPatient(e.target.value);
    });
    document.getElementById('clear-patient').addEventListener('click', clearSelectedPatient);
    document.getElementById('collapse-new').addEventListener('click', collapseNewPatient);
}

/* ---------------------------------------------------------------------------
   Topbar / navigazione date
--------------------------------------------------------------------------- */
function renderTopBar() {
    if (state.viewMode === 'week' && state.weekStart && state.weekEnd) {
        el.dateLabel.textContent = formatWeekLabel(state.weekStart, state.weekEnd);
    } else {
        el.dateLabel.textContent = formatDateLabel(state.selectedDate);
    }
}

/** Intervallo settimanale, es. "12 – 18 maggio 2026" o "28 apr – 4 mag 2026". */
function formatWeekLabel(startIso, endIso) {
    const s = parseDate(startIso);
    const e = parseDate(endIso);
    const day = (d) => d.getDate();
    const month = (d) => MONTH_NAMES[d.getMonth()].toLowerCase();
    const year = (d) => d.getFullYear();

    if (s.getMonth() === e.getMonth()) {
        return `${day(s)} – ${day(e)} ${month(e)} ${year(e)}`;
    }
    if (year(s) === year(e)) {
        return `${day(s)} ${month(s).slice(0, 3)} – ${day(e)} ${month(e).slice(0, 3)} ${year(e)}`;
    }
    return `${day(s)} ${month(s).slice(0, 3)} ${year(s)} – ${day(e)} ${month(e).slice(0, 3)} ${year(e)}`;
}

/* ---------------------------------------------------------------------------
   Modalità vista (giorno / settimana)
--------------------------------------------------------------------------- */
function setViewMode(mode) {
    if (mode !== 'day' && mode !== 'week') return;
    if (state.viewMode === mode) return;
    state.viewMode = mode;
    localStorage.setItem('agendaViewMode', mode);
    updateViewSwitch();
    reloadView();
}

function updateViewSwitch() {
    const isWeek = state.viewMode === 'week';
    el.viewDay?.setAttribute('aria-pressed', isWeek ? 'false' : 'true');
    el.viewWeek?.setAttribute('aria-pressed', isWeek ? 'true' : 'false');
    el.viewDay?.classList.toggle('is-active', !isWeek);
    el.viewWeek?.classList.toggle('is-active', isWeek);
}

/** Ricarica i dati della vista corrente (dopo navigazione o modifica). */
function reloadView() {
    return state.viewMode === 'week'
        ? loadWeek(state.selectedDate)
        : loadDay(state.selectedDate);
}

/* ---------------------------------------------------------------------------
   Passo delle fasce orarie (5 / 10 minuti)
--------------------------------------------------------------------------- */
/** Allinea la variabile CSS e il menu al valore corrente in stato. */
function applySlotMinutes() {
    // L'altezza delle righe slot nel CSS è calc(--slot-min * --px-per-min).
    document.documentElement.style.setProperty('--slot-min', String(state.slotMinutes));
    if (el.slotSelect) el.slotSelect.value = String(state.slotMinutes);
}

function setSlotMinutes(value) {
    if (!SLOT_OPTIONS.includes(value) || value === state.slotMinutes) return;
    state.slotMinutes = value;
    localStorage.setItem('agendaSlotMinutes', String(value));
    applySlotMinutes();
    renderSchedule(); // ridisegna la timeline con il nuovo passo
}

/* ---------------------------------------------------------------------------
   Calendario rapido (giorno / mese / anno)
--------------------------------------------------------------------------- */
const MONTH_NAMES = ['Gennaio', 'Febbraio', 'Marzo', 'Aprile', 'Maggio', 'Giugno',
    'Luglio', 'Agosto', 'Settembre', 'Ottobre', 'Novembre', 'Dicembre'];
const WEEKDAY_NAMES = ['Lun', 'Mar', 'Mer', 'Gio', 'Ven', 'Sab', 'Dom'];

let calView = null; // { year, month } del mese mostrato

function toggleCalendar() {
    if (document.getElementById('calendar-pop')) {
        closeCalendar();
        return;
    }
    const d = parseDate(state.selectedDate);
    calView = { year: d.getFullYear(), month: d.getMonth() };
    openCalendar();
}

function openCalendar() {
    const pop = document.createElement('div');
    pop.className = 'calendar-pop';
    pop.id = 'calendar-pop';
    pop.setAttribute('role', 'dialog');
    document.body.appendChild(pop);

    renderCalendar();

    // Posiziona sotto l'etichetta data.
    const rect = el.dateDisplay.getBoundingClientRect();
    pop.style.top = `${rect.bottom + 6}px`;
    let left = rect.left + rect.width / 2 - pop.offsetWidth / 2;
    left = Math.max(8, Math.min(left, window.innerWidth - pop.offsetWidth - 8));
    pop.style.left = `${left}px`;

    el.dateDisplay.setAttribute('aria-expanded', 'true');
    setTimeout(() => document.addEventListener('click', onDocClickCloseCalendar), 0);
}

function onDocClickCloseCalendar(e) {
    const pop = document.getElementById('calendar-pop');
    if (pop && !pop.contains(e.target) && !el.dateDisplay.contains(e.target)) {
        closeCalendar();
    }
}

function closeCalendar() {
    document.getElementById('calendar-pop')?.remove();
    document.removeEventListener('click', onDocClickCloseCalendar);
    el.dateDisplay.setAttribute('aria-expanded', 'false');
}

function renderCalendar() {
    const pop = document.getElementById('calendar-pop');
    if (!pop) return;

    const { year, month } = calView;

    // Selettori rapidi mese + anno.
    const monthOptions = MONTH_NAMES
        .map((m, i) => `<option value="${i}" ${i === month ? 'selected' : ''}>${m}</option>`).join('');
    const thisYear = new Date().getFullYear();
    let yearOptions = '';
    for (let y = thisYear - 3; y <= thisYear + 3; y++) {
        yearOptions += `<option value="${y}" ${y === year ? 'selected' : ''}>${y}</option>`;
    }

    // Griglia giorni.
    const first = new Date(year, month, 1);
    const startOffset = (first.getDay() + 6) % 7; // lun=0
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const todayIso = formatDateIso(new Date());

    let cells = WEEKDAY_NAMES.map((w) => `<span class="cal-wd">${w}</span>`).join('');
    for (let i = 0; i < startOffset; i++) cells += '<span class="cal-day cal-empty"></span>';
    for (let day = 1; day <= daysInMonth; day++) {
        const iso = formatDateIso(new Date(year, month, day));
        const cls = ['cal-day'];
        if (iso === state.selectedDate) cls.push('is-selected');
        if (iso === todayIso) cls.push('is-today');
        cells += `<button type="button" class="${cls.join(' ')}" data-iso="${iso}">${day}</button>`;
    }

    pop.innerHTML = `
        <div class="cal-head">
            <button type="button" class="nav-btn cal-nav" data-cal="prev" aria-label="Mese precedente">${icon('chevron-left')}</button>
            <div class="cal-selects">
                <select class="cal-month" aria-label="Mese">${monthOptions}</select>
                <select class="cal-year" aria-label="Anno">${yearOptions}</select>
            </div>
            <button type="button" class="nav-btn cal-nav" data-cal="next" aria-label="Mese successivo">${icon('chevron-right')}</button>
        </div>
        <div class="cal-grid">${cells}</div>
        <div class="cal-foot">
            <button type="button" class="link-btn" data-cal="today">Vai a oggi</button>
        </div>`;

    // Eventi.
    pop.querySelector('[data-cal="prev"]').addEventListener('click', () => shiftMonth(-1));
    pop.querySelector('[data-cal="next"]').addEventListener('click', () => shiftMonth(1));
    pop.querySelector('[data-cal="today"]').addEventListener('click', () => {
        closeCalendar();
        goToToday();
    });
    pop.querySelector('.cal-month').addEventListener('change', (e) => {
        calView.month = Number(e.target.value);
        renderCalendar();
    });
    pop.querySelector('.cal-year').addEventListener('change', (e) => {
        calView.year = Number(e.target.value);
        renderCalendar();
    });
    pop.querySelectorAll('.cal-day[data-iso]').forEach((btn) => {
        btn.addEventListener('click', () => {
            closeCalendar();
            goToDate(btn.dataset.iso);
        });
    });
}

function shiftMonth(delta) {
    let m = calView.month + delta;
    let y = calView.year;
    if (m < 0) { m = 11; y--; }
    if (m > 11) { m = 0; y++; }
    calView = { year: y, month: m };
    renderCalendar();
}

/** Scarica un JSON dall'endpoint dato con il parametro data. */
async function fetchAgenda(routeUrl, iso) {
    const url = new URL(routeUrl, window.location.origin);
    if (iso) url.searchParams.set('date', iso);
    const res = await fetch(url, { headers: { Accept: 'application/json' } });
    if (!res.ok) throw new Error('network');
    return res.json();
}

/** Carica e mostra un singolo giorno. */
async function loadDay(iso) {
    if (!iso) return;
    try {
        const data = await fetchAgenda(window.__ROUTES__.day, iso);
        state.selectedDate = data.selectedDate;
        state.shifts = data.shifts || [];
        state.appointments = data.appointments || [];
        state.dayNotice = data.dayNotice || null;

        renderTopBar();
        renderSchedule();
        history.replaceState(null, '', `?date=${state.selectedDate}`);
    } catch (e) {
        showError('Impossibile caricare il giorno selezionato.');
    }
}

/** Carica e mostra l'intera settimana che contiene la data data. */
async function loadWeek(iso) {
    if (!iso) return;
    try {
        const data = await fetchAgenda(window.__ROUTES__.week, iso);
        state.selectedDate = iso;
        state.weekStart = data.weekStart;
        state.weekEnd = data.weekEnd;
        state.weekDays = data.days || [];

        renderTopBar();
        renderSchedule();
        history.replaceState(null, '', `?date=${state.selectedDate}`);
    } catch (e) {
        showError('Impossibile caricare la settimana selezionata.');
    }
}

/** Va alla data indicata mantenendo la modalità di vista corrente. */
function goToDate(iso) {
    if (!iso) return;
    state.selectedDate = iso;
    reloadView();
}

/** Naviga di un periodo (1 giorno o 1 settimana, a seconda della vista). */
function shiftPeriod(offset) {
    const step = state.viewMode === 'week' ? 7 : 1;
    const d = parseDate(state.selectedDate);
    d.setDate(d.getDate() + offset * step);
    goToDate(formatDateIso(d));
}
function goToPreviousPeriod() { shiftPeriod(-1); }
function goToNextPeriod() { shiftPeriod(1); }
function goToToday() { goToDate(formatDateIso(new Date())); }

/** Da una colonna della settimana, passa alla vista giorno su quella data. */
function openDayFromWeek(iso) {
    state.selectedDate = iso;
    setViewMode('day'); // setViewMode ricarica la vista (loadDay)
}

/* ---------------------------------------------------------------------------
   Sidebar prestazioni
--------------------------------------------------------------------------- */
function renderServices() {
    el.servicesList.querySelectorAll('.service-card').forEach((card) => {
        const isSel = state.selectedService && Number(card.dataset.serviceId) === state.selectedService.id;
        card.setAttribute('aria-selected', isSel ? 'true' : 'false');
    });
}

function selectService(serviceId) {
    const svc = state.services.find((s) => s.id === serviceId) || null;
    // Click sulla prestazione già attiva -> deseleziona.
    state.selectedService = (state.selectedService && state.selectedService.id === serviceId) ? null : svc;
    renderServices();

    // Su mobile, scelta una prestazione richiudi la tendina per vedere l'agenda.
    if (state.selectedService && isMobile()) {
        const sidebar = document.getElementById('services-sidebar');
        const title = document.getElementById('sidebar-title');
        sidebar?.classList.add('is-collapsed');
        title?.setAttribute('aria-expanded', 'false');
    }
}

/* ---------------------------------------------------------------------------
   Timeline: dispatch giorno / settimana
--------------------------------------------------------------------------- */
function renderSchedule() {
    el.empty.hidden = true; // il messaggio "vuoto" è generato dentro la timeline
    if (state.viewMode === 'week') {
        renderWeek();
    } else {
        renderDay();
    }
}

/** Vista a giorno singolo. */
function renderDay() {
    el.shifts.className = 'schedule-shifts';
    el.shifts.innerHTML = '';
    el.shifts.appendChild(buildDayContent({
        date: state.selectedDate,
        shifts: state.shifts,
        appointments: state.appointments,
        dayNotice: state.dayNotice,
    }));
}

/**
 * Vista settimana. Su desktop: 7 colonne affiancate con timeline completa.
 * Su mobile la griglia è inutilizzabile, quindi si passa a un'agenda a lista
 * (un blocco per giorno con i soli appuntamenti, ognuno apribile col tap).
 */
function renderWeek() {
    if (isMobile()) {
        renderWeekAgenda();
        return;
    }

    el.shifts.className = 'schedule-shifts is-week';
    el.shifts.innerHTML = '';

    const grid = document.createElement('div');
    grid.className = 'week-grid';

    const todayIso = formatDateIso(new Date());

    state.weekDays.forEach((day) => {
        const col = document.createElement('section');
        col.className = 'week-col';
        if (day.date === todayIso) col.classList.add('is-today');

        const head = document.createElement('button');
        head.type = 'button';
        head.className = 'week-col-head';
        head.title = 'Apri questo giorno';
        head.innerHTML = `
            <span class="week-col-dow">${weekdayLabel(day.date)}</span>
            <span class="week-col-date">${dayMonthLabel(day.date)}</span>`;
        head.addEventListener('click', () => openDayFromWeek(day.date));

        const body = document.createElement('div');
        body.className = 'week-col-body';
        body.appendChild(buildDayContent(day));

        col.appendChild(head);
        col.appendChild(body);
        grid.appendChild(col);
    });

    el.shifts.appendChild(grid);
}

/**
 * Vista settimana su mobile: agenda a lista. Per ogni giorno un blocco con
 * intestazione (apre il giorno per prenotare) e l'elenco degli appuntamenti.
 */
function renderWeekAgenda() {
    el.shifts.className = 'schedule-shifts is-week-agenda';
    el.shifts.innerHTML = '';

    const list = document.createElement('div');
    list.className = 'week-agenda';
    const todayIso = formatDateIso(new Date());

    state.weekDays.forEach((day) => {
        const shifts = day.shifts || [];
        const appts = (day.appointments || [])
            .slice()
            .sort((a, b) => timeToMinutes(a.start_time) - timeToMinutes(b.start_time));

        const card = document.createElement('section');
        card.className = 'wa-day';
        if (day.date === todayIso) card.classList.add('is-today');

        // --- Intestazione: titolo apribile + (eventuale) pulsante "aggiungi" ---
        const head = document.createElement('div');
        head.className = 'wa-day-head';

        const openBtn = document.createElement('button');
        openBtn.type = 'button';
        openBtn.className = 'wa-day-open';
        openBtn.innerHTML = `
            <span class="wa-dow">${weekdayLabelLong(day.date)} ${dayMonthLabel(day.date)}</span>
            <span class="wa-count">${appts.length === 0 ? 'libero'
                : appts.length === 1 ? '1 appuntamento' : appts.length + ' appuntamenti'}</span>`;
        openBtn.addEventListener('click', () => openDayFromWeek(day.date));
        head.appendChild(openBtn);

        if (shifts.length) {
            const addBtn = document.createElement('button');
            addBtn.type = 'button';
            addBtn.className = 'wa-add';
            addBtn.setAttribute('aria-label', `Aggiungi appuntamento il ${dayMonthLabel(day.date)}`);
            addBtn.innerHTML = icon('plus');
            // Apre il giorno: lì si sceglie lo slot esatto (l'ora non è
            // modificabile a mano, si seleziona dalla timeline).
            addBtn.addEventListener('click', () => openDayFromWeek(day.date));
            head.appendChild(addBtn);
        }
        card.appendChild(head);

        // --- Corpo: appuntamenti, oppure stato vuoto/chiuso ---
        const body = document.createElement('div');
        body.className = 'wa-day-body';

        if (!shifts.length) {
            const closed = day.dayNotice && day.dayNotice.type === 'closed';
            const note = document.createElement('div');
            note.className = 'wa-empty';
            if (closed) note.classList.add('is-closed');
            note.innerHTML = closed
                ? icon('calendar-off') + ' ' + escapeHtml(day.dayNotice.text)
                : 'Chiuso / nessun turno';
            body.appendChild(note);
        } else if (!appts.length) {
            const note = document.createElement('div');
            note.className = 'wa-empty';
            note.textContent = 'Nessun appuntamento';
            body.appendChild(note);
        } else {
            appts.forEach((a) => body.appendChild(buildAgendaRow(a)));
        }

        card.appendChild(body);
        list.appendChild(card);
    });

    el.shifts.appendChild(list);
}

/** Riga compatta di un appuntamento nell'agenda mobile. */
function buildAgendaRow(appt) {
    const row = document.createElement('div');
    row.className = 'wa-row';
    row.style.setProperty('--appt-color', appt.service_color);
    row.setAttribute('role', 'button');
    row.tabIndex = 0;
    row.innerHTML = `
        <span class="wa-time">${appt.start_time}<small>${appt.end_time}</small></span>
        <span class="wa-info">
            <span class="wa-patient">${escapeHtml(appt.patient_name)}</span>
            <span class="wa-svc">${escapeHtml(appt.service_name)} · ${escapeHtml(appt.location_name)}</span>
        </span>`;
    row.addEventListener('click', (e) => { e.stopPropagation(); openAppointmentMenu(appt, row); });
    row.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openAppointmentMenu(appt, row); }
    });
    return row;
}

/** Intestazione colonna settimana: "Lun", "Mar"… */
function weekdayLabel(iso) {
    return WEEKDAY_NAMES[(parseDate(iso).getDay() + 6) % 7];
}
/** Giorno della settimana per esteso, capitalizzato: "Lunedì". */
function weekdayLabelLong(iso) {
    const s = new Intl.DateTimeFormat('it-IT', { weekday: 'long' }).format(parseDate(iso));
    return s.charAt(0).toUpperCase() + s.slice(1);
}
/** Intestazione colonna settimana: "12 mag". */
function dayMonthLabel(iso) {
    const d = parseDate(iso);
    return `${d.getDate()} ${MONTH_NAMES[d.getMonth()].slice(0, 3).toLowerCase()}`;
}

/**
 * Costruisce il contenuto di un giorno (banner + turni + appuntamenti) come
 * frammento, riusato sia dalla vista giorno sia dalle colonne della settimana.
 */
function buildDayContent(day) {
    const frag = document.createDocumentFragment();
    const shifts = day.shifts || [];

    if (!shifts.length) {
        // Giorno senza turni: messaggio dedicato (chiuso / non configurato).
        const closed = day.dayNotice && day.dayNotice.type === 'closed';
        const empty = document.createElement('div');
        empty.className = 'schedule-empty';
        if (closed) empty.classList.add('is-closed-day');
        empty.innerHTML = `<p>${closed
            ? icon('calendar-off') + ' ' + escapeHtml(day.dayNotice.text)
            : 'Nessun turno configurato.'}</p>`;
        frag.appendChild(empty);
        return frag;
    }

    // Banner orari speciali, se presente.
    if (day.dayNotice && day.dayNotice.type === 'custom') {
        const note = document.createElement('div');
        note.className = 'day-notice';
        note.innerHTML = icon('clock') + ' ' + escapeHtml(day.dayNotice.text);
        frag.appendChild(note);
    }

    shifts.forEach((shift, index) => {
        const block = buildShiftBlock(shift, index, day.date);
        placeAppointments(block.querySelector('.shift-grid'), day.appointments || []);
        frag.appendChild(block);
    });

    return frag;
}

function buildShiftBlock(shift, index, date) {
    const startMin = timeToMinutes(shift.start_time);
    const endMin = timeToMinutes(shift.end_time);

    const block = document.createElement('section');
    block.className = 'shift-block';
    block.dataset.shiftIndex = index;

    const header = document.createElement('div');
    header.className = 'shift-header';
    header.textContent = `${shift.start_time} – ${shift.end_time}`;
    block.appendChild(header);

    const grid = document.createElement('div');
    grid.className = 'shift-grid';
    grid.dataset.shiftStart = shift.start_time;
    grid.dataset.shiftEnd = shift.end_time;
    grid.style.height = `${(endMin - startMin) * PX_PER_MIN}px`;

    // Righe slot del passo scelto (5 o 10 minuti).
    for (let m = startMin; m < endMin; m += state.slotMinutes) {
        grid.appendChild(buildSlotRow(minutesToTime(m), date));
    }

    block.appendChild(grid);
    return block;
}

function buildSlotRow(time, date) {
    const row = document.createElement('div');
    row.className = 'slot-row';
    if (time.endsWith(':00') || time.endsWith(':30')) row.classList.add('is-hour');

    const label = document.createElement('div');
    label.className = 'slot-time';
    label.textContent = time;

    const free = document.createElement('div');
    free.className = 'slot-free';
    free.setAttribute('role', 'button');
    free.setAttribute('tabindex', '0');
    free.setAttribute('aria-label', `Slot delle ${time}`);
    free.addEventListener('click', () => handleSlotClick(time, date));
    free.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); handleSlotClick(time, date); }
    });

    row.appendChild(label);
    row.appendChild(free);
    return row;
}

/** Posiziona gli appuntamenti come overlay assoluti dentro un turno. */
function placeAppointments(grid, appointments) {
    if (!grid) return;
    const shiftStart = timeToMinutes(grid.dataset.shiftStart);
    const shiftEnd = timeToMinutes(grid.dataset.shiftEnd);

    appointments.forEach((appt) => {
        const apptStart = timeToMinutes(appt.start_time);
        // L'appuntamento appartiene al turno che ne contiene l'inizio.
        if (apptStart < shiftStart || apptStart >= shiftEnd) return;

        const top = (apptStart - shiftStart) * PX_PER_MIN;
        const height = Math.max(appt.duration_minutes * PX_PER_MIN, 22);
        grid.appendChild(buildAppointmentCard(appt, top, height));
    });
}

function buildAppointmentCard(appt, top, height) {
    const card = document.createElement('div');
    card.className = 'appointment';
    card.style.top = `${top}px`;
    card.style.height = `${height}px`;
    card.style.setProperty('--appt-color', appt.service_color);
    card.setAttribute('role', 'button');
    card.setAttribute('tabindex', '0');
    card.setAttribute('aria-label', `Appuntamento ${appt.patient_name} ${appt.start_time}-${appt.end_time}`);
    // Click sulla card -> menu azioni (sposta / elimina).
    card.addEventListener('click', (e) => { e.stopPropagation(); openAppointmentMenu(appt, card); });
    card.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openAppointmentMenu(appt, card); }
    });

    const top1 = document.createElement('div');
    top1.className = 'appt-top';
    top1.innerHTML = `
        <span class="appt-patient">${escapeHtml(appt.patient_name)}</span>
        <span class="appt-time">${appt.start_time}–${appt.end_time}</span>`;

    const meta = document.createElement('div');
    meta.className = 'appt-meta';
    meta.textContent = `${appt.service_name} · ${appt.location_name}`;

    card.appendChild(top1);
    card.appendChild(meta);

    // Mostra i badge solo se la card è abbastanza alta.
    if (height >= 64) {
        const badges = document.createElement('div');
        badges.className = 'appt-badges';
        badges.innerHTML = `<span class="appt-badge badge-soft">${appt.duration_minutes} min</span>`;
        card.appendChild(badges);
    }

    return card;
}

/* ---------------------------------------------------------------------------
   Click su uno slot libero: prenota oppure completa uno spostamento.
--------------------------------------------------------------------------- */
function handleSlotClick(time, date) {
    if (state.movingAppointment) {
        moveAppointment(time, date);
    } else {
        openBookingPanel(time, date);
    }
}

/** Turni/appuntamenti del giorno indicato (per la pre-validazione). */
function dayDataFor(iso) {
    if (state.viewMode === 'week') {
        const d = state.weekDays.find((x) => x.date === iso);
        return d
            ? { shifts: d.shifts || [], appointments: d.appointments || [] }
            : { shifts: [], appointments: [] };
    }
    return { shifts: state.shifts, appointments: state.appointments };
}

/* ---------------------------------------------------------------------------
   Menu azioni su un appuntamento (sposta / elimina)
--------------------------------------------------------------------------- */
function openAppointmentMenu(appt, cardEl) {
    closeAppointmentMenu();

    const menu = document.createElement('div');
    menu.className = 'appt-menu';
    menu.id = 'appt-menu';
    menu.innerHTML = `
        <div class="appt-menu-head" style="--appt-color:${appt.service_color}">
            <strong>${escapeHtml(appt.patient_name)}</strong>
            <span>${appt.start_time}–${appt.end_time} · ${escapeHtml(appt.service_name)}</span>
            <span>${escapeHtml(appt.location_name)}</span>
        </div>
        <div class="appt-menu-actions">
            <button type="button" class="btn btn-light" data-action="move">${icon('move')} Sposta</button>
            <button type="button" class="btn btn-danger" data-action="delete">${icon('trash-2')} Elimina</button>
        </div>`;

    document.body.appendChild(menu);

    // Posiziona il menu accanto alla card (entro la viewport).
    const rect = cardEl.getBoundingClientRect();
    const mw = 240;
    let left = rect.right + 8;
    if (left + mw > window.innerWidth) left = Math.max(8, rect.left - mw - 8);
    let top = rect.top;
    if (top + 140 > window.innerHeight) top = Math.max(8, window.innerHeight - 150);
    menu.style.left = `${left}px`;
    menu.style.top = `${top}px`;

    menu.querySelector('[data-action="move"]').addEventListener('click', () => startMove(appt));
    menu.querySelector('[data-action="delete"]').addEventListener('click', () => deleteAppointment(appt));

    // Chiudi cliccando fuori.
    setTimeout(() => document.addEventListener('click', onDocClickCloseMenu), 0);
}

function onDocClickCloseMenu(e) {
    const menu = document.getElementById('appt-menu');
    if (menu && !menu.contains(e.target)) closeAppointmentMenu();
}

function closeAppointmentMenu() {
    const menu = document.getElementById('appt-menu');
    if (menu) menu.remove();
    document.removeEventListener('click', onDocClickCloseMenu);
}

/* ---------------------------------------------------------------------------
   Spostamento appuntamento
--------------------------------------------------------------------------- */
function startMove(appt) {
    closeAppointmentMenu();
    state.movingAppointment = appt;
    document.body.classList.add('is-moving');
    showMoveBanner(appt);
}

function showMoveBanner(appt) {
    removeMoveBanner();
    const banner = document.createElement('div');
    banner.className = 'move-banner';
    banner.id = 'move-banner';
    banner.innerHTML = `
        <span>Sposta <strong>${escapeHtml(appt.patient_name)}</strong> (${appt.duration_minutes} min):
        scegli il nuovo slot, anche cambiando giorno.</span>
        <button type="button" class="btn btn-ghost" id="cancel-move">Annulla</button>`;
    document.body.appendChild(banner);
    banner.querySelector('#cancel-move').addEventListener('click', cancelMove);
}

function removeMoveBanner() {
    document.getElementById('move-banner')?.remove();
}

function cancelMove() {
    state.movingAppointment = null;
    document.body.classList.remove('is-moving');
    removeMoveBanner();
}

async function moveAppointment(time, date) {
    const appt = state.movingAppointment;
    if (!appt) return;

    // In vista giorno la data target è quella mostrata; in settimana è la
    // colonna su cui si è cliccato.
    const targetDate = date || state.selectedDate;
    const ctx = dayDataFor(targetDate);

    // Pre-controllo lato client (escludendo l'appuntamento stesso).
    const check = checkAvailability(time, appt.duration_minutes, ctx.shifts, ctx.appointments, appt.id);
    if (!check.ok) {
        showError(check.reason);
        return;
    }
    // La sovrapposizione è consentita: avvisa e chiedi conferma.
    if (check.overlap && !confirm(
        'Attenzione: il nuovo orario si sovrappone a un altro appuntamento.\n'
        + 'Vuoi spostarlo comunque?')) {
        return;
    }

    try {
        const res = await fetch(`/appointments/${appt.id}`, {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': csrfToken(),
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            body: JSON.stringify({
                appointment_date: targetDate,
                start_time: time,
            }),
        });
        const data = await res.json().catch(() => ({}));

        if (res.ok) {
            cancelMove();
            await reloadView(); // ricarica e ridisegna (giorno o settimana)
            showSuccess(data.message || 'Appuntamento spostato.');
            return;
        }
        if (res.status === 422) {
            showError(data.message || 'Impossibile spostare: orario non disponibile.');
            return;
        }
        showError('Errore durante lo spostamento.');
    } catch (e) {
        showError('Errore di rete: riprova.');
    }
}

/* ---------------------------------------------------------------------------
   Eliminazione appuntamento
--------------------------------------------------------------------------- */
async function deleteAppointment(appt) {
    closeAppointmentMenu();
    if (!confirm(`Eliminare l'appuntamento di ${appt.patient_name} (${appt.start_time}–${appt.end_time})?`)) {
        return;
    }
    try {
        const res = await fetch(`/appointments/${appt.id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken(),
                Accept: 'application/json',
            },
        });
        const data = await res.json().catch(() => ({}));

        if (res.ok) {
            await reloadView();
            showSuccess(data.message || 'Appuntamento eliminato.');
            return;
        }
        showError('Errore durante l’eliminazione.');
    } catch (e) {
        showError('Errore di rete: riprova.');
    }
}

/* ---------------------------------------------------------------------------
   Pannello prenotazione
--------------------------------------------------------------------------- */
function openBookingPanel(slotTime, date) {
    clearErrors();
    el.form.reset();
    clearSelectedPatient();

    // Data della prenotazione: lo slot cliccato (in settimana può essere un
    // giorno diverso da quello "ancora"). Memorizzo turni/appuntamenti di quel
    // giorno per la pre-validazione al salvataggio.
    const bookingDate = date || state.selectedDate;
    state.bookingContext = dayDataFor(bookingDate);

    // Sezione 1: dati appuntamento precompilati.
    document.getElementById('f-date').value = formatDateLabel(bookingDate);
    document.getElementById('f-date-value').value = bookingDate;
    document.getElementById('f-start').value = slotTime;

    // Prestazione: usa quella selezionata dalla sidebar se presente.
    const serviceSelect = document.getElementById('f-service');
    serviceSelect.value = state.selectedService ? String(state.selectedService.id) : '';

    refreshEndTime();

    el.panel.classList.add('is-open');
    el.panel.setAttribute('aria-hidden', 'false');
    el.backdrop.hidden = false;

    // Focus al primo campo utile.
    setTimeout(() => {
        (state.selectedService ? document.getElementById('f-location') : serviceSelect).focus();
    }, 50);
}

function closeBookingPanel() {
    el.panel.classList.remove('is-open');
    el.panel.setAttribute('aria-hidden', 'true');
    el.backdrop.hidden = true;
    if (el.patientResults) el.patientResults.hidden = true;
}

/** Ricalcola l'ora di fine in base alla prestazione selezionata nel pannello. */
function refreshEndTime() {
    const start = document.getElementById('f-start').value;
    const opt = document.getElementById('f-service').selectedOptions[0];
    const endField = document.getElementById('f-end');

    if (!start || !opt || !opt.value) {
        endField.value = '';
        return;
    }
    const duration = Number(opt.dataset.duration);
    endField.value = calculateEndTime(start, duration);
}

/**
 * Pre-controllo lato client (UX): verifica che lo slot stia in un turno e
 * rileva eventuali sovrapposizioni con appuntamenti già caricati.
 *
 * Uscire dal turno è un errore bloccante (`ok: false`).
 * La sovrapposizione invece è CONSENTITA: viene solo segnalata tramite il
 * flag `overlap`, così il chiamante può chiedere conferma e procedere.
 * Il controllo autorevole resta comunque sul backend.
 */
function checkAvailability(startTime, durationMinutes, shifts, appointments, excludeId = null) {
    const start = timeToMinutes(startTime);
    const end = start + durationMinutes;

    // Deve stare dentro un turno.
    const insideShift = (shifts || []).some((s) =>
        start >= timeToMinutes(s.start_time) && end <= timeToMinutes(s.end_time));
    if (!insideShift) {
        return { ok: false, reason: 'La durata della prestazione esce dall’orario del turno.' };
    }

    // Sovrapposizione con appuntamenti esistenti (escluso se stesso): consentita,
    // ma segnalata per chiedere conferma.
    const overlap = (appointments || []).some((a) => {
        if (excludeId && a.id === excludeId) return false;
        const aStart = timeToMinutes(a.start_time);
        const aEnd = timeToMinutes(a.end_time);
        return start < aEnd && end > aStart;
    });

    return { ok: true, overlap };
}

/* ---------------------------------------------------------------------------
   Salvataggio
--------------------------------------------------------------------------- */
async function saveAppointment() {
    clearErrors();

    const serviceOpt = document.getElementById('f-service').selectedOptions[0];
    const start = document.getElementById('f-start').value;

    // Pre-validazione disponibilità (se prestazione scelta), sui dati del
    // giorno per cui è aperto il pannello.
    if (serviceOpt && serviceOpt.value && start) {
        const ctx = state.bookingContext || { shifts: [], appointments: [] };
        const check = checkAvailability(
            start, Number(serviceOpt.dataset.duration), ctx.shifts, ctx.appointments);
        if (!check.ok) {
            showError(check.reason);
            setFieldError('start_time', check.reason);
            return;
        }
        // La sovrapposizione è consentita: avvisa e chiedi conferma.
        if (check.overlap && !confirm(
            'Attenzione: questo appuntamento si sovrappone a uno già presente.\n'
            + 'Vuoi inserirlo comunque?')) {
            return;
        }
    }

    // Risoluzione paziente (esistente / nuovo / nome veloce). Annulla se manca.
    if (!preparePatientForSubmit()) return;

    const btn = document.getElementById('save-booking');
    btn.disabled = true;

    try {
        const formData = new FormData(el.form);
        const res = await fetch(window.__ROUTES__.storeAppointment, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken(),
                Accept: 'application/json',
            },
            body: formData,
        });

        const data = await res.json().catch(() => ({}));

        if (res.status === 201) {
            closeBookingPanel();
            await reloadView(); // ricarica giorno o settimana e ridisegna
            showSuccess(data.message || 'Prenotazione salvata.');
            return;
        }

        if (res.status === 422) {
            applyValidationErrors(data.errors || {});
            showError(data.message || 'Controlla i campi evidenziati.');
            return;
        }

        showError('Errore imprevisto durante il salvataggio.');
    } catch (e) {
        showError('Errore di rete: riprova.');
    } finally {
        btn.disabled = false;
    }
}

/* ---------------------------------------------------------------------------
   Paziente: ricerca + selezione + creazione
--------------------------------------------------------------------------- */
async function searchPatient(query) {
    const q = (query || '').trim();
    if (q.length < 2) {
        el.patientResults.hidden = true;
        el.patientResults.innerHTML = '';
        return;
    }
    let patients = [];
    try {
        const url = new URL(window.__ROUTES__.patientSearch, window.location.origin);
        url.searchParams.set('q', q);
        const res = await fetch(url, { headers: { Accept: 'application/json' } });
        const data = await res.json();
        patients = data.patients || [];
    } catch (e) {
        // ricerca non bloccante
    }
    renderPatientResults(patients, q);
}

function renderPatientResults(patients, query) {
    el.patientResults.innerHTML = '';

    // Risultati esistenti.
    patients.forEach((p) => {
        const li = document.createElement('li');
        const age = formatAge(p.birth_date);
        const sub = [age, p.fiscal_code || p.phone || ''].filter(Boolean).join(' · ');
        li.innerHTML = `${escapeHtml(p.full_name)}<small>${escapeHtml(sub)}</small>`;
        li.addEventListener('click', () => selectExistingPatient(p));
        el.patientResults.appendChild(li);
    });

    // Voce sempre presente: crea un nuovo paziente con il testo digitato.
    const create = document.createElement('li');
    create.className = 'create-new';
    create.innerHTML = patients.length
        ? `${icon('user-plus')} Crea nuovo paziente «${escapeHtml(query)}»`
        : `Nessun paziente trovato — ${icon('user-plus')} crea «${escapeHtml(query)}»`;
    create.addEventListener('click', () => openNewPatient(query));
    el.patientResults.appendChild(create);

    el.patientResults.hidden = false;
}

function selectExistingPatient(p) {
    document.getElementById('f-patient-id').value = p.id;
    const age = formatAge(p.birth_date);
    document.getElementById('selected-patient-name').textContent =
        age ? `${p.full_name} — ${age}` : p.full_name;
    document.getElementById('selected-patient').hidden = false;
    document.getElementById('patient-search-group').hidden = true;
    hideNewPatientFields();
    el.patientResults.hidden = true;
}

/** Apre i campi anagrafici precompilando nome/cognome dal testo digitato. */
function openNewPatient(query) {
    el.patientResults.hidden = true;
    document.getElementById('f-patient-id').value = '';
    document.getElementById('selected-patient').hidden = true;
    document.getElementById('patient-search-group').hidden = true;

    const { first, last } = splitName(query);
    document.getElementById('f-first-name').value = first;
    document.getElementById('f-last-name').value = last;

    document.getElementById('new-patient-fields').hidden = false;
    document.getElementById(last ? 'f-fiscal' : 'f-last-name').focus();
}

function collapseNewPatient() {
    hideNewPatientFields();
    const group = document.getElementById('patient-search-group');
    group.hidden = false;
    const input = document.getElementById('f-patient-search');
    input.focus();
}

function hideNewPatientFields() {
    const fields = document.getElementById('new-patient-fields');
    fields.hidden = true;
    ['f-first-name', 'f-last-name', 'f-fiscal', 'f-birth', 'f-phone', 'f-email']
        .forEach((id) => { const n = document.getElementById(id); if (n) n.value = ''; });
}

/** Riporta la sezione paziente allo stato iniziale. */
function clearSelectedPatient() {
    document.getElementById('f-patient-id').value = '';
    document.getElementById('selected-patient').hidden = true;
    document.getElementById('patient-search-group').hidden = false;
    document.getElementById('f-patient-search').value = '';
    hideNewPatientFields();
    if (el.patientResults) { el.patientResults.hidden = true; el.patientResults.innerHTML = ''; }
}

/** Divide "Giulia Bianchi" in {first:"Giulia", last:"Bianchi"}; "giulia" -> first only. */
function splitName(text) {
    const parts = (text || '').trim().split(/\s+/).filter(Boolean);
    return { first: parts[0] || '', last: parts.slice(1).join(' ') };
}

/**
 * Prepara i dati paziente prima dell'invio:
 *  - paziente esistente selezionato -> niente da fare;
 *  - campi nuovo paziente aperti     -> serve almeno il Nome;
 *  - solo testo nel campo ricerca    -> diventa un nuovo paziente "veloce".
 * Ritorna false (bloccando l'invio) se manca il paziente.
 */
function preparePatientForSubmit() {
    if (document.getElementById('f-patient-id').value) return true;

    const newFields = document.getElementById('new-patient-fields');

    if (!newFields.hidden) {
        if (!document.getElementById('f-first-name').value.trim()) {
            setFieldError('first_name', 'Il nome è obbligatorio.');
            showError('Inserisci almeno il nome del paziente.');
            return false;
        }
        return true;
    }

    // Nome veloce dal campo di ricerca.
    const typed = document.getElementById('f-patient-search').value.trim();
    if (!typed) {
        setFieldError('first_name', 'Seleziona o scrivi un paziente.');
        showError('Seleziona un paziente esistente o scrivine il nome.');
        return false;
    }
    const { first, last } = splitName(typed);
    document.getElementById('f-first-name').value = first;
    document.getElementById('f-last-name').value = last;
    return true;
}

/* ---------------------------------------------------------------------------
   Errori / notifiche
--------------------------------------------------------------------------- */
function applyValidationErrors(errors) {
    Object.entries(errors).forEach(([field, messages]) => {
        setFieldError(field, Array.isArray(messages) ? messages[0] : messages);
    });
}

function setFieldError(field, message) {
    const holder = document.querySelector(`[data-error-for="${field}"]`);
    if (holder) {
        holder.textContent = message;
        holder.closest('.form-group')?.classList.add('has-error');
    }
}

function clearErrors() {
    document.querySelectorAll('.field-error').forEach((n) => { n.textContent = ''; });
    document.querySelectorAll('.form-group.has-error').forEach((n) => n.classList.remove('has-error'));
}

function showToast(message, type) {
    const div = document.createElement('div');
    div.className = `toast toast-${type}`;
    div.textContent = message;
    el.toast.appendChild(div);
    setTimeout(() => div.remove(), 4000);
}
function showError(message) { showToast(message, 'error'); }
function showSuccess(message) { showToast(message, 'success'); }

/* ---------------------------------------------------------------------------
   Utility
--------------------------------------------------------------------------- */
function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}
function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));
}

/* Icone Lucide inline, coerenti con il componente Blade <x-icon>. */
const ICONS = {
    'plus':          '<path d="M5 12h14"/><path d="M12 5v14"/>',
    'user-plus':     '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/>',
    'calendar-off':  '<path d="M4.2 4.2A2 2 0 0 0 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 1.82-1.18"/><path d="M21 15.5V6a2 2 0 0 0-2-2H9.5"/><path d="M16 2v4"/><path d="M3 10h7"/><path d="M21 10h-5.5"/><path d="m2 2 20 20"/>',
    'move':          '<path d="M12 2v20"/><path d="m15 19-3 3-3-3"/><path d="m19 9 3 3-3 3"/><path d="M2 12h20"/><path d="m5 9-3 3 3 3"/><path d="m9 5 3-3 3 3"/>',
    'trash-2':       '<path d="M10 11v6"/><path d="M14 11v6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
    'chevron-left':  '<path d="m15 18-6-6 6-6"/>',
    'chevron-right': '<path d="m9 18 6-6-6-6"/>',
    'clock':         '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
};
/** SVG di un'icona Lucide come stringa (per i template generati in JS). */
function icon(name, cls = '') {
    return `<svg class="icon ${cls}" viewBox="0 0 24 24" fill="none" `
        + `stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[name] || ''}</svg>`;
}

// Avvio quando il DOM è pronto.
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAgenda);
} else {
    initAgenda();
}
