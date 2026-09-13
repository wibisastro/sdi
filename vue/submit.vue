<template>
  <b-button :variant="btnVariant" class="float-start" @click="confirm" :disabled="loading || isEmpty">
    <b-spinner small v-if="loading"></b-spinner>
    <span v-if="loading">Submitting...</span>
    <span v-else>{{btnLabel}} {{size}} Baris</span>
  </b-button>
</template>
<script>
module.exports = {
    name: 'submit',
    props: {
        getUrl: {
            type: String,
            default: "submit"
        },
      cmd: {
          type: String,
        default: 'submit'
      },
      btnVariant: {
          type: String,
        default: 'primary'
      },
      btnLabel: {
          type: String,
        default: 'Submit Perubahan Data'
      },
      confirmText: {
          type: String,
        default: 'Note: Submit perubahan data Telaah'
      },
      confirmTitle: {
        type: String,
        default: 'Submit Perubahan Data Telaah'
      }
    },
     computed: {
        isEmpty: function () {
            if (this.size==0) {return true;}
        }
    },
    methods: {
      submit: function () {
        this.loading = true;
        // let url = `${this.getUrl}/${this.cmd}`;
        // if (this.token) {
        //   url = `${url}/${this.token}`;
        // }

        const postData = {
            cmd: this.cmd,
            data: this.checked
        };
        axios.post(this.getUrl, postData)
        // axios.get(url)
            .then(resp => {
              if (resp.data.hasOwnProperty('callback') && resp.data.callback === 'tokenRequired') {
                this[resp.data.callback](resp.data);
                eventBus.$emit('openNotif', resp.data);
              } else {
                eventBus.$emit('resetChecked');
                if(Array.isArray(resp.data)) {
                  resp.data.forEach(message => {
                    eventBus.$emit('openNotif', message);
                  });
                } else {
                  eventBus.$emit('openNotif', resp.data);
                }
              }
              this.loading = false;
            })
            .catch(e => {
                console.log(e)
              this.loading = false;
            });
      },
      confirm : function () {
        const vm = this;
          const el = this.$createElement;
          const message = el('div', {domProps: {class: 'row'}}, [
              el('p',{class: 'text-center'}, 'Apakah anda yakin ? Proses ini tidak dapat dibatalkan.'),
              el('small',{class: 'text-muted', }, vm.confirmText),
          ]);
          this.$bvModal.msgBoxConfirm(message, {
              title: vm.confirmTitle,
              centered: true,
              size: 'sm',
              okVariant: 'danger'
          })
          .then(ok => {
              if (ok) {
                  this.submit();
              }
          }).catch(e => console.log(e));
      },
      tokenRequired: function (data) {
        eventBus.$emit('tokenRequired', data);
      },
      redo(token) {
        if (token) {
          this.token = token
        }
        this.submit();
      },
      setChecked: function (data) {
            let checked=[];
            let size=0;
            for (let key in data) {
                if (data[key]) {
                    checked[size]=data[key];
                    size++;
                }
            }
            this.checked=checked;
            this.size=size;
        },
    },
    created: function () {
      eventBus.$on('tokenAcquired', this.redo);
      eventBus.$on('setChecked', this.setChecked);
    },
    data() {
      return {
        loading: false,
        token: null,
        checked:[],
        size: 0,
      }
    }

}
</script>