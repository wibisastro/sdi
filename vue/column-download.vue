<template>
    <b-badge :href="redirect()" target="_blank" v-if="item" title="Download" variant="secondary">
        <i class="fa fa-download"></i>
    </b-badge>
</template>
<script>
module.exports = {
    name: "column-download",
    props: {
        getUrl: String,
        item: Object,
        instance: String
    },
    methods: {
        redirect() {
            let url = this.getUrl + '/download';
            if (this.item) {
                if (this.item.hasOwnProperty('path')) {
                    const query = this.encodeQueryData({file: this.item.path});

                    url = url + '?' + query;

                } else {
                    console.log(`Object ${this.item.id} doesn't have 'path' property`)
                }
            } else {
                console.log(`Object ${this.item} cannot be processed for download column`);
            }
            return url;
        },
        encodeQueryData(data) {
            const ret = [];
            for (let d in data)
                ret.push(encodeURIComponent(d) + '=' + encodeURIComponent(data[d]));
            return ret.join('&');
        }
    }
}
</script>