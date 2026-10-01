<template>
    <select>
        <slot></slot>
    </select>
</template>

<script>
  module.exports = {
    name: "select2-tags",
    props: {
      modalId: String,
      options: {
          required: true,
          type: Array
      },
      modelValue: {
          required: true
      },
      placeholder: String,
      tags: {
          type: Boolean,
          default: true
      },
      castTo: String,
    },
    data: function() {
      return {
          step: 0
      }
    },
    computed: {
        // kompat v-model Vue 2 (prop `value` -> `modelValue`)
        value: {
            get() { return this.modelValue; },
            set(v) { this.$emit('update:modelValue', v); },
        },
      cOptions: function() {
          var _return = [{
              id: this.value,
              text: 'Not Found'
          }];

          if(this.tags === true && Array.isArray(this.value) &&
                  this.value.length > 0) {
              _return = [];

              this.value.forEach(function (x) {
                _return.push({ id: x, text: x });
              });
              // _.each(this.value, function(x) {
              //     _return.push({ id: x, text: x });
              // });
          }

          if(this.options.length > 0) {
              _return = this.options;
          }

          return _return;
      }
    },
    methods: {
      config: function() {
        var vm = this;
        var multiple = false;

        if (this.tags == true) {
            multiple = true;
        }

        var config = {
            placeholder: this.placeholder,
            data: this.cOptions,
            multiple: multiple,
            width: '100%' // lihat select2.vue: 'resolve' menghasilkan 'auto' bila <select> tersembunyi saat init
        };

        return config;
      },

      init: function() {
          var vm = this;

          if(this.options.length > 0 && this.step === 0) {
              $(this.$el)
                .select2(this.config())

              this.step = 1;
          }

          if(this.value === undefined)
              console.warn('Select2 "value" is "undefined". Select2 would not init() before "options" and "value" is ready. Relax! This isn\'t error');

          if((this.tags !== true && this.value !== undefined && this.step === 1) ||
                  (this.tags === true && Array.isArray(this.value) && this.step === 1)) {

              $(this.$el).val(this.value).trigger('change');

              this.step = 2;
          }

          if(this.step === 2) {
              $(this.$el)
              .on('change', function () {
                  var _return = $(this).val();

                  if(vm.tags === true) {
                      var list = $(this).val();

                      // if(vm.castTo === 'integer')
                      //     list = _.map($(this).val(), function(x) {
                      //         return parseInt(x);
                      //     });

                      _return = list;
                  }

                  vm.$emit('update:modelValue', _return);
                });

              this.step = 3;
          }
      }
    },
    mounted: function () {
      var vm = this;

      if (this.modalId) {
        $(`#${this.modalId}___BV_modal_content_`).removeAttr('tabindex');
      }

      this.init();
    },
    watch: {
      value: function (value) {
          this.init();
          if(this.step !== 3)
              return;

          if(this.tags === true && Array.isArray(value) && [...value].sort().join(",") === [...$(this.$el).val()].sort().join(","))
             return;

          var realOptions = $(this.$el).find('option');
          if(realOptions.length === this.cOptions.length) {
              $(this.$el).val(value).trigger('change');
              this.$emit('change');
          }
      },
      options: function (options) {
        this.init();
        if(this.step !== 3)
            return;

        // update options
        $(this.$el).empty().select2(this.config())
              // Reset the value
                .val(this.value).trigger('change');
      }
    },
    destroyed: function () {
      $(this.$el)
          .off()
          .select2("destroy");
    }
  }
  </script>

  <style scoped>

  </style>