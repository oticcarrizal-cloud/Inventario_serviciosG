import '../css/inventory.css';

/* Inventario Carrizal · comportamiento mínimo de la interfaz */
(function () {
  'use strict';

  var pendingConfirm = null;
  var confirmDialog = document.getElementById('dlg-confirm');

  if (confirmDialog) {
    confirmDialog.addEventListener('close', function () {
      pendingConfirm = null;
    });
  }

  // Clics: confirmaciones, ventanas, mostrar/ocultar clave
  document.addEventListener('click', function (e) {
    var backupTab = e.target.closest('[data-backup-tab]');
    if (backupTab) {
      e.preventDefault();
      document.querySelectorAll('[data-backup-tab]').forEach(function (el) {
        el.classList.toggle('on', el === backupTab);
      });
      document.querySelectorAll('[data-backup-panel]').forEach(function (panel) {
        panel.hidden = panel.dataset.backupPanel !== backupTab.dataset.backupTab;
      });
      return;
    }

    var confirmAccept = e.target.closest('[data-confirm-accept]');
    if (confirmAccept) {
      e.preventDefault();
      var target = pendingConfirm;
      pendingConfirm = null;
      if (confirmDialog && confirmDialog.open) { confirmDialog.close(); }
      if (target && target.isConnected) {
        if (target.form && typeof target.form.requestSubmit === 'function') {
          target.form.requestSubmit(target);
        } else {
          target.dataset.confirmed = '1';
          target.click();
        }
      }
      return;
    }

    var confirmEl = e.target.closest('[data-confirm]');
    if (confirmEl && confirmEl.dataset.confirmed) {
      delete confirmEl.dataset.confirmed;
    } else if (confirmEl && confirmDialog && typeof confirmDialog.showModal === 'function') {
      e.preventDefault();
      pendingConfirm = confirmEl;
      confirmDialog.querySelector('[data-confirm-message]').textContent = confirmEl.dataset.confirm;
      confirmDialog.showModal();
      return;
    } else if (confirmEl && !window.confirm(confirmEl.dataset.confirm)) {
      e.preventDefault();
      return;
    }

    var opener = e.target.closest('[data-dialog]');
    if (opener) {
      var dlg = document.getElementById(opener.dataset.dialog);
      if (dlg && typeof dlg.showModal === 'function') {
        var form = dlg.querySelector('form');
        if (opener.dataset.action && form) { form.action = opener.dataset.action; }
        var title = dlg.querySelector('[data-dialog-title]');
        if (opener.dataset.title && title) { title.textContent = opener.dataset.title; }
        dlg.showModal();
      }
      e.preventDefault();
      return;
    }

    if (e.target.closest('[data-close]')) {
      var parent = e.target.closest('dialog');
      if (parent) { parent.close(); }
      return;
    }

    // Clic en el fondo oscuro cierra la ventana
    if (e.target.tagName === 'DIALOG') { e.target.close(); return; }

    var eye = e.target.closest('[data-toggle-password]');
    if (eye) {
      var input = document.getElementById(eye.dataset.togglePassword);
      if (input) {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        eye.classList.toggle('shown', show);
        eye.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
      }
      return;
    }

    var toast = e.target.closest('.toast');
    if (toast) { toast.remove(); }
  });

  // Selectores que filtran al cambiar
  document.addEventListener('change', function (e) {
    var auto = e.target.closest('[data-autosubmit]');
    if (auto && auto.form) { auto.form.submit(); }
    if (e.target.matches('[data-switch]')) { applySwitch(e.target); }
  });

  // Campos que dependen de otro selector: <select data-switch="grupo"> y <div data-when="Compra" data-group="grupo">
  function applySwitch(select, root) {
    var group = select.dataset.switch;
    var value = select.matches('input[type="checkbox"]') ? (select.checked ? 'checked' : '') : select.value;
    root.querySelectorAll('[data-group="' + group + '"]').forEach(function (box) {
      var visible = box.dataset.when.split('|').indexOf(value) !== -1;
      box.hidden = !visible;
      box.querySelectorAll('input, select, textarea').forEach(function (field) {
        field.disabled = !visible;
        if (field.hasAttribute('data-required-when-visible')) { field.required = visible; }
      });
    });
  }

  function initializeInventoryPage(root, includeTransient) {
    root.querySelectorAll('[data-switch]').forEach(function (select) {
      applySwitch(select, root);
    });

    root.querySelectorAll('[data-attention-form]').forEach(function (form) {
      var select = form.querySelector('[data-attention-select]');
      var list = form.querySelector('[data-attention-items]');
      var empty = form.querySelector('[data-attention-empty]');
      var nextIndex = 0;

      function updateEmptyState() {
        empty.hidden = !!list.querySelector('[data-attention-item]');
      }

      list.querySelectorAll('[data-attention-item]').forEach(function (row) {
        var index = Number(row.dataset.itemIndex);
        if (Number.isFinite(index)) { nextIndex = Math.max(nextIndex, index + 1); }
        var option = select.querySelector('option[value="' + row.dataset.toolId + '"]');
        if (option) { option.disabled = true; }
      });
      updateEmptyState();

      select.addEventListener('change', function () {
        var option = select.options[select.selectedIndex];
        if (!option.value || option.disabled) { return; }

        var index = nextIndex++;
        var row = document.createElement('div');
        row.className = 'attention-item';
        row.dataset.attentionItem = '';
        row.dataset.itemIndex = index;
        row.dataset.toolId = option.value;

        var toolId = document.createElement('input');
        toolId.type = 'hidden';
        toolId.name = 'items[' + index + '][tool_id]';
        toolId.value = option.value;
        row.appendChild(toolId);

        var info = document.createElement('div');
        info.className = 'attention-item-info';
        var name = document.createElement('b');
        name.textContent = option.dataset.toolName;
        var stock = document.createElement('small');
        stock.textContent = option.dataset.type + ' · ' + option.dataset.quantity + ' ' + option.dataset.unit + ' disponibles';
        info.append(name, stock);
        row.appendChild(info);

        var label = document.createElement('label');
        label.className = 'f';
        label.appendChild(document.createTextNode('Cantidad a llevar'));
        var quantity = document.createElement('input');
        quantity.type = 'number';
        quantity.name = 'items[' + index + '][quantity]';
        quantity.min = '1';
        quantity.max = option.dataset.quantity;
        quantity.value = '1';
        quantity.required = true;
        label.appendChild(quantity);
        row.appendChild(label);

        var remove = document.createElement('button');
        remove.className = 'btn sm ghost';
        remove.type = 'button';
        remove.dataset.removeAttentionItem = '';
        remove.setAttribute('aria-label', 'Quitar ' + option.dataset.toolName);
        remove.textContent = 'Quitar';
        row.appendChild(remove);

        option.disabled = true;
        list.appendChild(row);
        select.value = '';
        updateEmptyState();
      });

      list.addEventListener('click', function (event) {
        var remove = event.target.closest('[data-remove-attention-item]');
        if (!remove) { return; }

        var row = remove.closest('[data-attention-item]');
        var option = select.querySelector('option[value="' + row.dataset.toolId + '"]');
        if (option) { option.disabled = false; }
        row.remove();
        updateEmptyState();
      });
    });

    root.querySelectorAll('[data-inventory-photo]').forEach(function (image) {
      function showFallback() {
        image.hidden = true;
        var fallback = image.parentElement.querySelector('[data-inventory-fallback]');
        if (fallback) fallback.hidden = false;
      }
      image.addEventListener('error', showFallback);
      if (image.complete && image.naturalWidth === 0) showFallback();
    });

    if (includeTransient) {
      root.querySelectorAll('dialog[data-autoopen]').forEach(function (d) {
        if (typeof d.showModal === 'function') { d.showModal(); }
      });

      root.querySelectorAll('.toast').forEach(function (t) {
        setTimeout(function () { t.remove(); }, 5500);
      });
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    initializeInventoryPage(document, true);
  });
  document.addEventListener('inventory:page-refreshed', function () {
    var page = document.querySelector('.main .page');
    if (page) initializeInventoryPage(page, false);
  });

  // Evita envíos dobles
  document.addEventListener('submit', function (e) {
    var buttons = e.target.querySelectorAll('button[type="submit"], button:not([type])');
    setTimeout(function () {
      buttons.forEach(function (b) { b.disabled = true; b.dataset.lock = '1'; });
    }, 20);
  });
  window.addEventListener('pageshow', function () {
    document.querySelectorAll('button[data-lock]').forEach(function (b) { b.disabled = false; delete b.dataset.lock; });
  });
})();

