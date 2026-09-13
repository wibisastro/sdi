<template>
<div>
    <b-badge v-for="(item, i) in data" pill
             variant="info" class="me-1"
             v-b-tooltip.hover.right
             :title="setDesc(item)" v-bind:key="i">
        {{setLabel(item)}}
    </b-badge>
</div>

</template>

<script>
    module.exports = {
        name: 'column-pelaksana',
        props: {
            item: Object,
            closeable: Boolean,
            getUrl: String
        },
        data() {
            return {
                data: []
            }
        },
        methods: {
            initialize() {
                axios.get(`${this.getUrl}/pelaksana/${this.item.id}`)
                .then(res => {
                    this.data = Array.from(res.data);
                })
                .catch(e => {console.log(e)})
            },
            setDesc: function(data) {
               if (data) {
                //    data = "Tagger: "+ data.unit_nama;
                   data = data.unit_nama + ' di tagging oleh ' + data.tagger_nama;
               }
                return data;
            },
            setLabel: function(data) {
                // if (data) {
                //     var result=data.split(' ');
                //     if (result.length > 1) {
                //         return result[0]+"...";
                //     } else {
                //         return result[0];
                //     }
                // }
                return data.unit_portal + ' oleh ' + data.tagger_portal
            },
            unSetTag: function(data,source_id) {
                eventBus.$emit('unSetTag'+source_id,data);
                // tambahan rijal
                this.data = Object;
            },
        },
        created() {
            this.initialize()
        }
    }
</script>
<style>
    .rounded-pill {
        /*padding-right: .6em;*/
        /*padding-left: .6em;*/
        border-radius: 10rem;
    }

    /* adapted from http://maxwells.github.io/bootstrap-tags.html */
    .tag {
        font-size: 14px;
        padding: .3em .4em .4em;
        margin: 0 .1em;
    }
    .tag a {
        color: #bbb;
        cursor: pointer;
        opacity: 0.6;
    }
    .tag a:hover {
        opacity: 1.0
    }
    .tag .remove {
        vertical-align: bottom;
        top: 0;
    }
    .tag a {
        margin: 0 0 0 .3em;
    }
    .tag a .white {
        color: #fff;
        margin-bottom: 2px;
    }
    i:hover {
        cursor : pointer;
    }
</style>