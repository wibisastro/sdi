<template>
    <nav aria-label="Item per Page" class="d-inline-block">
        <!-- Dropup (Cube dropdowns#3 "Default Dropup"): kontrol ada di bawah tabel,
             jadi menu dibuka ke atas supaya tidak terpotong tepi bawah layar. #11233 -->
        <div class="btn-group dropup">
            <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle"
                    data-bs-toggle="dropdown" aria-expanded="false"
                    :data-test="`itemperpage${'-' + instance}`">
                {{ selected }} / halaman
            </button>
            <ul class="dropdown-menu">
                <li v-for="val in interval" :key="val">
                    <a class="dropdown-item" href="#"
                       :class="{ active: val === selected }"
                       @click.prevent="setItemPerPage(val)">{{ val }}</a>
                </li>
            </ul>
        </div>
    </nav>
</template>

<script>
module.exports =  {
    name: "ren-itemperpage",
    props: {
        interval: Array,
        currentPage: Number,
        instance: {
            type: String,
            default: ''
        }
    },
    data: function () {
        return {
            selected: 0
        }
    },
    methods: {
        setItemPerPage: function (val) {
            this.selected = val;
            eventBus.$emit(`setItemPerPage${this.instance}`, this.selected);
            eventBus.$emit('setCurrentPage', 1);
            eventBus.$emit('changepage', 1);
        }
    },
    created: function () {
        this.selected = this.interval[0];
    }
}
</script>
