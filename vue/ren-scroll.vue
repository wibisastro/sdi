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
            <!-- Tanda step dibagi rata sepanjang track. px-2 = setengah lebar thumb (1rem),
                 jadi tiap tanda sejajar titik henti thumb. Lewat maxTicks tanda disembunyikan. -->
            <div class="d-flex justify-content-between px-2" aria-hidden="true" v-if="scrolls <= maxTicks">
                <span v-for="n in scrolls" :key="n" class="rounded-pill"
                      :class="n === scroll ? 'bg-primary' : 'bg-secondary-subtle'"
                      style="width: 2px; height: 6px"></span>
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
          default: 50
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
            this.scrolls=data;
        },
        setScroll() {
            eventBus.$emit(`scroll${this.instance}`, this.scroll);
        },
    },
    created: function () {
        eventBus.$on('setScroll' , this.setScrolls);
    }
}
</script>
<style></style>
