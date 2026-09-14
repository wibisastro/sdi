<template>
    <div>
        <b-modal id="modal-history-metadata" size="xl" :title="'History Metadata (' + (item.nama || '') + ')'" v-model="isOpen" hide-footer>
            <b-spinner v-if="loading" style="margin-left: 50%;" variant="info" label="Memuat..."></b-spinner>
            <div v-else-if="!list.length" class="text-muted">Belum ada riwayat perubahan yang tercatat untuk data ini.</div>
            <div v-else class="table-responsive">
                <table class="table table-bordered table-sm align-middle">
                    <thead>
                      <tr>
                        <th scope="col" style="width:5%">#</th>
                        <th scope="col" style="width:12%">Waktu</th>
                        <th scope="col" style="width:14%">Oleh</th>
                        <th scope="col" style="width:12%">Aksi</th>
                        <th scope="col">Perubahan</th>
                        <th scope="col" style="width:11%"></th>
                      </tr>
                    </thead>
                    <tbody>
                        <tr v-for="tr in list" :key="tr.id">
                            <td>{{ tr.id }}</td>
                            <td>{{ tr.waktu }}</td>
                            <td>{{ tr.fullname }}</td>
                            <td><span class="badge" :class="badgeClass(tr.aksi)">{{ labelAksi(tr) }}</span></td>
                            <td>
                                <ul v-if="tr.perubahan && tr.perubahan.length" class="mb-0 ps-3">
                                    <li v-for="(p, j) in tr.perubahan" :key="j">
                                        <b>{{ p.label }}</b>:
                                        <span class="text-muted">{{ p.lama || '(kosong)' }}</span>
                                        →
                                        <span>{{ p.baru || '(kosong)' }}</span>
                                    </li>
                                </ul>
                                <span v-else class="text-muted">-</span>
                            </td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                        :disabled="proses || !tr.ada_sesudah"
                                        title="Kembalikan metadata ke kondisi tepat setelah perubahan ini"
                                        @click="pulihkan(tr, 'sesudah')">
                                    <i class="fa fa-recycle"></i> Pulihkan
                                </button>
                            </td>
                        </tr>
                        <tr v-if="awal">
                            <td>-</td>
                            <td>&lt; {{ awal.waktu }}</td>
                            <td colspan="2"><i>Kondisi awal</i></td>
                            <td class="text-muted">Kondisi sebelum perubahan pertama yang tercatat (#{{ awal.id }})</td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-secondary"
                                        :disabled="proses"
                                        title="Kembalikan metadata ke kondisi sebelum perubahan pertama tercatat"
                                        @click="pulihkan(awal, 'sebelum')">
                                    <i class="fa fa-recycle"></i> Pulihkan
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </b-modal>
    </div>
</template>
<script>
// Modal riwayat perubahan metadata (tabel history_metadata) — meniru history.vue di produsendata.
// Dibuka lewat eventBus 'set-history-metadata' (item History di toolbox sdi-tablepack, prop is-history-metadata).
// Backend: lib/HistoryMetadataEndpoints (cmd getHistory / pulihkanHistory) di controller metadata & daftardata.
module.exports = {
    name: "history-metadata",
    props: {
        getUrl: String
    },
    data() {
        return {
            isOpen: false,
            loading: false,
            proses: false,
            list: [],
            item: {}
        }
    },
    computed: {
        // list terurut terbaru dulu -> entri terakhir = tertua; kalau punya snapshot sebelum, tawarkan "kondisi awal"
        awal() {
            if (!this.list.length) return null;
            const tertua = this.list[this.list.length - 1];
            return tertua.ada_sebelum ? tertua : null;
        }
    },
    methods: {
        labelAksi(tr) {
            const peta = { tambah: 'Dibuat', ubah: 'Diubah (form)', webgrid: 'Diubah (webgrid)', pulihkan: 'Dipulihkan' };
            let label = peta[tr.aksi] || tr.aksi;
            if (tr.aksi === 'pulihkan' && tr.pulih_dari_id) label += ' dari #' + tr.pulih_dari_id;
            return label;
        },
        badgeClass(aksi) {
            return { tambah: 'bg-success', ubah: 'bg-primary', webgrid: 'bg-info text-dark', pulihkan: 'bg-warning text-dark' }[aksi] || 'bg-secondary';
        },
        get: async function(row) {
            this.item = row || {};
            this.list = [];
            this.isOpen = true;
            this.loading = true;

            const payload = {
                cmd: 'getHistory',
                data: { id: this.item.id }
            };

            await axios.post(this.getUrl, payload)
            .then(response => {
                const data = response.data;
                if (Array.isArray(data)) {
                    this.list = data;
                } else if (data && data.class) {
                    eventBus.$emit('openNotif', data);
                }
            })
            .catch(err => {
                eventBus.$emit('openNotif', sdiErr(err));
            })
            .finally(() => {
                this.loading = false;
            });
        },
        pulihkan: async function(tr, versi) {
            const target = versi === 'sebelum'
                ? 'kondisi awal (sebelum riwayat #' + tr.id + ')'
                : 'versi riwayat #' + tr.id + ' (' + tr.waktu + ')';
            const msg = 'Metadata "' + (this.item.nama || '') + '" akan dikembalikan ke ' + target + '. Lanjutkan?';
            if (!window.confirm(msg)) return;

            this.proses = true;
            const payload = {
                cmd: 'pulihkanHistory',
                data: { history_id: tr.id, versi: versi }
            };

            await axios.post(this.getUrl, payload)
            .then(response => {
                const data = response.data;
                if (data) {
                    eventBus.$emit('openNotif', data);
                }
                if (data && data.class === 'success') {
                    eventBus.$emit('refreshData');
                    this.get(this.item);
                }
            })
            .catch(err => {
                eventBus.$emit('openNotif', sdiErr(err));
            })
            .finally(() => {
                this.proses = false;
            });
        },
    },
    created: function () {
        eventBus.$on('set-history-metadata', this.get);
    },
}
</script>
<style scoped>

</style>
