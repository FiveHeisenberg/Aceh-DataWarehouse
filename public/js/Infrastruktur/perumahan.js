function renderHousing(projects) {
    const el = id => document.getElementById(id);
    const put = (parent,tag,value,cls='') => {
        const child = document.createElement(tag);
        child.textContent = value ?? '—';
        child.className = cls;
        parent.append(child);
        return child;
    };
    const fmt = n => n == null ? '—' : Number(n).toLocaleString('id-ID',{maximumFractionDigits:2});
    const percent = n => n == null ? '—' : fmt(n)+'%';
    const distinct = (rows,key) => [...new Set(rows.map(a=>a[key]).filter(Boolean))].sort();
    const known = (rows,key) => rows.filter(a=>a[key]!=null);
    const sum = (rows,key) => known(rows,key).reduce((s,a)=>s+Number(a[key]),0);
    const total = (rows,key) => known(rows,key).length ? fmt(sum(rows,key)) : '—';
    const finished = a => a.status==='selesai';
    const range = (start,end) => Array.from({length:end-start+1},(_,i)=>start+i);
    const loaded = Number(distinct(projects,'loaded').at(-1).slice(0,4));
    const years = projects.map(a=>Number(a.built)).filter(Boolean);
    const first = Math.min(...years), last = Math.max(...years);
    const colors = ['#345582','#498ba3','#8b64ac','#bc8027','#608c42'];
    const statuses = ['perencanaan','konstruksi','selesai','ditangguhkan'];
    const charts = {};
    let visible, inventory;

    function table(id,headers,rows) {
        const table = document.createElement('table');
        const head = table.createTHead().insertRow();
        headers.forEach(h=>put(head,'th',h));
        const body = table.createTBody();
        rows.forEach(row=>{
            const tr = body.insertRow();
            row.forEach(value=>put(tr,'td',value));
        });
        el(id).replaceChildren(table);
    }

    function search() {
        const query = el('searchAsset').value.trim().toLowerCase();
        const rows = inventory.filter(a=>[a.name,a.region,a.program].join(' ').toLowerCase().includes(query));
        if (!rows.length) {
            el('rows').textContent = 'Tidak ada proyek yang sesuai.';
            return;
        }
        table('rows',['Proyek','Wilayah','Program','Status','Mulai','Selesai','Unit','Penghuni','Progres','Kondisi','Anggaran (Rp)'],
            rows.map(a=>[a.name,a.region,a.program,a.status,a.built,a.finished,fmt(a.units),fmt(a.residents),percent(a.progress),a.kondisi,fmt(a.budget)]));
        linkAssetRows(rows);
    }

    function list(rows,label) {
        inventory = rows;
        el('listTitle').textContent = label+' · '+rows.length+' proyek';
        el('searchAsset').value = '';
        search();
        el('inventory').showModal();
    }

    function draw(id,type,labels,datasets,empty,options={}) {
        const canvas = el(id);
        charts[id]?.destroy();
        const note = canvas.parentNode.querySelector('p') || put(canvas.parentNode,'p','');
        canvas.hidden = empty || !window.Chart;
        note.textContent = !window.Chart ? 'Grafik gagal dimuat.' : empty ? 'Tidak ada proyek yang sesuai.' : '';
        if (canvas.hidden) return;
        charts[id] = new Chart(canvas,{type,data:{labels,datasets},options:{
            responsive:true,maintainAspectRatio:false,animation:false,locale:'id-ID',
            plugins:{legend:{position:'bottom',labels:{boxWidth:10}}},
            scales:{x:{grid:{display:false}},y:{beginAtZero:true,ticks:{precision:0},grid:{color:'#edf1f6'}}},
            ...options
        }});
    }

    function graphs(complete) {
        const started = range(+el('from').value,+el('until').value);
        const dates = range(started[0],Math.max(loaded,started.at(-1)));
        const valid = complete.filter(a=>a.finished && +a.finished>=+a.built && +a.finished<=loaded);
        const series = (label,data,color) => ({label,data,backgroundColor:color,borderColor:color,borderWidth:2});
        draw('units','line',dates,[
            series('Dimulai',dates.map(y=>sum(visible.filter(a=>a.built<=y),'units')),colors[0]),
            series('Selesai',dates.map(y=>sum(valid.filter(a=>a.finished<=y),'units')),colors[4])
        ],!visible.length);
        const units = sum(visible,'units');
        el('unitShare').textContent = units ? 'Unit pada proyek selesai dengan tahun valid · '+percent(sum(valid,'units')*100/units)+' hingga '+loaded : '';
        draw('cohorts','bar',started,[
            series('Proyek dimulai',started.map(y=>visible.filter(a=>+a.built===y).length),colors[0]),
            series('Sudah selesai',started.map(y=>complete.filter(a=>+a.built===y).length),colors[4])
        ],!visible.length);

        // Use elapsed whole years only. The source has no planned duration or start month.
        const points = visible.filter(a=>!finished(a) && a.progress!=null && a.built).map(a=>({
            x:Math.min(100,Math.max(0,(loaded-a.built)*100/3)),y:+a.progress,name:a.name
        }));
        const axis = {min:0,max:100,ticks:{callback:value=>value+'%'}};
        draw('schedule','scatter',undefined,[
            {label:'Acuan linear',showLine:true,borderDash:[5,5],borderWidth:1,borderColor:'#85909e',pointRadius:0,data:[{x:0,y:0},{x:100,y:100}]},
            ...['Sesuai atau lebih cepat','Di bawah acuan'].map((label,i)=>({
                label,data:points.filter(p=>Number(p.y<p.x)===i),pointRadius:6,clip:8,backgroundColor:i?'#b74a39':colors[0]
            }))
        ],!points.length,{
            scales:{x:{...axis,title:{display:true,text:'Waktu terpakai'}},y:{...axis,title:{display:true,text:'Progres'}}},
            plugins:{legend:{position:'bottom',labels:{boxWidth:10,filter:item=>item.datasetIndex!==0}},
                tooltip:{filter:item=>item.datasetIndex!==0,callbacks:{label:({raw})=>raw.name+' · '+percent(raw.y)+' dari acuan '+percent(raw.x)}}}
        });
    }

    function breakdown(id,rows,key,labels,palette) {
        const box = el(id);
        box.replaceChildren();
        if (!rows.length) {
            box.textContent = 'Tidak ada proyek yang sesuai.';
            return;
        }
        const segments = put(box,'div','','segments');
        labels.forEach((label,i)=>{
            const items = rows.filter(a=>(a[key]||'Belum tercatat')===label);
            const share = items.length*100/rows.length;
            const color = palette[i%palette.length];
            const part = put(segments,'span',share>=12 ? Math.round(share)+'%' : '');
            part.style.width = share+'%';
            part.style.backgroundColor = color;
            part.title = label+' · '+percent(share);
            const button = put(box,'button','','key');
            put(button,'i','').style.backgroundColor = color;
            button.append(label);
            put(button,'b',items.length);
            button.disabled = !items.length;
            button.onclick = ()=>list(items,label);
        });
    }

    function breakdowns(complete) {
        const labels = (rows,key,initial=[]) => [...new Set([...initial,...rows.map(a=>a[key]||'Belum tercatat')])];
        breakdown('programs',visible,'program',labels(visible,'program'),colors);
        breakdown('conditions',complete,'kondisi',labels(complete,'kondisi',['baik','sedang','rusak']),['#548931','#d69a35','#9c302b','#8292a3']);
        const districts = distinct(visible,'region').map(region=>{
            const rows = visible.filter(a=>a.region===region);
            return {region,rows,units:sum(rows,'units')};
        }).sort((a,b)=>b.units-a.units).slice(0,6);
        el('districts').replaceChildren();
        if (!districts.length) el('districts').textContent = 'Tidak ada proyek yang sesuai.';
        districts.forEach(({region,rows,units})=>{
            const button = put(el('districts'),'button','','district');
            put(button,'span',region);
            put(button,'i','').style.width = 40*units/Math.max(1,districts[0].units)+'%';
            put(button,'b',total(rows,'units'));
            button.onclick = ()=>list(rows,region);
        });
        el('statuses').replaceChildren();
        labels(projects,'status',statuses).forEach((label,i)=>{
            const rows = visible.filter(a=>(a.status||'Belum tercatat')===label);
            const button = put(el('statuses'),'button','');
            put(button,'i','').style.backgroundColor = ['#4889ac','#d49a35','#548931','#a53531'][i]||'#8292a3';
            button.append(label[0].toUpperCase()+label.slice(1));
            put(button,'strong',fmt(rows.length));
            button.append(rows.length+' proyek · '+(rows.length ? total(rows,'units') : '0')+' unit');
            button.disabled = !rows.length;
            button.onclick = ()=>list(rows,label);
        });
    }

    const filters = ['region','program','status'];
    function render() {
        visible = projects.filter(a=>a.built>=+el('from').value && a.built<=+el('until').value &&
            filters.every(key=>!el(key).value || a[key]===el(key).value));
        const complete = visible.filter(finished);
        const progress = known(visible,'progress');
        const mean = progress.length ? percent(sum(progress,'progress')/progress.length) : '—';
        const headline = el('headline');
        headline.replaceChildren();
        put(headline,'strong',mean);
        headline.append(visible.length ? 'rata-rata progres pembangunan ('+progress.length+' proyek)' : 'Tidak ada proyek yang sesuai');
        el('priority').textContent = complete.length+' proyek selesai · '+(visible.length-complete.length)+' belum selesai · Jadwal rencana belum tersedia.';
        el('summary').replaceChildren();
        [visible.length+' proyek',distinct(visible,'region').length+' wilayah tercatat','Tahun mulai '+el('from').value+'–'+el('until').value].forEach(v=>put(el('summary'),'span',v));
        el('kpis').replaceChildren();
        const cards = [
            ['Jumlah Proyek',visible.length,'proyek','buildings'],
            ['Jumlah Unit',total(visible,'units'),'unit tercatat','houses'],
            ['Jumlah Penghuni',total(complete,'residents'),'orang · proyek selesai','people'],
            ['Rata-rata Progres',mean,'rata-rata sederhana','graph-up-arrow']
        ];
        cards.forEach(([title,value,description,icon],i)=>{
            const card = put(el('kpis'),'section','','kpi');
            put(card,'i','','bi bi-'+icon).style.backgroundColor = ['#e6f5ed','#eaf1fa','#f1ecfa','#e6f5fa'][i];
            card.append(title);
            put(card,'strong',value);
            card.append(description);
            if (i===2 && visible.some(a=>!finished(a) && a.residents!=null)) {
                put(card,'span','Penghuni proyek belum selesai dikecualikan.','note');
            }
        });
        breakdowns(complete);
        graphs(complete);
    }

    for (const y of range(first,last)) {
        el('from').add(new Option(y,y,y===first,y===first));
        el('until').add(new Option(y,y,y===last,y===last));
    }
    filters.forEach(key=>distinct(projects,key).forEach(value=>el(key).add(new Option(value,value))));
    el('filters').onchange = event=>{
        if (+el('from').value>+el('until').value) el(event.target.id==='from'?'until':'from').value = event.target.value;
        render();
    };
    el('filters').onreset = ()=>setTimeout(render,0);
    el('searchAsset').oninput = search;
    el('closeList').onclick = ()=>el('inventory').close();
    const incomplete = projects.filter(a=>!finished(a));
    const complete = projects.filter(finished);
    table('quality',['Pemeriksaan','Hasil','Penggunaan'],[
        ['Progres terisi',known(projects,'progress').length+' / '+projects.length,'Rata-rata hanya memakai progres yang tercatat.'],
        ['Penghuni proyek selesai terisi',known(complete,'residents').length+' / '+complete.length,'Dasar perhitungan jumlah penghuni.'],
        ['Penghuni pada proyek belum selesai',fmt(sum(incomplete,'residents'))+' orang','Dikecualikan dari KPI penghuni.'],
        ['Tahun selesai terisi sebelum status selesai',known(incomplete,'finished').length+' proyek','Perlu verifikasi. Tidak dihitung sebagai selesai.'],
        ['Anggaran terisi',known(projects,'budget').length+' / '+projects.length,'Nilai anggaran tercatat, bukan realisasi.']
    ]);
    render();
}
