<template>
    <div>
        <template v-if="items">
            <template v-for="(row, i) in items">
                <b-badge pill v-bind:key="i" :variant="getVariant(row.review)" class="me-1"
                    v-b-tooltip.hover.right
                    :title="setDesc(row)">
                {{setLabel(row)}}
                </b-badge>
                <br>
            </template>
        </template>
    </div>
</template>
<script>
module.exports = {
    name: "column-telaah",
    props: {
        items: Array,
    },
    data() {
        return {
            isOpen: false,
            loading: true
        }
    },
    methods: {
        setDesc: function(data) {
            let result = 'undefined key';
            if(data.hasOwnProperty('opd')) {
                result = data.opd;
            }
            return result;
        },
        setLabel: function(data) {
            if (data) {
                let result = ['undefined key'];
                if (data.hasOwnProperty('label')) {
                    result = data.label.toUpperCase();
                }
                return result;
            }
        },
        getVariant: function (review) {
            var variant = 'secondary';
            if(review == 'rejected'){
                variant = 'danger';
            }else if(review == 'advise'){
                variant = 'warning';
            }else if(review == 'approved'){
                variant = 'success'
            }

            return variant;
        },
    },
}
</script>
<style scoped>

</style>