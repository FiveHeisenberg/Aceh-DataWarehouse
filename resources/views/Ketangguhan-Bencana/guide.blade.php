<details class="disaster-guide">
    <summary>Lihat definisi KPI</summary>
    <dl>
        <dt>Kejadian</dt><dd>Jumlah kejadian sesuai filter. Tahun dan wilayah mengikuti lokasi dan tanggal kejadian.</dd>
        <dt>Korban dan kerusakan</dt><dd>Jumlah korban per kategori, jumlah unit rusak dan nilai kerugian yang tercatat. Rp M berarti miliar rupiah.</dd>
        <dt>Waktu respons</dt><dd>Median selisih hari kalender antara kejadian dan distribusi pertama. Kejadian tanpa tanggal distribusi tidak masuk median.</dd>
        <dt>Cakupan bantuan</dt><dd>Jumlah kejadian dengan catatan bantuan dibagi seluruh kejadian terpilih.</dd>
        <dt>Penyelesaian dan progres</dt><dd>Persentase kegiatan atau proyek berstatus selesai dan rata-rata persentase progres masing-masing kegiatan atau proyek.</dd>
        <dt>Tepat waktu</dt><dd>Proporsi proyek yang selesai paling lambat pada tanggal target, dari proyek selesai dengan kedua tanggal tercatat.</dd>
        <dt>Rasio anggaran pemulihan</dt><dd>Total anggaran rehabilitasi dan rekonstruksi dibagi estimasi kerugian positif pada kejadian yang sama.</dd>
    </dl>
</details>
<details class="disaster-guide">
    <summary>Asal kolom sumber</summary>
    <dl>
        <dt>Dimensi kejadian · dim_bencana</dt><dd>bencana_key, tanggal_kejadian, lokasi, jenis_bencana, tingkat_keparahan, status_tanggap</dd>
        <dt>Korban · fact_korban</dt><dd>jenis_korban, jumlah_korban</dd>
        <dt>Kerusakan · fact_kerusakan</dt><dd>jenis_objek, tingkat_kerusakan, jumlah_unit, estimasi_kerugian_rupiah</dd>
        <dt>Distribusi · fact_bantuan</dt><dd>jenis_bantuan, jumlah_bantuan, satuan, sumber_bantuan, waktu_key → dim_waktu.tanggal</dd>
        <dt>Rehabilitasi · fact_rehabilitasi</dt><dd>status_pelaksanaan, persentase_penyelesaian, tanggal_mulai, tanggal_selesai, anggaran_rupiah</dd>
        <dt>Rekonstruksi · fact_rekonstruksi</dt><dd>status_proyek, persentase_penyelesaian, tanggal_target_selesai, tanggal_selesai_aktual, anggaran_rupiah</dd>
    </dl>
</details>
