/* ==========================================================
   FeeTrack — vanilla JavaScript (no frameworks)
   1. UI helpers (nav toggle, flash fade, confirm delete, print)
   2. Client-side form validation
   3. Password strength meter
   4. Async: live student search (Fetch + JSON)
   5. Async: payment form student lookup + fee balances
   6. Async: dashboard stats refresh
   ========================================================== */
'use strict';

document.addEventListener('DOMContentLoaded', () => {
    initUi();
    initValidation();
    initStrengthMeters();
    initStudentLiveSearch();
    initPaymentForm();
    initDashboardStats();
});

/* ---------- helpers ---------- */
const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

function debounce(fn, ms) {
    let t;
    return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
}

function formatMoney(value, currency) {
    const n = Number(value) || 0;
    return `${currency} ${n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

async function getJson(url) {
    const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    if (res.status === 401) { window.location.href = 'index.php?r=login'; throw new Error('Unauthenticated'); }
    const data = await res.json();
    if (!res.ok || !data.ok) throw new Error(data.error || `HTTP ${res.status}`);
    return data;
}

/** Create an element with text content (never innerHTML -> no XSS). */
function el(tag, attrs = {}, text) {
    const node = document.createElement(tag);
    Object.entries(attrs).forEach(([k, v]) => {
        if (k === 'className') node.className = v;
        else if (k === 'dataset') Object.assign(node.dataset, v);
        else node.setAttribute(k, v);
    });
    if (text !== undefined) node.textContent = text;
    return node;
}

/* ---------- 1. UI ---------- */
function initUi() {
    const toggle = $('[data-nav-toggle]');
    const nav = $('#main-nav');
    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', String(open));
        });
    }

    $$('[data-flash]').forEach((a) => {
        if (a.classList.contains('alert-success')) {
            setTimeout(() => a.classList.add('fade'), 4000);
            setTimeout(() => a.remove(), 4500);
        }
    });

    // Confirm before delete (event delegation also covers rows built by live search)
    document.addEventListener('submit', (ev) => {
        const form = ev.target;
        if (form.matches('form[data-confirm]') && !window.confirm(form.dataset.confirm)) {
            ev.preventDefault();
        }
    });

    $$('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));
    $$('[data-uppercase]').forEach((i) => i.addEventListener('input', () => {
        const pos = i.selectionStart;
        i.value = i.value.toUpperCase();
        i.setSelectionRange(pos, pos);
    }));

    const bar = $('[data-progress]');
    if (bar) requestAnimationFrame(() => { bar.style.width = `${Math.min(100, Number(bar.dataset.progress))}%`; });
}

/* ---------- 2. Validation ---------- */
function fieldMessage(input) {
    const v = input.validity;
    const label = (input.labels && input.labels[0] ? input.labels[0].textContent : input.name).replace(/\(.*\)/, '').trim();
    if (v.valueMissing) return `${label} is required.`;
    if (v.typeMismatch && input.type === 'email') return 'Enter a valid email address.';
    if (v.patternMismatch) return input.dataset.patternMsg || `${label} has an invalid format.`;
    if (v.tooShort) return `${label} must be at least ${input.minLength} characters.`;
    if (v.tooLong) return `${label} must be at most ${input.maxLength} characters.`;
    if (v.rangeUnderflow) return `${label} must be at least ${input.min}.`;
    if (v.rangeOverflow) return input.dataset.maxMsg || `${label} must not exceed ${input.max}.`;
    if (v.stepMismatch) return `${label} can have at most 2 decimal places.`;
    if (v.badInput) return `${label} must be a number.`;
    if (v.customError) return input.validationMessage;
    return '';
}

function validateInput(input) {
    input.setCustomValidity('');
    if (input.dataset.match) {
        const other = document.getElementById(input.dataset.match);
        if (other && input.value !== other.value && (input.value !== '' || other.value !== '')) {
            input.setCustomValidity(input.dataset.matchMsg || 'Values do not match.');
        }
    }
    if (input.dataset.minValue && input.value !== '' && Number(input.value) < Number(input.dataset.minValue)) {
        input.setCustomValidity(input.dataset.minMsg || 'Value is too small.');
    }
    if (input.type === 'text' && input.required && input.value.trim() === '' && input.value !== '') {
        input.setCustomValidity('This field cannot be only spaces.');
    }
    const msg = input.checkValidity() ? '' : fieldMessage(input);
    const holder = input.closest('.field');
    const errorEl = holder ? $('.field-error', holder) : null;
    input.classList.toggle('invalid', msg !== '');
    input.setAttribute('aria-invalid', msg ? 'true' : 'false');
    if (errorEl) errorEl.textContent = msg;
    return msg === '';
}

function initValidation() {
    $$('form[data-validate]').forEach((form) => {
        const inputs = $$('input:not([type=hidden]), select, textarea', form);
        inputs.forEach((input) => {
            // mark fields that have a server-side error
            const holder = input.closest('.field');
            if (holder && $('[data-server-error]', holder)) input.classList.add('invalid');
            input.addEventListener('blur', () => validateInput(input));
            input.addEventListener('input', () => { if (input.classList.contains('invalid')) validateInput(input); });
        });
        form.addEventListener('submit', (ev) => {
            const results = inputs.map(validateInput);
            if (results.includes(false)) {
                ev.preventDefault();
                const firstBad = inputs[results.indexOf(false)];
                firstBad.focus();
            }
        });
    });
}

/* ---------- 3. Password strength ---------- */
function initStrengthMeters() {
    $$('input[data-strength]').forEach((input) => {
        const wrap = input.parentElement.querySelector('.strength');
        if (!wrap) return;
        const bar = $('.strength-bar', wrap);
        const label = $('.strength-label', wrap);
        input.addEventListener('input', () => {
            const v = input.value;
            let score = 0;
            if (v.length >= 8) score++;
            if (v.length >= 12) score++;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
            if (/\d/.test(v)) score++;
            if (/[^A-Za-z0-9]/.test(v)) score++;
            const levels = [['', '#ccc'], ['Weak', '#b3261e'], ['Fair', '#d27a00'], ['Good', '#9a9a00'], ['Strong', '#1d7a4c'], ['Excellent', '#1d6b4f']];
            const [txt, color] = v ? levels[score] : levels[0];
            bar.style.width = v ? `${(score / 5) * 100}%` : '0';
            bar.style.background = color;
            label.textContent = txt;
        });
    });
}

/* ---------- 4. Live student search ---------- */
function initStudentLiveSearch() {
    const table = $('#students-table');
    const search = $('#student-search');
    if (!table || !search) return;

    const classSel = $('#class-filter');
    const tbody = $('tbody', table);
    const counter = $('#result-count');
    const spinner = $('#search-spinner');
    const canWrite = table.dataset.canWrite === '1';
    const currency = table.dataset.currency;
    const csrf = $('meta[name="csrf-token"]').content;
    let controller = null;

    const render = (rows) => {
        tbody.replaceChildren();
        if (rows.length === 0) {
            const tr = el('tr');
            tr.append(el('td', { colspan: '7', className: 'empty' }, 'No students found.'));
            tbody.append(tr);
            return;
        }
        rows.forEach((s) => {
            const tr = el('tr');
            const showUrl = `index.php?r=students/show&id=${encodeURIComponent(s.student_id)}`;
            const nameTd = el('td', { 'data-label': 'Full name' });
            nameTd.append(el('a', { href: showUrl }, s.full_name));
            const balTd = el('td', { 'data-label': 'Balance', className: `num ${s.total_balance > 0 ? 'text-warn' : 'text-good'}` }, formatMoney(s.total_balance, currency));
            const act = el('td', { 'data-label': 'Actions', className: 'actions-cell' });
            act.append(el('a', { className: 'btn btn-sm btn-ghost', href: showUrl }, 'View'));
            if (canWrite) {
                act.append(el('a', { className: 'btn btn-sm btn-ghost', href: `index.php?r=students/edit&id=${encodeURIComponent(s.student_id)}` }, 'Edit'));
                const form = el('form', { method: 'post', action: 'index.php?r=students/delete', className: 'inline', 'data-confirm': `Delete student ${s.full_name}?` });
                form.append(
                    el('input', { type: 'hidden', name: 'csrf_token', value: csrf }),
                    el('input', { type: 'hidden', name: 'id', value: String(s.student_id) }),
                    el('button', { type: 'submit', className: 'btn btn-sm btn-danger' }, 'Delete'),
                );
                act.append(form);
            }
            tr.append(
                el('td', { 'data-label': 'Reg. No.' }, s.reg_number),
                nameTd,
                el('td', { 'data-label': 'Class' }, s.class_level),
                el('td', { 'data-label': 'Billed', className: 'num' }, formatMoney(s.total_due, currency)),
                el('td', { 'data-label': 'Paid', className: 'num' }, formatMoney(s.total_paid, currency)),
                balTd,
                act,
            );
            tbody.append(tr);
        });
    };

    const run = async () => {
        if (controller) controller.abort();
        controller = new AbortController();
        const params = new URLSearchParams({ q: search.value.trim(), class: classSel ? classSel.value : '', limit: '200' });
        spinner.hidden = false;
        try {
            const res = await fetch(`${table.dataset.api}&${params}`, { headers: { Accept: 'application/json' }, signal: controller.signal });
            const data = await res.json();
            if (!data.ok) throw new Error(data.error);
            render(data.data);
            counter.textContent = String(data.count);
            // keep the URL shareable without reloading
            const url = new URL(window.location.href);
            url.searchParams.set('q', search.value.trim());
            history.replaceState(null, '', url);
        } catch (err) {
            if (err.name !== 'AbortError') counter.textContent = 'Search failed —';
        } finally {
            spinner.hidden = true;
        }
    };

    search.addEventListener('input', debounce(run, 300));
    if (classSel) classSel.addEventListener('change', run);
}

/* ---------- 5. Payment form ---------- */
function initPaymentForm() {
    const form = $('#payment-form');
    if (!form) return;

    const currency = form.dataset.currency;
    const lookup = $('#student-lookup');
    const list = $('#student-results');
    const feeSel = $('#fee_id');
    const amount = $('#amount');
    const box = $('#balance-box');
    const boxVal = $('#balance-value');
    const originalOptions = Array.from(feeSel.options).map((o) => o.cloneNode(true));
    let active = -1;

    const updateBalance = () => {
        const opt = feeSel.selectedOptions[0];
        const bal = opt ? opt.dataset.balance : undefined;
        if (bal) {
            box.hidden = false;
            boxVal.textContent = formatMoney(bal, currency);
            amount.max = bal;
            amount.placeholder = `max ${bal}`;
        } else {
            box.hidden = true;
            amount.removeAttribute('max');
            amount.placeholder = '';
        }
        if (amount.value) validateInput(amount);
    };

    const closeList = () => { list.hidden = true; list.replaceChildren(); lookup.setAttribute('aria-expanded', 'false'); active = -1; };

    const loadFees = async (student) => {
        lookup.value = `${student.full_name} (${student.reg_number})`;
        closeList();
        feeSel.disabled = true;
        try {
            const data = await getJson(`${form.dataset.feesApi}&student_id=${encodeURIComponent(student.student_id)}&outstanding=1`);
            feeSel.replaceChildren();
            if (data.data.length === 0) {
                feeSel.append(el('option', { value: '' }, 'This student has no outstanding fees'));
            } else {
                feeSel.append(el('option', { value: '' }, '— Select term —'));
                data.data.forEach((f) => {
                    feeSel.append(el('option', { value: String(f.fee_id), dataset: { balance: f.balance.toFixed(2) } },
                        `${data.student.full_name} — ${f.term} — balance ${formatMoney(f.balance, currency)}`));
                });
                if (data.data.length === 1) feeSel.selectedIndex = 1;
            }
        } catch (err) {
            feeSel.replaceChildren(...originalOptions.map((o) => o.cloneNode(true)));
        } finally {
            feeSel.disabled = false;
            updateBalance();
        }
    };

    const search = debounce(async () => {
        const q = lookup.value.trim();
        if (q.length < 2) {
            closeList();
            if (q.length === 0) { feeSel.replaceChildren(...originalOptions.map((o) => o.cloneNode(true))); updateBalance(); }
            return;
        }
        try {
            const data = await getJson(`${form.dataset.searchApi}&q=${encodeURIComponent(q)}&limit=8`);
            list.replaceChildren();
            if (data.data.length === 0) {
                list.append(el('li', { role: 'option', 'aria-disabled': 'true' }, 'No matching students'));
            }
            data.data.forEach((s, i) => {
                const li = el('li', { role: 'option', id: `sugg-${i}` });
                li.append(document.createTextNode(`${s.full_name} `), el('small', {}, `${s.reg_number} · ${s.class_level} · owes ${formatMoney(s.total_balance, currency)}`));
                li.addEventListener('mousedown', (ev) => { ev.preventDefault(); loadFees(s); });
                li.studentData = s;
                list.append(li);
            });
            list.hidden = false;
            lookup.setAttribute('aria-expanded', 'true');
        } catch (err) { closeList(); }
    }, 250);

    lookup.addEventListener('input', search);
    lookup.addEventListener('blur', () => setTimeout(closeList, 150));
    lookup.addEventListener('keydown', (ev) => {
        const items = $$('li', list).filter((li) => li.studentData);
        if (list.hidden || items.length === 0) return;
        if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') {
            ev.preventDefault();
            active = (active + (ev.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
            items.forEach((li, i) => li.setAttribute('aria-selected', String(i === active)));
            lookup.setAttribute('aria-activedescendant', items[active].id);
        } else if (ev.key === 'Enter' && active >= 0) {
            ev.preventDefault();
            loadFees(items[active].studentData);
        } else if (ev.key === 'Escape') {
            closeList();
        }
    });

    feeSel.addEventListener('change', updateBalance);
    updateBalance();
}

/* ---------- 6. Dashboard stats ---------- */
function initDashboardStats() {
    const section = $('[data-stats-url]');
    if (!section) return;
    const updated = $('[data-stats-updated]');
    const btn = $('[data-stats-refresh]');
    const bar = $('[data-progress]');

    const refresh = async () => {
        if (btn) btn.disabled = true;
        try {
            const { data } = await getJson(section.dataset.statsUrl);
            $$('[data-stat]').forEach((node) => {
                const key = node.dataset.stat;
                if (!(key in data)) return;
                const currency = (node.textContent.match(/^[A-Z]{3}/) || ['RWF'])[0];
                const next = node.hasAttribute('data-money') ? formatMoney(data[key], currency) : String(data[key]);
                if (node.textContent !== next) {
                    node.textContent = next;
                    node.classList.remove('updated');
                    void node.offsetWidth;
                    node.classList.add('updated');
                }
            });
            if (bar) bar.style.width = `${Math.min(100, data.collection_pct)}%`;
            if (updated) updated.textContent = `Updated ${new Date(data.generated_at).toLocaleTimeString()}.`;
        } catch (err) {
            if (updated) updated.textContent = 'Could not refresh stats.';
        } finally {
            if (btn) btn.disabled = false;
        }
    };

    if (btn) btn.addEventListener('click', refresh);
    setInterval(refresh, 60000);
}
