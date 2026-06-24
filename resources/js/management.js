/* =========================================================================
   Gestione anagrafiche (pazienti / prestazioni).
   Un unico form per creare e modificare: il tasto "Modifica" di una riga
   riempie il form e lo commuta in PUT verso l'URL di update della riga.
   ========================================================================= */

// Titolo del form in modalità modifica, per ciascuna entità gestita.
const EDIT_TITLES = {
    'patient-form': 'Modifica paziente',
    'service-form': 'Modifica prestazione',
    'location-form': 'Modifica ambulatorio',
};

function initManagement() {
    const form = document.querySelector('#patient-form, #service-form, #location-form');
    if (!form) return;

    const methodField = document.getElementById('form-method'); // input _method (disabled = create)
    const title = document.getElementById('form-title');
    const submitBtn = document.getElementById('submit-btn');
    const resetBtn = document.getElementById('reset-form');

    // Stato iniziale (modalità creazione) da ripristinare con "Annulla".
    const createAction = form.getAttribute('action');
    const createTitle = title.textContent;
    const createSubmit = submitBtn.textContent;
    const editTitle = EDIT_TITLES[form.id] || 'Modifica';

    // Click su "Modifica": passa in modalità modifica.
    document.querySelectorAll('.js-edit').forEach((btn) => {
        btn.addEventListener('click', () => {
            const row = btn.closest('tr');

            // Riempi ogni campo del form dal data-* corrispondente.
            form.querySelectorAll('[name]').forEach((field) => {
                if (field.name === '_token' || field.name === '_method') return;
                if (field.name in row.dataset) {
                    field.value = row.dataset[field.name] ?? '';
                }
            });

            // Commuta in PUT verso l'URL di update.
            form.setAttribute('action', row.dataset.updateUrl);
            methodField.value = 'PUT';
            methodField.disabled = false;

            title.textContent = editTitle;
            submitBtn.textContent = 'Aggiorna';
            resetBtn.hidden = false;

            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            form.querySelector('[name]')?.focus();
        });
    });

    // "Annulla modifica": torna alla creazione.
    resetBtn.addEventListener('click', () => {
        form.reset();
        form.setAttribute('action', createAction);
        methodField.value = 'POST';
        methodField.disabled = true;
        title.textContent = createTitle;
        submitBtn.textContent = createSubmit;
        resetBtn.hidden = true;
    });
}

/* Pagina Turni: mostra/nasconde le fasce speciali in base alla modalità. */
function initShiftsPage() {
    const form = document.getElementById('exception-form');
    if (!form) return;

    const ranges = document.getElementById('exc-ranges');
    const sync = () => {
        const mode = form.querySelector('input[name="mode"]:checked')?.value;
        ranges.hidden = mode !== 'custom';
    };
    form.querySelectorAll('input[name="mode"]').forEach((r) => r.addEventListener('change', sync));
    sync();
}

/* Menu ☰ mobile: apre/chiude il drawer delle azioni nella topbar. */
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

/* =========================================================================
   Import anagrafica pazienti da Excel/CSV.
   Flusso in due fasi: "Analizza" mostra l'anteprima (nessuna scrittura),
   "Conferma e applica" esegue l'import. Il file viene reinviato alla conferma.
   ========================================================================= */
