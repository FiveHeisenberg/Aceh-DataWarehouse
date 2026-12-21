{{--
    Komponen modal drill-down self-contained (tanpa Bootstrap JS).
    Dipakai oleh Donut Chart di modul Perencanaan.

    API: window.PrcDrill
        PrcDrill.open({
            title: 'Judul modal',
            badge: { text: 'Label irisan', color: '#0d7a5f' },
            columns: [{ label: 'Nama', key: 'nama', render: (v, row) => ({ html: '...' }) }],
            rows: [ { nama: '...' } ],
            emptyText: 'Tidak ada data.',
        })
        PrcDrill.close()
        PrcDrill.bindChart(container, dataRows, onPick)
        PrcDrill.statusBadge('Aktif')
--}}
<div id="prcDrillModal" class="prc-drill-card" role="dialog" aria-modal="true" aria-labelledby="prcDrillTitle">
    <div class="prc-drill-card-inner">
        <div class="prc-drill-header">
            <h5 class="prc-drill-title" id="prcDrillTitle">
                <span id="prcDrillTitleText">Detail</span>
                <span class="prc-drill-badge" id="prcDrillBadge" style="display:none;"></span>
            </h5>
            <button type="button" class="prc-drill-close" aria-label="Tutup">&times;</button>
        </div>
        <div class="prc-drill-body">
            <input type="text" class="prc-drill-search" id="prcDrillSearch" placeholder="Cari cepat..." autocomplete="off">
            <div class="prc-drill-table-wrap">
                <table>
                    <thead id="prcDrillHead"></thead>
                    <tbody id="prcDrillTbody"></tbody>
                </table>
            </div>
            <div class="prc-drill-count" id="prcDrillCount"></div>
        </div>
    </div>
</div>

