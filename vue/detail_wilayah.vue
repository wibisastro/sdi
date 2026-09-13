<template>
    <div class="row" v-if="item && !item.hasOwnProperty('_display_type')">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                      <table class="table table-bordered">
                        <thead>
                          <tr class="text-center">
                            <th></th> 
                            <th>No</th>
                            <th>Kecamatan</th>
                            <template v-for="(th, index) in item.column">
                              <th>{{ th }}</th>
                            </template>
                          </tr>
                        </thead>
                        <tbody v-for="(tr, index) in item.data" :key="index">
                          <tr>
                            <td class="text-center">
                              <i class="text-primary"
                                  :class="{
                                    'fa fa-minus-circle': expandedRows.includes(item.id +'-'+ index),
                                    'fa fa-plus-circle': !expandedRows.includes(item.id +'-'+ index)
                                  }"
                                  @click="toggleRow(item.id +'-'+ index, tr)">
                              </i>
                            </td>
                            <td class="text-center">{{ index + 1 }}</td>
                            <td v-for="(td, tdIndex) in tr" :key="tdIndex">{{ td }}</td>
                          </tr>

                          <tr v-show="expandedRows.includes(item.id +'-'+ index)">
                            <td :colspan="3 + item.column.length">
                              <div class="row">
                                <div class="col-lg-12">
                                  <b-spinner style="margin-left: 50%;" variant="info" label="Memuat..." v-if="loading && !rowKelurahan[item.id +'-'+ index]"></b-spinner>
                                  <div class="card">
                                    <div class="card-body">
                                      <div class="row">
                                        <table class="table table-bordered">
                                          <thead>
                                            <tr class="text-center">
                                              <th>No</th>
                                              <th>Desa/Kelurahan</th>
                                              <template v-for="(th, y) in item.column">
                                                <th>{{ th }}</th>
                                              </template>
                                            </tr>
                                          </thead>
                                          <tbody>
                                            <tr v-for="(trKel, kelIndex) in rowKelurahan[item.id +'-'+ index]" :key="kelIndex">
                                              <td class="text-center">{{ kelIndex + 1 }}</td>
                                              <td v-for="(tdKel, tdKelIndex) in trKel" :key="tdKelIndex">{{ tdKel }}</td>
                                            </tr>
                                          </tbody>
                                        </table>
                                      </div>
                                    </div>
                                  </div>
                                </div>
                              </div>
                            </td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    module.exports =  {
        name: "detail_wilayah",
        props: {
            row: Object,
            getUrl: String
        },
      data() {
        return {
          expandedRows: [],
          item: this.row,
          rowKelurahan: [],
          loading: false
        }
      },
      methods: {
        toggleRow(key, data) {
          var listKecamatan = this.row.list_kecamatan;
          var namaWilayah = data[0];

          var cariDataWilayah = listKecamatan.find(x => x.nama == namaWilayah);
          var wilayahId = cariDataWilayah.id;

          const index = this.expandedRows.indexOf(key);
          
          if (index > -1) {
            this.expandedRows.splice(index, 1);
          } else {
            this.loading = true;
            this.expandedRows.push(key);

            var arr = key.split("-");
            var id = arr[0];
            
            var payload = {
                cmd: 'getDetailKelurahan',
                data: {
                    id: id,
                    wilayah_id: wilayahId
                }
            };

            axios.post(this.getUrl, payload)
            .then(response => {
                var data = response.data;
                if(data){
                  this.rowKelurahan[key] = data;
                }
                this.loading = false;
            })
            .catch(err => {
                eventBus.$emit('openNotif', err.response.data);
                this.expandedRows.splice(index, 1);
                this.loading = false;
            })
          }
        },
      },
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
        font-size: 12px;
    }
    .row-detail .col-2:after, .row-detail .col-4:after {
      content: ':';
      top: 0;
      right: 0;
      position: absolute;
    }
</style>