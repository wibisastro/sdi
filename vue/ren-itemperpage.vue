<template>
    <nav aria-label="Item per Page">
        <div class="float-start d-flex align-items-center">
            Per Page: &nbsp;
            <select class="form-control"
                    v-model="itemPerPage[0]"
                    @change="setItemPerPage" :data-test="`itemperpage${'-' + instance}`">
                <option v-for="item in interval"
                        :value="item">{{ item }}
                </option>
            </select>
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
        let data = {'itemPerPage': [`itemPerPage${this.instance}`]};
        data.itemPerPage[0] = 0;
        return data;
    },
    methods: {
        setItemPerPage: function () {
            eventBus.$emit(`setItemPerPage${this.instance}`, this.itemPerPage[0]);
            eventBus.$emit('setCurrentPage', 1);
            eventBus.$emit('changepage', 1);
        }
    },
    created: function () {
        this.itemPerPage[0] = this.interval[0];
    }
}

</script>