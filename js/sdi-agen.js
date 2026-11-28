(function () {
    if (window.SDIAgen) { return; }
    var MODEL_BAWAAN = 'sdi-sumenep';

    // Model = bawaan panel agen config instance (<platform><agen model="…"/>, dukung {slug});
    // dibaca dari iframe slot agen supaya satu berkas helper berlaku di semua portal SDI.
    function modelAktif() {
        var f = (typeof document !== 'undefined' && document.getElementById)
            ? document.getElementById('sidePanelAgenFrame') : null;
        var m = f && f.dataset ? String(f.dataset.model || '').trim() : '';
        return m || MODEL_BAWAAN;
    }

    function teks(v, maks) {
        var s = String(v === null || v === undefined ? '' : v)
            .replace(/[\x00-\x1F\x7F]+/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
        return s.slice(0, maks || 300);
    }

    function nomor(v) {
        var n = Number(v);
        return Number.isInteger(n) && n > 0 ? String(n) : '';
    }

    function atribut(prompt, kirim) {
        var a = {
            'data-agen-prompt': teks(prompt, 4000),
            'data-agen-model': modelAktif()
        };
        if (kirim === false) { a['data-agen-kirim'] = 'false'; }
        return a;
    }

    // Gerbang = config portal (slot agen ada), bukan nama host: portal SDI resmi memakai
    // domain .go.id (portaldata.sumenepkab.go.id) yang tidak sama dengan slug gov3.id.
    function tersedia() {
        return typeof window.agenPanelTersedia === 'function' && window.agenPanelTersedia();
    }

    function dataset(ds, id) {
        ds = ds || {};
        var dataId = nomor(id) || nomor(ds.id);
        return teks([
            'Jelaskan dataset SDI terbuka berikut.',
            'ID daftar data: ' + (dataId || 'tidak tersedia') + '.',
            'Identifier DCAT: ' + teks(ds.identifier, 300) + '.',
            'Judul: ' + teks(ds.title, 240) + '.',
            dataId ? 'Gunakan sdi_data_nilai dengan daftar_data_id=' + dataId + ' untuk membaca metadata dan nilai aktual.' : '',
            'Gunakan sdi_cari_data hanya bila perlu mencari data pembanding.',
            'Ringkas arti dataset, penerbit, lisensi, distribusi/format, cakupan tahun dan wilayah, satuan, serta pola nilai yang relevan.',
            'Sebutkan sumber dan keterbatasan data. Jangan mengubah data.'
        ].filter(Boolean).join(' '), 4000);
    }

    function widget(tema, data, w, tahun) {
        data = data || {};
        w = w || {};
        var sumber = (w.sumber || []).map(function (s) { return nomor(s && s.id); })
            .filter(function (v, i, a) { return v && a.indexOf(v) === i; }).slice(0, 20);
        var satuan = (w.sumber || []).map(function (s) { return teks(s && s.satuan, 80); })
            .filter(function (v, i, a) { return v && a.indexOf(v) === i; });
        return teks([
            'Jelaskan chart SDI Pemanfaatan berikut.',
            'Tema: ' + teks(tema, 80) + '.',
            'Widget: ' + teks(w.judul, 240) + ' (slug ' + teks(w.slug, 80) + ', jenis ' + teks(w.chart, 40) + ').',
            'Kabupaten: ' + teks(data.kabupaten, 120) + '.',
            'Tahun terlihat: ' + teks(tahun, 40) + '.',
            'Tahun aktif: ' + teks(data.tahun_aktif, 20) + '.',
            'Satuan: ' + (satuan.join(', ') || 'lihat sumber') + '.',
            'ID daftar data sumber: ' + (sumber.join(', ') || 'tidak tersedia') + '.',
            sumber.length ? 'Baca ulang nilai sumber yang relevan dengan sdi_data_nilai.' : '',
            'Bila perlu agregat lintas sumber, gunakan sdi_kueri_skema lalu sdi_kueri read-only.',
            'Jelaskan makna chart, tren atau perbandingan yang didukung data, sumber, tahun, satuan, dan keterbatasannya.',
            'Nilai kosong bukan angka nol. Jangan membangkitkan snapshot atau mengubah data.'
        ].filter(Boolean).join(' '), 4000);
    }

    function diagnosa(konteks) {
        konteks = konteks || {};
        var w = konteks.wilayah || {};
        return teks([
            'Diagnosa halaman SDI Produsen Data (mvc=produsendata).',
            'Wilayah konteks: ' + teks(w.nama, 160) + ' (ID ' + (nomor(w.id) || 'tidak tersedia') + ', level ' + teks(w.level_label, 40) + ').',
            'Tahun aktif: ' + teks(konteks.tahun, 20) + '.',
            'Pengguna meminta diagnosa umum halaman dan kelengkapan entri.',
            'Mulai dengan sdi_whoami, lalu gunakan sdi_help_diagnosa dengan whoami dan konteks tersebut.',
            'Gunakan sdi_help_task untuk entri nilai dan sdi_help_halaman untuk produsendata bila diperlukan.',
            'Jelaskan prasyarat role, OPD, wilayah dan tahun, penyebab yang dapat diverifikasi, serta langkah perbaikannya.',
            'Jangan menyimpan nilai, mengubah konteks, atau menjalankan aksi tulis lain.'
        ].filter(Boolean).join(' '), 4000);
    }

    window.SDIAgen = {
        model: modelAktif(),
        atribut: atribut,
        tersedia: tersedia,
        dataset: dataset,
        widget: widget,
        diagnosa: diagnosa
    };
})();
