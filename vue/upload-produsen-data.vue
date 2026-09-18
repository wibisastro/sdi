<template>
    <div>
        <b-modal id="modal-upload" :title="'Upload Data ' + headerLabel" v-model="isOpen" hide-footer>
        <div class="row" id="myForm">
            <div class="col-lg-12">
                <div class="main-box">
                    <div class="main-box-body clearfix">
                        <label>Upload Dokumen (kml, shp, csv, xml)</label>
                        <b-form-file multiple
                            v-model="files"
                            placeholder="Masukan File">
                        </b-form-file>
                        <template v-if="progress > 0">
                            <b-progress :value="progress" :max="progressMax" variant="primary" height="3px"></b-progress>
                        </template>
                        <template v-if="uploaded_files.length">
                            <div role="tablist">
                                <b-card no-body class="mt-2">
                                    <b-card-header style="cursor: pointer;" header-tag="header" class="p-1 clearfix" role="tab" v-b-toggle.toggle-2>
                                        <span>Berkas Unggahan</span>
                                        <span class="float-end me-2"><i class="fa gray" :class="{'fa-chevron-down': collapse, 'fa-chevron-up': !collapse}" style="font-size:13px;"></i></span>
                                    </b-card-header>
                                    <b-collapse id="toggle-2" visible role="tabpanel">
                                        <b-card-body class="py-2">
                                            <ol class="px-2 my-0">
                                                <li v-for="(file, i) in uploaded_files" v-bind:key="i" class="clearfix">
                                                    <span>{{file.label}}</span>
                                                    <span class="float-end" style="cursor: pointer;" @click="removeUploadedFile(i)">
                                                        <i title="Hapus" class="fa fa-trash red"></i>
                                                    </span>
                                                    <span class="float-end me-2" style="cursor: pointer; color: blue;" @click="download(file.filename)">
                                                        <i title="Download" class="fa fa-download"></i>
                                                    </span>
                                                </li>
                                            </ol>
                                        </b-card-body>
                                    </b-collapse>
                                </b-card>
                            </div>
                        </template>
                    </div>
                    <div class="form-group">
                        <hr>
                        <div class="float-end">
                            <button class="btn btn-primary"
                                    @click="upload()"
                                    :disabled="loading"
                                    data-test="button-form-submit">
                                    <b-spinner v-if="loading" small></b-spinner> Upload
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </b-modal>
        <div class="md-overlay"></div>
    </div>
</template>

