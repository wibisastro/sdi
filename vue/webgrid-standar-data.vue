<template>
    <b-overlay :show="loading" rounded="sm">
        <div class="row clearfix mb-3">
            <div class="col-lg-8">
                <b-form-input id="q" placeholder="Cari data..."></b-form-input>
            </div>
            <div class="col-lg-2">
                <button class="btn btn-warning float-start" @click="clear" :disabled="loading">
                    <i class="fa fa-close"></i>&nbsp;
                    Bersihkan data
                </button>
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
      name: "webgrid-standar-data",
      props: {
        postUrl: String
      },
      data() {
        return {
          loading: false,
          uuid: '',
          items: [],
          headers: ['ID','DATA ID','KONSEP DATA','SATUAN','DEFINISI','KLASIFIKASI','UKURAN','DASAR RUJUKAN'],
          comments: [],
          remaining: [],
          listKlasifikasi: [],
          maxRow: 0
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
                    colHeaders: true,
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
                    afterChange: vm.onChange,
                    colHeaders: vm.headers.map(el => el.toUpperCase()),
                    hiddenColumns: {
                        columns: [],
                        indicators: true
                    },
                    colWidths: [50, 80, 400, 70, 100, 100, 100, 200],
                    columns: [
                        {type: 'text', allowEmpty: false, readOnly: true},
                        {type: 'text', allowEmpty: false, readOnly: true},
                        {type: 'text', allowEmpty: false, readOnly: true},
                        {type: 'text', allowEmpty: false, readOnly: true},
                        {type: 'text', validator: vm.validate, allowEmpty: false},
                        {
                            type: 'dropdown',
                            validator: vm.validate,
                            source: function (query, process) {
                                const row = this.row;

                                process(vm.listKlasifikasi[row] || []);
                            },
                            allowEmpty: false
                        },
                        {type: 'text', validator: vm.validate, allowEmpty: false},
                        {type: 'text', validator: vm.validate, allowEmpty: false}
                    ],
                    comments: true,
                    licenseKey: 'non-commercial-and-evaluation', // for non-commercial use only
                    themeName: 'ht-theme-classic', // Handsontable >= 16 wajib tema; CSS di view/body.html
                    search: false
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
                  'Apakah anda yakin ? ')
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

            data.forEach(item => {
                if (item[4] || item[5] || item[6] || item[7]) {
                    temp.push(item);
                }
            });

            const payload = {
                cmd: 'save',
                data: {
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
            axios.get(`${this.postUrl}/getDataWebgrid`)
                .then(response => {
                    if (response.data) {
                        var data = response.data;

                        if(response.data.length == 0){
                            this.maxRow = 10;
                        }

                        this.items = data.list;
                        this.listKlasifikasi = data.klasifikasi;
                        console.log(this.listKlasifikasi);
                    }

                    this.loadWebgrid();
                })
                .catch(err => eventBus.$emit('openNotif', sdiErr(err)));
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