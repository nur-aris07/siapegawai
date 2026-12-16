import { adminActionLink } from './ui/admin-actions.js';
// PKG-CATALOG-01: local Vite progressive enhancement. No inline handlers or raw HTML injection.
const init = () => {
  const table = document.querySelector('[data-pkg-table]');
  if (!table) return;
  const rows = document.getElementById('pkg-rows');
  const search = document.getElementById('pkg-search');
  const size = document.getElementById('pkg-size');
  const info = document.getElementById('pkg-table-info');
  const error = document.getElementById('pkg-table-error');
  const prev = document.getElementById('pkg-prev');
  const next = document.getElementById('pkg-next');
  const create = document.getElementById('pkg-create-dialog');
  // Top-layer dialogs should not be descendants of a horizontally scrolling
  // admin workspace. Portal them to body before calling showModal().
  for (const dialog of [create]) {
    if (dialog && dialog.parentElement !== document.body) document.body.append(dialog);
  }
  let offset = 0, total = 0, busy = false, lastFocus = null, seq = 0;
  const cell = (tr, value, header = false) => {
    const td = document.createElement(header ? 'th' : 'td');
    if (header) td.scope = 'row';
    td.textContent = String(value ?? '—'); tr.append(td); return td;
  };
  const close = (dialog) => { if (dialog?.open) dialog.close(); lastFocus?.focus?.(); };
  document.querySelectorAll('[data-pkg-close]').forEach(b => b.addEventListener('click', () => close(b.closest('dialog'))));
  for (const dialog of [create]) {
    dialog?.addEventListener('close', () => { lastFocus?.focus?.(); });
    dialog?.addEventListener('click', e => { if (e.target === dialog) close(dialog); });
  }
  document.getElementById('pkg-create-open')?.addEventListener('click', e => {
    lastFocus = e.currentTarget; create.showModal(); create.querySelector('input[name="code"]')?.focus();
  });
  const query = async () => {
    if (busy) return; busy = true; const requestIndex = ++seq;
    error.hidden = true;
    const params = new URLSearchParams({draw: String(requestIndex), start: String(offset), length: size.value});
    params.set('search[value]', search.value); params.set('search[regex]', 'false');
    ['name','code','tier','availability'].forEach((field,i) => {
      params.set(`columns[${i}][data]`, field); params.set(`columns[${i}][name]`, field);
      params.set(`columns[${i}][searchable]`, 'true'); params.set(`columns[${i}][orderable]`, 'true');
    });
    params.set('order[0][column]', '2'); params.set('order[0][dir]', 'asc');
    try {
      const response = await fetch(`${table.dataset.url}?${params}`, {
        headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}, credentials: 'same-origin'});
      if (!response.ok) throw new Error('Daftar paket gagal dimuat.');
      const payload = await response.json(); total = Number(payload.recordsFiltered || 0);
      rows.replaceChildren();
      for (const data of payload.data || []) {
        const tr = document.createElement('tr');
        cell(tr, data.title || data.name, true); cell(tr, data.code); cell(tr, data.tier);
        const availability = {requestable: 'Menerima pengajuan', planned: 'Dalam perencanaan',
          closed: 'Pengajuan ditutup', archived: 'Diarsipkan'};
        cell(tr, data.is_archived ? 'Diarsipkan' : (availability[data.availability] || 'Dalam perencanaan'));
        cell(tr, data.published_version_id ? 'Terbit' : 'Draft');
        const actions = cell(tr, ''); actions.textContent = '';
        const open = document.createElement('a'); adminActionLink(open); open.href = data.url;
        open.textContent = 'Kelola'; actions.append(open); rows.append(tr);
      }
      if (!total) {const tr = document.createElement('tr'); const td = document.createElement('td'); td.colSpan = 6; td.textContent = 'Tidak ada paket yang cocok.'; tr.append(td); rows.append(tr);}
      info.textContent = `${total ? offset + 1 : 0}–${Math.min(offset + Number(size.value),total)} dari ${total} paket`;
      prev.disabled = offset <= 0; next.disabled = offset + Number(size.value) >= total;
    } catch(e) {error.textContent = e.message || 'Gagal memuat paket.'; error.hidden = false; }
    finally {busy = false;}
  };
  let debounce;
  search.addEventListener('input', () => {clearTimeout(debounce); debounce = setTimeout(() => {offset = 0; query();}, 250);});
  size.addEventListener('change', () => {offset = 0; query();});
  document.getElementById('pkg-refresh').addEventListener('click', query);
  prev.addEventListener('click', () => {offset = Math.max(0, offset - Number(size.value)); query();});
  next.addEventListener('click', () => {if (offset + Number(size.value) < total) { offset += Number(size.value); query(); }});
  query();
};
// Full-page draft preview: no writes, HTML injection, remote dependencies or reload.
const initDetail = () => {
  const form = document.querySelector('[data-pkg-detail-draft]');
  if (!form) return;
  const open = document.getElementById('pkg-detail-preview-open');
  const panel = document.getElementById('pkg-detail-preview');
  if (!open || !panel) return;
  open.addEventListener('click', () => {
    const title = form.querySelector('[name="title"]').value.trim();
    const summary = form.querySelector('[name="summary"]').value.trim();
    const benefits = form.querySelector('[name="benefits"]').value;
    const valid = form.reportValidity();
    if (!valid) return;
    document.getElementById('pkg-detail-preview-title').textContent = title;
    document.getElementById('pkg-detail-preview-summary').textContent = summary;
    const list = document.getElementById('pkg-detail-preview-benefits');
    list.replaceChildren();
    benefits.split(/\r?\n/).map(x => x.trim()).filter(Boolean).forEach(text => {
      const item = document.createElement('li'); item.textContent = text; list.append(item);
    });
    const entitlement = document.getElementById('pkg-detail-preview-entitlement');
    if (entitlement) {
      const data = new FormData(form);
      const price = new Intl.NumberFormat('id-ID').format(Number(data.get('price_idr')));
      const days = Number(data.get('duration_days'));
      document.getElementById('pkg-detail-preview-price').textContent = `Rp${price} · ${days ? days + ' hari' : 'Tanpa batas waktu'}`;
      entitlement.textContent = `Hak khusus: ${data.getAll('qq_ids[]').length} QQ · ${data.getAll('cat_ids[]').length} CAT · ${data.getAll('class_ids[]').length} Kelas`;
    }
    panel.hidden = false;
    panel.scrollIntoView({block: 'nearest', behavior: 'auto'});
  });
  const publish = document.querySelector('[data-pkg-detail-publish]');
  const publishButton = publish?.querySelector('button[type="submit"]');
  const unsaved = document.getElementById('pkg-detail-unsaved');
  const fingerprintFields = () => JSON.stringify(Array.from(new FormData(form).entries()));
  const initial = fingerprintFields();
  let previousFingerprint=initial;
  const trackUnsaved = () => {
    const current=fingerprintFields();
    if(current!==previousFingerprint)panel.hidden = true;
    previousFingerprint=current;
    const changed = current !== initial;
    if (publishButton) publishButton.disabled = changed;
    if (unsaved) unsaved.hidden = !changed;
  };
  form.addEventListener('input', trackUnsaved);
  trackUnsaved();
};
// Dedicated sortable page: no paginated rows, no dependency on remote CDNs.
const initOrder = () => {
  const root = document.querySelector('[data-pkg-ordering]');
  if (!root) return;
  const list = document.getElementById('pkg-sort-list');
  const save = document.getElementById('pkg-order-save');
  const live = document.getElementById('pkg-order-live');
  const initial = Array.from(list.children, row => row.dataset.id);
  const coarse = window.matchMedia('(pointer: coarse)');
  const narrow = window.matchMedia('(max-width: 760px)');
  let dragged = null;
  const rows = () => Array.from(list.querySelectorAll('[data-pkg-sort-item]'));
  const refresh = () => {
    const order = rows();
    order.forEach((row, i) => {
      row.querySelector('.pkg-sort-rank').textContent = String(i + 1);
      row.querySelector('[data-pkg-move="up"]').disabled = i === 0;
      row.querySelector('[data-pkg-move="down"]').disabled = i === order.length - 1;
      row.draggable = !(coarse.matches || narrow.matches);
    });
    save.disabled = order.every((row, i) => row.dataset.id === initial[i]);
  };
  list.addEventListener('click', event => {
    const button = event.target.closest('[data-pkg-move]');
    if (!button || button.disabled) return;
    const item = button.closest('[data-pkg-sort-item]');
    if (!item) return;
    const direction = button.dataset.pkgMove;
    const adjacent = direction === 'up' ? item.previousElementSibling : item.nextElementSibling;
    if (!adjacent) return;
    if (direction === 'up') list.insertBefore(item, adjacent);
    else list.insertBefore(adjacent, item);
    refresh(); button.focus();
    live.textContent = `${item.querySelector('.pkg-sort-label strong').textContent} sekarang urutan ${rows().indexOf(item) + 1}.`;
  });
  // Desktop: drag only from the dedicated grip. No accidental drag while
  // tapping a form input, scrolling a touch screen, or choosing a plan.
  list.addEventListener('mousedown', event => {
    const item = event.target.closest('[data-pkg-sort-item]');
    if (item) item.dataset.gripActive = event.target.closest('.pkg-sort-grip') ? '1' : '0';
  });
  list.addEventListener('dragstart', event => {
    const item = event.target.closest('[data-pkg-sort-item]');
    if (!item || coarse.matches || narrow.matches || item.dataset.gripActive !== '1') {
      event.preventDefault(); return;
    }
    dragged = item;
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', item.dataset.id);
    item.classList.add('is-dragging');
  });
  list.addEventListener('dragover', event => {
    if (!dragged) return;
    const target = event.target.closest('[data-pkg-sort-item]');
    if (!target || target === dragged) return;
    event.preventDefault(); event.dataTransfer.dropEffect = 'move';
    const bounds = target.getBoundingClientRect();
    if (event.clientY < bounds.top + bounds.height / 2) list.insertBefore(dragged, target);
    else list.insertBefore(dragged, target.nextSibling);
  });
  list.addEventListener('drop', event => {
    if (!dragged) return;
    event.preventDefault();
    const label = dragged.querySelector('.pkg-sort-label strong').textContent;
    refresh();
    live.textContent = `${label} sekarang urutan ${rows().indexOf(dragged) + 1}.`;
  });
  list.addEventListener('dragend', () => {
    if (dragged) dragged.classList.remove('is-dragging');
    dragged = null; refresh();
  });
  coarse.addEventListener?.('change', refresh);
  narrow.addEventListener?.('change', refresh);
  refresh();
};
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => { init(); initOrder(); initDetail(); }, {once: true});
else { init(); initOrder(); initDetail(); }

