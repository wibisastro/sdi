<template>
    <nav class="sdi-crumbs mb-2" v-if="isActive && pathData.length" data-test="breadcrumb-box" aria-label="Jalur data">
        <i class="bi bi-diagram-3 sdi-crumbs-icon"></i>
        <template v-for="(path, index) in pathData" :key="index + 1">
            <i v-if="index > 0" class="bi bi-chevron-right sdi-crumbs-sep"></i>
            <a href="#" class="sdi-crumbs-item" :class="{ active: index === pathData.length - 1 }"
               :title="setLevel(path['level_label'])" @click.prevent="getBack(path['id'])">
                <span class="sdi-crumbs-lvl" v-if="path['level_label']">{{ setLevel(path['level_label']) }}</span>{{ path['caption'] }}
            </a>
        </template>
    </nav>
</template>

<script>

module.exports = {
    name: "ren-breadcrumb",
    components: {
        'drillup': httpVueLoader('/sdi/vue/drillup.vue'),
    },
    props: {
        pathUrl: String,
        isHorizontal: Boolean,
        isActive: Boolean,
        instance: {
            type: String,
            default: ""
        },
        urlListener: String
    },
    data() {
        return {
            pathData: [],
            isMyActive: false,
            onInstance: ""
        }
    },
    methods: {
        setLevel: function (data) {
            if (!data) { return ''; }
            return String(data).split('_').map(function (w) {
                return w ? w.charAt(0).toUpperCase() + w.slice(1).toLowerCase() : w;
            }).join(' ');
        },
        loadData: function (data) {
            if (data) {
                this.pathData = Array.from(Object.keys(data), k => data[k]);
                // console.log(this.pathData[this.pathData.length-1])
                if(this.pathData.length >=2) {
                    // eventBus.$emit('drillup',this.pathData[this.pathData.length-2]);
                }
                eventBus.$emit('lastLevel',this.pathData[this.pathData.length-1]);
            }
            this.isMyActive = this.pathData.length > 0;
        },
        getData: function (id) {
            let url;
            if (id) { url = this.pathUrl + '/' + id }
            else { url = this.pathUrl }

            let printUrl;
            let linger = url.indexOf('-1');
            let reset = url.indexOf('-2');

            if (linger > 0 || reset > 0)
            {
                printUrl = 'Invalid';
            } else {
                printUrl = url.replace(this.instance + '/', '');
            }

            eventBus.$emit('printUrl' + this.urlListener, printUrl);
            axios.get(url)
                .then(response => this.loadData(response.data))
                .catch(error => this.onGetDataFail(sdiErr(error)));
        },
        onGetDataFail: function (data) {
            eventBus.$emit('openNotif', data);
        },
        getBack: function (data) {
            if (this.instance) {
                eventBus.$emit('setInstance', this.instance);
                eventBus.$emit('setGetUrl', this.instance);
            }
            if (data == 0) { data = -2; }
            // if (lvl == 0) {
            eventBus.$emit('getChildren' + this.instance, data);
            // }
            // else {
            //     eventBus.$emit('getChildren' + lvl, data);
            // }

            this.getData(data);
        },
        activeInstance: function (data) {
            this.onInstance = data;
        }
    },
    created: function () {
        if(this.instance) {
            this.getData(-1);
        } else {
            this.getData();
        }

        if (!this.instance) {
            eventBus.$on('refreshPath', this.getData);
            eventBus.$on('refreshPathkuesioner_pelayanan', this.getData);
            eventBus.$on('refreshPathkuesioner_pertanyaan', this.getData);
        } else {
            eventBus.$on('refreshPath' + this.instance, this.getData)
        }

        eventBus.$on('onInstance', this.activeInstance);
    }
}
</script>

<style scoped>
/* gaya .sdi-crumbs ada di css/sdi.css (bersama sdi-konteks.vue); tampilan tabel vertikal legacy diganti horizontal */
</style>