<script>
    window.PrcDrill = (function () {
        var modal = document.getElementById('prcDrillModal');
        var titleText = document.getElementById('prcDrillTitleText');
        var badgeEl = document.getElementById('prcDrillBadge');
        var headEl = document.getElementById('prcDrillHead');
        var tbodyEl = document.getElementById('prcDrillTbody');
        var countEl = document.getElementById('prcDrillCount');
        var searchEl = document.getElementById('prcDrillSearch');
        var currentRows = [];
        var emptyText = 'Tidak ada data.';

        function esc(value) {
            return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
            });
        }

        function colCount() {
            return headEl ? headEl.querySelectorAll('th').length : 1;
        }

        function renderRows() {
            if (!tbodyEl) return;
            var query = (searchEl && searchEl.value ? searchEl.value : '').toLowerCase().trim();
            var filtered = query
                ? currentRows.filter(function (r) { return r._text.toLowerCase().indexOf(query) !== -1; })
                : currentRows;

            if (!filtered.length) {
                tbodyEl.innerHTML = '<tr><td colspan="' + colCount() + '" class="text-center text-muted" style="padding:1rem;">' + esc(emptyText) + '</td></tr>';
            } else {
                tbodyEl.innerHTML = filtered.map(function (r, i) {
                    var cells = r.cells.map(function (c) {
                        return '<td>' + (c.html !== undefined ? c.html : esc(c.text)) + '</td>';
                    }).join('');
                    return '<tr><td>' + (i + 1) + '</td>' + cells + '</tr>';
                }).join('');
            }

            if (countEl) {
                countEl.textContent = 'Menampilkan ' + filtered.length + ' dari ' + currentRows.length + ' baris';
            }
        }

        function open(cfg) {
            if (!modal) return;
            cfg = cfg || {};

            if (titleText) titleText.textContent = cfg.title || 'Detail';
            if (badgeEl) {
                if (cfg.badge && cfg.badge.text) {
                    badgeEl.style.display = '';
                    badgeEl.textContent = cfg.badge.text;
                    badgeEl.style.backgroundColor = cfg.badge.color || '#0d7a5f';
                    badgeEl.style.color = '#fff';
                } else {
                    badgeEl.style.display = 'none';
                }
            }

            emptyText = cfg.emptyText || 'Tidak ada data.';
            var columns = cfg.columns || [];

            if (headEl) {
                headEl.innerHTML = '<tr><th>No</th>' + columns.map(function (c) {
                    return '<th>' + esc(c.label) + '</th>';
                }).join('') + '</tr>';
            }

            currentRows = (cfg.rows || []).map(function (row) {
                var cells = columns.map(function (c) {
                    var raw = row[c.key];
                    if (typeof c.render === 'function') {
                        var out = c.render(raw, row);
                        return out || { text: '' };
                    }
                    return { text: raw == null || raw === '' ? '-' : raw };
                });
                var text = cells.map(function (c) {
                    if (c.text !== undefined && c.text !== null) return String(c.text);
                    return String(c.html || '').replace(/<[^>]*>/g, ' ');
                }).join(' ');
                return { cells: cells, _text: text };
            });

            if (searchEl) searchEl.value = '';
            renderRows();
            modal.classList.add('is-open');
            document.body.style.overflow = 'hidden';
        }

        function close() {
            if (!modal) return;
            modal.classList.remove('is-open');
            document.body.style.overflow = '';
        }

        function statusBadge(status) {
            var palette = {
                'Sangat Tinggi': ['#d1fae5', '#065f46'],
                'Tinggi': ['#d1fae5', '#065f46'],
                'Sedang': ['#fef3c7', '#92400e'],
                'Rendah': ['#fdecec', '#c0503b'],
                'Sangat Rendah': ['#fdecec', '#c0503b'],
                'Dipertahankan': ['#d1fae5', '#065f46'],
                'Perlu Percepatan': ['#fef3c7', '#92400e'],
                'Evaluasi Ulang': ['#fdecec', '#c0503b'],
                'Berjalan': ['#d1fae5', '#065f46'],
                'Terkendala': ['#fdecec', '#c0503b'],
                'Belum Mulai': ['#eef2f6', '#64748b'],
                'Selesai': ['#d1fae5', '#065f46'],
                'Duplikat Laporan': ['#fdecec', '#c0503b'],
                'Jurnal Koreksi': ['#fdecec', '#c0503b'],
                'Over-Target': ['#e0edff', '#1d4ed8'],
                'Pagu Nol': ['#e2e8f0', '#475569'],
                'Tanggal Tidak Valid': ['#f3e8ff', '#7e22ce'],
                'Kendala Lapangan': ['#fef4e2', '#b45309'],
                'APBA': ['#d1fae5', '#065f46'],
                'APBN': ['#dbeafe', '#1e40af'],
                'Non-APBA / Hibah': ['#fef3c7', '#92400e'],
            };
            var pair = palette[status] || ['#e2e8f0', '#475569'];
            return '<span class="prc-badge" style="background:' + pair[0] + ';color:' + pair[1] + ';">' + esc(status) + '</span>';
        }

        function bindChart(container, dataRows, onPick) {
            if (!container || typeof onPick !== 'function') return;
            container.addEventListener('click', function (e) {
                var slice = e.target.closest('.apexcharts-pie-area');
                if (slice) {
                    var j = slice.getAttribute('j');
                    var idx = j !== null ? parseInt(j, 10) : NaN;
                    if (!isNaN(idx) && dataRows[idx]) {
                        onPick(dataRows[idx]);
                    }
                    return;
                }
                var legend = e.target.closest('.apexcharts-legend-series');
                if (legend) {
                    var items = Array.prototype.slice.call(container.querySelectorAll('.apexcharts-legend-series'));
                    var li = items.indexOf(legend);
                    if (li >= 0 && dataRows[li]) {
                        onPick(dataRows[li]);
                    }
                }
            });
        }

        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) close();
            });
            var closeBtn = modal.querySelector('.prc-drill-close');
            if (closeBtn) closeBtn.addEventListener('click', close);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && modal.classList.contains('is-open')) close();
            });
            if (searchEl) searchEl.addEventListener('input', renderRows);
        }

        return { open: open, close: close, bindChart: bindChart, statusBadge: statusBadge };
    })();
</script>