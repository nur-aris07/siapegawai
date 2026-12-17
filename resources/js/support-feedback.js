import { adminActionLink } from './ui/admin-actions.js';
const statuses={new:'Baru',reviewed:'Ditinjau',closed:'Ditutup'};
const categories={suggestion:'Saran dan ide pengembangan',technical:'Kendala teknis',content:'Kesalahan soal atau materi',experience:'Kritik dan pengalaman pengguna',other:'Lainnya'};
for(const panel of document.querySelectorAll('[data-support-table]')){
    const body=panel.querySelector('tbody'),info=panel.querySelector('[data-support-info]');
    const prev=panel.querySelector('[data-support-prev]'),next=panel.querySelector('[data-support-next]'),search=panel.querySelector('[data-support-search]'),size=panel.querySelector('[data-support-size]');
    const filters=[...panel.querySelectorAll('[data-support-filter]')],sorts=[...panel.querySelectorAll('[data-support-sort]')];
    let offset=0,draw=0,sort=4,dir='desc',total=0,timer,controller;
    const cell=(row,value)=>{const td=row.insertCell();td.textContent=value??'—';return td;};
    const empty=message=>{body.replaceChildren();cell(body.insertRow(),message).colSpan=7;};
    async function load(){
        const seq=++draw;controller?.abort();controller=new AbortController();prev.disabled=next.disabled=true;panel.setAttribute('aria-busy','true');empty('Memuat data…');info.textContent='Memuat…';
        for(const b of sorts)b.closest('th').setAttribute('aria-sort',Number(b.dataset.supportSort)===sort?(dir==='asc'?'ascending':'descending'):'none');
        const url=new URL(panel.dataset.url,location.origin);
        for(const [k,v] of Object.entries({draw:seq,start:offset,length:size.value,'search[value]':search.value.trim(),'order[0][column]':sort,'order[0][dir]':dir}))url.searchParams.set(k,String(v));
        for(const f of filters)url.searchParams.set(f.dataset.supportFilter,f.value);
        try{
            const response=await fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest',Accept:'application/json'},credentials:'same-origin',signal:controller.signal});
            if(!response.ok)throw Error('HTTP');const result=await response.json();if(seq!==draw)return;
            if(!Array.isArray(result.data)||Number(result.draw)!==seq||!Number.isFinite(Number(result.recordsFiltered)))throw Error('JSON');
            total=Number(result.recordsFiltered);if(offset>=total&&offset>0){offset=Math.max(0,Math.floor((total-1)/Number(size.value))*Number(size.value));return load();}
            body.replaceChildren();for(const item of result.data){const row=body.insertRow();cell(row,item.reference);cell(row,item.subject);cell(row,categories[item.category]);const badge=document.createElement('span');badge.className='state-tag support-status-'+(Object.hasOwn(statuses,item.status)?item.status:'new');badge.textContent=statuses[item.status]??'Tidak diketahui';cell(row,'').append(badge);cell(row,item.created_at);cell(row,item.updated_at);const td=cell(row,'');const href=new URL(item.detail_url,location.origin);if(href.origin===location.origin&&/^\/admin\/feedback\/[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/.test(href.pathname)){const a=document.createElement('a');a.href=href.href;adminActionLink(a);a.textContent='Lihat detail';td.append(a);}}
            if(!result.data.length)empty('Tidak ada feedback yang cocok.');info.textContent=`${total?offset+1:0}–${offset+result.data.length} dari ${total} feedback`;prev.disabled=offset===0;next.disabled=offset+Number(size.value)>=total;
        }catch(error){if(seq!==draw)return;empty('Gagal memuat data. Periksa filter atau muat ulang.');info.textContent='Gagal memuat data';}finally{if(seq===draw)panel.setAttribute('aria-busy','false');}
    }
    const reset=()=>{clearTimeout(timer);offset=0;load();};search.addEventListener('input',()=>{clearTimeout(timer);controller?.abort();++draw;timer=setTimeout(reset,300);});filters.forEach(f=>f.addEventListener('change',reset));size.addEventListener('change',reset);sorts.forEach(b=>b.addEventListener('click',()=>{const n=Number(b.dataset.supportSort);dir=n===sort&&dir==='asc'?'desc':'asc';sort=n;reset();}));prev.addEventListener('click',()=>{offset=Math.max(0,offset-Number(size.value));load();});next.addEventListener('click',()=>{if(offset+Number(size.value)<total){offset+=Number(size.value);load();}});panel.querySelector('[data-support-retry]').addEventListener('click',load);load();
}
for(const form of document.querySelectorAll('[data-support-submit]')){form.addEventListener('submit',()=>{for(const b of form.querySelectorAll('button[type="submit"]'))b.disabled=true;});window.addEventListener('pageshow',()=>{for(const b of form.querySelectorAll('button[type="submit"]'))b.disabled=false;});}
document.querySelector('[data-support-errors]')?.focus();
