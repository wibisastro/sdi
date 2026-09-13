<template>

<div v-if="items.length"> 
    <template v-for="(item, i) in items">
        <b-badge pill v-bind:key="i" variant="danger" class="me-1"
             v-b-tooltip.hover.right
             :title="setDesc(item)">
        {{setLabel(item)}}
        </b-badge>
    </template>
</div>
    
</template>
<script>
module.exports = {
    name: "column-rejected",
    props: {
        getUrl: String,
        item: Object,
        instance: String
    },
    methods: {
        initialize() {
            const url = `${this.getUrl}/rejected/${this.item.id}`
            axios.get(url)
            .catch(e => console.log(e))
            .then(res => {
                if (res.hasOwnProperty('data')) {
                    if (res.data.hasOwnProperty('class')) {
                        this.openNotif(res.data);
                    } else {
                        this.items = Array.from(res.data);
                    }
                }
            })
        },
        openNotif(data) {
            eventBus.$emit('openNotif', data);
        },
        setDesc: function(data) {
            let result = 'undefined key';
                if(data.hasOwnProperty('label')) {
                    result ="(id:" + data.id + ") " + data.label;
                }
                return result;
            },
        setLabel: function(data) {
            if (data) {
                let result = ['undefined key'];
                // if (data.hasOwnProperty('label')) {
                if (data.hasOwnProperty('portal')) {
                    result = data.portal.toUpperCase();
                }
                // if (result.length > 1) {
                //     return result[0] + "...";
                // } else {
                //     return result[0];
                // }
                return result;
            }
        },
    },
    created() {
        this.initialize();
        eventBus.$on(`refreshData${this.instance}`, this.initialize);
    },
    data() {
        return {
            items: []
        }
    }
}
</script>
<style scoped>

</style>