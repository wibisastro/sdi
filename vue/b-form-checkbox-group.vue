<template>
  <div>
    <div v-for="(opt, i) in normalized" :key="i" class="form-check" :class="stacked ? '' : 'form-check-inline'">
      <input class="form-check-input" type="checkbox" :id="uid + '_' + i" :name="name" :value="opt.value"
        :checked="isChecked(opt.value)" :disabled="disabled || opt.disabled" @change="toggle(opt.value, $event.target.checked)" />
      <label class="form-check-label" :for="uid + '_' + i">{{ opt.text }}</label>
    </div>
  </div>
</template>
<script>
let seq = 0
export default {
  name: 'b-form-checkbox-group',
  props: { modelValue: { type: Array, default: () => [] }, options: { type: Array, default: () => [] }, name: String, stacked: Boolean, disabled: Boolean },
  emits: ['update:modelValue', 'change', 'input'],
  data() { return { uid: 'bfcg' + (++seq) } },
  computed: {
    normalized() {
      return this.options.map(o => (o && typeof o === 'object')
        ? { value: o.value, text: o.text ?? o.html ?? String(o.value), disabled: !!o.disabled }
        : { value: o, text: String(o), disabled: false })
    },
  },
  methods: {
    isChecked(v) { return (this.modelValue || []).includes(v) },
    toggle(v, on) {
      const next = (this.modelValue || []).slice()
      const i = next.indexOf(v)
      if (on && i < 0) next.push(v); else if (!on && i >= 0) next.splice(i, 1)
      this.$emit('update:modelValue', next); this.$emit('input', next); this.$emit('change', next)
    },
  },
}
</script>
<!-- Shim kompat bootstrap-vue (rencana/sdi-staging.md §3c). Hapus bila bv.js framework sudah menutup tag ini. -->
