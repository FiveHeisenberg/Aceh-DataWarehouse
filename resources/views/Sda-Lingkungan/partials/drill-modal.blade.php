{{--
    Komponen modal drill-down self-contained (tanpa Bootstrap JS).
    Dipakai oleh seluruh Donut Chart di modul SDA & Lingkungan.

    API: window.SdaDrill
        SdaDrill.open({
            title: 'Judul modal',
            badge: { text: 'Label irisan', color: '#0e7c6b' },
            columns: [{ label: 'Nama', key: 'nama', render: (v, row) => ({ html: '...' }) }],
            rows: [ { nama: '...' } ],
            emptyText: 'Tidak ada data.',
        })
        SdaDrill.close()
        SdaDrill.bindChart(container, dataRows, onPick)
        SdaDrill.statusBadge('Aktif')
--}}
<div id="sdaDrillModal" role="dialog" aria-modal="true" aria-labelledby="sdaDrillTitle">
    <div class="sda-drill-card">
        <div class="sda-drill-header">
            <h5 class="sda-drill-title">
                <span id="sdaDrillTitleText">Detail</span>
                <span class="sda-drill-badge" id="sdaDrillBadge" style="display:none;"></span>
            </h5>
            <button type="button" class="sda-drill-close" aria-label="Tutup">&times;</button>
        </div>
        <div class="sda-drill-body">
            <input type="text" class="sda-drill-search" id="sdaDrillSearch" placeholder="Cari cepat..." autocomplete="off">
            <div class="sda-drill-table-wrap">
                <table>
                    <thead id="sdaDrillHead"></thead>
                    <tbody id="sdaDrillTbody"></tbody>
                </table>
            </div>
            <div class="sda-drill-count" id="sdaDrillCount"></div>
        </div>
    </div>
</div>

<script>
    window.SdaDrill = (function () {
        var modal = document.getElementById('sdaDrillModal');
        var titleText = document.getElementById('sdaDrillTitleText');
        var badgeEl = document.getElementById('sdaDrillBadge');
        var headEl = document.getElementById('sdaDrillHead');
        var tbodyEl = document.getElementById('sdaDrillTbody');
        var countEl = document.getElementById('sdaDrillCount');
        var searchEl = document.getElementById('sdaDrillSearch');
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
                    badgeEl.style.backgroundColor = cfg.badge.color || '#94A3B8';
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
                'Aktif': ['#d1fae5', '#065f46'],
                'Tervalidasi': ['#d1fae5', '#065f46'],
                'Kedaluwarsa': ['#fdecec', '#c0503b'],
                'Kadaluarsa': ['#fdecec', '#c0503b'],
                'Perlu Validasi': ['#fef3c7', '#92400e'],
                'Belum Ada Izin': ['#fef3c7', '#92400e'],
                'Tidak Aktif': ['#e2e8f0', '#475569'],
                'Optimal': ['#d1fae5', '#065f46'],
                'Defisit RTH': ['#fef3c7', '#92400e']
            };
            var pair = palette[status] || ['#e2e8f0', '#475569'];
            return '<span class="sda-badge" style="background:' + pair[0] + ';color:' + pair[1] + ';">' + esc(status) + '</span>';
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
            var closeBtn = modal.querySelector('.sda-drill-close');
            if (closeBtn) closeBtn.addEventListener('click', close);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && modal.classList.contains('is-open')) close();
            });
            if (searchEl) searchEl.addEventListener('input', renderRows);
        }

        return { open: open, close: close, bindChart: bindChart, statusBadge: statusBadge };
    })();
</script>
