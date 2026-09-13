<template>
    <b-row v-if="item && !item.hasOwnProperty('_display_type')">
        <b-col>
            <div class="card">
                <div class="card-body">
                    <b-row v-for="(val, key) in item" v-bind:key="key">
                      <template v-if="Array.isArray(val)">
                        <b-col cols="2" v-if="upperCaseKey.includes(key)">
                          {{ $options.filters.capitalize(key) }}
                        </b-col>
                        <b-col cols="2" v-else>
                          {{ $options.filters.camelCaseFilter(key) }}
                        </b-col>

                        <b-col cols="10">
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

                        <b-col cols="10" v-if="key.includes('tgl')">
                          {{ $options.filters.dateFormat(val) }}
                        </b-col>
                        <b-col cols="10" v-else-if="noChangesKey.includes(key)">
                          {{val}}
                        </b-col>
                        <b-col cols="10" v-else-if="numberKey.includes(key)">
                          {{ $options.filters.numberFormat(val) }}
                        </b-col>
                        <b-col cols="10" v-else>
                          {{val}}
                        </b-col>
                      </template>
                    </b-row>
                </div>
            </div>
        </b-col>
    </b-row>
</template>

<script>
    module.exports =  {
        name: "detail_card",
        props: {
            row: {
                type: Object,
                default: function() {return {}}
            }
        },
      data() {
        return {
          item: this.row,
          hiddenKey: ['created_at', 'modify_at', 'created_by', 'modify_by'],
          upperCaseKey: ['mak', 'nip', 'ppk', 'kpa', 'pph'],
          noChangesKey: ['nama', 'nmpeg', 'nmrek'],
          numberKey: ['bruto', 'kotor', 'total_pot_intern', 'potongan_internal', 'bersih', 'pph', 'gaji', 'gaji_bersih', 'uangmakan', 'honorarium', 'lembur', 'honor_kotor', 'honor_pajak', 'honor_bersih']
        }
      },
      methods: {
        camelCase(text) {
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
      components: {
        'detail-card-slippenghasilan' : httpVueLoader('/sdi/vue/detail-card-slippenghasilan.vue'),
      }
    }
</script>

<style >
    .left-20 {
        margin-left: 20px;
    }
    .left--20 {
        margin-left: -20px;
    }
    .card-body {
        font-size: 16px;
    }
    .row-detail .col-2:after, .row-detail .col-4:after {
      content: ':';
      top: 0;
      right: 0;
      position: absolute;
    }
</style>