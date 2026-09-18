<template>
<div>
    <b-modal id="modal-tall" :title="`Form ${formNames}`" v-model="isOpen" hide-footer>
    <div class="row" id="myForm">
        <div class="col-lg-12">
            <div class="main-box">
                <div class="form-group"></div>
                <div class="main-box-body clearfix">
                    <form @submit.prevent="onSubmit" @keydown="form.errors.clear($event.target.name)">

                        <!-- Vue 3: v-if berprioritas di atas v-for pada elemen yang sama (val undefined) -> pisahkan lewat <template v-for> -->
                        <template v-for="(val, key) in fields" v-bind:key="key">
                        <div class="form-group"
                             :class="{'form-group-select2': val.type === 'select', 'has-error': form.errors.has(val.name)}"
                             v-if="val.name !== 'cmd'">

                            <label :for="val.name" v-if="val.type !== 'hidden' && val.label !== ''">
                                {{ val.label === 'Set Label' ? '' : val.label }} {{ val.label === 'Set Label'  ? formNames  : ''  }}
                                <span class="red" v-if="val.required">*</span>
                            </label>
                            
                            <!-- field type hidden -->
                            <input :id="val.name" type="hidden" class="form-control"
                                   v-model="form[val.name]"
                                   v-if="val.type === 'hidden'"
                                   v-numeric="val.hasOwnProperty('directive') && val.directive === 'numeric'"
                                   :data-test="`input-${val.name}`">

                            <!-- field type checkbox -->
                            <!-- <input :id="val.name" type="checkbox"
                                   :placeholder="val.placeholder"
                                   v-model="form[val.name]"
                                   :disabled="val.disabled"
                                   :value="val.value"
                                   v-if="val.type === 'checkbox'"
                                   :data-test="`input-${val.name}`"> -->
                            <b-form-checkbox
                                v-if="val.type === 'checkbox'"
                                :id="val.name"
                                v-model="form[val.name]"
                                :value="val.checked ?? 1"
                                :unchecked-value="val.unchecked ?? 0">
                                {{ val.value ?? '' }}
                            </b-form-checkbox>

                            <!-- field type switch -->
                            <b-form-checkbox switch 
                                v-if="val.type === 'switch'" 
                                :id="val.name" 
                                :disabled="val.disabled" v-model="form[val.name]">
                            </b-form-checkbox>

                            <!-- field type text -->
                            <input :id="val.name" type="text" class="form-control"
                                   :placeholder="val.placeholder"
                                   v-model="form[val.name]"
                                   :maxlength="val.maxlength"
                                   :minlength="val.minlength"
                                   :disabled="val.disabled"
                                   v-if="!val.type"
                                   v-numeric="val.hasOwnProperty('directive') && val.directive === 'numeric'"
                                   :data-test="`input-${val.name}`"
                                   >

                             <!-- field type number -->
                            <input :id="val.name" type="text" class="form-control"
                                   :placeholder="val.placeholder"
                                   v-model="form[val.name]"
                                   :disabled="val.disabled"
                                   v-if="val.type === 'number'"
                                   :maxlength="val.maxlength"
                                   :minlength="val.minlength"
                                   :data-test="`input-${val.name}`"
                                   oninput="this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*?)\..*/g, '$1');">

                            <!-- field type date -->
                            <input :id="val.name" type="date" class="form-control"
                                   placeholder="dd-mm-yyyy"
                                   v-model="form[val.name]"
                                   :disabled="val.disabled"
                                   v-if="val.type === 'date'"
                                   :min="val.hasOwnProperty('min') ? val.min : ''"
                                   :max="val.hasOwnProperty('max') ? val.max : ''"
                                   v-numeric="val.hasOwnProperty('directive') && val.directive === 'numeric'"
                                   :data-test="`input-${val.name}`">
                                   
                            <!-- field type password -->
                            <input :id="val.name" type="password" class="form-control"
                                   :placeholder="val.placeholder"
                                   v-model="form[val.name]"
                                   :disabled="val.disabled"
                                   v-if="val.type === 'password '"
                                   :data-test="`input-${val.name}`">

                            <!-- field type select -->
                            <select class="form-control"
                                    :id="val.name"
                                    :multiple="val.type === 'select' && val.multiple"
                                    v-model="form[val.name]"
                                    :disabled="val.disabled || val.disabled_dsn == `${disabledDsn}` || val.disabled_children == `${disabledChildren}`"
                                    @change="form.errors.clear($event.target.name)"
                                    v-if="val.type === 'select'"
                                    :data-test="`input-${val.name}`">
                                <option disabled v-if="!val.multiple" :value="undefined">-- Select Dropdown --</option>
                                <option :disabled="isDisabled[key2]"
                                        v-for="(val2, key2) in val.options"
                                        :value="key2" v-bind:key="key2">{{val2}}</option>
                            </select>
                            
                            <gov2component v-model="form[val.name]"
                                 v-if="val.type == 'gov2component'" 
                                 :component-name="val.name"
                                 :is-filter-unit="isFilterUnit"
                                 :options="val.hasOwnProperty('options') ? val.options : undefined"
                                 :get-url="getUrl"
                                 :last-level="lastLevel">
                            </gov2component>

                            <textarea class="form-control"
                                      :disabled="val.disabled"
                                      :placeholder="val.placeholder"
                                      v-model="form[val.name]"
                                      v-if="val.type === 'textarea'"
                                      :data-test="`input-${val.name}`">
                            </textarea>

                            <!-- form field help-block -->
                            <span class="help-block"
                                  v-text="form.errors.get(val.name)"
                                  v-if="form.errors.has(val.name)">
                            </span>
                        </div>
                        </template>

                        <div class="form-group">
                            <hr>
                            <div class="float-end">
                                <button class="btn btn-primary"
                                        :disabled="form.errors.any() || loading"
                                        data-test="button-form-submit">
                                    <b-spinner small v-if="loading"></b-spinner>
                                    {{ customButton.hasOwnProperty('caption') ? customButton.caption : submit }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    </b-modal>
    <div class="md-modal md-effect-1" id="modal-1" :class="{'md-show': isConfirm}">
        <div class="md-content">
            <div class="modal-body">
                <span v-if="isDel">Data dengan nomor ID "{{ delData }}" akan dihapus</span>
                <span v-if="isHasChildren">Data ini tidak dapat dihapus karena memiliki sub-data sebanyak {{childrenData}} baris.</span>
            </div>
            <div class="modal-footer">
                <form @submit.prevent="onSubmit">
                    <button type="submit" class="btn btn-danger" @click="delProceed" v-if="isDel" :disabled="loading">
                    <b-spinner small v-if="loading"></b-spinner>
                    Delete</button>
                    <button type="button" class="btn btn-secondary" @click="isConfirm=false">Cancel</button>
                </form>
            </div>
        </div>
    </div>
    <div class="md-overlay"></div>
</div>
</template>

<script>
module.exports  = {
    name: "sdi-formfield",
    components: {
        'gov2component': httpVueLoader('/sdi/vue/gov2component.vue'),
    },
    props: {
        getUrl: String,
        fieldUrl: String,
        action: String,
        show: Boolean,
        parent_id: {
            type: Number,
            default: 0
        },
        multipleForm: {
            type: Boolean,
            default: false
        },
        disabledDsn: false,
        isFilterUnit: {},
        isLastLevel:{},
    },

    data: function () {
        return {
            isConfirm: false,
            isOpen: false,
            submit: 'Simpan',
            fields: [],
            delData: '',
            isDel: true,
            isHasChildren: false,
            isDisabled: [],
            form: new Form(this.fields),
            scrollOptions: {
                easing: 'ease-in',
                x: false,
                y: true
            },
            selected: [],
            onInstance: '',
            customButton:[],
            disabledChildren: false,
            loading:false,
            lastLevel: ''
        }
    },

    methods: {
        resetButton: function () {
            eventBus.$emit('resetButton');
            this.toggleForm();
        },
        scrollTo: function () {
            // vue-scrollto (Vue 2) tidak dimuat di Vue 3; $scrollTo disediakan sdi-compat.js (scrollIntoView)
            if (typeof this.$scrollTo === 'function') { this.$scrollTo('#myForm', 500, this.options); }
        },
        toggleForm: function (form) {
            this.isOpen = form;
            this.form['cmd'] = 'add';
            this.submit = 'Simpan';
            this.form.reset();
        },
        onSubmit: function () {
            let url = this.action;
            this.loading=true;
            if (this.multipleForm && this.onInstance)
            {
                url = `instance_${this.onInstance}`;
            }
            this.form.submit('post', url)
                .then(data => this.formSuccess(data))
                .catch(error => this.formFail(error));
        },
        responseBox: function (data) {
            eventBus.$emit('responseBox', data);
        },
        refreshBrowser: function () {
            location.reload();
        },
        formSuccess: function (data) {
            const parent_id = data && data.hasOwnProperty('parent_id') ? data.parent_id : 0;
            this.isOpen = false;
            this.confirmClose(); // #10844: tanpa ini md-modal + md-overlay tetap terbuka setelah del
            this.loading=false;
            eventBus.$emit(`refreshData${this.onInstance}`, parent_id);
            eventBus.$emit('openNotif', data);
            eventBus.$emit('loadButtonPpk');
            if (data['callback']) {this[data['callback']]()}
        },
        formFail: function (data) {
            this.loading=false;
            this.confirmClose(); // #10844: del gagal pun harus melepas overlay; pesannya lewat openNotif
            eventBus.$emit('openNotif', data);

            if (data['callback']) {this[data['callback']]()}
        },
        formEdit: function (fields) {
            this.form.reset();
            this.isOpen = true;

            for (let field in fields)
            {
                this.form[field] = fields[field];
            }

            this.form['cmd'] = 'update';
            this.submit = 'Simpan';
            this.scrollTo();
        },
        formConfirmDel: function (data) {
            this.isConfirm = true;
            this.delData = data;
            this.isDel = true;
            this.isHasChildren = false;
        },
        formConfirmHasChildren: function (data) {
            this.isConfirm = true;
            this.childrenData = data;
            this.isDel = false;
            this.isHasChildren = true;
        },
        delProceed: function () {
            this.form['id'] = this.delData;
            this.form['cmd'] = 'del';
        },
        confirmClose: function () {
            this.isConfirm = false;
        },
        setFields: function (data) {
            this.fields = Object.assign({}, data);

            this.setLevel(1);

            if (this.show) {
                this.form['cmd'] = this.fields[0]['value'];
                this.submit = this.fields[0]['label'];
            }
            this.listenComponent();
        },
        setParentId: function (id) {
            if (id === -1) {
                this.form['parent_id'] = this.parent_id;
            } else {
                this.form['parent_id'] = id;
            }
        },
        setLevel: function (level) {
            let data = this.fields;

            for (let field in data) {
                if (data[field]['name'] == 'level') {
                    for (let option in data[field]['options']) {
                        if (option == level || option == level+1) {
                            this.isDisabled[option] = false;
                            this.form['level'] = option;
                        } else {
                            this.isDisabled[option] = true;
                        }
                    }
                }
            }
        },
        listenComponent: function () {
            let data = this.fields;

            for (let field in data) {
                if (data[field]['type'] === 'gov2component') {
                    eventBus.$on('setField' + data[field]['name'], this.setField);
                }
            }
        },
        setField: function (data) {
            this.form[data['name']] = data['value'];
        },
        setActiveInstance: function (instance) {
            this.onInstance = instance;
        },
        setChain: function (value) {
            
            let field2 = null;
            let field3 = null;
            Object.keys(this.fields).forEach(key => {
                const _field = this.fields[key];
                const _field2 = this.fields[key];
                const _field3 = this.fields[key];
                
                if (_field.hasOwnProperty('chained_to') && _field.chained_to === value.name) { 
                    this.form[_field['name']] = value[_field['chained_to_on_field']];  
                }

                if (_field2.hasOwnProperty('chained_to2'))
                {
                    if (_field2.chained_to2 === value.name)
                    {
                        field2 = _field2;
                        
                    }
                }

                if (_field3.hasOwnProperty('chained_to3'))
                {
                    if (_field3.chained_to3 === value.name)
                    {
                        field3 = _field3;
                    }
                }

            });

            if(field2){
                this.form[field2['name']] = value[field2['chained_to_on_field2']];
            }

            if(field3){
                this.form[field3['name']] = value[field3['chained_to_on_field3']];
            }
            
        },
        setButton: function (data) {
            this.customButton=data;
            this.form['cmd'] = data['cmd'];
            this.submit = data['caption'];
        },
        dissChildren: function(data){
            this.disabledChildren = data
        },
        setlastLevel: function(data){
            this.lastLevel = data.level_label;
        }
    },
    created: function () {
        // console.log(this.getUrl);
        // console.log(this.parent_id);
        eventBus.$on('disabledChildren', this.dissChildren);
        eventBus.$on('toggleClick', this.toggleForm);
        eventBus.$on('coyOpenForm', this.toggleForm);
        eventBus.$on('dataEdit', this.formEdit);
        eventBus.$on('dataDel', this.formConfirmDel);
        eventBus.$on('hasChildren', this.formConfirmHasChildren);
        eventBus.$on('onInstance', this.setActiveInstance);

        axios.get(this.fieldUrl)
            .then(response => this.setFields(response.data))
            .catch(error => console.log(sdiErr(error)));

        eventBus.$on('refreshPath', this.setParentId);
        eventBus.$on('setLevel', this.setLevel);
        eventBus.$on('toggleForm', this.toggleForm);
        eventBus.$on('setButton', this.setButton);
        eventBus.$on('lastLevel', this.setlastLevel);

        if (this.show) {
            this.isOpen = false;
        }

        eventBus.$on('set_chain', this.setChain)
    },
    unmounted() {
        console.log('destroyed')
    },
    directives: {
        numeric: {
            update: function (el, binding) {
                if ((!binding.hasOwnProperty('value')) || binding.value)
                {
                    if (el.value.length > 0)
                    {
                        el.value = el.value.replace(/[a-zA-Z\D]+/i, '');
                    }
                }
            }
        }
    },
     computed:{
        formNames: function () {
            var caption = '';
            if(this.isLastLevel){
                var obj = this.isLastLevel.find(e=>e.last_level == this.lastLevel);
                if(obj){
                    var arr = Object.entries(obj);
                    caption = arr[1][1];
                }
            }
            return caption;
        }
    },
    watch: {
        onInstance: function () {
            if (this.multipleForm)
            {
                this.fields = [];
                axios.get(`${this.fieldUrl}/${this.onInstance}`)
                    .then(response => {this.setFields(response.data)})
                    .catch(error => eventBus.$emit('openNotif', sdiErr(error)));
            }
        },
        form: function () {
            if (this.form.hasOwnProperty('errors'))
            {
                this.form.errors.clear()

            } else {

            }
        },
        customButton: function () {
            if (this.customButton.hasOwnProperty('cmd'))
            {
                this.form.cmd = this.customButton.cmd
            }
        }
    }
}
</script>

<style scoped>

form > .form-group > label,
form > .form-group > input,
form > .form-group > select,
form > .form-group > textarea  {
    font-size: 14px !important;
}
    .required {
        color: red;
    }

</style>