// Indicador esqueleto breve al navegar entre pantallas internas (solo sobre el contenido).
document.addEventListener('click', (event) => {
    if (document.body.classList.contains('auth')) return;
    const link = event.target.closest('a[href]');
    if (!link || link.target === '_blank' || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const url = new URL(link.href, window.location.href);
    if (url.origin !== window.location.origin || url.hash || link.hasAttribute('download') || link.hasAttribute('data-no-skeleton')) return;
    if (document.querySelector('.skeleton-overlay')) return;
    const path = url.pathname.replace(/\/+$/, '');
    const kind = path === '/inventario' || path === '/' ? 'dashboard'
      : /\/herramientas$/.test(path) ? 'inventory'
      : /\/admin\/usuarios$/.test(path) ? 'users'
      : /\/admin\/auditoria$/.test(path) ? 'audit'
      : /\/reportes$/.test(path) ? 'reports'
      : /\/soporte$/.test(path) ? 'support'
      : /\/respaldos$/.test(path) ? 'backups'
      : /\/ingreso$/.test(path) ? 'stock'
      : /\/conteos(?:\/\d+)?$/.test(path) ? 'counts'
      : /\/(crear|editar|perfil|clave|llegada|culminar)$/.test(path) ? 'form'
      : /\/\d+$/.test(path) ? 'detail'
      : 'list';
    const skeletons = {
      dashboard: '<div class="skeleton-dashboard"><div class="skeleton-block skeleton-hero"></div><div class="skeleton-stats"><i></i><i></i><i></i><i></i></div><div class="skeleton-heading"></div><div class="skeleton-rows"><i></i><i></i></div></div>',
      inventory: '<div class="skeleton-toolbar"><i></i><i></i></div><div class="skeleton-tool-grid"><i></i><i></i><i></i><i></i></div>',
      users: '<div class="skeleton-heading"></div><div class="skeleton-toolbar"><i></i><i></i></div><div class="skeleton-table"><i></i><i></i><i></i><i></i><i></i></div>',
      audit: '<div class="skeleton-heading"></div><div class="skeleton-toolbar"><i></i><i></i></div><div class="skeleton-table"><i></i><i></i><i></i><i></i><i></i><i></i></div>',
      reports: '<div class="skeleton-heading"></div><div class="skeleton-report-grid"><i></i><i></i><i></i><i></i></div><div class="skeleton-report-chart"></div><div class="skeleton-table"><i></i><i></i><i></i></div>',
      support: '<div class="skeleton-heading"></div><div class="skeleton-support"><i></i><i></i><i></i></div>',
      backups: '<div class="skeleton-heading"></div><div class="skeleton-toolbar"><i></i><i></i></div><div class="skeleton-backup"><i></i><i></i></div>',
      stock: '<div class="skeleton-heading"></div><div class="skeleton-toolbar"><i></i><i></i></div><div class="skeleton-detail-grid"><i></i><i></i></div><div class="skeleton-table"><i></i><i></i><i></i></div>',
      counts: '<div class="skeleton-heading"></div><div class="skeleton-toolbar"><i></i><i></i></div><div class="skeleton-table"><i></i><i></i><i></i><i></i></div>',
      form: '<div class="skeleton-heading"></div><div class="skeleton-form"><i></i><i></i><i></i><i></i></div>',
      detail: '<div class="skeleton-heading"></div><div class="skeleton-detail-grid"><i></i><i></i></div><div class="skeleton-rows"><i></i><i></i></div>',
      list: '<div class="skeleton-toolbar"><i></i><i></i></div><div class="skeleton-table"><i></i><i></i><i></i><i></i><i></i></div>'
    };
    const overlay = document.createElement('div');
    overlay.className = 'skeleton-overlay skeleton-overlay-' + kind;
    overlay.setAttribute('aria-label', 'Cargando vista');
    overlay.setAttribute('role', 'status');
    overlay.innerHTML = skeletons[kind];
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      overlay.classList.add('skeleton-static');
    }
    document.body.appendChild(overlay);
});

