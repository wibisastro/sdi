<template>
    <div class="bg-black" id="index-banner"
        :style="`background-image: url(https://sdi.gov2.web.id/sdi/css/${banner}) !important;
        background-position: ${bgPosition};`">
        <div class="row selamat">
            <p class="align-middle">
                <span class="judul">
                    <!-- <span>Selamat Datang di</span> -->
                    <span class="krisna2020"><strong> {{ name }}</strong></span>
                </span>
                <br>
                <span style="font-size: 14px;">{{ organization }}</span>
                <!-- <span class="desc"><strong>{{ subTitle }}</strong></span> -->
                <!-- <span class="desc"><strong>{{ organization }}</strong></span> -->
            </p>
        </div>
        <div class="row logo-container" v-if="logo" :style="distanceLogo">
            <img class="img-fluid img-right" :style="`${sizeLogo}`" alt="" :src="`https://sdi.gov2.web.id/sdi/css/` + logo"/>
        </div>
    </div>
</template>
<script>
module.exports = {
    name: "index-banner",
    props: {
        bgImg: {
            type: String,
            default: 'https://sdi.gov2.web.id/sdi/css/kukar-banner.jpg'
        },
        // bgPosition: {
        //     type: String,
        //     default: '100% 50%'
        // },
        pageTitle: String,
        subTitle: String,
        portalNama: String,
        year: {
            type: String,
            default: new Date().getFullYear().toString()
        },
        isActive: {
            type: Boolean,
            default: true
        }
    },
    data: function() {
		return {
            logo: null,
            sizeLogo: null,
            banner: null,
            name: null,
            organization: null,
            distanceLogo: null,
            bgPosition: null
        }
    },
    methods: {
        getTemplate: function(){
		var url = '/sdi/index/getTemplate';

		axios.get(url)
		.then(response => {
			var data = response.data;
			if (data) {
                this.banner = data.banner;
                this.logo = data.logo;
                this.sizeLogo = data.sizeLogo;
                this.name = data.name;
                this.organization = data.organization;
                this.distanceLogo = data.distanceLogo ?? 'width: 70%';
                this.bgPosition = data.bgPosition ?? '100% 50%';
			}
		})
		.catch(err => eventBus.$emit('openNotif', err.response.data));
	}
    },
    created() {
		this.getTemplate();
    }
}
</script>
<style scoped>
    .img-container {
        display: flex;
        justify-content: flex-end;
        align-items: center; /* Menyesuaikan gambar dengan teks jika diperlukan */
    }
    .img-container img {
        max-width: 100%;
        height: auto;
    }
</style>