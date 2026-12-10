<template>
    <div>

    </div>
</template>

<script>
module.exports  = {
    name: "spatial-map",
    data: function () {
        return {
            src: 'https://sdi.kukarkab.go.id/sdi/apispatial/',
            map: null,
            wilayahId: 64248,
            layersWilayah: [],
            layersStunting: [],
            layersPuskesmas: [],
            oldNameLayersWilayah: [],
            oldNameLayersStunting: [],
        }
    },
    methods: {
        loader: function() {
            return new google.maps.plugins.loader.Loader({
                apiKey: window.SDI_PETA_KUNCI
            }).load()
        },
        initialize: function(){
            const wilayah_level = 'kabupaten';
            const filename = `${wilayah_level}.kml`;

            this.loader().then((google) => {
                this.map = new google.maps.Map(document.getElementById('maps'),{
                    center: new google.maps.LatLng(0.199333,115.4501779),
                    zoom: 10,
                    mapTypeId: 'terrain'
                });

                this.layersWilayah[wilayah_level] = new google.maps.KmlLayer({
                    url: `${this.src}getMap?filename=${filename}`
                });

                if(this.layersWilayah[wilayah_level]){
                    this.layersWilayah[wilayah_level].setMap(this.map);
                }
                console.log(this.layersWilayah);
            });
            // return;
            // this.map = new google.maps.Map(document.getElementById('maps'),{
            //     center: new google.maps.LatLng(0.199333,115.4501779),
            //     zoom: 10,
            //     mapTypeId: 'terrain'
            // });

            // var nama = 'kabupaten';
            // var filename = 'kabupaten.kml';

            // this.layersWilayah[nama] = new google.maps.KmlLayer({
            //     url: this.src + 'getMap?filename='+filename,
            // });

            // if(this.layersWilayah[nama]){
            //     this.layersWilayah[nama].setMap(this.map);
            // }
            // console.log(this.layersWilayah);

            // var params = {
            //     cmd: 'getMap',
            //     data: {
            //         filename: filename
            //     }
            // };
            // axios.post('apispatial', params)
            //     .then(response => {
            //         var data = response.data;

            //         if(data){
            //             // data.forEach((value, key) => {
            //             //     this.getLayerStunting(value['color'], value['nama']);
            //             // });
            //         }
            //     })
            //     .catch(e => {
            //         console.log(e);
            //     })

            
        },
        setLayer: function(data){
            var parent = data['parent'];
            var detail = data['detail'];
            var checked = data['checked'];

            var id = parent['id']
            var nama = detail['nama'];

            if(parent['nama'] == 'stunting'){
                if(this.oldNameLayersWilayah){
                    this.oldNameLayersWilayah.forEach((value, key) => {
                        var nama = value;
                        if(this.layersWilayah[nama]){
                            this.layersWilayah[nama].setMap(null);
                        }
                    });
                }

                if(this.oldNameLayersStunting){
                    this.oldNameLayersStunting.forEach((value, key) => {
                        var nama = value;
                        if(this.layersStunting[nama]){
                            this.layersStunting[nama].setMap(null);
                        }
                    });
                }

                this.setLayerStunting(parent, detail);
            }else if(parent['nama'] == 'puskesmas'){
                if(checked == false){
                    this.setLayerPuskesmas(parent, detail);
                }else{
                    var nama = detail.nama;
                    if(this.layersPuskesmas[nama]){
                        this.layersPuskesmas[nama].setMap(null);
                    }
                }
            }else{
                this.wilayahId = detail['id'];

                if(checked == false){
                    var filename = detail['filename'];
                    if(filename){
                        this.loader().then((google) => {
                            this.layersWilayah[nama] = new google.maps.KmlLayer({
                                url: this.src + 'getMap?filename='+filename,
                            });

                            if(this.layersWilayah[nama]){
                                this.oldNameLayersWilayah.push(nama);
                                this.layersWilayah[nama].setMap(this.map);
                            }
                        });
                        console.log(this.layersWilayah);
                    }else{
                        const payload = {
                            class: 'danger',
                            callback: 'infoSnackbar',
                            notification: 'Wilayah ' + nama + ' tidak ditemukan.'
                        }

                        eventBus.$emit('openNotif', payload);
                    }
                }else{
                    if(this.layersWilayah[nama]){
                        this.layersWilayah[nama].setMap(null);
                    }
                }
            }
        },
        setLayerStunting: function(parent, detail){
            var params = {
                cmd: 'getListStunting',
                data: {
                    wilayah_id: this.wilayahId,
                    color: parent.color,
                    detail: detail.detail
                }
            };
            axios.post('spatial', params)
                .then(response => {
                    var data = response.data;

                    if(data){
                        data.forEach((value, key) => {
                            this.getLayerStunting(value['color'], value['nama']);
                        });
                    }
                })
                .catch(e => {
                    console.log(e);
                })
        },
        getLayerStunting: function(color, nama){
            this.loader().then((google) => {
                this.layersStunting[nama] = new google.maps.KmlLayer({
                    url: this.src + 'getLayerStunting?nama='+nama+'&&'+'color='+color
                });

                if(this.layersStunting[nama]){
                    this.oldNameLayersStunting.push(nama);
                    this.layersStunting[nama].setMap(this.map);
                }
            });
        },
        setLayerPuskesmas: function(parent, detail){
            var id = parent.id;
            var nama = detail.nama;
            var filename = detail.filename;

            this.layersPuskesmas[nama] = new google.maps.KmlLayer({
                url: this.src + 'getLayerPuskesmas?id='+id+'&&'+'filename='+filename
            });

            if(this.layersPuskesmas[nama]){
                this.layersPuskesmas[nama].setMap(this.map);
            }
        },
    },
    created: function () {
        // this.initialize();
        eventBus.$on('setLayer', this.setLayer);
    },
    mounted: function() {
        this.initialize();
    }
}
</script>