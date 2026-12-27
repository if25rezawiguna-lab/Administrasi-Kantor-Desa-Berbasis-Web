// menu samping (layar kecil)
var tb = document.getElementById('btnMenu');
if (tb) tb.addEventListener('click', function () { document.body.classList.toggle('menu-terbuka'); });
document.addEventListener('click', function (e) {
  if (document.body.classList.contains('menu-terbuka') && !e.target.closest('.sidebar,#btnMenu')) document.body.classList.remove('menu-terbuka');
});
// konfirmasi hapus
document.querySelectorAll('[data-konfirmasi]').forEach(function (el) {
  el.addEventListener('submit', function (ev) { if (!confirm(el.dataset.konfirmasi)) ev.preventDefault(); });
});
// formulir pengajuan: isian khusus per jenis surat
var radios = document.querySelectorAll('input[name=jenis_surat_id]');
function tampilIsian() {
  var pilih = document.querySelector('input[name=jenis_surat_id]:checked');
  document.querySelectorAll('.isian').forEach(function (b) {
    var aktif = pilih && b.dataset.jenis === pilih.value;
    b.hidden = !aktif;
    b.querySelectorAll('input,textarea').forEach(function (i) { i.disabled = !aktif; i.required = aktif; });
  });
}
radios.forEach(function (r) { r.addEventListener('change', tampilIsian); });
if (radios.length) tampilIsian();
// isi otomatis data pemohon
var oto = document.getElementById('isiOtomatis');
if (oto) oto.addEventListener('change', function () {
  var d = {};
  try { d = JSON.parse(oto.options[oto.selectedIndex].dataset.isi || '{}'); } catch (e) {}
  document.querySelectorAll('[name^="pem["]').forEach(function (f) {
    var k = f.name.slice(4, -1); f.value = d[k] || '';
  });
});
