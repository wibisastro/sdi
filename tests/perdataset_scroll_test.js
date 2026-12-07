'use strict';

/**
 * Uji hitungan scroll ren-pagination + ren-scroll SDI (#11715) tanpa Vue/DB:
 *   node tests/perdataset_scroll_test.js
 * Aturan yang dikunci:
 *   - scrolls = ceil(totalRecord / scrollInterval), selalu angka — tidak pernah NaN;
 *   - totalRecord/scrollInterval hilang, kosong, atau bukan angka -> scrolls 0 (slider tidak muncul);
 *   - /count yang membalas [] atau string halaman galat tidak membuat totalRecord menjadi undefined;
 *   - ren-scroll menormalkan nilai bukan angka menjadi 0 dan tidak membiarkan scroll lewat max.
 */

const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = path.join(__dirname, '..');

/** Muat blok <script> sebuah SFC; eventBus direkam supaya emit bisa diperiksa. */
function komponen (nama) {
    const sfc = fs.readFileSync(path.join(root, 'vue', nama), 'utf8');
    const script = sfc.match(/<script>([\s\S]*?)<\/script>/);
    assert.ok(script, `${nama}: blok <script> tidak ditemukan`);
    const kirim = [];
    const sandbox = {
        module: { exports: {} },
        console,
        eventBus: { $emit: (nama, nilai) => kirim.push([nama, nilai]), $on: () => {} },
    };
    vm.createContext(sandbox);
    vm.runInContext(script[1], sandbox);
    return { komponen: sandbox.module.exports, kirim };
}

function computed (obj, komponen) {
    for (const nama in komponen.computed) {
        Object.defineProperty(obj, nama, { get: komponen.computed[nama] });
    }
    return obj;
}

const pag = komponen('ren-pagination.vue');
const pagination = pag.komponen;
const hitung = (totalRecord, scrollInterval) =>
    pagination.computed.scrolls.call({ totalRecord, scrollInterval });

// --- scrolls: ceil(totalRecord / scrollInterval)
assert.strictEqual(hitung(250, 100), 3, '250 baris interval 100 = 3 scroll');
assert.strictEqual(hitung(200, 100), 2, 'habis tepat: tanpa scroll kosong');
assert.strictEqual(hitung(201, 100), 3, 'sisa 1 baris tetap punya scroll sendiri');
assert.strictEqual(hitung(4486, 100), 45, 'total daftar_data Sumenep (#11236)');
assert.strictEqual(hitung(100, 100), 1, 'satu scroll = tanpa slider');
assert.strictEqual(hitung(99, 100), 1);
assert.strictEqual(hitung(0, 100), 0, 'tabel kosong');
assert.strictEqual(hitung('250', 100), 3, 'totalRecord string dari JSON tetap dihitung');

// --- scrolls: tidak pernah NaN
for (const buruk of [undefined, null, NaN, '', 'galat', {}, 0, -5]) {
    assert.strictEqual(hitung(buruk, 100), 0, `totalRecord ${String(buruk)} harus 0, bukan NaN`);
}
for (const buruk of [undefined, null, NaN, 0, '', 'cepak']) {
    assert.strictEqual(hitung(250, buruk), 0, `scrollInterval ${String(buruk)} harus 0, bukan NaN`);
}
assert.ok(Number.isFinite(hitung(undefined, undefined)));

// --- setTotalRecord: /count boleh membalas [] atau string halaman galat
function pasang (totalRecord, scrollInterval, instance) {
    pag.kirim.length = 0;
    return { self: computed({ totalRecord, scrollInterval, instance }, pagination), kirim: pag.kirim };
}

{
    const { self, kirim } = pasang(10, 100, '');
    pagination.methods.setTotalRecord.call(self, { totalRecord: 250 });
    assert.strictEqual(self.totalRecord, 250);
    assert.deepStrictEqual(kirim, [['setScroll', 3]], 'instance kosong: hanya setScroll global');
}
{
    const { self, kirim } = pasang(10, 100, 'perdataset');
    pagination.methods.setTotalRecord.call(self, { totalRecord: 250 });
    assert.deepStrictEqual(kirim.map(([n]) => n), ['setScrollperdataset', 'setScroll'],
        'per instance + global (#11233)');
}
{
    const { self, kirim } = pasang(250, 100, '');
    pagination.methods.setTotalRecord.call(self, []);
    assert.strictEqual(self.totalRecord, 0, 'respons [] tidak boleh menjadi undefined');
    assert.deepStrictEqual(kirim, [['setScroll', 0]]);
}
{
    const { self } = pasang(250, 100, '');
    pagination.methods.setTotalRecord.call(self, '<br /><b>Warning</b>: Undefined array key');
    assert.strictEqual(self.totalRecord, 0);
    assert.strictEqual(self.scrolls, 0);
}
{
    const { self } = pasang(250, 100, '');
    pagination.methods.setTotalRecord.call(self, { totalRecord: '250' });
    assert.strictEqual(self.totalRecord, 250);
    assert.strictEqual(self.scrolls, 3);
}

// --- ren-scroll: nilai bukan angka -> 0 (slider tidak muncul), posisi tidak melewati max
const scroll = komponen('ren-scroll.vue').komponen;
{
    const self = { scroll: 3, scrolls: 2 };
    scroll.methods.setScrolls.call(self, NaN);
    assert.strictEqual(self.scrolls, 0, 'parseInt(NaN) dinormalkan menjadi 0');
    assert.strictEqual(self.scroll, 1, 'posisi di luar max turun ke 1');
}
{
    const self = { scroll: 3, scrolls: 5 };
    scroll.methods.setScrolls.call(self, 2);
    assert.strictEqual(self.scrolls, 2);
    assert.strictEqual(self.scroll, 1);
}
{
    const self = { scroll: 1, scrolls: 0 };
    scroll.methods.setScrolls.call(self, 3);
    assert.strictEqual(self.scrolls, 3);
    assert.strictEqual(self.scroll, 1);
}
{
    const self = computed({ scroll: 2, scrolls: 3, scrollInterval: 100 }, scroll);
    assert.strictEqual(scroll.computed.label.call(self), '101–200');
    self.scrollInterval = 0;
    assert.strictEqual(scroll.computed.label.call(self), '2 / 3', 'tanpa interval: posisi saja');
}

console.log('OK: tests/perdataset_scroll_test.js');
