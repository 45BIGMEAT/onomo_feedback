// Plain JavaScript. Without it every page still works (steps all show, stars are radio buttons).
document.documentElement.classList.add('js');

// Mobile drawer (management)
const drawer = document.getElementById('drawer');
document.querySelectorAll('[data-drawer]').forEach((b) =>
    b.addEventListener('click', () => drawer && drawer.classList.toggle('hidden')));

// Disable submit buttons after the first click (stops double submits)
document.querySelectorAll('form[data-once]').forEach((form) =>
    form.addEventListener('submit', () => {
        const btn = form.querySelector('[type=submit]');
        if (btn) { btn.disabled = true; btn.classList.add('opacity-60'); }
    }));

// Confirm before risky actions
document.querySelectorAll('[data-confirm]').forEach((el) =>
    el.addEventListener('click', (e) => { if (!confirm(el.dataset.confirm)) e.preventDefault(); }));

// Star rating highlight
document.querySelectorAll('.stars').forEach((group) => {
    const paint = () => {
        const val = Number((group.querySelector('input:checked') || {}).value || 0);
        group.querySelectorAll('label').forEach((l, i) => l.classList.toggle('on', i < val));
        // follow-up question for low ratings
        const follow = document.getElementById('follow-' + group.dataset.key);
        if (follow) follow.classList.toggle('hidden', !(val > 0 && val <= Number(group.dataset.low)));
    };
    group.addEventListener('change', paint);
    paint();
});

// Anonymous checkbox clears the contact fields
const anon = document.getElementById('anonymous');
if (anon) {
    const fields = document.querySelectorAll('[data-contact]');
    const sync = () => fields.forEach((f) => { f.disabled = anon.checked; if (anon.checked) f.value = ''; });
    anon.addEventListener('change', sync);
    sync();
}

// Photo size check (the server checks again)
const photo = document.getElementById('photo');
if (photo) {
    photo.addEventListener('change', () => {
        const max = Number(photo.dataset.maxkb) * 1024;
        const err = document.getElementById('photo-error');
        const tooBig = photo.files[0] && photo.files[0].size > max;
        if (err) err.classList.toggle('hidden', !tooBig);
        if (tooBig) photo.value = '';
    });
}

// 3-step feedback form: Rate -> Details -> Review
const wizard = document.getElementById('wizard');
if (wizard) {
    const steps = [...wizard.querySelectorAll('.step')];
    const dots = [...document.querySelectorAll('[data-dot]')];
    let current = steps.findIndex((s) => s.querySelector('.border-red-400, [data-has-error]'));
    if (current < 0) current = 0;

    const show = (i) => {
        current = i;
        steps.forEach((s, n) => s.classList.toggle('active', n === i));
        dots.forEach((d, n) => d.classList.toggle('bg-forest', n <= i));
        dots.forEach((d, n) => d.classList.toggle('bg-stone-300', n > i));
        if (i === 2) fillReview();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    };

    const stepValid = (i) => {
        const msg = steps[i].querySelector('.step-error');
        let ok = true;
        if (i === 0) {
            ok = [...steps[0].querySelectorAll('.stars')].every((g) => g.querySelector('input:checked'));
        } else if (i === 1) {
            const type = wizard.querySelector('input[name=type]:checked');
            const comments = wizard.querySelector('[name=comments]');
            ok = !!type && (!['complaint', 'suggestion'].includes(type.value) || comments.value.trim() !== '');
        }
        if (msg) msg.classList.toggle('hidden', ok);
        return ok;
    };

    const fillReview = () => {
        const box = document.getElementById('review');
        if (!box) return;
        const rows = [];
        steps[0].querySelectorAll('.stars').forEach((g) => {
            const v = g.querySelector('input:checked');
            rows.push([g.dataset.title, v ? '★'.repeat(v.value) + '☆'.repeat(5 - v.value) : '—']);
        });
        const type = wizard.querySelector('input[name=type]:checked');
        rows.push([box.dataset.lType, type ? type.dataset.label : '—']);
        const c = wizard.querySelector('[name=comments]').value.trim();
        if (c) rows.push([box.dataset.lMessage, c]);
        box.replaceChildren(...rows.map(([k, v]) => {
            const row = document.createElement('div');
            row.className = 'flex justify-between gap-4 py-2 border-b border-stone-200 text-sm';
            const a = document.createElement('span'); a.className = 'text-muted'; a.textContent = k;
            const b = document.createElement('span'); b.className = 'text-right font-medium break-words'; b.textContent = v;
            row.append(a, b);
            return row;
        }));
    };

    wizard.querySelectorAll('[data-next]').forEach((b) => b.addEventListener('click', () => { if (stepValid(current)) show(current + 1); }));
    wizard.querySelectorAll('[data-back]').forEach((b) => b.addEventListener('click', () => show(current - 1)));
    show(current);
}
