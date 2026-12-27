<script>
function directoryUrl(scope) {
    const url = new URL(@js(route('infrastruktur.daftar-aset')));
    url.searchParams.set('scope',scope);
    document.querySelectorAll('#filters select[id]').forEach(field=>{
        if (field.value) url.searchParams.set(field.id,field.value);
    });
    return url;
}
function browseAssets(scope) {
    location.assign(directoryUrl(scope));
}
function linkAssetRows(rows) {
    const base = @js(url('/Infrastruktur/detail-aset'));
    document.querySelectorAll('#rows tbody tr').forEach((row,index)=>{
        const asset = rows[index];
        const url = new URL(base+'/'+asset.type+'/'+asset.id);
        url.search = directoryUrl(asset.type).search;
        url.searchParams.set('district',asset.region);
        const link = document.createElement('a');
        link.href = url.href;
        link.textContent = row.cells[0].textContent || 'Detail aset';
        row.cells[0].replaceChildren(link);
    });
}
document.getElementById('browse')?.addEventListener('click',()=>browseAssets(@js($scope)));
</script>
