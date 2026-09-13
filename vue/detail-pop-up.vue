<template>
    <div>
        <b-modal id="modal" size="lg" title="Detail" v-model="isOpen" hide-footer>
            <div class="row" id="myForm">
                <div class="col-lg-12">
                    <div class="main-box">
                        <div class="main-box-body">
                            <b-row v-for="(val, key) in item" v-bind:key="key">
                                <template v-if="Array.isArray(val)">
                                  <b-col cols="2" v-if="upperCaseKey.includes(key)">
                                    {{ $options.filters.capitalize(key) }}
                                  </b-col>
                                  <b-col cols="2" v-else>
                                    {{ $options.filters.camelCaseFilter(key) }}
                                  </b-col>
                                  <b-col cols="1" class="colon-spacing">:</b-col>
                                  <b-col cols="9">
                                    <span style="display: inline-block;">
                                      <ul style="margin-bottom: 0; padding-left: 0;">
                                        <li class="ms-3" style="list-style-type: square;"
                                            v-for="(r, i) in val"
                                            v-bind:key="i">
                                          {{r.nama}}
                                        </li>
                                      </ul>
                                    </span>
                                  </b-col>
                                </template>
          
                                <template v-else-if="hiddenKey.includes(key) === false && key.includes('_id') === false">
                                  <b-col cols="2" v-if="upperCaseKey.includes(key)">
                                    {{ $options.filters.capitalize(key) }}
                                  </b-col>
                                  <b-col cols="2" v-else>
                                    {{ camelCase(key)}}
                                  </b-col>
                                  <b-col cols="1" class="colon-spacing">:</b-col>
          
                                  <b-col cols="9" v-if="key.includes('tgl')">
                                    {{ $options.filters.dateFormat(val) }}
                                  </b-col>
                                  <b-col cols="9" v-else-if="noChangesKey.includes(key)">
                                    {{val}}
                                  </b-col>
                                  <b-col cols="9" v-else-if="numberKey.includes(key)">
                                    {{ $options.filters.numberFormat(val) }}
                                  </b-col>
                                  <b-col cols="9" v-else>
                                    {{val}}
                                  </b-col>
                                </template>
                            </b-row>
                        </div>
                    </div>
                </div>
            </div>
        </b-modal>
    </div>
  </template>

  <script>
  module.exports = {
    name: "detail-pop-up",
    props: {
        getUrl: String
    },
    data() {
      return {
        isOpen: false,
        loading: false,
        item: [],
        hiddenKey: ['created_at', 'modify_at', 'created_by', 'modify_by'],
        upperCaseKey: ['mak', 'nip', 'ppk', 'kpa', 'pph'],
        noChangesKey: ['nama', 'nmpeg', 'nmrek'],
        numberKey: ['bruto', 'kotor', 'total_pot_intern', 'potongan_internal', 'bersih', 'pph', 'gaji', 'gaji_bersih', 'uangmakan', 'honorarium', 'lembur', 'honor_kotor', 'honor_pajak', 'honor_bersih']
      }
    },
    filters: {
        capitalize: function (str) {
            try {
                return str.toUpperCase();
            } catch (e) {
                return ''
            }
        },
        camelCaseFilter(text) {
            if (!text) {return ''}
            const split = text.split('_');
            split.forEach((t, index) => {
                split[index] = t.substr(0, 1).toUpperCase() + t.substr(1);
            })
            return split.join(' ')
        },
        currency: function (str) {
            if(str >= 0){
                let val = (str/1).toFixed(2).replace('.', ',');
                return "Rp. " + val.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            }else{
                return str
            }
        },
        dateFormat(str) {
            if(str) {
                const date = new Date(str);
                str = date.toLocaleDateString("id-ID", {dateStyle: "full"})
            }
            return str;
        },
        numberFormat: function (angka) {
            if (angka) {
            angka = angka.toString();
            const number_string = angka.replace(/[^,\d]/g, '').toString();
            const number = number_string.split(',')[0].replace('.', '');
            return new Intl.NumberFormat('id-ID').format(number)
            }
            
            return angka ? angka : 0;
        }
    },
    methods: {
        initialize: function(id){
            axios.get(`${this.getUrl}/getDetail/` + id)
                .then(response => {
                    var data = response.data;
                    if(data){
                        this.item = data;
                    }
                    this.isOpen = true;
                })
                .catch(err => {
                    eventBus.$emit('openNotif', err.response.data);
                })
        },
        camelCase: function(text) {
            if (!text) {return ''}
            const split = text.split('_');
            split.forEach((t, index) => {
              if (this.upperCaseKey.includes(t)) {
                split[index] = t.toUpperCase();
              } else {
                split[index] = t.substr(0, 1).toUpperCase() + t.substr(1);
              }
            })
            return split.join(' ')
        }
    },
    created() {
        eventBus.$on('set-detail-pop-up', this.initialize);
    },
  }
  </script>

<style>
.colon-spacing {
  margin-right: -40px; /* Adjust to reduce space */
}
</style>