<script>
module.exports  = {
    name: "upload-produsen-data",
    components: {
        'gov2component': httpVueLoader('/sdi/vue/gov2component.vue'),
    },
    data: function () {
        return {
            isOpen: false,
            files: [],
            options: {
                postUrl: "/sdi/produsendata",
                allowed_mime_types: ["kml","shp","csv","xml"],
            },
            uploaded_files: Array.isArray(this.value) ? this.value : [],
            errors: [],
            row: [],
            getUrl: 'produsendata',
            collapse: false,
            loading: false,
            progressMax: 100,
            progress: 0,
            instance: null
        }
    },
    computed: {
        headerLabel: function() {
            var row = this.row;
            var label = null;

            if(row.wilayah_level){
                label = '(' + row.wilayah_level.toUpperCase() + ' - ' + row.wilayah_nama.toUpperCase() + ')';
            }

            return label;
        },
    },
    mounted() {
        eventBus.$on('bv::collapse::state', (collapseId, isJustShown) => {
            if (collapseId === 'toggle-2') {
                this.collapse = !isJustShown;
            }
        })
    },
    methods: {
        isOpenUpload: function (param) {
            var row = param.data;
            var instance = param.instance;

            this.loadFiles(row);
            this.row = row;
            this.instance = instance;

            this.isOpen = true;
        },
        download: function(filename){
            var payload = {
                cmd: 'downloadFile',
                data: {
                    id: this.row.id,
                    filename: filename
                }
            };

            axios.post(this.options.postUrl, payload)
            .then(response => {
                var data = response.data;
                if(data){
                    var text = data;
                    var type = 'text/plain';

                    var pom = document.createElement('a');
                    var bb = new Blob([text], {type: type});

                    pom.setAttribute('href', window.URL.createObjectURL(bb));
                    pom.setAttribute('download', filename);

                    pom.dataset.downloadurl = [type, pom.download, pom.href].join(':');
                    pom.draggable = true;
                    pom.classList.add('dragout');
                    pom.click();
                }
            })
            .catch(e => {
                console.log(e);
            })
        },
        removeUploadedFile(index) {
            const vm = this;
            const config = {
                headers: {
                    'Content-Type': 'multipart/form-data'
                },
                withCredentials: true
            }

            const payload = {
                cmd: 'uploaded_del',
                data: {
                    id: this.row.id,
                    filename: this.uploaded_files[index]['filename']
                }
            }

            this.uploaded_files.splice(index, 1);

            axios.post(this.options.postUrl, payload, config)
            .catch(e => {console.log(e)})
            .then(res => {
                if (res.hasOwnProperty('data')) {
                    this.openNotif(res.data.notification, res.data.class);
                    // this.resetState();
                }
            })
        },
        upload: function() {
            var files = Array.from(this.files);

            const allowed_mime_types = this.options.allowed_mime_types;
            files.forEach((file, i) => {
                var type = file.name.split(".");

                var name = file.name.toLowerCase();
                var newName = name.replace(/desa|kecamatan|_/g, '');

                if (allowed_mime_types.includes(type[1]) == false) {

                    let allowed = allowed_mime_types.map(mime => {
                        const t = mime.split('/')[1].toUpperCase();
                        return t;
                    })
                    allowed = allowed.join(' or ');

                    this.openNotif(`Hanya berkas ${allowed} yang diizinkan. Berkas ${newName} dihapus dari daftar.`, 'warning');
                    delete files[i];
                }
            });

            if (!files.length) {return}

            const formData = new FormData();

            const vm = this;
            const config = {
                onUploadProgress: function(event) {
                    var progress = Math.round( (event.loaded * 100) / event.total );
                    vm.progress = progress;
                },
                headers: {
                    'Content-Type': 'multipart/form-data'
                },
                withCredentials: true
            };

            var params = {
                'id': vm.row.id,
                'wilayah_id': vm.row.wilayah_id,
                'wilayah_level': vm.row.wilayah_level
            };

            formData.append('cmd', 'uploadHandler');
            formData.append('id', vm.row.id);
            formData.append('wilayah_id', vm.row.wilayah_id);

            try {
                var patternFilename = 0;
                var wilayahLevel = vm.row.wilayah_level;
                var row = vm.row;

                if(wilayahLevel == 'kelurahan'){
                    patternFilename = row.wilayah_parent_id +'_'+ row.wilayah_id;
                }else if(wilayahLevel == 'kecamatan'){
                    patternFilename = row.wilayah_id +'_'+ 0;
                }else{
                    patternFilename = 0 +'_'+ 0;
                }

                files.forEach((file, i) => {
                    var name = file.name.toLowerCase();
                    var newName = patternFilename +'_'+ name.replace(/[_\s]+/g, '-');

                    this.uploaded_files.forEach(uFile => {
                        if (uFile.filename.trim() === newName.trim()) {
                            throw newName;
                        }
                    })
                    formData.append(`file-${i}`, file)
                })
            } catch (e) {
                const error = `Berkas ${e} sudah ada`;
                this.openNotif(error, 'warning');
                this.resetState();
                return false;
            }

            this.loading = true;

            var url = this.options.postUrl;
            if(this.instance){
                url = '/sdi/instance_' + this.instance;
            }

            axios.post(url, formData, config)
            .then(res => {
                if (res.hasOwnProperty('data')) {
                    this.uploadSuccess(res.data);
                    this.resetState();

                    eventBus.$emit(`refreshData${this.instance || ''}`);
                }
            })
            .catch(e => {
                this.resetState();
                console.log(e);
            });
        },
        uploadSuccess(data) {
            Object.keys(data).forEach(key => {
                const item = data[key];
                const error = this.translateErrorCode(item.error);

                if (item.error == 0) {
                    this.openNotif(`${item.name} : ${error}`);
                }else{
                    this.openNotif(`${item.name} : ${error}`, 'danger');
                }
            })

            this.resetState();
        },
        translateErrorCode(code) {
            const data = [
                'UPLOAD_ERR_OK: There is no error, the file uploaded with success.',
                'UPLOAD_ERR_INI_SIZE: The uploaded file exceeds the upload_max_filesize directive in php.ini.',
                'UPLOAD_ERR_FORM_SIZE: The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form.',
                'UPLOAD_ERR_PARTIAL: The uploaded file was only partially uploaded.',
                'UPLOAD_ERR_NO_FILE: No file was uploaded.',
                '',
                'UPLOAD_ERR_NO_TMP_DIR: Missing a temporary folder.',
                'UPLOAD_ERR_CANT_WRITE: Failed to write file to disk.',
                'UPLOAD_ERR_EXTENSION:  A PHP extension stopped the file upload.'
            ]
            const val = parseInt(code);
            return data[val];
        },
        resetState() {
            this.loading = false;
            this.isOpen = false;
            this.files = [];
            this.progress = 0;
        },
        openNotif(notification, _class = 'success') {
            const payload = {
                class: _class,
                callback: 'infoSnackbar',
                notification: notification
            }

            eventBus.$emit('openNotif', payload);
        },
        loadFiles(row){
            var payload = {
                cmd: 'getFiles',
                data: {
                    id: row.id,
                    wilayah_id: row.wilayah_id
                }
            };

            axios.post(this.options.postUrl, payload)
                .then(response => {
                    var data = response.data;

                    if(data.data){
                        this.uploaded_files = data.data;
                    }
                })
                .catch(err => eventBus.$emit('openNotif', sdiErr(err)));
        }
    },
    created: function () {
        eventBus.$on('set-upload-produsen-data', this.isOpenUpload);
    },
}
</script>