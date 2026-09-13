<template>
  <input
    class="form-control"
    :class="[size ? 'form-control-' + size : '', state === true ? 'is-valid' : '', state === false ? 'is-invalid' : '']"
    :type="type"
    :value="modelValue"
    :placeholder="placeholder"
    :disabled="disabled"
    :required="required"
    :readonly="readonly || plaintext"
    :autocomplete="autocomplete"
    :min="min" :max="max" :step="step"
    @input="onInput"
    @change="$emit('change', $event.target.value)"
    @blur="$emit('blur', $event)"
    @keyup="$emit('keyup', $event)"
    @keydown="$emit('keydown', $event)" />
</template>
<script>
export default {
  name: 'b-form-input',
  props: {
    modelValue: { default: '' },
    type: { type: String, default: 'text' },
    placeholder: String,
    disabled: Boolean,
    required: Boolean,
    readonly: Boolean,
    plaintext: Boolean,
    autocomplete: String,
    size: String,
    state: { default: null },
    debounce: { type: [Number, String], default: 0 },
    trim: Boolean,
    number: Boolean,
    lazy: Boolean,
    min: [String, Number], max: [String, Number], step: [String, Number],
  },
  emits: ['update:modelValue', 'input', 'change', 'blur', 'keyup', 'keydown'],
  data() { return { timer: null } },
  methods: {
    onInput(e) {
      let v = e.target.value
      if (this.trim) v = v.trim()
      if (this.number && v !== '' && !isNaN(v)) v = Number(v)
      const emit = () => { this.$emit('update:modelValue', v); this.$emit('input', v) }
      const d = Number(this.debounce) || 0
      if (d > 0) { clearTimeout(this.timer); this.timer = setTimeout(emit, d) } else emit()
    },
  },
}
</script>
<!-- Shim kompat bootstrap-vue (rencana/sdi-staging.md §3c). Hapus bila bv.js framework sudah menutup tag ini. -->
