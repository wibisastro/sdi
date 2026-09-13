<template>

    <div class="form-group float-start no-bottom search" v-if="isActive">
        <b-overlay :show="loading" v-bind:key="`overlay-ren-search-${instance}`">
            <b-input-group>
                <!-- <template #prepend v-if="isMethod">
                <b-dropdown :text="method === 'local' ? 'Browser' : 'Live'" variant="primary">
                    <b-dropdown-item @click="setMethod('local')">
                        <i class="fa fa-check" v-if="method === 'local'"></i> Browser
                    </b-dropdown-item>
                    <b-dropdown-item @click="setMethod('live')">
                        <i class="fa fa-check" v-if="method === 'live'"></i> Live
                    </b-dropdown-item>
                </b-dropdown>
                </template> -->

                <b-form-input type="search"  placeholder="Search..." v-model="searchQuery" debounce="1000"></b-form-input>
            </b-input-group>
                
            <i class="fa fa-search search-icon"></i>
        </b-overlay>
    </div>
</template>

<script>
    module.exports = {
        name: 'ren-search',
        props: {
            isMethod: {
                type: Boolean,
                default: false
            },
            instance: {
                type: String,
                default: ''
            },
            isActive: Boolean,
            postUrl: String,
            postCmd: {
                type: String,
                default: 'search'
            },
            fields: {
                type: Array,
                default () {
                    return ['nama']
                }
            }
        },
        methods: {
            setQuery: function () {
                if (this.isMethod) {
                    this.setFilter();
                } else {
                    eventBus.$emit('searchQuery' + this.instance, this.searchQuery);
                }
            },
            setMethod (method) {
                this.method = method;
            },
            setFilter () {
                this.loading = true;
                    axios.post(this.postUrl, {
                        cmd: this.postCmd,
                        data: {
                            q: this.searchQuery,
                            fields: this.fields,
                            instance: this.instance
                        }
                    })
                        .then(res => {
                            if (res) {
                                if (res.hasOwnProperty('data')) {
                                    if (res.data.hasOwnProperty('class')) {
                                        if (res.data.class === 'success') {
                                            eventBus.$emit(`refreshData${this.instance}`, -1)
                                        }
                                    }
                                }
                            }
                            this.loading = false;
                        })
                        .catch(e => {
                            console.log(e);
                            this.loading = false
                        })
            }
        },
        data: function () {
            return {
                loading: false,
                method: 'local',
                searchQuery: '',
            };
        },
        watch: {
            searchQuery (nv) {
                this.setQuery()
            },
            method (nv) {
                this.setQuery();
            }
        }
    }
</script>