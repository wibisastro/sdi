<template>
    <div>
        <b-modal size="xl" id="modal-upload" :title="headerLabel" v-model="isOpen" hide-footer>
            <div class="row" id="myForm">
                <div class="col-lg-12"><p class="text-center"><b>{{ row.nama }}</b></p></div>
                <div class="col-lg-3">
                    <label>Layers</label>
                    <div v-for="(value, index) in list" v-bind:key="index">
                        <button type="button" class="btn btn-sm btn-info mb-1" v-b-toggle="value.key">{{ value.label }}</button>
                        <b-collapse :id="value.key">
                            <div style="overflow: scroll; height: 300px;">
                                <div v-for="(row, i) in value.detail" v-bind:key="i">
                                    <input
                                        @click="setLayer(value.id, row.filename)"
                                        :id="row.filename"
                                        style="cursor: pointer;"
                                        v-model="checkedLayer[row.filename]"
                                        :value="1"
                                        :unchecked-value="0"
                                        type="checkbox"/>
                                    <label :for="row.filename" style="font-size: 10px; cursor: pointer;">
                                        {{ row.label }}
                                    </label>
                                </div>
                            </div>
                        </b-collapse>
                    </div>
                </div>
                <div class="col-lg-9">
                    <div class="main-box">
                        <div class="map-content"  id="mapss">
                        </div>
                    </div>
                </div>
            </div>
        </b-modal>
    </div>
</template>

<script>
    module.exports  = {
        name: "pop-up-map",
        props: {
            apiKey: String
        },
        data: function () {
            return {
                postUrl: "/sdi/produsendata",
                map: null,
                src: 'https://cloud.gov2.web.id/index.php/s/C6IGLiRyXVOWh6t/download?path=%2FDaftarDataId&files=',
                isOpen: false,
                row: [],
                oldLayers: [],
                list: [],
                mapLayer: [],
                checkedLayer: []
            }
        },
        computed: {
            headerLabel: function() {
                var row = this.row;
                var label = null;

                if(row.wilayah_level){
                    label = row.wilayah_level.toUpperCase() + ' - ' + row.wilayah_nama.toUpperCase();
                }

                return label;
            },
        },
        methods: {
            loader: function() {
                return new google.maps.plugins.loader.Loader({
                    apiKey: window.SDI_PETA_KUNCI_POPUP || window.SDI_PETA_KUNCI
                }).load()
            },
            initialize: function (row) {
                this.row = row.data;

                this.loader().then((google) => {
                    this.map = new google.maps.Map(document.getElementById('mapss'),{
                        center: new google.maps.LatLng(0.199333,115.4501779),
                        zoom: 10,
                        mapTypeId: 'terrain'
                    });
                });

                this.loadMenuLayer(row);
            },
            loadMenuLayer: function(row){
                var payload = {
                    cmd: 'getListMap',
                    data: {
                        id: row.data.id,
                        wilayah_id: row.data.wilayah_id
                    }
                };

                axios.post(this.postUrl, payload)
                    .then(response => {
                        var data = response.data.data;

                        if (data){
                            this.list = data;
                            console.log(this.list);
                        }
                    })
                    .catch(err => eventBus.$emit('openNotif', sdiErr(err)));
                this.isOpen = true;
            },
            setLayer: function(id, filename){
                var checked = this.checkedLayer[filename];

                if(checked == undefined){
                    checked = false;
                }

                if(checked == false){
                    var src = this.src.replace('DaftarDataId', id);
                    if(src){
                        this.loader().then((google) => {
                            this.mapLayer[filename] = new google.maps.KmlLayer({
                                url: src + filename,
                            });

                            if(this.mapLayer[filename]){
                                this.oldLayers.push(filename);
                                this.mapLayer[filename].setMap(this.map);
                            } else {
                                console.log('layer tidak ditemukan');
                            }
                        });
                    }else{
                        const payload = {
                            class: 'danger',
                            callback: 'infoSnackbar',
                            notification: 'File ' + filename + ' tidak ditemukan.'
                        }

                        eventBus.$emit('openNotif', payload);
                    }
                }else{
                    if(this.mapLayer[filename]){
                        this.mapLayer[filename].setMap(null);
                    }
                }
            }
        },
        created: function () {
            eventBus.$on('set-map', this.initialize);
        },
    }
</script>

    <style scoped>

    form > .form-group > label,
    form > .form-group > input,
    form > .form-group > select,
    form > .form-group > textarea  {
        font-size: 14px !important;
    }
        .required {
            color: red;
        }
    
    </style>