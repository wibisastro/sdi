<template>
    <div>
        <b-modal id="modal-history" size="xl" :title="'History (' + items.nama + ')'" v-model="isOpen">
            <table class="table table-bordered">
                <thead>
                  <tr>
                    <th scope="col">Member</th>
                    <th scope="col">Nilai</th>
                    <th scope="col">Date</th>
                  </tr>
                </thead>
                <tbody>
                    <tr v-for="(tr, $index) in list" :key="tr.id">
                        <td>{{ tr.fullname }}</td>
                        <td>{{ tr.nilai }}</td>
                        <td>{{ tr.created_at }}</td>
                    </tr>
                </tbody>
            </table>
        </b-modal>
    </div>
</template>
<script>
module.exports = {
    name: "history",
    props: {
        fields: Array,
        getUrl: String
    },
    data() {
        return {
            isOpen: false,
            list: [],
            items: []
        }
    },
    methods: {
        get: async function(row){  
            this.items = row;

            var payload = {
                cmd: 'getHistory',
                data: row
            };

            await axios.post(this.getUrl, payload)
            .then(response => {
                var data = response.data;
                if(data){
                    this.list = data;
                }

                this.isOpen = true;
            })
            .catch(err => {
                eventBus.$emit('openNotif', err.response.data);
            })
        },
    },
    created: function () {
        eventBus.$on('set-history', this.get);
    },
}
</script>
<style scoped>

</style>