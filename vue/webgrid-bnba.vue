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
        postUrl: String
      },
      data() {
        return {
          loading: false,
          uuid: '',
          items: [],
          headers: [
            'ID Keluarga','Tahun Dimutakhiran','Provinsi','Kabupaten','Kecamatan','Kelurahan','Kode Kemdagri','Desil Kesejahteraan',
            'Persentil','Alamat','ID Individu','Prioritas Verval','Nama','NIK','Tanggal Lahir','Padan Dukcapil','Jenis Kelamin',
            'Hubungan KK','Status Kawin','Pekerjaan','Status Pekerjaan','Pendidikan','Usia','Kelompok Usia','BPNT','BPUM','BST',
            'PKH','SEMBAKO','Prakerja','KUR'
          ],
          comments: [],
          remaining: [],
          listKecamatan: [],
          listKelurahan: [],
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
                    {type: 'numeric', validator: vm.replaceCharacter, allowEmpty: false},
                    {type: 'numeric', validator: vm.replaceCharacter, allowEmpty: false},
                    {type: 'dropdown', validator: vm.replaceCharacter, source: ['KALIMANTAN TIMUR'], allowEmpty: false},
                    {type: 'dropdown', validator: vm.replaceCharacter, source: ['KUTAI KARTANEGARA'], allowEmpty: false},
                    {type: 'dropdown', validator: vm.replaceCharacter, source: vm.listKecamatan, allowEmpty: false},
                    {type: 'dropdown', validator: vm.replaceCharacter, source: vm.listKelurahan, allowEmpty: false},
                    {type: 'numeric', validator: vm.replaceCharacter, allowEmpty: false},
                    {type: 'numeric', validator: vm.replaceCharacter, allowEmpty: false},
                    {type: 'numeric', validator: vm.replaceCharacter, allowEmpty: false},
                    {type: 'text', validator: vm.replaceCharacter, allowEmpty: false},
                    {type: 'numeric', validator: vm.replaceCharacter, allowEmpty: false},
                    {type: 'dropdown', validator: vm.replaceCharacter, source:['Normal', 'NIK Duplikat'], allowEmpty: false},
                    {type: 'text', validator: vm.validateString, allowEmpty: false},
                    {type: 'text', validator: vm.validateNIP, allowEmpty: false},
                    {type: 'date', validator: vm.replaceCharacter, dateFormat: 'YYYY-MM-DD', correctFormat: true, allowEmpty: false},
                    {type: 'dropdown', validator: vm.replaceCharacter, source:['Padan', 'Tidak Padan'], allowEmpty: false},
                    {type: 'dropdown', validator: vm.replaceCharacter, source:['Laki - Laki', 'Perempuan'], allowEmpty: false},
                    {type: 'dropdown', validator: vm.replaceCharacter, source:['Anak', 'Kepala Keluarga', 'Istri/Suami'], allowEmpty: false},
                    {type: 'dropdown', validator: vm.replaceCharacter, source:['Cerai Mati', 'Belum Kawin', 'Kawin'], allowEmpty: false},
                    {
                      type: 'dropdown',
                      validator: vm.replaceCharacter,
                      source:[
                        'Tidak/Belum Bekerja',
                        'Wiraswasta',
                        'Pekerja Lepas',
                        'Pegawai Swasta',
                        'Petani',
                        'Pedagang',
                        'Pensiunan',
                        'Nelayan',
                        'PNS/TNI/Polri'
                      ],
                      allowEmpty: false
                    },{
                      type: 'dropdown',
                      validator: vm.replaceCharacter,
                      source:[
                        'Kosong',
                        'Pekerja Bebas',
                        'Buruh/Karyawan/Pegawai',
                        'Berusaha Sendiri',
                        'Berusaha dibantu Buruh Tetap/Dibayar',
                        'Pekerja Keluarga/Tidak Dibayar'
                      ],
                      allowEmpty: false
                    },{
                      type: 'dropdown',
                      validator: vm.replaceCharacter,
                      source:[
                        'Tidak/Belum Sekolah',
                        'Masih SD/Sederajat',
                        'Tamat SD/Sederajat',
                        'Masih SLTP/Sederajat',
                        'Tamat SLTP/Sederajat',
                        'Masih SLTA/Sederajat',
                        'Tamat SLTA/Sederajat'
                      ],
                      allowEmpty: false
                    },
                    {type: 'numeric', validator: vm.replaceCharacter, allowEmpty: false},
                    {type: 'text', validator: vm.replaceCharacter, allowEmpty: false},
                    {type: 'dropdown', validator: vm.replaceCharacter, source:['Ya', 'Tidak'], allowEmpty: false},
                    {type: 'dropdown', validator: vm.replaceCharacter, source:['Ya', 'Tidak'], allowEmpty: false},
                    {type: 'dropdown', validator: vm.replaceCharacter, source:['Ya', 'Tidak'], allowEmpty: false},
                    {type: 'dropdown', validator: vm.replaceCharacter, source:['Ya', 'Tidak'], allowEmpty: false},
                    {type: 'dropdown', validator: vm.replaceCharacter, source:['Ya', 'Tidak'], allowEmpty: false},
                    {type: 'dropdown', validator: vm.replaceCharacter, source:['Ya', 'Tidak'], allowEmpty: false},
                    {type: 'dropdown', validator: vm.replaceCharacter, source:['Ya', 'Tidak'], allowEmpty: false}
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
              if (item[0]) {
                temp.push(item);
              }
          });
  
          const payload = {
              cmd: 'save',
              data: temp
          };
  
          axios.post(this.postUrl, payload)
          .catch(e => {
              if (e.hasOwnProperty('response')) {
                  if (e.hasOwnProperty('data')) {
                      if (sdiErr(e).hasOwnProperty('class')) {
                          this.openNotif(sdiErr(e).notification, sdiErr(e).class)
                      }
                  }
              } else {
                  console.log(e);
              }
              this.loading = false;
          })
          .then(res => {
              if (res.hasOwnProperty('data')) {
                  if (res.data.hasOwnProperty('class')) {
                      this.openNotif(res.data.notification, res.data.class);
                      this.clear();
                      this.setDirty(false);
                  } else {
                      let notif = 'Operasi IMPORT berhasil.';
  
                      if (res.data.hasOwnProperty('remaining') && res.data.remaining.length > 0) {
                          this.remaining = res.data.remaining;
                      }
                      // baris yang gagal tetap di grid (remaining) = masih ada yang belum tersimpan
                      this.setDirty(!!(res.data.remaining && res.data.remaining.length > 0));
  
                      if (res.data.hasOwnProperty('comments') && res.data.comments.length > 0) {
                          this.comments = res.data.comments;
                      }
  
                      if (res.data.hasOwnProperty('affected')) {
                          notif = `${notif} ${res.data.affected} dari ${payload.data.length} data berhasil ditambahkan/perbarui. Lihat komentar pada cell untuk keterangan data yang gagal ditambahkan/perbarui, jika ada.`;
                          this.openNotif(notif);
                      }
                  }
              }
              this.loading = false;
          })
        },
        loadWilayah(){
          axios.get(`${this.postUrl}/getWilayahWebgrid`)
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