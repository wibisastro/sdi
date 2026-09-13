<template>
    <div class="py-0 px-0 my-0 mx-0">

        <b-row>
        <b-col cols="12 text-center">
            <h3> DAFTAR RINCIAN PENGHASILAN </h3>
        </b-col>
        </b-row>

        <b-row><b-col cols="12">&nbsp;</b-col></b-row>
        <b-row><b-col cols="12">&nbsp;</b-col></b-row>

        <b-row>
        <b-col cols="3 colon pe-0">BULAN</b-col>
        <b-col cols="9">{{row.bulan.toUpperCase()}} {{row.tahun}}</b-col>
        </b-row>

        <b-row>
        <b-col cols="3 colon pe-0">NAMA</b-col>
        <b-col cols="9">{{row.nama}}</b-col>
        </b-row>

        <b-row>
        <b-col cols="3 colon pe-0">NIP</b-col>
        <b-col cols="9">{{row.nip}}</b-col>
        </b-row>

        <b-row>
        <b-col cols="3 colon pe-0">PANGKAT GOLONGAN</b-col>
        <b-col cols="9">{{row.pangkat_golongan}}</b-col>
        </b-row>

        <b-row>
        <b-col cols="3 colon pe-0">UNIT KERJA</b-col>
        <b-col cols="9">{{row.unitkerja_nama}}</b-col>
        </b-row>

        <b-row><b-col cols="12">&nbsp;</b-col></b-row>

        <b-row>
        <b-col cols="3 colon pe-0"><h6>PENGHASILAN</h6></b-col>
        <b-col cols="2 text-end px-0">&nbsp;</b-col>
        </b-row>

        <b-row>
        <b-col cols="3 colon pe-0">GAJI</b-col>
        <b-col cols="2 text-end px-0">{{ $options.filters.numberFormat(row.gaji) }}</b-col>
        <b-col></b-col>
        </b-row>

        <b-row>
        <b-col cols="3 colon pe-0">TUNKIN</b-col>
        <b-col cols="2 text-end px-0">{{ $options.filters.numberFormat(row.tunkin) }}</b-col>
        <b-col></b-col>
        </b-row>

        <b-row>
        <b-col cols="3 colon pe-0">UANG MAKAN</b-col>
        <b-col cols="2 text-end px-0">{{ $options.filters.numberFormat(row.uangmakan) }}</b-col>
        <b-col></b-col>
        </b-row>

        <b-row>
        <b-col cols="3 colon pe-0">HONORARIUM</b-col>
        <b-col cols="2 text-end px-0">{{ $options.filters.numberFormat(row.honorarium) }}</b-col>
        <b-col></b-col>
        </b-row>

        <b-row>
        <b-col cols="3 colon pe-0">LEMBUR</b-col>
        <b-col cols="2 text-end px-0">{{ $options.filters.numberFormat(row.lembur) }}</b-col>
        <b-col></b-col>
        </b-row>

        <b-row>
        <b-col cols="3 colon pe-0"><h6>JUMLAH</h6></b-col>
        <b-col cols="2 text-end px-0 bt-1 fw-500">{{ $options.filters.numberFormat(jumlah_penghasilan(row)) }}</b-col>
        <b-col></b-col>
        </b-row>

        <b-row><b-col cols="12">&nbsp;</b-col></b-row>

        <b-row>
        <b-col cols="3 colon pe-0"><h6>POTONGAN</h6></b-col>
        <b-col cols="2 text-end px-0">&nbsp;</b-col>
        <b-col></b-col>
        </b-row>

        <template v-for="(potongan, i) in row.potongan">
        <b-row v-bind:key="i">
            <b-col cols="3 colon pe-0">{{potongan.nama}}</b-col>
            <b-col cols="2 text-end px-0">{{ $options.filters.numberFormat(potongan.nilai) }}</b-col>
            <b-col></b-col>
        </b-row>
        </template>    

        <b-row>
        <b-col cols="3 colon pe-0"><h6>JUMLAH</h6></b-col>
        <b-col cols="2 text-end px-0 bt-1 fw-500">{{ $options.filters.numberFormat(jumlah_potongan(row)) }}</b-col>
        <b-col></b-col>
        </b-row>

        <b-row><b-col cols="12">&nbsp;</b-col></b-row>

        <b-row>
        <b-col cols="3 colon pe-0"><h6>SISA PENGHASILAN</h6></b-col>
        <b-col cols="2 text-end px-0 fw-500">{{ $options.filters.numberFormat(jumlah_penghasilan(row) - jumlah_potongan(row)) }}</b-col>
        <b-col></b-col>
        </b-row>

        <b-row><b-col cols="12">&nbsp;</b-col></b-row>
        <b-row><b-col cols="12">&nbsp;</b-col></b-row>
        
    </div>
</template>
<script>
module.exports = {
    name: "detail-card-slippenghasilan",
    props: {
        row: {
            type: Object,
            default: function () {
                return {}
            }
        }
    },
    methods: {
        jumlah_penghasilan (row) {
            let gaji = parseInt(row.gaji);
            let tunkin = parseInt(row.tunkin);
            let uangmakan = parseInt(row.uangmakan);
            let honor = parseInt(row.honorarium);
            let lembur = parseInt(row.lembur);

            gaji = isNaN(gaji) ? 0 : gaji;
            tunkin = isNaN(tunkin) ? 0 : tunkin;
            uangmakan = isNaN(uangmakan) ? 0 : uangmakan;
            honor = isNaN(honor) ? 0 : honor;
            lembur = isNaN(lembur) ? 0 : lembur;

            return gaji + tunkin + uangmakan + honor + lembur;
        },
        jumlah_potongan (row) {
            let jml = 0;

            if (row && Array.isArray(row.potongan)) {
                row.potongan.forEach(item => {
                let jumlah = parseInt(item.nilai);
                jumlah = isNaN(jumlah) ? 0 : jumlah;
                jml += jumlah;
                });
            }

            return jml;
        }
    },
    filters: {
        uppercase(str) {
            if (str) {
                str = str.toUpperCase()
            }
            return str;
        },
        dateFormatShort(str) {
            if(str) {
                const date = new Date(str);
                str = date.toLocaleDateString("id-ID", {dateStyle: "full"})
                str = str.split(',')[1].trim();
            }
            return str;
        },
        numberFormat: function (angka) {
            if (angka) {
                angka = angka.toString();
                const number = angka.split(',')[0].replace('.', '');
                return new Intl.NumberFormat('id-ID').format(number)
            }

            return angka ? angka : 0;
        }
    },
}
</script>
<style>
.bt-1 {
  border-top: 1px solid gray;
}

h3 {
    border : 0 !important;
}

h6 {
    font-weight: 500 !important;
}

.colon::after {
  content: ':';
  top: 0;
  right: 0;
  position: absolute;
}

.row-detail .col-2::after, 
.row-detail .col-4::after {
    content: none !important;
}

.fw-500 {
  font-weight: 500;
}
</style>