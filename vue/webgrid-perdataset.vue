<template>
    <b-overlay :show="loading" rounded="sm">
        <div class="row">
          <div class="col-lg-12 mb-3">
            <button class="btn btn-sm btn-primary float-start" @click="confirmSave" :disabled="loading">
                <b-spinner small v-if="loading"></b-spinner>
                <i class="fa fa-save" v-else></i>&nbsp;
                Simpan data
            </button>
          </div>
          <div class="col-lg-12 clearfix">
              <div :id="uuid" v-bind:key="uuid"></div>
          </div>
        </div>
    </b-overlay>
  
    </template>
  
    <script>
  
    import { toRaw } from 'vue'
    module.exports = {
      name: "webgrid-perdataset",
      props: {
        postUrl: String,
        header: Array,
        list: Array,
        isActive: Boolean,
        id: String,
        cmd: {
          type: String,
          default: "saveWebgrid"
        },
        isCustom: {
          type: Boolean,
          default: false
        },
      },
      data() {
        return {
          loading: false,
          uuid: '',
          items: [],
          maxRow: 0,
          xHeader: this.header,
          xId: this.id,
          xList: this.list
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
        replaceCharacter (value, callback) {
          value.toString().replace(/^\s+|\s+$/gm,'');
          callback(true);
        },
        validateNumber (value, callback) {
          var row = value.toString().trim();
    
          if (/^\d+(\.\d+)?$/.test(row)) {
              callback(true);
          } else {
              callback(false);
          }
        },
        loadWebgrid(){
          // Vue 3: this.hot & this.container sengaja TIDAK di data() (bukan Proxy reaktif); uuid berganti tiap simpan -> matikan instance lama
          if (this.hot) { try { this.hot.destroy(); } catch (e) {} this.hot = null; }
          this.container = document.getElementById(this.uuid);

          const dynamicColumns = this.xHeader.map((_, index) => ({
            type: index > 1 ? 'numeric' : 'text',
            // validator: index > 1 ? this.validateNumber : this.replaceCharacter,
            allowEmpty: false,
            readOnly: index < 2
          }));
          let width = Array(this.xHeader.length).fill(70);
          width[0] = 50;
          width[1] = 200;

          const vm = this;
          this.hot = new Handsontable(this.container, {
            data: toRaw(vm.xList),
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
            colWidths: width,
            nestedHeaders: [vm.xHeader],
            columns: dynamicColumns,
            hiddenColumns: {
              columns: [0],
              indicators: true
            },
            comments: true,
            licenseKey: 'non-commercial-and-evaluation', // for non-commercial use only
            themeName: 'ht-theme-classic', // Handsontable >= 16 wajib tema; CSS di view/body.html
            search: false,
            cells(row, col, prop) {
              const cellProperties = {};
              if (col === 0 || col === 1) {
                  cellProperties.renderer = function(hotInstance, td, row, col, prop, value, cellProperties) {
                      Handsontable.renderers.TextRenderer.apply(this, arguments);
                      td.style.backgroundColor = 'silver';
                  };
              }
              return cellProperties;
            }
          });
        },
        confirmSave() {
          const el = this.$createElement;
          const message = el('div', {domProps: {class: 'row'}}, [
              el('p',{class: 'text-center'},
                  'Data akan disimpan. Apakah anda yakin ? ')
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
              cmd: this.cmd,
              data: {
                data: temp,
                id: this.xId
              }
          };
  
          axios.post(this.postUrl, payload)
          .catch(e => {
              this.openNotif(sdiErr(e).notification, sdiErr(e).class);
              this.loading = false;
          })
          .then(res => {
              var data = res && res.data;
              this.loadData();
              if (data) {
                  this.openNotif(data.notification);
              }
              this.loading = false;
          })
        },
        loadData(){
          if(this.isCustom){
            this.getData();
          }else{
            this.loadWebgrid();
          }
        },
        getData(){
          this.loading = true;
          axios.get(`${this.postUrl}/getDataWebgrid`)
            .then(response => {
                var data = response.data;
                if(data){
                  this.xHeader = data.column;
                  this.xList = data.list;
                }

                this.loadWebgrid();
                this.loading = false;
            })
            .catch(err => {
                this.loading = false;
                eventBus.$emit('openNotif', sdiErr(err));
            })
        }
      },
      mounted(){
        if(this.isActive){
          this.loadData();
        }
      },
      created() {
        if(this.isActive){
          this.generateUUID();
        }
      },
    }
    </script>