const initRequests = () => {
  const root = document.querySelector('[data-pkg-request-table]');
  if (!root) return;
  const form = document.getElementById('pkg-request-filters'), rows = document.getElementById('pkg-request-rows');
  const message = document.getElementById('pkg-request-message'), pager = document.getElementById('pkg-request-pager');
  const prev=document.getElementById('pkg-request-prev'), next=document.getElementById('pkg-request-next');
  let offset=0, total=0, seq=0; const length=15;
  const statusLabels={pending:'Menunggu verifikasi',completed:'Selesai',rejected:'Ditolak'};
  const load=async()=>{
    const current=++seq; message.textContent='Memuat pengajuan…'; root.setAttribute('aria-busy','true');
    const requestedStatus=form.elements.status.value;
    const params=new URLSearchParams(new FormData(form)); params.set('start',String(offset));params.set('length',String(length));params.set('draw',String(current));
    try {
      const res=await fetch(`${root.dataset.url}?${params}`,{headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},credentials:'same-origin'});
      if(!res.ok)throw new Error(); const json=await res.json(); if(current!==seq)return;
      if(!Array.isArray(json.data))throw new Error(); total=Number(json.recordsFiltered||0);
      const fragment=document.createDocumentFragment();
      for(const item of json.data){
        const tr=document.createElement('tr');const cell=(text,tag='td')=>{const td=document.createElement(tag);td.textContent=text??'—';tr.append(td);return td;};
        const name=cell(item.reference,'th');name.scope='row';const small=document.createElement('small');small.textContent=item.participant_name;name.append(small);
        cell(item.target_title);cell(item.quote_display);const st=cell('');const badge=document.createElement('span');badge.className='pkg-status pkg-status--'+(Object.hasOwn(statusLabels,item.status)?item.status:'unknown');badge.textContent=statusLabels[item.status]||'Tidak dikenal';st.append(badge);cell(item.created_display);
        const actions=cell('');const a=document.createElement('a');a.href=item.url;adminActionLink(a);a.textContent=item.status==='pending'?'Tinjau':'Rincian';actions.append(a);fragment.append(tr);
      }
      if(!total){const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=6;td.textContent='Tidak ada pengajuan.';tr.append(td);fragment.append(tr);}
      rows.replaceChildren(fragment);document.getElementById('pkg-request-fallback').hidden=true;pager.hidden=false;
      document.getElementById('pkg-request-count').textContent=`${total?offset+1:0}–${Math.min(offset+length,total)} dari ${total} pengajuan`;
      prev.disabled=offset===0;next.disabled=offset+length>=total;message.textContent='';
      root.querySelectorAll('[data-queue-status]').forEach(a=>{if(a.dataset.queueStatus===requestedStatus) a.setAttribute('aria-current','true');else a.removeAttribute('aria-current');});
      const url=new URL(location.href);for(const key of ['q','status']){const value=params.get(key);if(value)url.searchParams.set(key,value);else url.searchParams.delete(key);}
      url.searchParams.delete('page');history.replaceState(history.state,'',url);
    } catch {if(current===seq)message.textContent='Gagal memuat pengajuan. Coba Terapkan kembali atau muat ulang halaman.';}
    finally{if(current===seq)root.removeAttribute('aria-busy');}
  };
  form.addEventListener('submit',e=>{e.preventDefault();offset=0;load();});
  root.querySelectorAll('[data-queue-status]').forEach(a=>a.addEventListener('click',e=>{if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey||e.button!==0)return;e.preventDefault();form.elements.status.value=a.dataset.queueStatus;offset=0;load();}));
  root.querySelector('[data-queue-reset]')?.addEventListener('click',e=>{if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey||e.button!==0)return;e.preventDefault();form.elements.q.value='';form.elements.status.value='';offset=0;load();});
  prev.addEventListener('click',()=>{offset=Math.max(0,offset-length);load();});next.addEventListener('click',()=>{if(offset+length<total){offset+=length;load();}});
  // Preserve server-rendered initial results (including deep links). AJAX handles filtering/pagination.
  load();
};
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initRequests,{once:true});else initRequests();

