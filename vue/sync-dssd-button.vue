<template>
    <button :disabled="loading" class="btn btn-primary" @click="sync">{{ buttonText }}</button>
</template>
<script>
module.exports = {
    name: "sync-dssd-button",
    props: {
        getUrl: String
    },
    data() {
        return {
            loading: false
        }
    },
    computed: {
        buttonText() {
            return this.loading ? "Syncing..." : "Sync Now";
        }
    },
    methods: {
        sync: function () {
            this.loading = true;

            axios.get(this.getUrl)
                .then(response => {
                    eventBus.$emit('openNotif', {
                        class: 'success',
                        callback: 'infoSnackbar',
                        notification: response.data?.message
                    });
                   
                    this.loading = false;
                })
                .catch(err => {
                    eventBus.$emit('openNotif', {
                        class: 'success',
                        callback: 'infoSnackbar',
                        notification: err.response.data?.message
                    });
                    this.loading = false;
                });
        }
    }
}
</script>