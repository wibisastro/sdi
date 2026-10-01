<template>
  <select>
    <slot></slot>
  </select>
</template>

<script>
module.exports = {
  name: "select2",
  props: ["options", "modelValue", 'modalId', 'disabled'],
    computed: {
        // kompat v-model Vue 2 (prop `value` -> `modelValue`)
        value: {
            get() { return this.modelValue; },
            set(v) { this.$emit('update:modelValue', v); },
        },
    },
  methods: {
    initialize(options = [], refresh=false) {
      const vm = this;
      const options_ = options.length ? options : this.options;
      if (refresh) {$(this.$el).off().select2("destroy").empty()}
      $(this.$el)
          // init select2
          // width eksplisit: bawaan 'resolve' memakai lebar <select> saat init; di form Tambah Data modal masih
          // tersembunyi (lebar 0 → 'auto' → kontainer menciut ke isi, minimal bila belum ada nilai).
          .select2({data: options_, width: '100%'})
          .val(this.value)
          .trigger("change")
          // emit event on change.
          .on("change", function() {
            vm.$emit("update:modelValue", this.value);
          });
    }
  },
  mounted: function() {
    if (this.modalId) {
      $(`#${this.modalId}___BV_modal_content_`).removeAttr('tabindex');
    }
    this.initialize();
  },
  watch: {
    value: function(value) {
      // update value
      $(this.$el)
          .val(value)
          .trigger("change");
    },
    options: function(options) {
      this.initialize(options, true)
    },
    disabled (nv) {
      if (nv !== undefined) {
        $(this.$el).prop('disabled', nv)
      }
    }
  },
  destroyed: function() {
    $(this.$el)
        .off()
        .select2("destroy");
  }
}
</script>

<style scoped>

</style>