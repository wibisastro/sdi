<template>
    <div>
        <b-spinner small v-if="loading"></b-spinner>
        <button :disabled="loading" class="btn btn-primary" @click="initialize()">Fix DB Data</button>
    </div>
</template>

<script>
    module.exports = {
        name: "fix-db-data",
        data: function () {
            return {
                getUrl: "/sdi/fix_db_data",
                loading: false
            }
        },
        methods: {
            initialize: function () {
                this.loading = true;
                axios.get(`${this.getUrl}/fixDbData`)
                    .then(response => {
                        if (response.data) {
                            eventBus.$emit('openNotif', response.data);
                            this.loading=false;
                        }
                    })
                    .catch(err => {
                        eventBus.$emit('openNotif', err.response.data)
                        this.loading = false;
                    })
            }
        },
    }
</script>

<style scoped>

</style>
