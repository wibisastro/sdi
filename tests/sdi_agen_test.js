'use strict';

const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = path.join(__dirname, '..');
const helper = fs.readFileSync(path.join(root, 'js', 'sdi-agen.js'), 'utf8');
const window = { agenPanelTersedia: () => true, location: { hostname: 'sumenepkab.gov3.id' }, console };
vm.createContext({ window, console, String, Number });
vm.runInContext(helper, vm.createContext({ window, console, String, Number }));
const agen = window.SDIAgen;

assert.strictEqual(agen.model, 'sdi-sumenep');
assert.strictEqual(agen.tersedia(), true);
window.agenPanelTersedia = () => false;
assert.strictEqual(agen.tersedia(), false);
window.agenPanelTersedia = () => true;
// Gerbang = slot agen dari config portal, bukan nama host: domain resmi SDI memakai .go.id.
window.location.hostname = 'portaldata.sumenepkab.go.id';
assert.strictEqual(agen.tersedia(), true);

// Model ikut config instance: iframe slot agen membawa data-model (mis. pesut.{slug}.gov3.id).
{
    const dokumen = { getElementById: (id) => id === 'sidePanelAgenFrame'
        ? { dataset: { model: 'pesut.kukarkab.gov3.id' } } : null };
    const w2 = { agenPanelTersedia: () => true, location: { hostname: 'sdi.kukarkab.go.id' },
        document: dokumen, console };
    vm.runInContext(helper, vm.createContext({ window: w2, console, String, Number, document: dokumen }));
    assert.strictEqual(w2.SDIAgen.model, 'pesut.kukarkab.gov3.id');
    assert.strictEqual(w2.SDIAgen.atribut('q')['data-agen-model'], 'pesut.kukarkab.gov3.id');
}

const attrs = agen.atribut('pertanyaan');
assert.strictEqual(attrs['data-agen-prompt'], 'pertanyaan');
assert.strictEqual(attrs['data-agen-model'], 'sdi-sumenep');
assert.strictEqual(Object.keys(attrs).length, 2);
assert.strictEqual(agen.atribut('draf', false)['data-agen-kirim'], 'false');
assert.strictEqual(agen.atribut('a\nb\t\u0000c')['data-agen-prompt'], 'a b c');
assert.strictEqual(agen.atribut('x'.repeat(4100))['data-agen-prompt'].length, 4000);

const datasetPrompt = agen.dataset({ identifier: 'dcat:<uji>', title: 'Data "Pendidikan"', description: 'tidak-dikirim' }, 123);
assert(datasetPrompt.includes('daftar_data_id=123'));
assert(datasetPrompt.includes('Identifier DCAT: dcat:<uji>.'));
assert(datasetPrompt.includes('Judul: Data "Pendidikan".'));
assert(datasetPrompt.includes('sdi_data_nilai'));
assert(datasetPrompt.includes('sdi_cari_data'));
assert(!datasetPrompt.includes('tidak-dikirim'));
assert(!datasetPrompt.includes('sdi_metadata'));

const widgetPrompt = agen.widget('iku', { kabupaten: 'Kabupaten Sumenep', tahun_aktif: 2026 }, {
    slug: 'iku-trend',
    judul: 'Capaian IKU',
    chart: 'line',
    baris: [['nilai-rahasia-tidak-dikirim']],
    sumber: [
        { id: 11, satuan: 'persen' },
        { id: '11', satuan: 'persen' },
        { id: 12, satuan: 'poin' }
    ]
}, '2024–2026');
assert(widgetPrompt.includes('Tema: iku.'));
assert(widgetPrompt.includes('Widget: Capaian IKU (slug iku-trend, jenis line).'));
assert(widgetPrompt.includes('ID daftar data sumber: 11, 12.'));
assert(widgetPrompt.includes('Tahun terlihat: 2024–2026.'));
assert(widgetPrompt.includes('sdi_kueri_skema'));
assert(!widgetPrompt.includes('nilai-rahasia-tidak-dikirim'));
assert(!widgetPrompt.includes('sdi_pemanfaatan'));

const diagnosaPrompt = agen.diagnosa({ wilayah: { id: 50735, nama: 'Sumenep', level_label: 'kabupaten' }, tahun: 2026 });
assert(diagnosaPrompt.includes('Wilayah konteks: Sumenep (ID 50735, level kabupaten).'));
assert(diagnosaPrompt.includes('Tahun aktif: 2026.'));
assert(diagnosaPrompt.includes('sdi_whoami'));
assert(diagnosaPrompt.includes('sdi_help_diagnosa'));
assert(diagnosaPrompt.includes('sdi_help_task'));
assert(!diagnosaPrompt.includes('sdi_produsen_entri'));

for (const name of ['dcat-dataset.vue', 'pemanfaatan-tema.vue', 'sdi-konteks.vue']) {
    const source = fs.readFileSync(path.join(root, 'vue', name), 'utf8');
    const script = source.slice(source.indexOf('<script>') + 8, source.lastIndexOf('</script>'));
    new Function(script);
    assert(source.includes('v-bind="agenAtribut'), name);
    assert(source.includes(', false) : {};'), name);
    assert(!source.includes('v-html'), name);
}
assert(fs.readFileSync(path.join(root, 'view', 'body.html'), 'utf8').includes('js/sdi-agen.js?v=11292'));
assert(fs.readFileSync(path.join(root, 'view', 'produsendata.html'), 'utf8').includes(':agen-diagnosa="true"'));
assert(fs.readFileSync(path.join(root, 'model', 'produsendata.php'), 'utf8').includes("vueData']['activeYear']"));
new Function(helper);

console.log('semua lulus');
