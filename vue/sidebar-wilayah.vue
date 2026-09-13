<template>
    <div>
        <div class="main-box" style="background-color: #272d33; color: white;">
            <div class="main-box-body clearfix">
                <div class="form-group">
                    <!-- level kecamatan -->
                    <div v-for="(kec, i) in listSidebar" v-bind:key="i">
                        <input
                            @click="setLayer(kec)"
                            :id="kec.id"
                            style="cursor: pointer; margin-left: 10px;"
                            v-model="checkedKec[kec.nama]"
                            :value="1"
                            :unchecked-value="0"
                            type="checkbox"/>
                        <label style="font-size: 10px; margin-left: 10px;" v-b-toggle="kec.id">
                            {{ kec.label }}
                        </label>
                        <br>
                        <!-- level kelurahan -->
                        <b-collapse :id="kec.id">
                            <div v-for="(kel, x) in kec.detail" v-bind:key="x">
                                <input
                                    @click="setLayer(kel)"
                                    :id="kel.id"
                                    style="cursor: pointer; margin-left: 30px;"
                                    v-model="checkedKel[kel.nama]"
                                    :value="1"
                                    :unchecked-value="0"
                                    type="checkbox"/>
                                <label style="font-size: 8px; margin-left: 5px;">
                                    {{ kel.label }}
                                </label>
                                <br>
                            </div>
                        </b-collapse>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
module.exports  = {
    name: "sidebar-wilayah",
    data: function () {
        return {
            getUrl: 'wilayah',
            listSidebar: [],
            checked: [],
            checkedKec: [],
            checkedKel: []
        }
    },
    mounted: function() {
        this.initMenu();
    },
    methods: {
        initMenu: function () {
            axios.get(`${this.getUrl}/getMenuSidebar`)
                .then(response => {
                    var data = response.data;

                    if(data){
                        this.listSidebar = data;
                    }
                })
                .catch(err => eventBus.$emit('openNotif', err.response.data));
        },
        setLayer: function(detail){
            var checked = null;

            if(detail.level_label == 'kecamatan'){
                checked = this.checkedKec[detail.nama];
            }else{
                checked = this.checkedKel[detail.nama];
            }

            if(checked == undefined){
                checked = false;
            }

            var data = {
                detail: detail,
                checked: checked
            };

            eventBus.$emit('setLayer', data);
        },
    },
    created: function () {
    },
}
</script>