// Al volver con el botón atrás (caché del navegador) se quita el skeleton.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('.skeleton-overlay').forEach((el) => el.remove());
});

// Menú de usuario del navbar: se cierra al hacer clic fuera o con Escape.
document.addEventListener('click', (e) => {
    document.querySelectorAll('.usermenu[open]').forEach((d) => { if (!d.contains(e.target)) d.removeAttribute('open'); });
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.querySelectorAll('.usermenu[open]').forEach((d) => d.removeAttribute('open'));
});

// Recarga solo el HTML de la vista activa cuando otro usuario guarda cambios.
(function () {
    let refreshing = false;
    let refreshPending = false;

    function setPendingStatus(pending) {
        const status = document.querySelector('[data-live-status]');
        if (!status) return;

        if (pending) {
            status.dataset.livePending = 'true';
            status.textContent = 'Cambios pendientes';
            status.title = 'Guarda o cierra la edición para mostrar los cambios recibidos';
        } else {
            delete status.dataset.livePending;
            if (status.dataset.liveStatus === 'connected') {
                status.textContent = 'En vivo';
                status.title = 'Actualizaciones en tiempo real activas';
            }
        }
    }

    function hasUnsavedWork() {
        return Boolean(
            document.querySelector('form[data-live-dirty]')
                || document.querySelector('#tool-form')
                || document.querySelector('.main .page .toast.err')
            || document.querySelector('dialog[open]')
            || (document.activeElement && document.activeElement.closest('form'))
        );
    }

    function updateBadges(nextDocument) {
        const values = new Map();
        nextDocument.querySelectorAll('[data-live-badge]').forEach((badge) => {
            values.set(badge.dataset.liveBadge, badge.textContent.trim());
        });

        document.querySelectorAll('[data-live-badge]').forEach((badge) => {
            const value = values.get(badge.dataset.liveBadge) || '0';
            badge.textContent = value;
            badge.hidden = Number(value) === 0;
        });
    }

    async function refreshActiveView() {
        if (refreshing) {
            refreshPending = true;
            return;
        }
        if (hasUnsavedWork()) {
            refreshPending = true;
            setPendingStatus(true);
            return;
        }

        refreshing = true;
        refreshPending = false;

        try {
            const response = await fetch(window.location.href, {
                cache: 'no-store',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'text/html',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            if (!response.ok || response.redirected) return;

            const html = await response.text();
            const nextDocument = new DOMParser().parseFromString(html, 'text/html');
            const currentPage = document.querySelector('.main .page');
            const nextPage = nextDocument.querySelector('.main .page');
            if (!currentPage || !nextPage) return;

            const currentToasts = Array.from(currentPage.querySelectorAll('.toast'));
            const newContent = Array.from(nextPage.childNodes)
                .filter((node) => !(node.nodeType === 1 && node.matches('.toast')))
                .map((node) => document.importNode(node, true));

            currentPage.replaceChildren(...currentToasts, ...newContent);
            updateBadges(nextDocument);
            document.dispatchEvent(new CustomEvent('inventory:page-refreshed'));
            setPendingStatus(false);
        } catch (error) {
            console.error('No se pudo actualizar la vista en tiempo real.', error);
        } finally {
            refreshing = false;
            if (refreshPending && !hasUnsavedWork()) {
                window.setTimeout(refreshActiveView, 300);
            }
        }
    }

    document.addEventListener('input', (event) => {
        const form = event.target.closest('form');
        if (form) form.dataset.liveDirty = 'true';
    });
    document.addEventListener('change', (event) => {
        const form = event.target.closest('form');
        if (form) form.dataset.liveDirty = 'true';
    });
    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-remove-attention-item]')) return;
        const form = event.target.closest('form');
        if (form) form.dataset.liveDirty = 'true';
    });
    document.addEventListener('reset', (event) => {
        delete event.target.dataset.liveDirty;
        if (refreshPending) window.setTimeout(refreshActiveView, 0);
    });
    document.addEventListener('close', (event) => {
        if (event.target.matches('dialog') && refreshPending) {
            window.setTimeout(refreshActiveView, 0);
        }
    }, true);
    window.addEventListener('inventory:updated', refreshActiveView);
})();
