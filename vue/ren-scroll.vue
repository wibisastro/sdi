<template>
    <!-- Range + output (Cube range#5 "Output Value"). Badge berubah selama digeser (input);
         request /table/{scroll} baru dikirim saat slider dilepas (change).
         flex-grow-1: slider mengisi semua ruang kosong footer tabel. #11233 -->
    <div class="d-flex align-items-center gap-2 flex-grow-1" style="min-width: 10rem"
         :class="position" v-if="scrolls > 1 && isActive">
        <label class="form-label mb-0 text-nowrap small" :for="inputId">Scroll</label>
        <div class="flex-grow-1">
            <input type="range" class="form-range d-block" min="1" :max="scrolls" step="1"
                   :id="inputId" v-model.number="scroll"
                   :title="`Scroll ${scroll} dari ${scrolls}`"
                   @change="setScroll()"
                   :data-test="`scroll${'-' + instance}`">
            <!-- Angka step di bawah track, tiap angka berpusat di titik henti thumb:
                 left = (n-1)/(scrolls-1), mx-2 = setengah lebar thumb (1rem).
                 Lewat maxTicks angka disembunyikan supaya tidak bertumpuk. -->
            <div class="position-relative mx-2 small lh-1 text-body-secondary" style="height: 1em"
                 aria-hidden="true" v-if="scrolls <= maxTicks">
                <span v-for="n in scrolls" :key="n" class="position-absolute translate-middle-x"
                      :class="{ 'text-primary fw-bold': n === scroll }"
                      :style="{ left: ((n - 1) / (scrolls - 1) * 100) + '%' }">{{ n }}</span>
            </div>
        </div>
        <output :for="inputId" class="badge bg-primary-subtle text-primary text-nowrap">{{ label }}</output>
    </div>
</template>
<script>
module.exports = {
    name: 'ren-scroll',
    props: {
        isActive :Boolean,
        scrollInterval: Number,
        instance: {
            type: String,
            default: ''
        },
        position: {
          type: String,
          default: ''
        },
        maxTicks: {
          type: Number,
          default: 20
        }
    },
    data: function () {
        return {
            scroll:1,
            scrolls: 0
        }
    },
    computed: {
        inputId: function () {
            return `gov2scroll${this.instance ? '-' + this.instance : ''}`;
        },
        label: function () {
            // Tanpa scrollInterval tidak tahu rentang data; tampilkan posisi saja.
            if (!this.scrollInterval) { return `${this.scroll} / ${this.scrolls}`; }
            let first = (this.scroll - 1) * this.scrollInterval + 1;
            let last = this.scroll * this.scrollInterval;
            return `${first}–${last}`;
        }
    },
    methods: {
        setScrolls(data) {
            this.scrolls = parseInt(data) || 0;
            // Jumlah scroll mengecil (filter/search): posisi tidak boleh melewati max.
            if (this.scroll > this.scrolls) { this.scroll = 1; }
        },
        setScroll() {
            eventBus.$emit(`scroll${this.instance}`, this.scroll);
        },
        syncScroll(data) {
            // Posisi slider mengikuti scroll yang benar-benar dimuat tablepack.
            this.scroll = parseInt(data) || 1;
        },
    },
    created: function () {
        // Per instance (dulu 'setScroll' global): beberapa tabel dalam satu halaman
        // tidak lagi saling menimpa jumlah scroll. Pagination mengirim setScroll{instance}.
        eventBus.$on(`setScroll${this.instance}`, this.setScrolls);
        eventBus.$on(`pageScroll${this.instance}`, this.syncScroll);
    }
}
</script>
<style></style>
