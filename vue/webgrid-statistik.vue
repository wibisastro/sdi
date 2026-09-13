<template>
    <div>
        <input
        type="file"
        accept=".xlsx"
        @change="upload"
        />
    </div>
</template>
<script>
    module.exports = {
        name: "webgrid-meta-data-create",
        props: {
            postUrl: String
        },
        data() {
            return {
            }
        },
        methods: {
            upload(e) {
                const file = e.target.files[0];
                if (!file) return;

                const reader = new FileReader();

                reader.onload = (evt) => {
                    const data = new Uint8Array(evt.target.result);

                    // XLSX global dari CDN
                    const workbook = XLSX.read(data, { type: "array" });

                    const sheets = {};

                    workbook.SheetNames.forEach(sheetName => {
                    const sheet = workbook.Sheets[sheetName];

                        sheets[sheetName] = XLSX.utils.sheet_to_json(sheet, {
                            defval: ""
                        });
                    });

                    console.log(sheets);
                };
                reader.readAsArrayBuffer(file);
            }
        }
    }
</script>