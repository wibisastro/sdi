<template>
  <div>
        <div class="d-flex flex-column align-items-center mt-4">
            <!-- Card input total -->
            <div class="card shadow-sm rounded p-3 mb-4" style="max-width: 300px; width: 100%;">
                <h6 class="card-title mb-3 text-center">Input Total</h6>

                <div class="mb-3">
                    <label class="form-label">Total</label>
                    <input type="number" v-model="total" class="form-control" placeholder="Masukkan total">
                </div>

                <div class="d-flex justify-content-center">
                    <button class="btn btn-primary btn-sm" :disabled="loading" @click="submit">
                    {{ loading ? 'Loading...' : 'Submit' }}
                    </button>
                </div>
            </div>
        </div>
        <div class="content-wrapper mt-3" v-if="qrString">
            <section class="content">
                <div class="container">
                    <div class="row justify-content-center">
                        <div class="col-lg-8 col-md-10 col-sm-12 mx-auto">
                            <div class="card">
                                <div class="card-body">
                                    <form action="#" role="form">
                                        <div class="row">
                                            <div class="col-12 mt-3 text-center">
                                                <h4><b>RINGKASAN PEMBAYARAN</b></h4>
                                                <br>
                                                <p>
                                                    <b>INVOICE</b><br>
                                                    -
                                                </p>
                                                <p>
                                                    <b>STATUS</b><br>
                                                    -
                                                    <br>
                                                    {{ countdown }}
                                                </p>
                                                <p>
                                                    <b>METODE PEMBAYARAN</b><br>
                                                    Qris
                                                </p>
                                                <div v-if="qrString" class="py-3 d-flex justify-content-center">
                                                    <img :src="qrLink" alt="QR Code" style="width:400px; height:400px;">
                                                </div>
                                                <p>
                                                    <b>TOTAL</b><br>
                                                    Rp. {{ amount }}
                                                    <button
                                                        type="button"
                                                        @click="copyToClipboard(value.total, 'Total')"
                                                        class="btn btn-sm btn-primary ms-2">
                                                        <i class="fa fa-copy"></i>
                                                    </button>
                                                </p>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>

<script>
module.exports = {
    name: "payment",
    props: {
        getUrl: String
    },
    data() {
        return {
            loading: false,
            total: 0,
            qrString: null,
            qrLink: null,
            countdown: '',
            amount: 0
        }
    },
    mounted: function() {
        var now = new Date();
        var expired = new Date(now.getTime() + 24 * 60 * 60 * 1000);

        this.startCountdown(expired);
    },
    methods: {
        startCountdown: function(expired) {
            setInterval(() => {
                var difference = new Date(expired) - new Date();

                if (difference > 0) {
                    var hours = Math.floor(difference / (1000 * 60 * 60));
                    var minutes = Math.floor((difference % (1000 * 60 * 60)) / (1000 * 60));
                    var seconds = Math.floor((difference % (1000 * 60)) / 1000);

                    this.countdown = hours + ' Jam ' + minutes + ' Menit ' + seconds + ' Detik';
                } else {
                    this.countdown = 'Waktu habis';
                }
            }, 1000);
        },
        submit: async function(){
            this.loading = true;
            var payload = {
                cmd: 'submit',
                data: {
                    total: this.total
                }
            };

            await axios.post(this.getUrl, payload)
            .then(response => {
                var data = response.data;
                if(data){
                    this.qrString = data.qr_string;
                    this.qrLink = data.qr_link;
                    this.amount = data.amount;
                }
            })
            .catch(err => {
                eventBus.$emit('openNotif', err.response.data);
            })
        },
    }
}
</script>