const initContentPickers=()=>{
  document.querySelectorAll('[data-pkg-picker]').forEach(root=>{
    const options=Array.from(root.querySelectorAll('[data-picker-option]'));
    const search=root.querySelector('[data-picker-search]'), selected=root.querySelector('[data-picker-selected]');
    const count=root.querySelector('[data-picker-count]'), range=root.querySelector('[data-picker-range]');
    const prev=root.querySelector('[data-picker-prev]'), next=root.querySelector('[data-picker-next]');
    let page=0;const size=12;
    const checked=row=>row.querySelector('input[type=checkbox]').checked;
    const refresh=()=>{
      const term=search.value.trim().toLocaleLowerCase('id-ID');
      const matching=options.filter(row=>(!selected.checked||checked(row))&&row.textContent.toLocaleLowerCase('id-ID').includes(term));
      page=Math.min(page,Math.max(0,Math.ceil(matching.length/size)-1));
      const shown=new Set(matching.slice(page*size,(page+1)*size));
      options.forEach(row=>row.hidden=!shown.has(row));
      count.textContent=`${options.filter(checked).length} dipilih`;
      range.textContent=matching.length?`${page*size+1}–${Math.min((page+1)*size,matching.length)} / ${matching.length}`:'0';
      prev.disabled=page===0;next.disabled=(page+1)*size>=matching.length;
      root.querySelector('[data-picker-empty]').hidden=matching.length!==0||options.length===0;
      root.querySelector('[data-picker-pager]').hidden=matching.length<=size;
    };
    root.querySelector('[data-picker-tools]').hidden=false;
    search.addEventListener('input',()=>{page=0;refresh();});selected.addEventListener('change',()=>{page=0;refresh();});
    options.forEach(row=>row.querySelector('input').addEventListener('change',refresh));
    prev.addEventListener('click',()=>{page--;refresh();});next.addEventListener('click',()=>{page++;refresh();});refresh();
  });
};
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initContentPickers,{once:true});else initContentPickers();

