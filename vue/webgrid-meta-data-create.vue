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
      name: "webgrid-meta-data-create",
      props: {
        postUrl: String,
        type: String
      },
      data() {
        return {
          loading: false,
          uuid: '',
          items: [],
          comments: [],
          remaining: [],
          listJenis: ['Statistik','Spasial','Keuangan'],
          listOpd: [],
          listSatuan: [],
          listReferensi: [],
          listUrusan: [],
          // kode lisensi DCAT — sinkron dengan lib/DcatVocab.php & json/metadata.json
          listLisensi: ['CC-BY-4.0', 'CC-BY-SA-4.0', 'CC0-1.0', 'ODbL-1.0'],
          maxRow: 20,
          dirty: false,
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
        validateNIP (value, callback) {
          var row = value.toString().replace(/^\s+|\s+$/gm,'');
          if (/^[0-9]{16,16}$/.test(row)) {
              callback(true);
          } else {
              callback(false);
          }
        },
        validateString (value, callback) {
          var row = value.toString().replace(/^\s+|\s+$/gm,'');
          if (/^[A-Z.,\s+a-z]+$/.test(row)) {
              callback(true);
          } else {
              callback(false);
          }
        },
        replaceCharacter (value, callback) {
            value.toString().replace(/^\s+|\s+$/gm,'');
            callback(true);
        },
        validateJenis (value, callback) {
          var row = value.toString().replace(/^\s+|\s+$/gm,'');
          var cek = this.listJenis.find((x) => x == row);

          if(cek){
            callback(true);
          }else{
            callback(false);
          }
        },
        validateSatuan (value, callback) {
          var row = value.toString().replace(/^\s+|\s+$/gm,'');
          var cek = this.listSatuan.find((x) => x == row);

          if(cek){
            callback(true);
          }else{
            callback(false);
          }
        },
        validateOpd (value, callback) {
          var row = value.toString().replace(/^\s+|\s+$/gm,'');
          var cek = this.listOpd.find((x) => x == row);

          if(cek){
            callback(true);
          }else{
            callback(false);
          }
        },
        validateReferensi (value, callback) {
          var row = value.toString().replace(/^\s+|\s+$/gm,'');
          var cek = this.listReferensi.find((x) => x == row);

          if(cek){
            callback(true);
          }else{
            callback(false);
          }
        },
        validateUrusan (value, callback) {
          var row = value.toString().replace(/^\s+|\s+$/gm,'');
          var cek = this.listUrusan.find((x) => x == row);

          if(cek){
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
                // tandai isian belum tersimpan (mode-tabs memakainya untuk konfirmasi pindah tab); loadData = bukan ulah pengguna
                afterChange: function (changes, source) { if (changes && source !== 'loadData') vm.setDirty(true); },
                colWidths: [50, 200, 200, 100, 200, 100, 150, 250, 150, 120],
                nestedHeaders: [
                  ['A','B','C','D','E','F','G','H','I','J'],
                  ['Jenis Data','Urusan','Nama Data','Satuan','Cara Hitung','Referensi','Produsen Data','Deskripsi (DCAT)','Kata Kunci','Lisensi']
                ],
                columns: [
                    {type: 'dropdown', validator: vm.validateJenis, source: vm.listJenis, allowEmpty: false},
                    {type: 'dropdown', validator: vm.validateUrusan, source: vm.listUrusan, allowEmpty: false},
                    {type: 'text', validator: vm.replaceCharacter, allowEmpty: false},
                    {type: 'dropdown', validator: vm.validateSatuan, source: vm.listSatuan, allowEmpty: false},
                    {type: 'text', validator: vm.replaceCharacter, allowEmpty: false},
                    {type: 'dropdown', validator: vm.validateReferensi, source: vm.listReferensi, allowEmpty: false},
                    {type: 'dropdown', validator: vm.validateOpd, source: vm.listOpd, allowEmpty: false},
                    // H-J: metadata DCAT (opsional)
                    {type: 'text', allowEmpty: true},
                    {type: 'text', allowEmpty: true},
                    {type: 'dropdown', source: vm.listLisensi, allowEmpty: true},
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
        // status "ada isian belum tersimpan" → induk (@dirty-change) → <mode-tabs :dirty>
        setDirty(v) {
          if (this.dirty === v) { return; }
          this.dirty = v;
          this.$emit('dirty-change', v);
        },
        clear() {
          if (this.hot) {
              this.hot.loadData([]);
          }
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
              if (item[2]) {
                temp.push(item);
              }
          });
  
          const payload = {
              cmd: 'save',
              data: {
                data: temp,
                type: this.type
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
                  this.setDirty(false);
              }
              this.loading = false;
          })
        },
        loadListData(){
          this.loading = true;
          axios.get(`${this.postUrl}/getListCreateWebgrid`)
                .then(response => {
                    if (response.data) {
                      var data = response.data;

                      this.listOpd = data.opd;
                      this.listSatuan = data.satuan;
                      this.listReferensi = data.referensi;
                      this.listUrusan = data.urusan;
                    }

                    this.loadWebgrid();
                    this.loading = false;
                })
                .catch(err => eventBus.$emit('openNotif', sdiErr(err)));
        }
      },
      mounted(){
        this.loadListData();
      },
      created() {
        this.generateUUID();
      },
    }
    </script>