<template>
    <div>

    </div>
</template>

<script>
module.exports  = {
    name: "map-wilayah",
    data: function () {
        return {
//            src: 'https://sdi.kukarkab.go.id/sdi/wilayah/',
            src: 'https://cloud.gov2.web.id/index.php/s/R3TmnNKG9pBU8Dz/download?path=%2F&files=',
            map: null,
            wilayahId: 64248,
            layersWilayah: [],
            oldNameLayersWilayah: [],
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

                // this.layersWilayah[wilayah_level] = new google.maps.KmlLayer({
                //     url: `${this.src}getMap?filename=${filename}`
                // });

                // if(this.layersWilayah[wilayah_level]){
                //     this.layersWilayah[wilayah_level].setMap(this.map);
                // }
            });
        },
        
        setLayer: function(data){
            var detail = data['detail'];
            var checked = data['checked'];

            var nama = detail['nama'];
            var label = detail['label'];
            if(checked == false){
                var filename = detail['filename'];

                if(filename){
                    this.loader().then((google) => {
                        this.layersWilayah[nama] = new google.maps.KmlLayer({
//                            url: this.src + 'getMap?filename='+filename,
                            url: this.src + filename,
                        });
                        if(this.layersWilayah[nama]){
                            this.oldNameLayersWilayah.push(nama);
                            this.layersWilayah[nama].setMap(this.map);
                        } else {
                        console.log('gagal');
                        }
                    });
                }else{
                    const payload = {
                        class: 'danger',
                        callback: 'infoSnackbar',
                        notification: 'Wilayah ' + label + ' tidak ditemukan.'
                    }

                    eventBus.$emit('openNotif', payload);
                }
                
                
            }else{
                if(this.layersWilayah[nama]){
                    this.layersWilayah[nama].setMap(null);
                }
            }
        },
    },
    created: function () {
        eventBus.$on('setLayer', this.setLayer);
    },
    mounted: function() {
        this.initialize();
    }
}
</script>