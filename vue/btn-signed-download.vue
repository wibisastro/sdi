<template>
    <div v-if="Array.isArray(signed)">
        <b-dropdown size="sm" class="m-2" variant="success" v-if="signed.length > 1">
            <template #button-content>
                <i class="fa fa-download"></i> eSign
            </template>

            <template v-for="(obj, obji) in signed">
                <b-dropdown-item v-bind:key="obji" target="_blank" :href="obj.link" v-if="obj.available">
                    <i class="fa" :class="obj.hasOwnProperty('icon') ? `${obj.icon}` : 'fa-download'"></i> {{obj.label}}
                </b-dropdown-item>
            </template>
        </b-dropdown>
        <template v-else>
            <b-badge v-if="signed.length && signed[0].available" :href="signed[0].link" class="pointer mt-1 mb-1" target="_blank" variant="success" title="Download berkas eSigned">
                <i class="fa fa-download"></i> {{signed[0].label}}
            </b-badge>
        </template>
    </div>
    <div v-else>
        <b-badge v-if="signed.available" :href="signed.link" class="pointer mt-1 mb-1" target="_blank" variant="success" title="Download berkas eSigned">
            <i class="fa fa-download"></i> eSign
        </b-badge>
    </div>
</template>

<script>
    module.exports = {
        name: 'btn-signed-download',
        props: {
            item: Object,
            getUrl: String,
            getCmd: {
                type: String,
                default: 'is_signed_available'
            }
        },
        data() {
            return {
                signed: {
                    available: false,
                    link: ''
                }
            }
        },
        methods: {
            initialize() {
                axios.get(`${this.getUrl}/${this.getCmd}/${this.item.id}`)
                .then(res => {
                    if (res) {
                        if (res.hasOwnProperty('data')) {
                            if (res.data.hasOwnProperty('class')) {
                                eventBus.$emit('openNotif', res.data);
                            } else {
                                this.signed = res.data
                            }
                        }
                    }
                })
                .catch(e => {console.log(e)})
            },
            redir(evt) {
                evt.preventDefault();
                window.location.href = `${this.signed.link}`
            }
        },
        mounted() {
            this.initialize();
        }
    }
</script>
<style>
    .pointer {
        cursor : pointer;
    }
</style>