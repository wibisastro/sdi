<template>
    <b-overlay :show="loading" rounded="sm">
      <!-- <div class="row clearfix mb-3">
          <div class="col-lg-11">
            <b-alert show variant="info">
              <p style="color: black;">
                Catatan :
              </p>
              <p style="color: black;">
                <small>
                  Mohon untuk mengisi angka sesuai dengan <b>Formula</b> yang tercantum disetiap data
                  jika data tersebut memiliki <b>Formula</b>,
                  dikolom <b>Formula</b> data yang mengandung awalan <b>#</b> contohnya <b>#100</b>
                  menandakan data tersebut mengarah ke <b>ID 100</b> dan mengambil Angka dari <b>ID 100</b>.
                </small>
              </p>
              <p style="color: black;">
                <small>
                  Jika data tidak memilik <b>Formula</b>, data tersebut bisa langsung diisi <b>Nilai</b> dikolom <b>Angka/C</b>.
                  <br>
                  Agar <b>Formula</b> berfungsi, type data harus <b>Formula</b>
                </small>
              </p>
              <p style="color: black;">
                <small>
                  Untuk melihat hasil Angka lakukan <b>Simpan Data</b>
                  agar <b>Data</b> disimpan dan diproses oleh System.
                </small>
              </p>
            </b-alert>
          </div>
      </div> -->
      <div class="row clearfix mb-3">
          <div class="col-lg-10">
              <b-form-input id="search" placeholder="Cari data..."></b-form-input>
          </div>
          <div class="col-lg-2">
            <button class="btn btn-primary float-start" @click="confirmSave" :disabled="loading">
                <b-spinner small v-if="loading"></b-spinner>
                <i class="fa fa-save" v-else></i>&nbsp;
                Simpan data
            </button>
          </div>
      </div>
        <div class="row clearfix mb-5">
            <div class="col-lg-12 clearfix">
                <div :id="uuid" v-bind:key="uuid"></div>
            </div>
        </div>
    </b-overlay>
  
    </template>
  
    <script>
  
    import { toRaw } from 'vue'
    module.exports = {
      name: "webgrid-produsen-data",
      props: {
        postUrl: String,
        wilayahData: {
          type: Object,
          default: null
        }
      },
      data() {
        return {
          loading: false,
          uuid: '',
          items: [],
          headers: ['ID','NAMA','ANGKA','FORMULA','TYPE','URUSAN'],
          comments: [],
          remaining: [],
          listDaftarData: [],
          maxRow: 0,
          proses: false
        }
      },
      watch: {
        remaining(nv) {
          const settings = {
              data: nv
          }
          this.hot.updateSettings(settings);
        },
        comments(nv) {
          const settings = {
              cell: nv
          }
          this.hot.updateSettings(settings);
        },
        value(){
          console.log(this.value);
        }
      },
      filters: {
        filenameOnly(str) {
          if (str) {
            const splitted = str.split('\\')
            return splitted[splitted.length-1]
          }
          return str
        }
      },
      methods: {
        generateUUID() { // Public Domain/MIT
          var d = new Date().getTime();//Timestamp
          var d2 = ((typeof performance !== 'undefined') && performance.now && (performance.now()*1000)) || 0;//Time in microseconds since page-load or 0 if unsupported
          this.uuid =  'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
              var r = Math.random() * 16;//random number between 0 and 16
              if(d > 0){//Use timestamp until depleted
                  r = (d + r)%16 | 0;
                  d = Math.floor(d/16);
              } else {//Use microseconds since page-load if supported
                  r = (d2 + r)%16 | 0;
                  d2 = Math.floor(d2/16);
              }
              return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
          });
        },
        validate (value, callback) {
            var row = value.toString().replace(/^\s+|\s+$/gm,'');
            
            if(row){
                callback(true);
            }else{
                callback(false);
            }
        },
        loadWebgrid(){
          // Vue 3: this.hot & this.container sengaja TIDAK di data() (bukan Proxy reaktif); uuid berganti tiap simpan -> matikan instance lama
          if (this.hot) { try { this.hot.destroy(); } catch (e) {} this.hot = null; }
          this.container = document.getElementById(this.uuid);
                const vm = this;

                this.hot = new Handsontable(this.container, {
                    data: toRaw(vm.items),
                    minSpareRows: vm.maxRow,
                    rowHeaders: true,
                    height: 'auto',
                    width: '100%',
                    dropdownMenu: false,
                    multiColumnSorting: true,
                    filters: true,
                    manualRowMove: false,
                    manualColumnResize: true,
                    manualRowResize: true,
                    nestedHeaders: [
                      ['A','B','C','D','E'],
                      ['ID','NAMA','ANGKA','FORMULA','TYPE','CARA HITUNG']
                    ],
                    colWidths: [50, 400, 100, 150, 100, 200],
                    columns: [
                        {type: 'text', allowEmpty: false, readOnly: true},
                        {type: 'text', allowEmpty: false, readOnly: true},
                        {type: 'numeric', validator: vm.validate, allowEmpty: false},
                        {type: 'text', allowEmpty: false, readOnly: true},
                        {type: 'text', allowEmpty: false, readOnly: true},
                        {type: 'text', allowEmpty: false, readOnly: true}
                    ],
                    comments: true,
                    licenseKey: 'non-commercial-and-evaluation', // for non-commercial use only
                    themeName: 'ht-theme-classic', // Handsontable >= 16 wajib tema; CSS di view/body.html
                    search: true,
                    cells(row, col, prop) {
                        const cellProperties = {};
                        if ([0, 1, 3, 4, 5].includes(col)) {
                            cellProperties.renderer = function(hotInstance, td, row, col, prop, value, cellProperties) {
                                Handsontable.renderers.TextRenderer.apply(this, arguments);
                                td.style.backgroundColor = 'silver';
                            };
                        }

                        return cellProperties;
                    }
                });
  
                var searchField = document.getElementById('q');
                if (searchField) Handsontable.dom.addEvent(searchField, 'keyup', function(event) {
                    const search = vm.hot.getPlugin('search');
                    const result = search.query(this.value); // array result
                    vm.hot.render();
                })
        },
        clear() {
          if (this.hot) {
              this.hot.loadData([]);
          }
          this.uuid = '';
        },
        confirmSave() {
          const el = this.$createElement;
          const message = el('div', {domProps: {class: 'row'}}, [
              el('p',{class: 'text-center'},
                  'Apakah anda yakin ? data yang sudah ada akan diupdate dengan yang baru !')
          ]);
          this.$bvModal.msgBoxConfirm(message, {
              title: 'Simpan data',
              centered: true,
              size: 'sm',
              okVariant: 'primary'
          })
          .then(ok => {
              if (ok) {
                  this.save();
              }
          }).catch(e => console.log(e));
        },
        openNotif(notification = 'Notification emitted', _class = 'success') {
          const payload = {
              class: _class,
              callback: 'infoSnackbar',
              notification: notification
          }
          eventBus.$emit('openNotif', payload)
        },
        save() {
            this.loading = true;
            const data = this.hot.getData();
            const temp = [];

            var id = this.wilayahData.id;

            data.forEach(item => {
                if (item[1]) {
                temp.push(item);
                }
            });

            const payload = {
                cmd: 'save',
                data: {
                    id: id,
                    data: temp
                }
            };
  
            axios.post(this.postUrl, payload)
            .catch(e => {
                this.openNotif(sdiErr(e).notification, sdiErr(e).class);
                this.loading = false;
            })
            .then(res => {
                var data = res && res.data;
                if (data) {
                    let notif = 'Webgrid berhasil.';
                    this.openNotif(notif);
                    
                    this.clear();

                    this.generateUUID();
                    this.loadData();
                }
                this.loading = false;
            })
        },
        loadData(){
          axios.get(`${this.postUrl}/webgridData/` + this.wilayahData.id)
              .then(response => {
                  if (response.data) {
                      var data = response.data;
                      
                      if(response.data.length == 0){
                          this.maxRow = 10;
                      }
                      
                      this.items = data;
                  }

                  this.loadWebgrid();
              })
              .catch(err => {
                  eventBus.$emit('openNotif', sdiErr(err));
              });
          
        },
      },
      mounted(){
        this.loadData();
      },
      created() {
        this.generateUUID();
      },
    }
    </script>