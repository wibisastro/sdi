<template>
    <div v-if="buttons">
        <template v-if="Array.isArray(buttons)">
            <b-dropdown :variant="variant" class="m-2" :class="float">
                <template #button-content>
                    <i class="fa fa-download"></i>&nbsp; {{ label }}
                </template>
                <template v-for="(btn, i) in buttons">
                    <!-- tautan langsung: b-dropdown-item bv.js mem-prevent klik (rencana §3c) -->
                    <li v-bind:key="i"><a class="dropdown-item" target="_blank" :href="generateLink(btn)">
                        <i class="fa fa-file"></i>&nbsp;{{btn.label}}
                    </a></li>
                </template>
                    
            </b-dropdown>
        </template>
        <template v-else>
            <a class="btn m-2" :class="[float, 'btn-' + variant]" :href="generateLink(buttons)" target="_blank"><i class="fa fa-download"></i>&nbsp;{{buttons.label}}</a>
        </template>
    </div>
</template>
<script>
module.exports = {
    name: "btn-download",
    props: {
        getApp: {
            type: String,
            default: 'sdi'
        },
        getMvc: {
            type: String,
            default: 'dataset'
        },
        buttons: {
            type: [Object, Array],
            default: function() {
                return undefined
            }
        },
        variant: {
            type: String,
            default: 'primary'
        },
        float: {
            type: String, 
            default: 'float-start'
        },
        label: {
            type: String,
            default: 'Download'
        },
    },
    methods: {
        generateLink (btn) {
            let link = `/${this.getApp}/${this.getMvc}/${btn.cmd}`;
            if (btn.hasOwnProperty('id')) {
                link += `/${btn.id}`
            }
            return link;
        }
    }
}
</script>