function initImport() {
    const form = document.getElementById('import-form');
    if (!form) return;

    const fileInput = document.getElementById('import-file');
    const analyzeBtn = document.getElementById('import-analyze');
    const preview = document.getElementById('import-preview');
    const url = form.getAttribute('action');

    const token = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => (
        { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    // Cambiare file invalida l'anteprima precedente.
    fileInput.addEventListener('change', () => { preview.hidden = true; preview.innerHTML = ''; });

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        if (fileInput.files.length) runAnalyze();
    });

    async function post(extra) {
        const fd = new FormData(form);
        if (extra) Object.entries(extra).forEach(([k, v]) => fd.append(k, v));
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token(), Accept: 'application/json' },
            body: fd,
        });
        const data = await res.json().catch(() => ({}));
        return { ok: res.ok, data };
    }

    async function runAnalyze() {
        analyzeBtn.disabled = true;
        const label = analyzeBtn.textContent;
        analyzeBtn.textContent = 'Analisi…';
        try {
            const { ok, data } = await post();
            if (!ok) { renderError(data.message || 'Errore durante l’analisi del file.'); return; }
            renderPreview(data.preview);
        } catch (e) {
            renderError('Errore di rete durante l’analisi.');
        } finally {
            analyzeBtn.disabled = false;
            analyzeBtn.textContent = label;
        }
    }

    async function runApply(btn) {
        btn.disabled = true;
        btn.textContent = 'Applico…';
        try {
            const { ok, data } = await post({ confirm: '1' });
            if (!ok) { renderError(data.message || 'Errore durante l’import.'); return; }
            const r = data.result || {};
            preview.innerHTML = `<div class="alert alert-success">Import completato: `
                + `${r.created || 0} creati, ${r.updated || 0} aggiornati, `
                + `${r.deleted || 0} eliminati, ${r.kept || 0} mantenuti. Ricarico…</div>`;
            setTimeout(() => window.location.reload(), 1200);
        } catch (e) {
            renderError('Errore di rete durante l’import.');
        }
    }

    function renderError(msg) {
        preview.hidden = false;
        preview.innerHTML = `<div class="alert alert-error">${esc(msg)}</div>`;
    }

    const chip = (n, label, cls = '') => `<span class="tag ${cls}">${n} ${esc(label)}</span>`;
    const nameCf = (x) => `${esc(x.name)}${x.fiscal_code ? ` <small>${esc(x.fiscal_code)}</small>` : ''}`;

    function group(title, items, renderItem, cls = '') {
        if (!items || !items.length) return '';
        const rows = items.slice(0, 300).map(renderItem).join('');
        const more = items.length > 300 ? `<li class="muted">…e altri ${items.length - 300}</li>` : '';
        return `<details class="import-group ${cls}"><summary>${esc(title)} (${items.length})</summary>`
            + `<ul class="import-list">${rows}${more}</ul></details>`;
    }

    function renderPreview(p) {
        if (!p) { renderError('Anteprima non disponibile.'); return; }
        const s = p.summary;

        let html = `<div class="import-summary">
            ${chip(s.create, 'nuovi', 'tag-blue')}
            ${chip(s.update, 'modificati', 'tag-amber')}
            ${chip(s.unchanged, 'invariati')}
            ${chip(s.delete, 'da eliminare', 'tag-red')}
            ${chip(s.kept, 'mantenuti*')}
            ${s.duplicates ? chip(s.duplicates, 'duplicati') : ''}
        </div>`;

        html += group('Da creare', p.create, (x) => `<li>${nameCf(x)}</li>`);
        html += group('Da aggiornare', p.update, (x) => `<li>${nameCf(x)}<div class="import-changes">`
            + x.changes.map((c) => `<span class="import-change"><b>${esc(c.label)}:</b> `
                + `<span class="old">${esc(c.old || '—')}</span> → <span class="new">${esc(c.new || '—')}</span></span>`).join('')
            + `</div></li>`);
        html += group('Da eliminare', p.delete, (x) => `<li>${nameCf(x)}</li>`, 'is-danger');
        html += group('Mantenuti (con appuntamenti)', p.kept,
            (x) => `<li>${nameCf(x)} <small>${x.appointments} appunt.</small></li>`);
        html += group('Duplicati nel file (ignorati)', p.duplicates, (x) => `<li>${nameCf(x)}</li>`);

        const nothing = (s.create + s.update + s.delete) === 0;
        html += `<div class="import-actions">
            ${nothing
                ? '<span class="muted">Nessuna modifica da applicare.</span>'
                : '<button type="button" class="btn btn-primary" id="import-apply">Conferma e applica</button>'}
            <button type="button" class="btn btn-ghost" id="import-cancel">Annulla</button>
        </div>`;
        if (s.kept) {
            html += `<p class="import-foot">* I pazienti assenti dal file ma con appuntamenti prenotati non vengono eliminati.</p>`;
        }

        preview.hidden = false;
        preview.innerHTML = html;
        const applyBtn = document.getElementById('import-apply');
        applyBtn?.addEventListener('click', () => runApply(applyBtn));
        document.getElementById('import-cancel')?.addEventListener('click', () => {
            preview.hidden = true;
            preview.innerHTML = '';
        });
    }
}

/* =========================================================================
   Ricerca: dopo l'invio (GET con reload) la pagina non deve tornare in cima.
   Se l'URL contiene un parametro "search", riportiamo la vista sul box di
   ricerca (e i risultati subito sotto). Vale per ogni pagina di gestione.
   ========================================================================= */
function initSearchScroll() {
    const params = new URLSearchParams(window.location.search);
    if (!params.has('search')) return;

    const input = document.querySelector('input[name="search"]');
    if (!input) return;

    // Porta in alto la riga "titolo + ricerca", con i risultati subito sotto.
    const target = input.closest('.card-head-row') || input.closest('.card') || input;
    target.scrollIntoView({ block: 'start', behavior: 'auto' });
    window.scrollBy(0, -16); // un filo di respiro sopra

    // Su desktop riporta il focus a fine testo per continuare a digitare.
    if (window.matchMedia('(pointer: fine)').matches) {
        const v = input.value;
        input.focus();
        input.value = '';
        input.value = v;
    }
}

/* =========================================================================
   Tabelle "a fisarmonica" su mobile (.data-table-collapsible): ogni riga
   mostra solo la prima cella; un tap espande il resto. Riduce l'ingombro
   delle anagrafiche con molte colonne. Su desktop la classe è inerte.
   ========================================================================= */
function initCollapsibleTables() {
    document.querySelectorAll('.data-table-collapsible tbody tr').forEach((tr) => {
        if (tr.querySelector('.empty-row')) return;
        const head = tr.querySelector('td');
        if (!head) return;

        head.addEventListener('click', (e) => {
            // Non espandere/collassare se si è cliccato un controllo interno.
            if (e.target.closest('button, a, form, input, select')) return;
            tr.classList.toggle('is-expanded');
        });
    });
}

function init() {
    initManagement();
    initShiftsPage();
    initMobileMenu();
    initImport();
    initSearchScroll();
    initCollapsibleTables();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
