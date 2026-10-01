<template>
    <!-- Tab MODE halaman (mengganti isi body): Daftar · Tambah · Ubah · Terhapus. Aksi (Tambah Data, Filter) tetap di header tabel.
         Bar disembunyikan bila hanya satu tab yang boleh tampil (pengguna readonly/tamu melihat halaman seperti biasa). -->
    <ul v-if="visible.length > 1" class="nav nav-tabs mb-3" role="tablist">
        <li v-for="t in visible" :key="t.key" class="nav-item" role="presentation">
            <a class="nav-link" :class="{active: t.key === modelValue}" href="#" role="tab"
               :aria-selected="t.key === modelValue ? 'true' : 'false'" @click.prevent="pilih(t.key)">{{ t.label }}</a>
        </li>
    </ul>
</template>

<script>
module.exports = {
    name: 'mode-tabs',
    props: {
        // [{key, label, show}] — show=false = tab tak dirender (hak akses)
        tabs: {type: Array, default: function () { return []; }},
        // key tab aktif (v-model / :model-value)
        modelValue: {type: String, default: ''},
        // true bila ada isian belum tersimpan di body aktif (mis. webgrid) → konfirmasi sebelum pindah / tutup halaman
        dirty: {type: Boolean, default: false},
        confirmText: {type: String, default: 'Ada perubahan yang belum disimpan. Pindah tab dan membuangnya?'},
        // sinkronkan tab aktif ke hash URL (#daftar, #tambah, …) supaya reload/tautan/back-forward membuka tab yang sama
        useHash: {type: Boolean, default: true}
    },
    emits: ['change', 'update:modelValue'],
    computed: {
        visible: function () {
            return this.tabs.filter(function (t) { return t.show !== false; });
        }
    },
    methods: {
        adaKey: function (key) {
            return this.visible.some(function (t) { return t.key === key; });
        },
        hashKey: function () {
            return String(window.location.hash || '').replace(/^#/, '');
        },
        // tampung keputusan pindah: false = dibatalkan pengguna
        izinPindah: function () {
            return !this.dirty || window.confirm(this.confirmText);
        },
        terapkan: function (key) {
            this.$emit('update:modelValue', key);
            this.$emit('change', key);
        },
        pilih: function (key) {
            if (key === this.modelValue) {
                return;
            }
            if (!this.izinPindah()) {
                return;
            }
            if (this.useHash) {
                this.abaikanHash = key;       // hashchange akibat penulisan ini tak perlu diproses lagi (hindari konfirmasi ganda)
                window.location.hash = key;
            }
            this.terapkan(key);
        },
        onHash: function () {
            var key = this.hashKey();
            if (this.abaikanHash === key) {
                this.abaikanHash = null;
                return;
            }
            if (!key || key === this.modelValue || !this.adaKey(key)) {
                return;
            }
            // back/forward atau tautan langsung
            if (!this.izinPindah()) {
                window.history.replaceState(null, '', '#' + this.modelValue);  // batalkan: kembalikan hash
                return;
            }
            this.terapkan(key);
        },
        onBeforeUnload: function (e) {
            if (this.dirty) {
                e.preventDefault();
                e.returnValue = '';
                return '';
            }
        },
        pasangUnload: function (aktif) {
            window.removeEventListener('beforeunload', this.onBeforeUnload);
            if (aktif) {
                window.addEventListener('beforeunload', this.onBeforeUnload);
            }
        }
    },
    watch: {
        dirty: function (nv) {
            this.pasangUnload(nv);
        },
        // tab berubah dari luar (mis. ganti konteks wilayah mereset ke Daftar) → hash ikut, tanpa menambah riwayat
        modelValue: function (nv) {
            if (this.useHash && nv && this.hashKey() !== nv) {
                window.history.replaceState(null, '', '#' + nv);
            }
        }
    },
    mounted: function () {
        if (!this.useHash) {
            return;
        }
        window.addEventListener('hashchange', this.onHash);
        // buka tab dari hash (reload / tautan langsung)
        var key = this.hashKey();
        if (key && key !== this.modelValue && this.adaKey(key)) {
            this.terapkan(key);
        }
    },
    beforeUnmount: function () {
        window.removeEventListener('hashchange', this.onHash);
        window.removeEventListener('beforeunload', this.onBeforeUnload);
    },
    beforeDestroy: function () {
        this.beforeUnmount();
    }
};
</script>
