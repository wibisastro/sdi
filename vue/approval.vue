<template>
  <div>
    <button title="Approval" type="button" class="btn btn-success btn-sm" @click="approval(item)" :disabled="loading">
      <i class="fa fa-check"></i> <b-spinner v-if="loading" small></b-spinner>
    </button>
    <button title="History" type="button" class="btn btn-secondary btn-sm" @click="history(item)" :disabled="loading">
      <i class="fa fa-table"></i> <b-spinner v-if="loading" small></b-spinner>
    </button>
    <!-- <button type="button" class="btn btn-secondary btn-sm" @click="history(item)"><i class="fa fa-table"></i></button> -->
    <!-- <b-dropdown right size="sm" block text="Action" variant="secondary">
      <b-dropdown-item @click="approval(item)">
        <i class="fa fa-check"></i>&nbsp; Approval
      </b-dropdown-item>
      <b-dropdown-item @click="history(item)">
        <i class="fa fa-history"></i>&nbsp; History
      </b-dropdown-item>
    </b-dropdown> -->

    <!-- #11194: modal dipasang hanya saat diklik. BModal framework (frontend/src/bv.js) selalu merender DOM penuh dan membuat
         bootstrap.Modal saat mounted → dulu 1 modal per baris (300 di pembinadata, id kembar "modal-upload").
         Tombol approval tetap per baris; yang ada di DOM paling banyak satu modal. -->
    <b-modal v-if="modalSiap" id="modal-upload" :title="item.nama" v-model="isOpen" hide-footer @hidden="modalSiap = false">
      <div class="row" id="myForm">
        <div class="col-lg-12">
          <div class="main-box">
            <template v-if="bolehTelaah">
              <div class="form-group text-center">
                <label>Review</label>
                <select class="form-control" v-model="review" :disabled="loading">
                    <option v-for="x in options" v-bind:key="x.id" :value="x.id">
                        {{ x.nama }}
                    </option>
                </select>
              </div>
              <div class="form-group text-center">
                <label>Catatan</label>
                <textarea v-model="notes" class="form-control" placeholder="Masukan Catatan" :disabled="loading"></textarea>
              </div>
              <div class="form-group text-center" v-if="showTimer">
                <small>Approval membutuhkan waktu, mohon tunggu...</small>
                <br>
                <small><b>{{ minutes }} : {{ seconds }}</b></small>
              </div>
            </template>
            <template v-else>
              <div class="form-group text-center">
                <p>Data belum ditelaah oleh Walidata Pendukung !</p>
              </div>
            </template>
            <div class="form-group" v-if="bolehTelaah">
              <hr>
              <div class="float-end">
                <button 
                  @click="simpan()"
                  class="btn btn-primary"
                  :disabled="loading || !review"
                  data-test="button-form-submit">
                  <b-spinner v-if="loading" small></b-spinner> Simpan
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </b-modal>
  </div>
</template>

