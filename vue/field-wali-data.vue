<template>
    <div>
        <b-card no-body v-b-toggle.opd2 class="cp" style="height: 35px">
            <p>{{ nama }}
                <i :class="collapse"></i>
            </p>
        </b-card>
        <b-collapse id="opd2" class="mt-2" v-show="showCollapse">
            <b-card>
                <div class="card-content">
                    <div class="content">
                        <breadcrumbd path-url="/sdi/opd/breadcrumb" instance="opd2">
                        </breadcrumbd>
                    </div>
                </div>
                <div>
                    <fielddrilldown
                            title="Organisasi Perangkat Daerah"
                            :is-active="true"
                            get-url="/sdi/opd"
                            :columns="['nama']"
                            :dyn-col-name="{col1:'nama',col2:'level_label'}"
                            :recursive="true"
                            :readonly="true"
                            instance="opd2"
                            :item-per-page=100
                            v-model="opd2"
                            :as-filter="asFilter"
                            :auto-collapse-on-level="autoCollapseOnLevel"
                            collapse-id="opd2"
                            :level-end="levelEnd">
                    </fielddrilldown>
                </div>
            </b-card>
        </b-collapse>
    </div>
    </template>

    <script>
        module.exports = {
            name: "field-opd",
            props: {
                modelValue:0,
                asFilter: {
                  type: Boolean,
                  default: false
                },
                autoCollapseOnLevel: {
                  type: Number,
                  default: 4
                },
                levelEnd: {
                  type: String,
                  default: ""
                },
            }, 
            components: {
                'fielddrilldown': httpVueLoader('/sdi/vue/fielddrilldown.vue'),
                'breadcrumbd': httpVueLoader('/components/vue/breadcrumbd.vue'),
            },
            data: function () {
                return {
                    opd2: this.value,
                    getUrl: "/sdi/opd",
                    options: [],
                    proses: false,
                    showCollapse: false,
                    nama: '',
                    id:0
                }
            },
            computed : {
        // kompat v-model Vue 2 (prop `value` -> `modelValue`)
        value: {
            get() { return this.modelValue; },
            set(v) { this.$emit('update:modelValue', v); },
        },
                collapse : function (){
                    if(this.showCollapse == true){
                        return 'float-end fa fa-caret-down';
                    }else{
                        return 'float-end fa fa-caret-up';
                    }
                }
            },
            methods: {
                initialize: function () {
                    if (this.value && this.value > 0)
                    {
                        axios.get(`${this.getUrl}/edit/${this.value}`)
                            .then(response => {
                                if (response.data)
                                {
                                    this.nama = response.data.nama;
                                }
                            })
                            .catch(err => eventBus.$emit('openNotif', err.response.data))
                    }
                }
            },
            created: function () {
                this.initialize();
            },
            watch: {
                value: function(){
                    this.opd2 = this.value;
                },
                opd2: function () {
                    if (typeof this.opd2 === 'object' && this.opd2.hasOwnProperty('id'))
                    {
                        if(this.opd2.level_label === 'eselon2') {
                            let obj = {};
                            this.nama = this.opd2.nama;
                            this.$emit('update:modelValue', this.opd2.id);

                            obj=this.opd2;
                            obj['name'] = 'wali_data_opd_id';
                            eventBus.$emit(`set_chain`, obj);
                        }
                    }
                }
            }
        }
    </script>
    
    <style scoped>
        a:hover {
            color: #03a9f4 !important;
            cursor: pointer !important;
        }
        th.active {
            color: blue;
        }
    </style>
    