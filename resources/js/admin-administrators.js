import { adminActionLink } from './ui/admin-actions.js';
for (const panel of document.querySelectorAll('[data-administrator-table]')) {
    const audit = panel.dataset.administratorTable === 'audit';
    const body = panel.querySelector('tbody'), info = panel.querySelector('[data-table-info]');
    const prev = panel.querySelector('[data-table-prev]'), next = panel.querySelector('[data-table-next]');
    const search = panel.querySelector('[data-table-search]');
    const filters = [...panel.querySelectorAll('[data-table-filter]')];
    const sorts = [...panel.querySelectorAll('[data-table-sort]')];
    const fields = audit ? ['created_at','action','description'] : ['name','email','role','status','created_at','detail_url'];
    let offset=0, total=0, draw=0, sort=audit?0:0, dir=audit?'desc':'asc', timer, controller;
    const size=15;
    const cell=(row,value)=>{const td=row.insertCell();td.textContent=value??'—';return td;};
    const empty=message=>{body.replaceChildren();cell(body.insertRow(),message).colSpan=fields.length;};
    const labels={active:'Aktif',pending:'Belum aktif',suspended:'Ditangguhkan',rejected:'Ditolak'};
    async function load(){
        const seq=++draw;controller?.abort();controller=new AbortController();
        prev.disabled=next.disabled=true;panel.setAttribute('aria-busy','true');
        empty('Memuat data…');info.textContent='Memuat…';
        for(const button of sorts){const selected=Number(button.dataset.tableSort)===sort;button.closest('th').setAttribute('aria-sort',selected?(dir==='asc'?'ascending':'descending'):'none');}
        const url=new URL(panel.dataset.url,location.origin);
        for(const [k,v] of Object.entries({draw:seq,start:offset,length:size,'search[value]':search.value.trim(),'order[0][column]':sort,'order[0][dir]':dir}))url.searchParams.set(k,String(v));
        for(const f of filters)url.searchParams.set(f.dataset.tableFilter,f.value);
        try{
            const response=await fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest',Accept:'application/json'},credentials:'same-origin',signal:controller.signal});
            if(!response.ok)throw Error('HTTP');const result=await response.json();
            if(seq!==draw)return;if(!Array.isArray(result.data)||Number(result.draw)!==seq)throw Error('JSON');
            total=Number(result.recordsFiltered);body.replaceChildren();
            for(const item of result.data){const row=body.insertRow();if(audit){for(const f of fields)cell(row,item[f]);continue;}
                cell(row,item.name);cell(row,item.email);cell(row,item.role==='superadmin'?'Superadmin':'Admin operasional');
                const badge=document.createElement('span');badge.className='state-tag'+(item.status==='active'?' state-active':'');badge.textContent=item.invited?'Diundang':labels[item.status]??'Tidak diketahui';cell(row,'').append(badge);
                cell(row,item.created_at);const td=cell(row,'');const href=new URL(item.detail_url,location.origin);
                if(href.origin===location.origin&&/^\/admin\/administrator\/(?:[1-9]\d*|[0-9a-f-]{36})$/.test(href.pathname)){const a=document.createElement('a');a.href=href.href;adminActionLink(a);a.textContent=item.role==='superadmin'?'Lihat':'Kelola';td.append(a);}
            }
            if(!result.data.length)empty(audit?'Belum ada riwayat tindakan administrator.':'Tidak ada akun yang cocok.');
            info.textContent=`${total?offset+1:0}–${offset+result.data.length} dari ${total} ${audit?'tindakan':'akun'}`;
            prev.disabled=offset===0;next.disabled=offset+size>=total;
        }catch(error){if(seq!==draw)return;empty('Gagal memuat data. Ubah filter atau muat ulang halaman.');info.textContent='Gagal memuat data';}
        finally{if(seq===draw)panel.setAttribute('aria-busy','false');}
    }
    const reset=()=>{offset=0;load();};search.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(reset,300);});
    filters.forEach(f=>f.addEventListener('change',reset));sorts.forEach(b=>b.addEventListener('click',()=>{const n=Number(b.dataset.tableSort);dir=n===sort&&dir==='asc'?'desc':'asc';sort=n;reset();}));
    prev.addEventListener('click',()=>{offset=Math.max(0,offset-size);load();});next.addEventListener('click',()=>{if(offset+size<total){offset+=size;load();}});load();
}
