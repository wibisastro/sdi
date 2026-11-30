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
                  Untuk penulisan <b>Formula</b>, jika Cara Hitung hanya mengacu pada <b>SATU</b> data,
                  untuk penulisan <b>Formula</b> tidak perlu tanda kurung.
                </small>
              </p>
              <p style="color: black;">
                <small>
                  Contoh yang salah <b>=(C1)</b>  Contoh yang benar <b>=C1</b>.
                  <br>
                  Contoh yang salah <b>=C1+C2*C3</b> Contoh yang benar <b>=(C1+C2)*C3</b>.
                  <br>
                  Untuk menghindari <b>Formula</b> tidak berfungsi.
                </small>
              </p>
              <p style="color: black;">
                <small>
                  Untuk penulisan <b>Formula</b> bisa dilakukan di kolom <b>C</b>.
                  Dikolom <b>Formula</b> data yang mengandung awalan <b>#</b> contohnya <b>#100</b>
                  menandakan data tersebut mengarah ke <b>ID 100</b> dan mengambil Angka dari <b>ID 100</b>.
                  <br>
                  Agar <b>Formula</b> berfungsi, type data harus <b>Formula</b>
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

      <!-- <div class="row clearfix mb-6">
          <div class="col-lg-2 clearfix">
              <button class="btn btn-primary float-start" @click="confirmSave" :disabled="loading">
                  <b-spinner small v-if="loading"></b-spinner>
                  <i class="fa fa-save" v-else></i>&nbsp;
                  Simpan data
              </button>
          </div>
          <div class="col-lg-8 clearfix">

          </div>
      </div> -->
  </b-overlay>

  </template>

  <script>

  import { toRaw } from 'vue'
  module.exports = {
    name: "webgrid-meta-data-edit",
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
        listTipe: ['formula','angka','pertumbuhan'],
        maxRow: 0,
        readOnlyFormula: false,
        readOnlyReferensi: false,
        hiddenColumns: [0],
        proses: false,
        listOpd: [],
        // kode lisensi DCAT — sinkron dengan lib/DcatVocab.php & json/metadata.json
        listLisensi: ['CC-BY-4.0', 'CC-BY-SA-4.0', 'CC0-1.0', 'ODbL-1.0'],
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
      validateTipe (value, callback) {
        var row = value.toString().replace(/^\s+|\s+$/gm,'');
        var cek = this.listTipe.find((x) => x == row);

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
      loadWebgrid(){
        // Vue 3: this.hot & this.container sengaja TIDAK di data() (bukan Proxy reaktif); uuid berganti tiap simpan -> matikan instance lama
        if (this.hot) { try { this.hot.destroy(); } catch (e) {} this.hot = null; }
        this.container = document.getElementById(this.uuid);
            const vm = this;

            const hyperformulaInstance = HyperFormula.buildEmpty({
              // external HyperFormula instance; kunci internal milik tim Handsontable
              // tidak sah untuk pihak luar (#11702)
              licenseKey: 'non-commercial-and-evaluation', // for non-commercial use only
            });
            this.hot = new Handsontable(this.container, {
              formulas: {
                engine: hyperformulaInstance,
                sheetName: 'Sheet1',
              },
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
              afterChange: function(value, source) {
                // tandai isian belum tersimpan (mode-tabs memakainya untuk konfirmasi pindah tab); loadData = bukan ulah pengguna
                if (value && source !== 'loadData') { vm.setDirty(true); }
                if (source == 'edit') {
                    var row = value[0][0];
                    var col = value[0][1];
                    var angka = value[0][3].toUpperCase();

                    if (col == 2) {
                      var searchRumus = angka.search("=");

                      if(searchRumus == 0 && angka){
                        var regex = /C(\d+)/g;

                        var replacedFormula = angka.replace(regex, (match, p1) => {
                          var rowIndex = parseInt(p1, 10) - 1;
                          var valueFromA = this.getDataAtCell(rowIndex, 0);

                          return '#' + valueFromA;
                        });

                        const newValue = replacedFormula.replace("=", '');
                        this.setDataAtCell(row, 3, newValue);
                      }else{
                        if(angka){
                          this.setDataAtCell(row, 3, angka);
                        }
                      }
                    }
                }
              },
              colWidths: [50, 400, 50, 150, 100, 200, 150, 250, 150, 120],
              nestedHeaders: [
                ['A','B','C','D','E','F','G','H','I','J'],
                ['ID','NAMA','ANGKA','FORMULA','TYPE','CARA HITUNG','OPD','DESKRIPSI (DCAT)','KATA KUNCI','LISENSI']
              ],
              columns: [
                  {type: 'text', allowEmpty: false, readOnly: true},
                  {type: 'text', validator: vm.replaceCharacter, allowEmpty: false},
                  {type: 'text', allowEmpty: false},
                  {type: 'text', allowEmpty: false, readOnly: true},
                  {type: 'dropdown', validator: vm.validateTipe, source: vm.listTipe, allowEmpty: false},
                  {type: 'text', allowEmpty: false},
                  {type: 'dropdown', validator: vm.validateOpd, source: vm.listOpd, allowEmpty: false},
                  // H-J: metadata DCAT (opsional)
                  {type: 'text', allowEmpty: true},
                  {type: 'text', allowEmpty: true},
                  {type: 'dropdown', source: vm.listLisensi, allowEmpty: true},
              ],
              comments: true,
              licenseKey: 'non-commercial-and-evaluation', // for non-commercial use only
              themeName: 'ht-theme-classic', // Handsontable >= 16 wajib tema; CSS di view/body.html
              search: true,
              cells(row, col, prop) {
            const cellProperties = {};
            if (col === 0 || col === 3) {
                cellProperties.renderer = function(hotInstance, td, row, col, prop, value, cellProperties) {
                    Handsontable.renderers.TextRenderer.apply(this, arguments);
                    td.style.backgroundColor = 'silver';
                };
            }
            return cellProperties;
        }
            });

            var searchField = document.getElementById('search');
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
      // status "ada isian belum tersimpan" → induk (@dirty-change) → <mode-tabs :dirty>
      setDirty(v) {
        if (this.dirty === v) { return; }
        this.dirty = v;
        this.$emit('dirty-change', v);
      },
      save() {
        this.loading = true;
        const data = this.hot.getData();
        const temp = [];

        data.forEach(item => {
            if (item[1]) {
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

                this.generateUUID();
                this.loadListData();
            }
            this.loading = false;
        })
      },
      loadListData(){
        this.loading = true;
        axios.get(`${this.postUrl}/getListEditWebgrid`)
              .then(response => {
                  if (response.data) {
                    var data = response.data;

                    if(data.list.length == 0){
                        this.maxRow = 10;
                    }
                    
                    this.listOpd = data.opd;
                    this.items = data.list;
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