/**
 * sdi-compat.js — lapisan kompat Vue 2 / bootstrap-vue untuk komponen legacy SDI
 * di atas phpVB v5.1.x (Vue 3 + bv.js). Lihat rencana/sdi-staging.md §3b–§3c.
 *
 * Dimuat dari view/body.html pada {% block customVueLoader %} — yaitu SETELAH
 * dist/main.js (window.phpvb tersedia) dan SEBELUM cubeLayout memanggil
 * phpvb.createPageApp(). Membungkus createPageApp supaya:
 *   1. directive v-b-toggle / v-b-tooltip terpasang sebagai opsi `directives`
 *      root (kena template in-DOM Twig) DAN app-level (kena SFC async);
 *   2. globalProperties: $bvModal (msgBoxConfirm/msgBoxOk/show/hide),
 *      $createElement (adaptor h() Vue 3), $window.
 * Hapus file ini bila bv.js framework sudah menutup kebutuhan di atas.
 */
(function () {
  if (!window.phpvb || typeof window.phpvb.createPageApp !== 'function') {
    console.warn('[sdi-compat] phpvb.createPageApp tidak ditemukan — dist/main.js belum dimuat?');
    return;
  }
  var phpvb = window.phpvb;
  var Vue = phpvb.Vue;
  var bus = window.eventBus;

  // ---------- directive ----------
  function toggleTargets(binding) {
    var ids = [];
    if (binding.value) {
      (Array.isArray(binding.value) ? binding.value : [binding.value]).forEach(function (v) { ids.push(String(v)); });
    }
    Object.keys(binding.modifiers || {}).forEach(function (k) { ids.push(k); });
    return ids;
  }
  var directives = {
    // v-b-toggle.id / v-b-toggle="id" → toggle b-collapse (bv.js mendengarkan 'bv::toggle::collapse')
    'b-toggle': {
      mounted: function (el, binding) {
        el.__sdiToggle = function (e) {
          if (e) e.preventDefault();
          toggleTargets(binding).forEach(function (id) { bus.$emit('bv::toggle::collapse', id); });
        };
        el.addEventListener('click', el.__sdiToggle);
        el.setAttribute('aria-controls', toggleTargets(binding).join(' '));
      },
      updated: function (el, binding) { el.__sdiBinding = binding; },
      unmounted: function (el) { if (el.__sdiToggle) el.removeEventListener('click', el.__sdiToggle); },
    },
    // v-b-tooltip.hover.right="teks" / title="..."
    'b-tooltip': {
      mounted: function (el, binding) {
        var B = window.bootstrap;
        if (!B || !B.Tooltip) return;
        var placement = ['top', 'right', 'bottom', 'left'].filter(function (p) { return binding.modifiers && binding.modifiers[p]; })[0] || 'top';
        var title = (typeof binding.value === 'string' && binding.value) ||
          (binding.value && binding.value.title) || el.getAttribute('title') || '';
        if (!title) return;
        el.__sdiTip = new B.Tooltip(el, { title: title, placement: placement, trigger: 'hover' });
      },
      unmounted: function (el) { if (el.__sdiTip) { el.__sdiTip.dispose(); el.__sdiTip = null; } },
    },
  };

  // ---------- $createElement (Vue 2) → h() (Vue 3) ----------
  function resolveType(tag) {
    if (typeof tag !== 'string') return tag;
    var app = window.__vueApp && window.__vueApp.$app;
    if (app && tag.indexOf('-') >= 0) {
      var comp = app.component(tag);
      if (comp) return comp;
    }
    return tag;
  }
  function createElementCompat(tag, data, children) {
    if (Array.isArray(data) || typeof data === 'string' || typeof data === 'number') { children = data; data = null; }
    var props = {};
    if (data && typeof data === 'object') {
      Object.assign(props, data.attrs || {}, data.props || {}, data.domProps || {});
      if (data.class != null) props.class = data.class;
      if (data.style != null) props.style = data.style;
      if (data.key != null) props.key = data.key;
      if (data.on) Object.keys(data.on).forEach(function (k) { props['on' + k.charAt(0).toUpperCase() + k.slice(1)] = data.on[k]; });
      if (data.domProps && data.domProps.innerHTML != null) props.innerHTML = data.domProps.innerHTML;
    }
    return Vue.h(resolveType(tag), props, children);
  }

  // ---------- $bvModal ----------
  function renderMessage(container, msg) {
    if (msg == null) return null;
    if (typeof msg === 'string' || typeof msg === 'number') { container.textContent = String(msg); return null; }
    var node = Array.isArray(msg) ? Vue.h('div', null, msg) : msg;
    var app = Vue.createApp({ render: function () { return node; } });
    app.config.warnHandler = function () {};
    app.mount(container);
    return app;
  }
  function msgBox(msg, opts, isConfirm) {
    var o = opts || {};
    var B = window.bootstrap;
    if (!B || !B.Modal) {
      var text = typeof msg === 'string' ? msg : (o.title || 'Konfirmasi');
      return Promise.resolve(isConfirm ? window.confirm(text) : (window.alert(text), true));
    }
    return new Promise(function (resolve) {
      var wrap = document.createElement('div');
      wrap.innerHTML =
        '<div class="modal fade" tabindex="-1" role="dialog">' +
        '<div class="modal-dialog' + (o.size ? ' modal-' + o.size : '') + (o.centered ? ' modal-dialog-centered' : '') + (o.scrollable ? ' modal-dialog-scrollable' : '') + '">' +
        '<div class="modal-content"><div class="modal-header"><h5 class="modal-title"></h5>' +
        '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>' +
        '<div class="modal-body"></div><div class="modal-footer">' +
        '<button type="button" class="btn btn-secondary" data-role="cancel"></button>' +
        '<button type="button" class="btn" data-role="ok"></button></div></div></div></div>';
      var el = wrap.firstElementChild;
      document.body.appendChild(el);
      el.querySelector('.modal-title').textContent = o.title || (isConfirm ? 'Konfirmasi' : 'Informasi');
      var okBtn = el.querySelector('[data-role=ok]');
      okBtn.textContent = o.okTitle || 'OK';
      okBtn.classList.add('btn-' + (o.okVariant || 'primary'));
      var cancelBtn = el.querySelector('[data-role=cancel]');
      if (isConfirm) {
        cancelBtn.textContent = o.cancelTitle || 'Batal';
        cancelBtn.classList.add('btn-' + (o.cancelVariant || 'secondary'));
      } else {
        cancelBtn.remove();
      }
      if (o.hideHeaderClose) el.querySelector('.btn-close').remove();
      var app = renderMessage(el.querySelector('.modal-body'), msg);
      var result = isConfirm ? null : true; // paritas bootstrap-vue: confirm → true/false/null
      var modal = new B.Modal(el, { backdrop: o.noCloseOnBackdrop ? 'static' : true, keyboard: !o.noCloseOnEsc });
      okBtn.addEventListener('click', function () { result = true; modal.hide(); });
      if (isConfirm) cancelBtn.addEventListener('click', function () { result = false; modal.hide(); });
      el.addEventListener('hidden.bs.modal', function () {
        if (app) app.unmount();
        modal.dispose();
        el.remove();
        resolve(result);
      });
      modal.show();
    });
  }
  function modalById(id) {
    var el = typeof id === 'string' ? document.getElementById(id) : id;
    var B = window.bootstrap;
    return el && B && B.Modal ? B.Modal.getOrCreateInstance(el) : null;
  }
  var bvModal = {
    msgBoxConfirm: function (msg, opts) { return msgBox(msg, opts, true); },
    msgBoxOk: function (msg, opts) { return msgBox(msg, opts, false); },
    show: function (id) { var m = modalById(id); if (m) m.show(); },
    hide: function (id) { var m = modalById(id); if (m) m.hide(); },
  };

  // ---------- pembungkus createPageApp ----------
  var orig = phpvb.createPageApp;
  phpvb.createPageApp = function (options) {
    options = options || {};
    options.directives = Object.assign({}, directives, options.directives || {});
    var vm = orig(options);
    var app = vm && vm.$app;
    if (app) {
      Object.keys(directives).forEach(function (k) { if (!app.directive(k)) app.directive(k, directives[k]); });
      app.config.globalProperties.$bvModal = bvModal;
      app.config.globalProperties.$createElement = createElementCompat;
      app.config.globalProperties.$window = window;
      // vue-scrollto (Vue 2) -> scrollIntoView; tanda tangan $scrollTo(target, duration, options) dipertahankan
      app.config.globalProperties.$scrollTo = function (target, duration, options) {
        try {
          var el = typeof target === 'string' ? document.querySelector(target) : target;
          if (el && el.scrollIntoView) { el.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
        } catch (e) {}
      };
    }
    return vm;
  };
  // Normalisasi error di .catch(): error axios punya .response.data, error JS biasa (TypeError di .then)
  // tidak -> legacy `err.response.data` melempar "reading 'data'" dan menutupi error aslinya.
  window.sdiErr = function (e) {
    if (e && e.response && typeof e.response.data !== 'undefined') { return e.response.data; }
    if (e && e.message) { console.error('[sdi]', e); }
    return { class: 'danger', callback: 'infoSnackbar', notification: (e && e.message) ? e.message : String(e) };
  };
  window.sdiCompat = { directives: directives, bvModal: bvModal, createElement: createElementCompat };

  // ---------- Tutup Select2 dropdown saat modal Bootstrap dibuka (#bug metadata: filter-search bocor ke modal Form) ----------
  // .select2-dropdown di-render ke <body>, terpisah dari container .modal. Saat modal Form dibuka dari
  // halaman dengan <filter-search> (collapse berisi select2 Referensi/Type/Urusan/Jenis), dropdown yang tadi
  // terbuka tetap nempel di body. CSS guard di css/sdi.css (body.modal-open .select2-dropdown) sudah
  // menyembunyikan visualnya, tapi state Select2 --open tidak berubah — klik berikutnya pada Select2 di
  // halaman akan langsung reopen popup dengan koordinat lama. Tutup paksa via event show.bs.modal (delegated
  // di document) supaya listener menangkap SEMUA modal Form (bvModal.msgBox*, bootstrap.Modal langsung,
  // komponen b-modal) tanpa coupling ke pemanggil. Berlaku global untuk semua halaman SDI.
  if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
    window.jQuery(document).on('show.bs.modal', function () {
      try {
        window.jQuery('select.select2-hidden-accessible').select2('close');
      } catch (e) { /* Select2 belum di-init di halaman ini — diam */ }
    });
  }
})();
