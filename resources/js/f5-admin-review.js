import { adminActionLink } from './ui/admin-actions.js';
/* F5 admin refinements: native dialogs, file input presentation, QC AJAX. */
if (document.body.classList.contains('shell-admin')) {
    const openers = new WeakMap();
    function openDialog(id, trigger) {
        const dialog = document.getElementById(id);
        if (!(dialog instanceof HTMLDialogElement) || dialog.open) return;
        if (trigger) openers.set(dialog, trigger);
        dialog.showModal();
    }
    document.addEventListener('click', event => {
        const opener = event.target.closest('[data-f5-dialog-open]');
        if (opener && !event.defaultPrevented && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            const target = document.getElementById(opener.dataset.f5DialogOpen);
            if (target instanceof HTMLDialogElement && typeof target.showModal === 'function') {
                event.preventDefault(); openDialog(target.id, opener);
            }
        }
        const close = event.target.closest('[data-f5-dialog-close]');
        if (close) close.closest('dialog')?.close();
    });
    document.querySelectorAll('[data-f5-dialog-open]').forEach(trigger => {
        trigger.setAttribute('aria-haspopup','dialog'); trigger.setAttribute('aria-controls',trigger.dataset.f5DialogOpen);
    });
    document.querySelectorAll('dialog.f5-dialog').forEach(dialog => {
        dialog.addEventListener('close', () => openers.get(dialog)?.focus());
        if (dialog.hasAttribute('data-f5-reopen')) openDialog(dialog.id, [...document.querySelectorAll('[data-f5-dialog-open]')].find(el => el.dataset.f5DialogOpen === dialog.id));
    });
    document.querySelectorAll('.f5-file-input').forEach(wrapper => {
        const input = wrapper.querySelector('input[type=file]');
        const label = wrapper.querySelector('[data-f5-filename]');
        if (!input || !label) return;
        wrapper.classList.add('f5-enhanced');
        input.addEventListener('change', () => { label.textContent = input.files[0]?.name || 'Belum ada file dipilih'; });
    });
}
const qc = document.querySelector('[data-f5-qc-url]');
if (qc) {
    const form = qc.querySelector('[data-qc-filter]');
    const rows = qc.querySelector('[data-qc-rows]');
    const code = form.elements.code, topic = form.elements.topic_id, status = form.elements.qc_status, length = form.elements.namedItem('length');
    const info = qc.querySelector('[data-qc-info]'), prev = qc.querySelector('[data-qc-prev]'), next = qc.querySelector('[data-qc-next]'), page = qc.querySelector('[data-qc-page]');
    const error = qc.querySelector('[data-qc-error]');
    const labels = { UNREVIEWED:['Belum ditinjau','neutral'], NEEDS_REVISION:['Perlu revisi','warning'], REVIEWED_INTERNAL:['Ditinjau internal','success'], STALE:['Perlu tinjau ulang','warning'], DRAFT:['Draft','neutral'], PUBLISHED:['Diterbitkan','success'], ARCHIVED:['Diarsipkan','neutral'] };
    const urlState = new URL(location.href);
    let offset = (Math.max(1, Number(urlState.searchParams.get('page')) || 1)-1)*Number(length.value);
    let sort = urlState.searchParams.get('sort') || 'code', direction = urlState.searchParams.get('direction') || 'asc';
    let draw = 0, controller, debounce, total = 0;
    function labelNode(raw) {
        const key = String(raw || '').toUpperCase();
        const [text, tone] = labels[key] || ['—','neutral'];
        const span = document.createElement('span'); span.className = `f5-status f5-status--${tone}`; span.textContent = text; span.title = key; return span;
    }
    function safeLink(raw) {
        try { const u = new URL(raw, location.origin); return u.origin === location.origin && /^\/admin\/soal\/qc\/(?:[1-9]\d*|[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12})$/.test(u.pathname) ? u.href : null; } catch (_) { return null; }
    }
    function cell(tr, content) { const td=tr.insertCell(); if (content instanceof Node) td.append(content); else td.textContent = String(content ?? '—'); return td; }
    function placeholder(message) { rows.replaceChildren(); cell(rows.insertRow(),message).colSpan=5; }
    function updateControls(counts) {
        qc.querySelectorAll('[data-qc-count]').forEach(el => { el.textContent = String(el.dataset.qcCount === '' ? Object.values(counts).reduce((sum,n)=>sum+Number(n),0) : counts[el.dataset.qcCount] ?? 0); });
        qc.querySelectorAll('[data-qc-tab]').forEach(el => { if (el.dataset.qcTab===status.value) el.setAttribute('aria-current','page'); else el.removeAttribute('aria-current'); });
        qc.querySelectorAll('[data-qc-sort]').forEach(el => {
            const active=el.dataset.qcSort===sort;
            el.dataset.direction=active && direction==='asc'?'desc':'asc';
            el.closest('th').setAttribute('aria-sort',active?(direction==='asc'?'ascending':'descending'):'none');
            el.querySelector('span').textContent=active?(direction==='asc'?'↑':'↓'):'↕';
        });
    }
    async function load(reset = false) {
        clearTimeout(debounce);
        if (!form.checkValidity()) return;
        if (!Number.isFinite(offset) || offset < 0) offset=0;
        if (reset) offset=0;
        const id=++draw;
        controller?.abort(); const current = new AbortController(); controller=current;
        const size=Number(length.value);
        const url=new URL(qc.dataset.f5QcUrl,location.origin);
        for (const [key,value] of Object.entries({code:code.value,topic_id:topic.value,qc_status:status.value,length:size,sort,direction,draw:id,start:offset})) url.searchParams.set(key,String(value));
        error.hidden=true;prev.disabled=true;next.disabled=true;info.textContent='Memuat…';rows.setAttribute('aria-busy','true');
        try {
            const response=await fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},credentials:'same-origin',signal:current.signal});
            if (!response.ok) throw new Error('HTTP');
            const data=await response.json(); if (id!==draw) return;
            if (Number(data.draw)!==id || !Array.isArray(data.data) || !data.statusCounts || data.error) throw new Error('Invalid response');
            total=Number(data.recordsFiltered);if (!Number.isSafeInteger(total)||total<0) throw new Error('Invalid count');
            if (total && offset>=total) { offset=Math.floor((total-1)/size)*size; return load(); }
            rows.replaceChildren();
            data.data.forEach(q=>{ const tr=rows.insertRow();cell(tr,q.code);cell(tr,q.version);cell(tr,labelNode(q.qc));cell(tr,labelNode(q.editorial));const href=safeLink(q.detail_url);const action=cell(tr,'—');if(href){ const a=document.createElement('a');adminActionLink(a);a.href=href;a.textContent='Tinjau';action.replaceChildren(a); } });
            if(!data.data.length) placeholder('Tidak ditemukan soal sesuai filter.');
            updateControls(data.statusCounts);info.textContent=`${total?offset+1:0}–${offset+data.data.length} dari ${total} soal`;page.textContent=`Halaman ${Math.floor(offset/size)+1} / ${Math.max(1,Math.ceil(total/size))}`;
            prev.disabled=offset===0;next.disabled=offset+size>=total;
            const state=new URL(location.href);for(const [k,v] of Object.entries({code:code.value,topic_id:topic.value,qc_status:status.value,length:size,sort,direction,page:Math.floor(offset/size)+1})) { if(String(v)==='') state.searchParams.delete(k);else state.searchParams.set(k,String(v)); } history.replaceState(null,'',state);
        } catch (_) { if (current.signal.aborted || id!==draw) return; error.hidden=false;info.textContent='Data tidak dapat dimuat';placeholder('Gagal memuat data.'); }
        finally { if(id===draw) rows.removeAttribute('aria-busy'); }
    }
    qc.querySelector('[data-qc-plain]').hidden=true;qc.querySelector('[data-qc-ajax]').hidden=false;
    form.addEventListener('submit',e=>{e.preventDefault();load(true);});
    code.addEventListener('input',()=>{clearTimeout(debounce);debounce=setTimeout(()=>load(true),350);});
    [topic,status,length].forEach(el=>el.addEventListener('change',()=>load(true)));
    qc.querySelectorAll('[data-qc-tab]').forEach(el=>el.addEventListener('click',e=>{e.preventDefault();status.value=el.dataset.qcTab;load(true);}));
    qc.querySelectorAll('[data-qc-sort]').forEach(el=>el.addEventListener('click',e=>{e.preventDefault();sort=el.dataset.qcSort;direction=el.dataset.direction;load(true);}));
    qc.querySelector('[data-qc-reset]').addEventListener('click',e=>{e.preventDefault();code.value='';topic.value='';status.value='';length.value='15';sort='code';direction='asc';load(true);});
    prev.addEventListener('click',()=>{offset=Math.max(0,offset-Number(length.value));load();});next.addEventListener('click',()=>{if(offset+Number(length.value)<total){offset+=Number(length.value);load();}});qc.querySelector('[data-qc-retry]').addEventListener('click',()=>load());
    load();
}
