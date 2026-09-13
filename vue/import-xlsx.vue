<template>
  <b-row>
    <b-col cols="12">
      <b-row>
        <b-col cols="12">
          <input v-on:change="selectFile" type="file" ref="fileInput" accept="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel" />
        </b-col>
        <br>
        <b-col cols="2">
          <input
            type="number"
            class="form-control"
            placeholder="Start (contoh: 0)"
            v-model.number="startIndex"
          />
        </b-col>

        <!-- End index -->
        <b-col cols="2">
          <input
            type="number"
            class="form-control"
            placeholder="End (contoh: 50)"
            v-model.number="endIndex"
          />
        </b-col>
        <b-col cols="2">
          <button @click="submit" type="button"class="btn btn-primary" :disabled="disabled"><b-spinner v-if="loading" small></b-spinner> Submit</button>
        </b-col>
      </b-row>
    </b-col>
  </b-row>
</template>

<script>
module.exports = {
  name: "importer-xlsx",
  props: {
    postUrl: String,
    delimiter: ';',
    importChunkSize: {
      type: Number,
      default: 1
    }
  },
  data() {
    return {
      startIndex: 0,
      endIndex: 200,
      data: [],
      disabled: true,
      loading: false
    }
  },
  methods: {
    selectFile(event) {
      if (event.target.files[0] && 
          (event.target.files[0].type === 'application/vnd.ms-excel' || 
            event.target.files[0].type === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')) {
        this.file = event.target.files[0];

        this.parseXLS();
      } else {
        this.$refs.fileInput.value = '';
        this.file = '';
        eventBus.$emit('openNotif', {
          class: 'danger',
          callback: 'infoSnackbar',
          notification: 'Upload only XLS/XLSX file.'
        })
      }

    },
    complete(results) {
      if (results.length) {
        this.fields = Object.keys(results[0]);
      }
    },
    parseXLS() {
      const vm = this;

      vm.loading = true;
      var reader = new FileReader();
      reader.onload = function(e) {
        var data = new Uint8Array(e.target.result);
        var workbook = XLSX.read(data, {type: 'array'});

        // vm.generateDataPuskesmas(workbook);
        // vm.generateDataDesa(workbook);
        // vm.generateDataStunting(workbook);
        vm.generate(workbook);
      };

      reader.onerror = function(ex) {
        console.log(ex);
      };

      reader.readAsArrayBuffer(this.file);
      vm.loading = false;
    },
    normalizeKey(key) {
      return key
        .toString()
        .toLowerCase()
        .replace(/\n|↵/g, ' ')
        .replace(/[()]/g, '')
        .replace(/[^a-z0-9 ]/g, '')
        .trim()
        .replace(/\s+/g, '_')
    },
    submit (){
      var data = this.data;

      var newData = [];
      data.forEach(function(x) {
          var newFormated = [
            x.__EMPTY ? x.__EMPTY.toString().replace(/^\s+|\s+$/gm,'') : null,
            x.__EMPTY_1 ? x.__EMPTY_1.toString().replace(/^\s+|\s+$/gm,'') : null,
            x.__EMPTY_2 ? x.__EMPTY_2.toString().replace(/^\s+|\s+$/gm,'') : null,
            x.__EMPTY_3 ? x.__EMPTY_3.toString().replace(/^\s+|\s+$/gm,'') : null,
            x.__EMPTY_4 ? x.__EMPTY_4.toString().replace(/^\s+|\s+$/gm,'') : null,
            x.__EMPTY_5 ? x.__EMPTY_5.toString().replace(/^\s+|\s+$/gm,'') : null,
            x.__EMPTY_6 ? x.__EMPTY_6.toString().replace(/^\s+|\s+$/gm,'') : null,
            x.__EMPTY_7 ? x.__EMPTY_7.toString().replace(/^\s+|\s+$/gm,'') : null,
            x.__EMPTY_8 ? x.__EMPTY_8.toString().replace(/^\s+|\s+$/gm,'') : null,
            x.__EMPTY_9 ? x.__EMPTY_9.toString().replace(/^\s+|\s+$/gm,'') : null,
            x.__EMPTY_10 ? x.__EMPTY_10.toString().replace(/^\s+|\s+$/gm,'') : null,
            x.__EMPTY_11 ? x.__EMPTY_11.toString().replace(/^\s+|\s+$/gm,'') : null,
            x.__EMPTY_12 ? x.__EMPTY_12.toString().replace(/^\s+|\s+$/gm,'') : null,
            x.__EMPTY_13 ? x.__EMPTY_13.toString().replace(/^\s+|\s+$/gm,'') : null,
            x.__EMPTY_14 ? x.__EMPTY_14.toString().replace(/^\s+|\s+$/gm,'') : null,
            x.__EMPTY_15 ? x.__EMPTY_15.toString().replace(/^\s+|\s+$/gm,'') : null,
            x.__EMPTY_16 ? x.__EMPTY_16.toString().replace(/^\s+|\s+$/gm,'') : null,
          ];

          newData.push(newFormated);
      });
      // var chunk = data.slice(this.startIndex, this.endIndex + 1);
      // console.log(data);
      // console.log(chunk);

      // var normalizedData = []
      // for (let i = 0; i < chunk.length; i++) {
      //   var row = chunk[i]
      //   var newRow = {}

      //   for (var key in row) {
      //     if (row.hasOwnProperty(key)) {
      //       var newKey = this.normalizeKey(key)
      //       newRow[newKey] = row[key]
      //     }
      //   }

      //   normalizedData.push(newRow)
      // }

      const payload = {
          cmd: 'importData',
          data: newData
      };

      axios.post(this.postUrl, payload)
      .then(res => {
          if (res && res.data.hasOwnProperty('class') && res.data.class === 'success') {
              eventBus.$emit('openNotif', {
                  class: 'success',
                  callback: 'infoSnackbar',
                  'notification': 'Import data berhasil'
              });
          } else {
              console.log(res.data)
          }
      })
      .catch(e => {
        e.response.hasOwnProperty('data') ? eventBus.$emit('openNotif', e.response.data) : console.log(e);
      })
    },
    generate(workbook){
      var data = XLSX.utils.sheet_to_row_object_array(workbook.Sheets['KESEPAKATAN GEOSPASIAL']);
      this.data = data;

      this.disabled = false;
    },
    generateDataPuskesmas(workbook){
        var data = XLSX.utils.sheet_to_row_object_array(workbook.Sheets['puskesmas']);

        var total = data.length - 3;
        var formated = data.splice(2, total);

        var newData = [];
        formated.forEach(function(x) {
            var formated = Object.values(x);
            var count = formated.length;
            var newFormated = formated.splice(1, count);

            newData.push(newFormated);
        });

        const chunk = this.importChunkSize;
        let i, j;
        for (i = 0, j = newData.length; i < j; i += chunk) {
            const payload = {
                cmd: 'importDataPuskesmas',
                data: newData.slice(i, i + chunk)
            };
            payload.data = newData.slice(i, i + chunk);
            axios.post(this.postUrl, payload)
            .then(res => {
                console.log(res);
                if (res && res.data.hasOwnProperty('class') && res.data.class === 'success') {
                    eventBus.$emit('openNotif', {
                        class: 'success',
                        callback: 'infoSnackbar',
                        'notification': 'Import data Puskesmas berhasil'
                    });
                } else {
                    console.log(res.data)
                }
            })
            .catch(e => {
              e.response.hasOwnProperty('data') ? eventBus.$emit('openNotif', e.response.data) : console.log(e);
            })
        }
    },
    generateDataDesa(workbook){
        var data = XLSX.utils.sheet_to_row_object_array(workbook.Sheets['desa']);

        var total = data.length - 4;
        var formated = data.splice(3, total);

        var newData = [];
        formated.forEach(function(x) {
            var newFormated = [
              x.__EMPTY ? x.__EMPTY.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_1 ? x.__EMPTY_1.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_2 ? x.__EMPTY_2.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_3 ? x.__EMPTY_3.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_4 ? x.__EMPTY_4.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_5 ? x.__EMPTY_5.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_6 ? x.__EMPTY_6.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_7 ? x.__EMPTY_7.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_8 ? x.__EMPTY_8.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_9 ? x.__EMPTY_9.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_10 ? x.__EMPTY_10.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_11 ? x.__EMPTY_11.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_12 ? x.__EMPTY_12.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_13 ? x.__EMPTY_13.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_14 ? x.__EMPTY_14.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_15 ? x.__EMPTY_15.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_16 ? x.__EMPTY_16.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_17 ? x.__EMPTY_17.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_18 ? x.__EMPTY_18.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_19 ? x.__EMPTY_19.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_20 ? x.__EMPTY_20.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_21 ? x.__EMPTY_21.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_22 ? x.__EMPTY_22.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_23 ? x.__EMPTY_23.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_23 ? x.__EMPTY_24.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_23 ? x.__EMPTY_25.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_23 ? x.__EMPTY_26.toString().replace(/^\s+|\s+$/gm,'') : null,
            ];

            newData.push(newFormated);
        });

        const chunk = this.importChunkSize;
        let i, j;
        for (i = 0, j = newData.length; i < j; i += chunk) {
            const payload = {
                cmd: 'importDataDesa',
                data: newData.slice(i, i + chunk)
            };
            payload.data = newData.slice(i, i + chunk);
            axios.post(this.postUrl, payload)
            .then(res => {
                if (res && res.data.hasOwnProperty('class') && res.data.class === 'success') {
                    eventBus.$emit('openNotif', {
                        class: 'success',
                        callback: 'infoSnackbar',
                        'notification': 'Import data Desa berhasil'
                    });
                } else {
                    console.log(res.data)
                }
            })
            .catch(e => {
              e.response.hasOwnProperty('data') ? eventBus.$emit('openNotif', e.response.data) : console.log(e);
            })
        }
    },
    generateDataStunting(workbook){
        var data = XLSX.utils.sheet_to_row_object_array(workbook.Sheets['BNBA-stunting']);

        var total = data.length;
        var formated = data.splice(2, total);

        var newData = [];
        formated.forEach(function(x) {
            var newFormated = [
              x.__EMPTY ? x.__EMPTY.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_1 ? x.__EMPTY_1.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_2 ? x.__EMPTY_2.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_3 ? x.__EMPTY_3.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_4 ? x.__EMPTY_4.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_5 ? x.__EMPTY_5.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_6 ? x.__EMPTY_6.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_7 ? x.__EMPTY_7.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_8 ? x.__EMPTY_8.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_9 ? x.__EMPTY_9.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_10 ? x.__EMPTY_10.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_11 ? x.__EMPTY_11.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_12 ? x.__EMPTY_12.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_13 ? x.__EMPTY_13.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_14 ? x.__EMPTY_14.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_15 ? x.__EMPTY_15.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_16 ? x.__EMPTY_16.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_17 ? x.__EMPTY_17.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_18 ? x.__EMPTY_18.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_19 ? x.__EMPTY_19.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_20 ? x.__EMPTY_20.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_21 ? x.__EMPTY_21.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_22 ? x.__EMPTY_22.toString().replace(/^\s+|\s+$/gm,'') : null,
              x.__EMPTY_23 ? x.__EMPTY_23.toString().replace(/^\s+|\s+$/gm,'') : null,
            ];

            newData.push(newFormated);
        });

        const chunk = this.importChunkSize;
        let i, j;
        for (i = 0, j = newData.length; i < j; i += chunk) {
            const payload = {
                cmd: 'importDataStunting',
                data: newData.slice(i, i + chunk)
            };
            payload.data = newData.slice(i, i + chunk);
            axios.post(this.postUrl, payload)
            .then(res => {
                if (res && res.data.hasOwnProperty('class') && res.data.class === 'success') {
                    eventBus.$emit('openNotif', {
                        class: 'success',
                        callback: 'infoSnackbar',
                        'notification': 'Import data Stunting berhasil'
                    });
                } else {
                    console.log(res.data)
                }
            })
            .catch(e => {
              e.response.hasOwnProperty('data') ? eventBus.$emit('openNotif', e.response.data) : console.log(e);
            })
        }
    }
  },
}
</script>

<style scoped>

</style>