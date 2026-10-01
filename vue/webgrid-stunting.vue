<template>
  <b-overlay :show="loading" rounded="sm">
      <div class="row clearfix mb-3">
          <div class="col-lg-12">
              <b-form-input id="q" placeholder="Cari data..."></b-form-input>
          </div>
      </div>
      <div class="row clearfix mb-5">
          <div class="col-lg-12 clearfix">
              <div :id="uuid" v-bind:key="uuid"></div>
          </div>
      </div>

      <div class="row clearfix mb-5">
          <div class="col-lg-2 clearfix">
              <button class="btn btn-warning float-start" @click="clear" :disabled="loading">
                  <i class="fa fa-close"></i>&nbsp;
                  Bersihkan data
              </button>
          </div>
          <div class="col-lg-2 clearfix">
              <button class="btn btn-primary float-start" @click="confirmSave" :disabled="loading">
                  <b-spinner small v-if="loading"></b-spinner>
                  <i class="fa fa-save" v-else></i>&nbsp;
                  Simpan data
              </button>
          </div>
          <div class="col-lg-8 clearfix">

          </div>
      </div>
  </b-overlay>

  </template>

  <script>

  import { toRaw } from 'vue'
  module.exports = {
    name: "webgrid-stunting",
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
        headers: [
          'Nik','Nama','JK','Tgl Lahir','BB Lahir','TB Lahir','Nama Ortu','Prov','Kab/Kota','Kec',
          'Puskesmas','Desa/Kel','Posyandu','RT','RW','Alamat','Usia Saat Ukur','Tanggal Pengukuran',
          'Berat','Tinggi','BB/U','TB/U','BB/TB','Naik Berat Badan'
        ],
        comments: [],
        remaining: [],
        listKecamatan: [],
        listKelurahan: [],
        listJK: ['L','P'],
        listBB: ['Sangat Kurang','Kurang','Berat Badan Normal','Risiko Lebih'],
        listTB: ['Sangat Pendek','Pendek','Normal','Tinggi'],
        listBBTB: ['Gizi Baik','Gizi Buruk','Gizi Kurang','Normal','Risiko Gizi Lebih','Gizi Lebih','Obesitas'],
        listProv: ['KALIMANTAN TIMUR'],
        listKab: ['KUTAI KARTANEGARA'],
        dirty: false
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
      validateJK (value, callback) {
          var row = value.toString().replace(/^\s+|\s+$/gm,'');
          var cek = this.listJK.find((x) => x == row);
          
          if(cek){
            callback(true);
          }else{
            callback(false);
          }
      },
      validateBB (value, callback) {
          var row = value.toString().replace(/^\s+|\s+$/gm,'');
          var cek = this.listBB.find((x) => x == row);
          
          if(cek){
            callback(true);
          }else{
            callback(false);
          }
      },
      validateTB (value, callback) {
          var row = value.toString().replace(/^\s+|\s+$/gm,'');
          var cek = this.listTB.find((x) => x == row);
          
          if(cek){
            callback(true);
          }else{
            callback(false);
          }
      },
      validateBBTB (value, callback) {
          var row = value.toString().replace(/^\s+|\s+$/gm,'');
          var cek = this.listBBTB.find((x) => x == row);
          
          if(cek){
            callback(true);
          }else{
            callback(false);
          }
      },
      validateProv (value, callback) {
          var row = value.toString().replace(/^\s+|\s+$/gm,'');
          var cek = this.listProv.find((x) => x == row);
          
          if(cek){
            callback(true);
          }else{
            callback(false);
          }
      },
      validateKab (value, callback) {
          var row = value.toString().replace(/^\s+|\s+$/gm,'');
          var cek = this.listKab.find((x) => x == row);
          
          if(cek){
            callback(true);
          }else{
            callback(false);
          }
      },
      validateKec (value, callback) {
          var row = value.toString().replace(/^\s+|\s+$/gm,'');
          var cek = this.listKecamatan.find((x) => x == row);
          
          if(cek){
            callback(true);
          }else{
            callback(false);
          }
      },
      validateKel (value, callback) {
          var row = value.toString().replace(/^\s+|\s+$/gm,'');
          var cek = this.listKelurahan.find((x) => x == row);
          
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
              colHeaders: true,
              data: toRaw(vm.items),
              minSpareRows: 10,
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
              colHeaders: vm.headers.map(el => el.toUpperCase()),
              columns: [
                  {type: 'text', validator: vm.validateNIP, allowEmpty: false},
                  {type: 'text', validator: vm.validateString, allowEmpty: false},
                  {type: 'dropdown', validator: vm.validateJK, source: vm.listJK, allowEmpty: false},
                  {type: 'date', validator: vm.replaceCharacter, dateFormat: 'YYYY-MM-DD', correctFormat: true, allowEmpty: false},
                  {
                    type: 'numeric',
                    validator: vm.replaceCharacter,
                    allowEmpty: false,
                    numericFormat: {
                        pattern: '0,0'
                    }
                  },{
                    type: 'numeric',
                    validator: vm.replaceCharacter,
                    allowEmpty: false,
                    numericFormat: {
                        pattern: '0,0'
                    }
                  },
                  {type: 'text', validator: vm.replaceCharacter, allowEmpty: false},
                  {type: 'dropdown', validator: vm.validateProv, source: vm.listProv, allowEmpty: false},
                  {type: 'dropdown', validator: vm.validateKab, source: vm.listKab, allowEmpty: false},
                  {type: 'dropdown', validator: vm.validateKec, source: vm.listKecamatan, allowEmpty: false},
                  {type: 'text', validator: vm.replaceCharacter, allowEmpty: false},
                  {type: 'dropdown', validator: vm.validateKel, source: vm.listKelurahan, allowEmpty: false},
                  {type: 'text', validator: vm.replaceCharacter, allowEmpty: false},
                  {
                    type: 'numeric',
                    validator: vm.replaceCharacter,
                    allowEmpty: false,
                    numericFormat: {
                        pattern: '0,0'
                    }
                  },{
                    type: 'numeric',
                    validator: vm.replaceCharacter,
                    allowEmpty: false,
                    numericFormat: {
                        pattern: '0,0'
                    }
                  },
                  {type: 'text', validator: vm.replaceCharacter, allowEmpty: false},
                  {type: 'text', validator: vm.replaceCharacter, allowEmpty: false},
                  {type: 'date', validator: vm.replaceCharacter, dateFormat: 'YYYY-MM-DD', correctFormat: true, allowEmpty: false},
                  {
                    type: 'numeric',
                    validator: vm.replaceCharacter,
                    allowEmpty: false,
                    numericFormat: {
                        pattern: '0,0'
                    }
                  },{
                    type: 'numeric',
                    validator: vm.replaceCharacter,
                    allowEmpty: false,
                    numericFormat: {
                        pattern: '0,0'
                    }
                  },
                  {type: 'dropdown', validator: vm.validateBB, source: vm.listBB, allowEmpty: false},
                  {type: 'dropdown', validator: vm.validateTB, source: vm.listTB, allowEmpty: false},
                  {type: 'dropdown', validator: vm.validateBBTB, source: vm.listBBTB, allowEmpty: false},
                  {type: 'text', validator: vm.replaceCharacter, allowEmpty: false}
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

        var id = this.wilayahData.id;

        data.forEach(item => {
            if (item[0]) {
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
                this.setDirty(false);
            }
            this.loading = false;
        })
      },
      loadWilayah(){
        var id = this.wilayahData.id;

        axios.get(`${this.postUrl}/getWilayah/`+id)
              .then(response => {
                  if (response.data) {
                    var data = response.data;

                    this.listKecamatan = data['kecamatan'];
                    this.listKelurahan = data['kelurahan'];

                    this.loadWebgrid();
                  }
              })
              .catch(err => eventBus.$emit('openNotif', sdiErr(err)));
      }
    },
    mounted(){
      this.loadWilayah();
    },
    created() {
      this.generateUUID();
    },
  }
  </script>