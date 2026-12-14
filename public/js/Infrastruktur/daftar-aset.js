function renderDirectory(assets,groups,regions) {
    const el = id => document.getElementById(id);
    const url = new URL(location.href);
    const params = url.searchParams;
    const scope = params.get('scope');
    const district = params.get('district');
    const cutoff = Number(assets.map(a=>a.loaded).sort().at(-1).slice(0,4))-5;
    const fmt = n => n==null ? '—' : Number(n).toLocaleString('id-ID');
    const money = n => n==null ? '—' : 'Rp '+fmt(n);
    const damaged = a=>['rusak','rusak ringan','rusak berat'].includes(a.kondisi);
    const backlog = a=>['jalan','jembatan','pengairan'].includes(a.type) &&
        (a.maintained==null || a.maintained<=cutoff);
    const types = scope==='jalan-jembatan' ? ['jalan','jembatan'] :
        Object.hasOwn(groups,scope) ? [scope] : Object.keys(groups);
    const terms = {
        region:params.get('region'),kind:params.get('kind') || params.get('program'),
        kondisi:params.get('condition') || params.get('kondisi'),status:params.get('status')
    };
    const base = assets.filter(a=>types.includes(a.type) &&
        (!params.get('from') || a.built>=Number(params.get('from'))) &&
        (!params.get('until') || a.built<=Number(params.get('until'))) &&
        Object.entries(terms).every(([key,value])=>!value || a[key]===value));
    const source = district==='all' ? base : base.filter(a=>a.region===district);

    function tag(id,value) {
        const chip = document.createElement('span');
        chip.textContent = value;
        el(id).append(chip);
    }
    tag('context',types.length===5 ? 'Semua kelompok' : types.map(t=>groups[t]).join(' & '));
    if (params.get('from') || params.get('until')) tag('context',(params.get('from')||'…')+'–'+(params.get('until')||'…'));
    Object.values(terms).filter(Boolean).forEach(value=>tag('context',value));
    function summary(rows) {
        const broken = rows.filter(damaged).length;
        return {
            amount:rows.length, broken, rate:rows.length ? 100*broken/rows.length : null,
            budget:rows.some(a=>a.budget!=null) ? rows.reduce((sum,a)=>sum+Number(a.budget),0) : null,
            backlog:rows.filter(backlog).length
        };
    }

    function table(id,headings,items) {
        const target = el(id);
        target.replaceChildren();
        if (!items.length) {
            target.textContent = 'Tidak ada catatan yang sesuai.';
            return;
        }
        const node = document.createElement('table');
        const header = node.createTHead().insertRow();
        for (const label of headings) header.appendChild(document.createElement('th')).textContent = label;
        const body = node.createTBody();
        for (const {values,href} of items) {
            const row = body.insertRow();
            values.forEach((value,i)=>{
                const cell = row.insertCell();
                if (i===0 && href) {
                    const link = cell.appendChild(document.createElement('a'));
                    link.href = href;
                    link.textContent = value;
                    row.onclick = event=>{
                        if (!event.target.closest('a') && !window.getSelection().toString()) link.click();
                    };
                } else cell.textContent = value ?? '—';
            });
        }
        target.append(node);
    }

    function districtLink(name) {
        const next = new URL(url);
        if (name) next.searchParams.set('district',name);
        else next.searchParams.delete('district');
        for (const key of ['findAsset','group','state','activity']) next.searchParams.delete(key);
        return next.href;
    }
    const names = [...new Set([...regions,...assets.map(a=>a.region)])];
    const summaries = names.filter(name=>!terms.region || terms.region===name).map(name=>({
        name,...summary(base.filter(a=>a.region===name))
    }));
    function renderRegions() {
        const term = el('findRegion').value.trim().toLowerCase();
        const populated = params.get('empty')!=='show';
        el('populated').setAttribute('aria-pressed',String(populated));
        el('all').href = districtLink('all');
        const key = el('sort').value;
        const rows = summaries.filter(r=>(!populated || r.amount) && r.name.toLowerCase().includes(term));
        rows.sort((a,b)=>(key==='name'?0:(b[key]??-1)-(a[key]??-1)) || a.name.localeCompare(b.name,'id'));
        table('regionalTable',['Wilayah','Aset','Rusak','% rusak','Anggaran tercatat','Backlog',''],rows.map(r=>({
            values:[r.name,r.amount,r.broken,r.rate==null?'—':Math.round(r.rate)+'%',money(r.budget),r.backlog,'›'],
            href:districtLink(r.name)
        })));
    }
    function renderAssets() {
        el('back').href = districtLink(null);
        el('listTitle').textContent = district==='all' ? 'Semua aset' : district;
        const term = el('findAsset').value.trim().toLowerCase();
        const rows = source.filter(a=>[a.name,a.region,a.kind].join(' ').toLowerCase().includes(term) &&
            (!el('group').value || a.type===el('group').value) &&
            (!el('state').value || a.kondisi===el('state').value) &&
            (!el('activity').value || a.status===el('activity').value));
        const totals = summary(rows);
        el('summary').replaceChildren();
        tag('summary',totals.amount+' aset');
        tag('summary',totals.broken+' rusak');
        tag('summary','Anggaran tercatat · '+money(totals.budget));
        table('assetTable',['Nama aset','Wilayah','Kelompok','Jenis','Tahun','Kondisi','Status','Anggaran tercatat',''],
            rows.map(a=>({
                values:[a.name,a.region,groups[a.type],a.kind,a.built,a.kondisi,a.status,money(a.budget),'›'],
                href:el('infra').dataset.detail+'/'+a.type+'/'+a.id+url.search
            })));
    }
    function refresh() {
        history.replaceState(null,'',url);
        if (district) renderAssets();
        else renderRegions();
    }
    el('regions').hidden = Boolean(district);
    el('assets').hidden = !district;
    for (const [id,key] of Object.entries({group:'type',state:'kondisi',activity:'status'})) {
        for (const value of [...new Set(source.map(a=>a[key]).filter(Boolean))].sort()) {
            el(id).add(new Option(key==='type'?groups[value]:value,value));
        }
    }
    for (const id of ['findRegion','sort','findAsset','group','state','activity']) {
        const field = el(id);
        if (params.has(id)) field.value = params.get(id);
        field.oninput = ()=>{
            if (field.value) params.set(id,field.value);
            else params.delete(id);
            refresh();
        };
    }
    el('populated').onclick = ()=>{
        if (params.get('empty')==='show') params.delete('empty');
        else params.set('empty','show');
        refresh();
    };
    refresh();
}
