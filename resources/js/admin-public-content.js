/* F10 context-driven public content. No markup injection; server owns persistence/approval. */
const form = document.querySelector('[data-public-content-editor]');
if (form) {
    const area = form.dataset.area;
    const faq = area === 'faq', contact = area === 'contact', legal = ['privacy','terms'].includes(area);
    const list = form.querySelector('[data-pc-list]');
    const template = document.querySelector('[data-pc-row-template]');
    const save = form.querySelector('[data-pc-save]');
    const confirm = form.querySelector('[name=confirmed]');
    const empty = form.querySelector('[data-pc-empty]');
    const status = form.querySelector('[data-pc-announcement]');
    const deleteDialog = document.querySelector('[data-pc-delete-dialog]');
    const previewDialog = document.querySelector('[data-pc-preview-dialog]');
    const previewBody = previewDialog.querySelector('[data-pc-preview-body]');
    const rows = () => [...list.querySelectorAll('[data-pc-row]')];
    const $ = (row, selector) => row.querySelector(selector);
    const value = row => ({heading:$(row,'[data-pc-heading-input]').value, body:$(row,'[data-pc-body-input]').value, visible:$(row,'[data-pc-visible]')?.value || '1'});
    const paragraphs = text => text.split(/\r\n|\r|\n/).map(s=>s.trim()).filter(Boolean);
    const node = (tag,text,cls) => {const el=document.createElement(tag);if(text!==undefined)el.textContent=text;if(cls)el.className=cls;return el;};
    const icon = name => {const svg=document.createElementNS('http://www.w3.org/2000/svg','svg');svg.setAttribute('class','icon');svg.setAttribute('aria-hidden','true');const use=document.createElementNS(svg.namespaceURI,'use');use.setAttribute('href','#ic-'+name);svg.append(use);return svg;};
    const announce = text => {status.textContent=text;};
    const updateSave = () => {save.disabled=form.dataset.pcReady!=='1'||!confirm.checked||(!faq&&!rows().length);};
    const markDirty = () => {confirm.checked=false;updateSave();};
    confirm.addEventListener('change',updateSave);
    let deleting=null, deleteTrigger=null, previewTrigger=null, dragged=null, rowSequence=0;
    function expand(row,open) {
        $(row,'[data-pc-fields]').hidden=!open;
        const button=$(row,'[data-pc-edit]');button.setAttribute('aria-expanded',String(open));button.textContent=open?'Tutup':'Edit';
    }
    function filter() {
        const q=(form.querySelector('[data-pc-search]')?.value||'').trim().toLocaleLowerCase('id');
        const f=form.querySelector('[data-pc-filter]')?.value||'all';
        rows().forEach(row=>{const v=value(row);row.hidden=faq&&((f!=='all'&&f!==v.visible)||(q&&!`${v.heading} ${v.body}`.toLocaleLowerCase('id').includes(q)));});
        if(empty)empty.hidden=rows().some(r=>!r.hidden);
    }
    function updateRow(row) {
        const v=value(row);$(row,'[data-pc-heading]').textContent=v.heading||'Bagian baru';
        $(row,'[data-pc-excerpt]').textContent=paragraphs(v.body).join(' ')||'Belum ada isi';
        const badge=$(row,'[data-pc-status]');badge.textContent=v.visible==='1'?'Aktif':'Nonaktif';badge.classList.toggle('support-status-closed',v.visible==='1');
    }
    function sync() {
        const items=rows();
        items.forEach((row,i)=>{
            $(row,'[data-pc-number]').textContent=String(i+1)+'.';
            $(row,'[data-pc-position]').name=`rows[${i}][position]`;$(row,'[data-pc-position]').value=String(i+1);
            $(row,'[data-pc-heading-input]').name=`rows[${i}][heading]`;
            $(row,'[data-pc-body-input]').name=`rows[${i}][body]`;
            if(faq)$(row,'[data-pc-visible]').name=`rows[${i}][visible]`;
            for(const [sel,label] of [['[data-pc-up]','Naikkan'],['[data-pc-down]','Turunkan'],['[data-pc-edit]','Edit'],['[data-pc-delete]','Hapus'],['[data-pc-drag]','Geser']])$(row,sel).setAttribute('aria-label',`${label} bagian ${i+1}`);
            $(row,'[data-pc-up]').disabled=i===0;$(row,'[data-pc-down]').disabled=i===items.length-1;updateRow(row);
        });
        // Laravel's form encoding omits empty arrays: a blank sentinel preserves an intentionally empty FAQ.
        form.querySelector('[data-pc-sentinel]')?.remove();
        if(faq&&!items.length){const sentinel=node('input');sentinel.type='hidden';sentinel.name='rows[0][position]';sentinel.value='1';sentinel.dataset.pcSentinel='';form.append(sentinel);}
        const add=form.querySelector('[data-pc-add]');if(add)add.disabled=items.length>=Number(form.dataset.limit);
        updateSave();filter();renderLive();
    }
    function move(row,delta) {
        const all=rows();const i=all.indexOf(row);const target=all[i+delta];if(!target)return;
        if(delta<0)list.insertBefore(row,target);else list.insertBefore(row,target.nextSibling);
        markDirty();sync();announce(`Bagian dipindah ke urutan ${rows().indexOf(row)+1}.`);
        const btn=$(row,delta<0?'[data-pc-up]':'[data-pc-down]');(btn.disabled?$(row,delta<0?'[data-pc-down]':'[data-pc-up]'):btn).focus();
    }
    function addRow(v,open=false) {
        const row=template.content.firstElementChild.cloneNode(true);
        const fields=$(row,'[data-pc-fields]');fields.id='pc-fields-'+(++rowSequence);$(row,'[data-pc-edit]').setAttribute('aria-controls',fields.id);
        $(row,'[data-pc-heading-input]').value=v.heading||'';$(row,'[data-pc-body-input]').value=v.body||'';
        if(faq)$(row,'[data-pc-visible]').value=v.visible==='0'?'0':'1';
        else $(row,'[data-pc-status]').hidden=true;
        if(contact){$(row,'.pc-row-head').hidden=true;expand(row,true);}else expand(row,open);
        row.addEventListener('input',()=>{markDirty();updateRow(row);renderLive();});
        row.addEventListener('change',()=>{markDirty();updateRow(row);renderLive();if(faq){filter();if(row.hidden)form.querySelector('[data-pc-filter]').focus();}});
        $(row,'[data-pc-edit]').addEventListener('click',()=>{const wasOpen=!$(row,'[data-pc-fields]').hidden;rows().forEach(r=>expand(r,r===row&&!wasOpen));if(!wasOpen)$(row,'[data-pc-heading-input]').focus();});
        $(row,'[data-pc-up]').addEventListener('click',()=>move(row,-1));$(row,'[data-pc-down]').addEventListener('click',()=>move(row,1));
        $(row,'[data-pc-delete]').addEventListener('click',e=>{deleting=row;deleteTrigger=e.currentTarget;deleteDialog.querySelector('[data-pc-delete-text]').textContent=value(row).heading||'Bagian baru';deleteDialog.showModal();deleteDialog.querySelector('[data-pc-cancel]').focus();});
        const handle=$(row,'[data-pc-drag]');
        handle.addEventListener('dragstart',e=>{dragged=row;e.dataTransfer.effectAllowed='move';e.dataTransfer.setData('text/plain','public-content-row');});
        handle.addEventListener('dragend',()=>{dragged=null;rows().forEach(r=>r.classList.remove('pc-drop-target'));});
        row.addEventListener('dragover',e=>{if(dragged&&dragged!==row){e.preventDefault();e.dataTransfer.dropEffect='move';row.classList.add('pc-drop-target');}});
        row.addEventListener('dragleave',()=>row.classList.remove('pc-drop-target'));
        row.addEventListener('drop',e=>{if(!dragged||dragged===row)return;e.preventDefault();const moving=dragged;const all=rows();list.insertBefore(moving,all.indexOf(moving)<all.indexOf(row)?row.nextSibling:row);dragged=null;rows().forEach(r=>r.classList.remove('pc-drop-target'));markDirty();sync();announce(`Bagian dipindah ke urutan ${rows().indexOf(moving)+1}.`);$(moving,'[data-pc-drag]').focus();});
        list.append(row);return row;
    }
    function channelInfo(card) {
        const key=card.dataset.pcChannel, val=$(card,'[data-pc-channel-value]').value.trim(), checked=$(card,'[data-pc-channel-visible]').checked;
        let valid=!!val;
        if(key==='official_whatsapp_number') {let num=val.replace(/[+() -]/g,'');if(/^08\d{7,12}$/.test(num))num='62'+num.slice(1);valid=/^\+?[0-9() -]+$/.test(val)&&/^[1-9]\d{8,14}$/.test(num)&&(!num.startsWith('62')||/^628\d{7,12}$/.test(num));}
        else if(key==='support_email')valid=!!val&&$(card,'[data-pc-channel-value]').validity.valid;
        else {try{const u=new URL(val);const hosts={social_instagram:['instagram.com','www.instagram.com'],social_youtube:['youtube.com','www.youtube.com','m.youtube.com','youtu.be'],social_tiktok:['tiktok.com','www.tiktok.com']}[key];valid=u.protocol==='https:'&&!u.username&&!u.password&&!u.port&&!u.hash&&u.hostname.includes('.')&&!/^\d+(?:\.\d+){3}$/.test(u.hostname)&&!/(^|\.)(local|internal|test|invalid)$/.test(u.hostname)&&(!hosts||hosts.includes(u.hostname));}catch{valid=false;}}
        const enabled=key!=='official_whatsapp_number'||form.dataset.waReady==='1';
        return {key,val,checked,valid,enabled,label:card.dataset.label,icon:card.dataset.icon,shown:valid&&checked&&enabled};
    }
    function channels() {return [...form.querySelectorAll('[data-pc-channel]')].map(card=>{const toggle=$(card,'[data-pc-channel-visible]');const blank=!$(card,'[data-pc-channel-value]').value.trim();if(blank)toggle.checked=false;toggle.disabled=blank;const c=channelInfo(card), badge=$(card,'[data-pc-channel-status]');badge.classList.toggle('pc-status-empty',blank);badge.textContent=!c.val?'Belum diisi':!c.valid?'Format tidak valid':!c.checked?'Disembunyikan':!c.enabled?'Belum diaktifkan':'Tampil';badge.classList.toggle('support-status-closed',c.shown);return c;});}
    function faqPreview(data) {
        const root=node('section',undefined,'public-contact');root.append(node('h2','Pertanyaan umum'));
        const section=node('section');section.dataset.publicFaq='';data.filter(r=>r.visible==='1'||r.visible===true).forEach(r=>{const details=node('details');const summary=node('summary',r.heading||'Pertanyaan baru');const chevron=icon('chevron-down');chevron.classList.add('public-faq-chevron');summary.append(chevron);details.append(summary);(r.paragraphs||paragraphs(r.body||'')).forEach(p=>details.append(node('p',p)));const linkMap={'Bagaimana cara memulai belajar?':['Coba latihan SKD','Jelajahi bank soal'],'Bagaimana jika saya lupa password?':['Pemulihan password'],'Apakah kelas dan paket belajar sudah tersedia?':['Halaman kelas','Halaman paket']};const links=Object.hasOwn(linkMap,r.heading)?linkMap[r.heading]:null;if(links)details.append(node('p',links.join(' · '),'pc-preview-links'));section.append(details);});if(!section.children.length)section.append(node('p','Belum ada pertanyaan umum yang ditampilkan.'));root.append(section);return root;
    }
    function article(target,full=false) {
        target.replaceChildren();const data=rows().map(value);
        if(faq){target.append(faqPreview(data));return;}
        if(contact){const r=data[0]||{heading:'Kontak',body:''};target.append(node('h2',r.heading||'Kontak'));const intro=paragraphs(r.body);if(intro[0])target.append(node('p',intro[0]));if(!full&&intro[1])target.append(node('p',intro[1]));const active=channels().filter(c=>c.shown);if(full){const contactTitle=node('h2','Kanal bantuan');target.append(contactTitle);if(intro[1])target.append(node('p',intro[1]));active.forEach(c=>{const line=node('p',undefined,'pc-preview-channel');line.append(icon(c.icon),node('span',c.key==='support_email'?c.val:c.label+' resmi'));target.append(line);});if(!active.length)target.append(node('p','Kanal bantuan eksternal belum tersedia.'));target.append(node('p','Jangan mengirim password, OTP, NIK, bukti transaksi atau data sensitif melalui kanal bantuan.','pc-notice'));target.append(faqPreview(JSON.parse(form.querySelector('[data-pc-saved-faq]').value)));const footer=node('div',undefined,'pc-preview-footer');const brand=node('div');brand.append(node('strong','Siapegawai'),node('p','Ruang belajar persiapan CPNS independen'),node('p','Siap Jadi Pegawai'));const social=node('div',undefined,'pc-preview-social');active.filter(c=>c.key.startsWith('social_')).forEach(c=>social.append(icon(c.icon)));if(social.children.length)brand.append(social);footer.append(brand);for(const [heading,labels] of [['Jelajahi',['Beranda','Latihan SKD','Bank soal','Rencana kelas','Pilihan paket']],['Informasi & bantuan',['Tentang kami','Kontak','Pertanyaan umum',...active.filter(c=>!c.key.startsWith('social_')).map(c=>c.key==='support_email'?c.val:c.label+' resmi')]],['Legal',['Kebijakan privasi','Syarat layanan']]]){const col=node('div');col.append(node('strong',heading));labels.forEach(t=>col.append(node('p',t)));footer.append(col);}target.append(node('h2','Pratinjau footer'),footer);}return;}
        const wrapper=node('article',undefined,'information-article '+(legal?'public-policy':'public-about'));
        if(full){wrapper.append(node('h2',legal?(area==='privacy'?'Kebijakan privasi':'Syarat layanan'):'Tentang Siapegawai'));}
        if(legal){const notice=node('div','Belum disahkan','pc-notice public-policy-status');wrapper.append(notice);}
        if(full&&legal){const toc=node('nav',undefined,'public-policy-toc');toc.append(node('h2','Daftar isi'));const ol=node('ol');data.forEach(r=>ol.append(node('li',r.heading)));toc.append(ol);wrapper.append(toc);}
        const content=node('div',undefined,legal?'public-policy-content':'');data.forEach((r,i)=>{const section=node('section');section.append(node('h2',(legal?`${i+1}. `:'')+(r.heading||'Bagian baru')));paragraphs(r.body).forEach(p=>section.append(node('p',p)));content.append(section);});wrapper.append(content);if(full){if(legal)content.append(node('p','Lihat dokumen terkini · Kontak dan bantuan','pc-preview-links'));else{content.append(node('p','Coba latihan SKD · Jelajahi bank soal · Kontak dan bantuan','pc-preview-links'));const saved=JSON.parse(form.querySelector('[data-pc-saved-channels]').value);for(const [key,label] of Object.entries({official_whatsapp_number:'WhatsApp resmi',support_email:'Email bantuan resmi',support_url:'Kanal bantuan resmi',social_instagram:'Instagram resmi',social_youtube:'YouTube resmi',social_tiktok:'TikTok resmi'})){if(saved[key]&&(key!=='official_whatsapp_number'||form.dataset.waReady==='1'))content.append(node('p',key==='support_email'?label+': '+saved[key]:label));}}}target.append(wrapper);
    }
    function renderLive(){if(contact)channels();const live=form.querySelector('[data-pc-live]');if(live)article(live);if(previewDialog.open)article(previewBody,true);}
    deleteDialog.querySelector('[data-pc-cancel]').addEventListener('click',()=>deleteDialog.close());
    deleteDialog.querySelector('[data-pc-confirm-delete]').addEventListener('click',()=>{if(!deleting)return;const next=deleting.nextElementSibling||deleting.previousElementSibling;deleting.remove();deleting=null;markDirty();sync();announce('Bagian dihapus dari susunan konten.');deleteTrigger=(next&&!next.hidden?next:rows().find(r=>!r.hidden))?.querySelector('[data-pc-edit]')||form.querySelector('[data-pc-add]');deleteDialog.close();});
    deleteDialog.addEventListener('close',()=>{deleteTrigger?.focus();deleting=null;deleteTrigger=null;});
    form.querySelectorAll('[data-pc-preview]').forEach(button=>button.addEventListener('click',()=>{previewTrigger=button;article(previewBody,true);previewDialog.showModal();previewDialog.querySelector('[data-pc-close]').focus();}));
    previewDialog.querySelector('[data-pc-close]').addEventListener('click',()=>previewDialog.close());previewDialog.addEventListener('close',()=>previewTrigger?.focus());
    form.querySelector('[data-pc-search]')?.addEventListener('input',filter);form.querySelector('[data-pc-filter]')?.addEventListener('change',filter);
    form.querySelector('[data-pc-add]')?.addEventListener('click',()=>{if(rows().length>=Number(form.dataset.limit))return;rows().forEach(r=>expand(r,false));const row=addRow({},true);if(faq){form.querySelector('[data-pc-search]').value='';form.querySelector('[data-pc-filter]').value='all';}markDirty();sync();$(row,'[data-pc-heading-input]').focus();announce('Bagian baru ditambahkan.');});
    form.querySelectorAll('[data-pc-channel] input').forEach(input=>{input.addEventListener('input',()=>{markDirty();renderLive();});input.addEventListener('change',()=>{markDirty();renderLive();});});
    // Reveal hidden invalid controls before the browser focuses them. Server validation remains authoritative.
    form.addEventListener('invalid',e=>{const row=e.target.closest('[data-pc-row]');if(row){if(faq){form.querySelector('[data-pc-search]').value='';form.querySelector('[data-pc-filter]').value='all';filter();}expand(row,true);}},true);
    form.addEventListener('submit',e=>{if(form.dataset.pcReady!=='1'||!confirm.checked||(!faq&&!rows().length))e.preventDefault();});
    try {const initial=JSON.parse(form.querySelector('[data-pc-initial]').value);if(!Array.isArray(initial))throw new Error('Invalid initial rows');initial.forEach(r=>addRow(r,contact));if(contact&&initial.length!==1)throw new Error('Invalid contact rows');sync();form.dataset.pcReady='1';updateSave();}catch{save.disabled=true;announce('Konten tidak dapat dimuat. Muat ulang halaman.');}
}
