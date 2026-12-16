function initClassification(classification) {
    const access = classification.elements.namedItem('access');
    const expected = classification.elements.namedItem('expected_access');
    const confirmed = classification.elements.namedItem('confirmed');
    const submit = classification.querySelector('[data-sg-classification-submit]');
    const transition = classification.querySelector('[data-sg-transition]');
    const sync = () => {
        const changed = access.value !== expected.value;
        const oldLabel = [...access.options].find(option => option.value === expected.value)?.textContent.trim() || 'Klasifikasi saat ini';
        const newLabel = access.selectedOptions[0]?.textContent.trim() || '—';
        transition.textContent = changed ? `Perubahan: ${oldLabel} → ${newLabel}` : 'Belum ada perubahan klasifikasi.';
        submit.disabled = !changed || !confirmed.checked;
    };
    access.addEventListener('change', () => { confirmed.checked = false; sync(); });
    confirmed.addEventListener('change', sync);
    classification.addEventListener('submit', event => { sync(); if (submit.disabled) event.preventDefault(); });
    sync();
    return sync;
}
const initialClassification = document.querySelector('[data-sg-classification]');
if (initialClassification) {
    const sync = initClassification(initialClassification);
    window.addEventListener('pageshow', sync);
}
// The modal uses the exact authorized fallback editor and its CSRF + expected_access.
const classificationDialog = document.getElementById('classification-dialog');
if (classificationDialog instanceof HTMLDialogElement) {
    const body = classificationDialog.querySelector('[data-sg-classification-body]');
    let opener = null, request = null;
    classificationDialog.addEventListener('close', () => {
        request?.abort(); request = null; body.replaceChildren();
        if (opener?.isConnected) opener.focus(); opener = null;
    });
    document.addEventListener('click', async event => {
        const link = event.target.closest('a[data-sg-classification-link]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || typeof classificationDialog.showModal !== 'function') return;
        event.preventDefault();
        if (classificationDialog.open) return;
        opener = link; body.textContent = 'Memuat klasifikasi…'; classificationDialog.showModal();
        const controller = new AbortController(); request = controller;
        try {
            const res = await fetch(url, {credentials:'same-origin', headers:{Accept:'text/html'}, signal:controller.signal});
            if (!res.ok || res.redirected || new URL(res.url).origin !== location.origin) throw new Error('Editor tidak tersedia');
            const doc = new DOMParser().parseFromString(await res.text(),'text/html');
            const section = doc.querySelector('.sg-classification-editor .pkg-detail-narrow');
            const form = section?.querySelector('form[data-sg-classification]');
            if (!form || new URL(form.getAttribute('action'),url).href !== new URL(classificationDialog.dataset.sgSaveUrl,location.href).href) throw new Error('Editor tidak tersedia');
            if (request !== controller || !classificationDialog.open) return;
            const copy = document.importNode(section,true);
            const imported = copy.querySelector('form[data-sg-classification]');
            imported.querySelector('a.sg-button--secondary')?.addEventListener('click', e => {e.preventDefault();classificationDialog.close();});
            body.replaceChildren(copy); initClassification(imported);
            imported.elements.namedItem('access').focus();
        } catch (error) {
            if (controller.signal.aborted || request !== controller) return;
            body.textContent = 'Editor tidak dapat dimuat. Buka halaman edit untuk melanjutkan.';
            const fallback = document.createElement('a'); fallback.href = url.href; fallback.className = 'sg-action-link';fallback.textContent = 'Buka halaman edit';body.append(fallback);
        }
    });
}
document.querySelectorAll('form').forEach(form => {
    const decision = form.elements.namedItem('decision');
    const availability = form.elements.namedItem('availability');
    const field = decision || availability;
    const button = form.querySelector('button[type="submit"][data-sg-variant]');
    if (!field || !(field instanceof HTMLSelectElement) || !button) return;
    const original = button.dataset.sgVariant;
    const update = () => {
        const danger = ['reject','rejected','archived','closed'].includes(field.value);
        const variant = danger ? 'destructive' : original;
        button.classList.remove('sg-button--primary','sg-button--secondary','sg-button--destructive','button-primary','button-outline');
        button.classList.add('sg-button--'+variant,variant==='primary'?'button-primary':'button-outline');
        button.dataset.sgVariant = variant;
        button.toggleAttribute('data-sg-confirm-action', danger);
    };
    field.addEventListener('change',update);update();
});
const dialog = document.getElementById('sg-command-confirm');
if (dialog instanceof HTMLDialogElement) {
    const accept = dialog.querySelector('[data-sg-command-accept]');
    const message = dialog.querySelector('[data-sg-command-message]');
    const title = dialog.querySelector('[data-sg-command-title]');
    const approved = new WeakSet();
    let pending = null, trigger = null;
    function ask(node, action, proceed) {
        if (dialog.open) return;
        trigger = node; pending = proceed;
        title.textContent = action + '?';
        message.textContent = 'Pastikan keputusan ini sesuai dengan informasi dan konsekuensi pada formulir. Tindakan hanya dilanjutkan setelah dikonfirmasi.';
        accept.textContent = action;
        dialog.showModal();
        dialog.querySelector('[data-sg-command-cancel]').focus();
    }
    function risky(form, button) {
        if (button?.hasAttribute('data-sg-confirm-action')) return button.textContent.trim();
        const decision = form.elements.namedItem('decision')?.value;
        if (decision === 'reject' || decision === 'rejected') return 'Tolak';
        const availability = form.elements.namedItem('availability')?.value;
        if (availability === 'archived' || availability === 'closed') return 'Tutup atau arsipkan paket';
        return '';
    }
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.closest('dialog') || approved.has(form)) return;
        const button = event.submitter;
        const action = risky(form, button);
        if (!action) return;
        event.preventDefault(); event.stopImmediatePropagation();
        ask(button || form, action, () => {
            if (!form.isConnected) return;
            approved.add(form);
            try { button ? form.requestSubmit(button) : form.requestSubmit(); } finally { approved.delete(form); }
        });
    }, true);
    document.addEventListener('click', event => {
        const button = event.target.closest('button[data-sg-confirm-action]');
        if (!button || button.matches('[data-fig-remove]') && button.closest('.is-pending-remove') || button.disabled || button.type !== 'button' || button.closest('dialog') || button.hasAttribute('data-f5-dialog-open') || approved.has(button)) return;
        event.preventDefault(); event.stopImmediatePropagation();
        ask(button, button.textContent.trim(), () => {
            if (!button.isConnected) return;
            approved.add(button); try { button.click(); } finally { approved.delete(button); }
        });
    }, true);
    dialog.querySelector('[data-sg-command-cancel]').addEventListener('click', () => dialog.close());
    accept.addEventListener('click', () => { const next = pending; pending = null; dialog.close(); next?.(); });
    dialog.addEventListener('close', () => { pending = null; if (trigger?.isConnected) trigger.focus(); trigger = null; });
}
