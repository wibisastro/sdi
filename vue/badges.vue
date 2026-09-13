<template>
    <div>
        <span v-if="isStatus && isFormStatus" class="badge-large px-2" style="cursor: pointer;" @click="isSetFormStatus(row.id)" 
              :class="getClass"
              :data-test="`badge-status-${row.id}`">
            {{ row[rowKey] }}
        </span>
        <span v-else-if="isStatus" class="badge-large px-2"
              :class="getClass"
              :data-test="`badge-status-${row.id}`">
            {{ row[rowKey] }}
        </span>

        <b-modal id="modal-status" title="Form Status" v-model="isOpenStatus" @ok="submitStatus">
            <form>
                <label>Status</label>
                <b-form-select v-model="status" :options="options"></b-form-select>
            </form>
        </b-modal>
    </div>
</template>

<script>
    module.exports = {
        name: "badges",
        props: {
            row: Object,
            rowKey: String,
            success: {
                type: Array,
                default: function () {
                    return ['approved', 'tayang','Sudah','valid'];
                }
            },
            primary: {
                type: Array,
                default: function () {
                    return ['active','done','review','revised','aktif'];
                }
            },
            warning: {
                type: Array,
                default: function () {
                    return ['pending-edit', 'pending-add', 'pending-remove','advise'];
                }
            },
            danger: {
                type: Array,
                default: function () {
                    return ['suspended', 'cancel','rejected','del','dispute','remove', 'batal','Belum','invalid'];
                }
            },
            normal: {
                type: Array,
                default: function () {
                    return ['suspended'];
                }
            },
            secondary: {
                type: Array,
                default: function () {
                    return ['pending', 'no action', 'tidak_tayang', 'inactive'];
                }
            },
            dark: {
                type: Array,
                default: function () {
                    return ['selesai'];
                }
            },
            asBadges: {
                type: Array,
                default() {
                    return ['bhhk', 'sesma', 'kepala', 'telaah', 'action', 'status']
                }
            },
            isFormStatus: false,
            instance: String,
            postUrl: String,
            parentId: 0
        },
        data: function () {
            return {
                isOpenStatus: false,
                status: this.row.status,
                options: [
                  { value: 'pending', text: 'Pending' },
                  { value: 'valid', text: 'Valid' },
                  { value: 'invalid', text: 'Invalid' }
                ]
            }
        },
        computed: {
            isStatus: function()
            {
                return this.asBadges.includes(this.rowKey);
            },
            getClass: function () {
                if (this.success.includes(this.row[this.rowKey])) {
                    return 'badge bg-success'
                }
                if (this.warning.includes(this.row[this.rowKey])) {
                    return 'badge bg-warning'
                }
                if (this.danger.includes(this.row[this.rowKey])) {
                    return 'badge bg-danger'
                }
                if (this.normal.includes(this.row[this.rowKey])) {
                    return 'badge badge-default'
                }
                if (this.primary.includes(this.row[this.rowKey])) {
                    return 'badge bg-primary'
                }
                if (this.secondary.includes(this.row[this.rowKey])) {
                    return 'badge bg-secondary'
                }
                if (this.dark.includes(this.row[this.rowKey])) {
                    return 'badge bg-dark'
                }
            }
        },
        methods: {
            isSetFormStatus: function(id){
                this.isOpenStatus = true;
                console.log(this.parentId);
            },
            submitStatus: function(){
                var payload = {
                    cmd: 'saveStatus',
                    data: {
                        id: this.row.id,
                        status: this.status
                    }
                };

                axios.post(this.postUrl, payload)
                .then(response => {
                    var data = response.data;

                    if (data && data.hasOwnProperty('class') && data.class === 'success') {
                        eventBus.$emit('openNotif', data);
                        eventBus.$emit(`refreshData${this.instance}`, this.parentId);
                    } else {
                        console.log(data);
                    }
                })
                .catch(e => {
                  e.response.hasOwnProperty('data') ? eventBus.$emit('openNotif', e.response.data) : console.log(e);
                })
            }
        }
    }
</script>

<style scoped>

</style>