<script>
module.exports = {
  name: "approval",
  props: {
    getUrl: String,
    postUrl: String,
    item: Object,
    instance: String,
    isTypeApproval: String,
  },
  data() {
    return {
      isOpen: false,
      modalSiap: false,
      loading: false,
      row: this.item,
      fields: [],
      notes: null,
      review: null,
      pendukung: null,
      options: [],
      showTimer: false,
      totalTimeInSeconds: 0,
      minutes: 0,
      seconds: 0,
      timer: null,
    }
  },
  computed: {
    // #11193: form tampil bila Walidata Pendukung sudah menelaah, atau penelaah sesi tidak perlu menunggunya
    // (Pendukung sendiri, Pembina Spasial/PUTR, menu Pembina Data → item.bebas_syarat).
    bolehTelaah: function () {
      return this.pendukung == 'Walidata Pendukung'
        || ['Walidata Pendukung', 'Pembina Spasial'].includes(this.item.penelaah)
        || !!this.item.bebas_syarat;
    },
  },
  methods: {
    approval: async function(item){
      this.reset();

      if(item.penelaah == 'Pembina Data'){
        this.options = [
          {id: 'approved', nama: 'Approved'},
          {id: 'advise', nama: 'Advise'}
        ];
      }else{
        this.options = [
          {id: 'approved', nama: 'Approved'},
          {id: 'rejected', nama: 'Rejected'}
        ];
      }

      this.getData(item);
    },
    getData: function(item){
      this.loading = true;

      var payload = {
        cmd: 'getApproval',
        data: {
            item: item
        }
      };

      axios.post(this.postUrl, payload)
      .then(response => {
        var data = response.data;
        if(data){
          if(data.approval){
            this.review = data.approval;
          }

          if(data.pendukung){
            this.pendukung = data.pendukung;
          }
        }
        
        this.loading = false;
        this.modalSiap = true; // BModal.mounted() langsung show() karena modelValue sudah true
        this.isOpen = true;
      })
      .catch(err => {
          eventBus.$emit('openNotif', sdiErr(err));
          this.loading = false;
      })
    },
    simpan: async function(){
      this.loading = true;

      if(this.review == 'rejected' && (this.notes == '' || this.notes == null)){
        var notification = {
          class: 'warning',
          callback: 'infoSnackbar',
          notification: 'Berikan Catatan !'
        };

        eventBus.$emit('openNotif', notification);
        this.reset();

        return;
      }

      this.showTimer = true;
      this.startTimer();

      if(this.item.wilayah_level == 'kelurahan'){
        await this.approvalKelurahan();
      }else if(this.item.wilayah_level == 'kecamatan'){
        await this.approvalKecamatan();
      }else{
        await this.approvalKabupaten();
      }

      eventBus.$emit(`refreshData${this.instance}`, this.item.wilayah_id);
      this.reset();
    },
    approvalKabupaten: async function(){
      var payload = {
          cmd: 'approvalKabupaten',
          data: {
              item: this.item,
              review: this.review,
              notes: this.notes
          }
      };

      await axios.post(this.postUrl, payload)
      .then(response => {
          var data = response.data;
          if(data){
            eventBus.$emit('openNotif', data);
          }
      })
      .catch(err => {
          eventBus.$emit('openNotif', sdiErr(err));
          this.reset();
      })
    },
    approvalKecamatan: async function(){
      var payload = {
          cmd: 'approvalKecamatan',
          data: {
              item: this.item,
              review: this.review,
              notes: this.notes
          }
      };

      await axios.post(this.postUrl, payload)
      .then(response => {
          var data = response.data;
          if(data){
            eventBus.$emit('openNotif', data);
          }
      })
      .catch(err => {
          eventBus.$emit('openNotif', sdiErr(err));
          this.reset();
      })
    },
    approvalKelurahan: async function(){
      var payload = {
          cmd: 'approvalKelurahan',
          data: {
              item: this.item,
              review: this.review,
              notes: this.notes,
          }
      };

      await axios.post(this.postUrl, payload)
      .then(response => {
          var data = response.data;
          if(data){
            eventBus.$emit('openNotif', data);
          }
      })
      .catch(err => {
          eventBus.$emit('openNotif', sdiErr(err));
          this.reset();
      })
    },
    reset: function() {
      this.loading = false;
      this.isOpen = false;
      this.options = [];
      this.review = null;
      this.notes = null;
      this.showTimer = false;
      this.stopTimer();
    },
    startTimer: function() {
      this.timer = setInterval(() => {
          this.totalTimeInSeconds += 1;
          this.minutes = Math.floor(this.totalTimeInSeconds / 60);
          this.seconds = this.totalTimeInSeconds % 60;
      }, 1000);
    },
    stopTimer: function() {
      clearInterval(this.timer);
      this.timer = null;
      this.minutes = 0;
      this.seconds = 0;
      this.totalTimeInSeconds = 0;
    },
    history: function(item) {
      this.loading = true;

      if(!item.hasOwnProperty('history') || !item.history) {
        axios.get(`${this.getUrl}/history/${item.id}`)
            .then(resp => {
              this.item.history = resp.data.data;
              resp.data.fields.forEach((key, i) => this.fields[i] = key);
              this.popupHistory(item);
              this.loading = false;
            })
            .catch(e => console.log(e))
      } else {
        this.popupHistory(item);
        this.loading = false;
      }
    },
    popupHistory: function(item) {
      const vm = this;
      const el = this.$createElement;
      const table = el('div', {class: 'row'}, [
        el('div', {class: 'col-md-12'}, [
          el('b-table', {
            props: {
              items: item.history,
              fields: vm.fields,
              showEmpty: true,
              striped: true,
              outlined: true
            }
          })
        ]),
      ]);
      this.$bvModal.msgBoxOk(table, {
        title: `Approval History of ${item.nama}`,
        centered: true,
        size: 'xl',
        okTitle: 'Close',
        noCloseOnBackdrop: true,
        noCloseOnEsc: true
      })
      .then().catch(e => console.log(e));
    },
    deleteHistory: function() {
      if(this.item.hasOwnProperty('history')) {
        delete this.item.history;
      }
    },
    popUpMap() {
      eventBus.$emit('popUpMap');
    },
  },
}
</script>

<style scoped>
.pointer {
  cursor: pointer;
}
</style>