// Standalone classification workspace: server-side Yajra data, safe text rendering.
const initContentAccess = () => {
  const root=document.querySelector('[data-content-access-table]');if(!root)return;
  const form=root.querySelector('[data-access-filter]'),rows=root.querySelector('[data-access-rows]');
  const msg=root.querySelector('[data-access-message]'),pager=root.querySelector('[data-access-pager]');
  const prev=root.querySelector('[data-access-prev]'),next=root.querySelector('[data-access-next]');
  const labels={general:'Umum',package:'Khusus paket',enrollment:'Enrollment manual'};
  const statuses={draft:'Draft',published:'Terbit',archived:'Diarsipkan',open:'Dibuka',closed:'Ditutup'};
  let offset=0,total=0,seq=0;const length=15;
  const load=async()=>{
    const current=++seq;const params=new URLSearchParams(new FormData(form));
    params.set('start',String(offset));params.set('length',String(length));params.set('draw',String(current));
    root.setAttribute('aria-busy','true');msg.textContent='Memuat konten…';prev.disabled=true;next.disabled=true;
    try{
      const res=await fetch(`${root.dataset.url}?${params}`,{headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},credentials:'same-origin'});
      if(!res.ok)throw new Error();const json=await res.json();if(current!==seq)return;
      if(!Array.isArray(json.data))throw new Error();total=Number(json.recordsFiltered||0);
      const fragment=document.createDocumentFragment();
      for(const item of json.data){
        const tr=document.createElement('tr');const cell=(text,tag='td')=>{const el=document.createElement(tag);el.textContent=text??'—';tr.append(el);return el;};
        const title=cell(item.title_display,'th');title.scope='row';const code=document.createElement('small');code.textContent=item.code_display;title.append(code);
        cell(Object.hasOwn(statuses,item.status)?statuses[item.status]:item.status);const td=cell('');const badge=document.createElement('span');badge.className='pkg-status'+(item.entitlement_access==='general'?' pkg-status--completed':item.entitlement_access==='package'?' pkg-status--pending':'');badge.textContent=Object.hasOwn(labels,item.entitlement_access)?labels[item.entitlement_access]:'Tidak dikenal';td.append(badge);
        const action=cell('');const a=document.createElement('a');const url=new URL(item.url,location.origin);if(url.origin!==location.origin)throw new Error();a.href=url.href;adminActionLink(a);a.dataset.sgClassificationLink='';a.setAttribute('aria-haspopup','dialog');a.setAttribute('aria-controls','classification-dialog');a.textContent='Edit';action.append(a);fragment.append(tr);
      }
      if(!json.data.length){const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=4;td.textContent='Tidak ada konten yang sesuai.';tr.append(td);fragment.append(tr);}
      rows.replaceChildren(fragment);root.querySelector('[data-access-fallback]').hidden=true;pager.hidden=false;
      root.querySelector('[data-access-count]').textContent=`${json.data.length?offset+1:0}–${json.data.length?offset+json.data.length:0} dari ${total} konten`;
      prev.disabled=offset===0;next.disabled=offset+length>=total;msg.textContent='';
      const url=new URL(location.href);for(const key of ['kind','q','access','status']){const value=params.get(key);if(value)url.searchParams.set(key,value);else url.searchParams.delete(key);}url.searchParams.delete('page');history.replaceState(history.state,'',url);
    }catch{if(current===seq){msg.textContent='Gagal memuat konten. Coba Terapkan kembali atau muat ulang halaman.';prev.disabled=offset===0;next.disabled=offset+length>=total;}}
    finally{if(current===seq)root.removeAttribute('aria-busy');}
  };
  form.addEventListener('submit',e=>{e.preventDefault();offset=0;load();});
  root.querySelector('[data-access-reset]').addEventListener('click',e=>{if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey||e.button!==0)return;e.preventDefault();for(const key of ['q','access','status'])form.elements[key].value='';offset=0;load();});
  prev.addEventListener('click',()=>{offset=Math.max(0,offset-length);load();});next.addEventListener('click',()=>{if(offset+length<total){offset+=length;load();}});
  // Server fallback may have opened a paginated deep link.
  offset=Math.max(0,((Number(new URL(location.href).searchParams.get('page'))||1)-1)*length);load();
};
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initContentAccess,{once:true});else initContentAccess();
