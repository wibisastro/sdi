<template>
    <b-badge v-if="(data && data.hasOwnProperty('target_nama')) || (data && data.hasOwnProperty('target_fullname'))" pill
             :variant="tagCloseable ? 'info' : 'warning'"
             v-b-tooltip.hover.right
             :title="setDesc(data)">
        {{setLabel(data.hasOwnProperty('target_nama') ? data['target_nama'] : data['target_fullname'])}} &nbsp;
        <a @click="unSetTag(data['id'],data['source_id'])">
            <i class="remove fa fa-times white"></i>
        </a>
    </b-badge>
</template>

<script>
    module.exports = {
        name: 'bs4tagged',
        props: {
            taggedData: Object,
            tagCloseable: Boolean
        },
        data() {
            return {
                data: this.taggedData
            }
        },
        methods: {
            setDesc: function(data) {
                if(data.hasOwnProperty('target_parent_nama')){
                    var result="(id:" + data['target_id'] + ") " + data['target_parent_nama'] +" - " + data['target_nama'];
                }else if(data.hasOwnProperty('target_nama')){
                    var result="(id:" + data['target_id'] + ") " + data['target_nama'];
                }else{
                    var result="(id:" + data['target_id'] + ") " + data['target_fullname'];
                }
                return result;
            },
            setLabel: function(data) {
                if (data) {
                    var result=data.split(' ');
                    if (result.length > 1) {
                        return result[0]+"...";
                    } else {
                        return result[0];
                    }
                }
            },
            unSetTag: function(data,source_id) {
                eventBus.$emit('unSetTag'+source_id,data);
                // tambahan rijal
                this.data = Object;
            },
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