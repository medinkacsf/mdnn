// Médica Dulce Nombre · JavaScript global (sin librerías)
(function () {
  'use strict';

  // Menú lateral en celular
  document.querySelectorAll('[data-abrir-menu]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelector('.app').classList.toggle('menu-abierto');
    });
  });

  // Vista previa del tema y color en Preferencias (antes de guardar)
  var prefs = document.querySelector('[data-preferencias]');
  if (prefs) {
    prefs.addEventListener('change', function (ev) {
      if (ev.target.name === 'tema') document.documentElement.dataset.tema = ev.target.value;
      if (ev.target.name === 'color_principal') {
        document.documentElement.style.setProperty('--primario', ev.target.value);
        var libre = prefs.querySelector('[data-color-libre]');
        if (libre && ev.target !== libre) libre.value = ev.target.value;
      }
    });
  }


  // Ventana de alta / edición de catálogos (Configuración)
  var ventana = document.getElementById('ventana-registro');
  if (ventana) {
    var formV = ventana.querySelector('form');
    var titulo = ventana.querySelector('[data-titulo]');
    var singular = ventana.dataset.singular;

    function abrir(datos) {
      formV.reset();
      formV.elements._id.value = datos ? datos._id : '';
      titulo.textContent = (datos ? 'Editar ' : ventana.dataset.nuevoTxt + ' ') + singular;
      ventana.querySelectorAll('[data-solo-nuevo]').forEach(function (c) { c.hidden = !!datos; c.querySelectorAll('input,select').forEach(function (i) { i.disabled = !!datos; }); });
      ventana.querySelectorAll('[data-password]').forEach(function (i) { i.required = !datos && i.hasAttribute('data-requerida'); i.placeholder = datos ? 'Déjala vacía para no cambiarla' : (i.hasAttribute('data-requerida') ? '' : 'Vacía = el sistema genera una'); });
      ventana.querySelectorAll('[data-tiene]').forEach(function (s) { s.hidden = !(datos && datos['__tiene_' + s.dataset.tiene]); });
      if (datos) {
        Object.keys(datos).forEach(function (k) {
          var el = formV.elements[k];
          if (el && k !== '_id' && el.type !== 'file') el.value = datos[k] === null ? '' : datos[k];
        });
      }
      ventana.showModal();
      var primero = formV.querySelector('.formulario input:not([disabled]):not([type=file]), .formulario select:not([disabled])');
      if (primero) primero.focus();
    }

    document.querySelectorAll('[data-nuevo]').forEach(function (b) { b.addEventListener('click', function () { abrir(null); }); });
    document.querySelectorAll('[data-editar]').forEach(function (b) { b.addEventListener('click', function () { abrir(JSON.parse(b.dataset.editar)); }); });
    ventana.querySelectorAll('[data-cerrar]').forEach(function (b) { b.addEventListener('click', function () { ventana.close(); }); });
    // Mostrar el nombre del archivo elegido
    ventana.querySelectorAll('.soltar input[type=file]').forEach(function (i) {
      i.addEventListener('change', function () { if (i.files[0]) i.previousElementSibling.innerHTML = '<b>' + i.files[0].name.replace(/[<>&]/g, '') + '</b>'; });
    });
  }


  // Auditoría de impresiones: se registra al imprimir (botón o Ctrl+P)
  window.addEventListener('beforeprint', function () {
    var base = document.querySelector('meta[name="mdn-base"]');
    var csrf = document.querySelector('meta[name="mdn-csrf"]');
    if (!base || !csrf || !navigator.sendBeacon) return;
    var main = document.querySelector('[data-registro]');
    var d = new FormData();
    d.append('_token', csrf.content);
    d.append('pagina', location.pathname + location.search);
    d.append('titulo', document.title.split(' · ')[0]);
    if (main) { var r = main.dataset.registro.split(':'); d.append('tabla', r[0]); d.append('id', r[1]); }
    navigator.sendBeacon(base.content + 'auditoria/impresion', d);
  });

  // Roles: "Todos" por grupo, "x de y activos", vista previa en vivo y aviso de cambios sin guardar
  document.querySelectorAll('[data-permisos]').forEach(function (form) {
    var inicial = new FormData(form).getAll('permisos[]').sort().join(',');
    var contador = form.querySelector('[data-contador]');
    function actualizar() {
      var marcados = new FormData(form).getAll('permisos[]');
      form.querySelectorAll('fieldset').forEach(function (fs) {
        var cajas = fs.querySelectorAll('input[name="permisos[]"]');
        var n = fs.querySelectorAll('input[name="permisos[]"]:checked').length;
        var todos = fs.querySelector('[data-todos]');
        if (todos) { todos.checked = n === cajas.length; todos.indeterminate = n > 0 && n < cajas.length; }
        var cuenta = fs.querySelector('[data-cuenta]');
        if (cuenta) cuenta.textContent = n + ' de ' + cajas.length + ' activos';
      });
      form.querySelectorAll('[data-requiere]').forEach(function (li) {
        var ok = li.dataset.requiere.split('|').some(function (p) { return marcados.indexOf(p) !== -1; });
        if (form.querySelector('fieldset[disabled]')) ok = true;
        li.className = ok ? 'si' : 'no';
        li.querySelector('.vista-previa__marca').textContent = ok ? '✓' : '–';
      });
      var cambios = marcados.sort().join(',') !== inicial;
      if (contador) contador.textContent = cambios ? 'Tienes cambios sin guardar' : '';
      form.dataset.cambios = cambios ? '1' : '';
    }
    form.querySelectorAll('[data-todos]').forEach(function (t) {
      t.addEventListener('change', function () {
        t.closest('fieldset').querySelectorAll('input[name="permisos[]"]').forEach(function (c) { c.checked = t.checked; });
        actualizar();
      });
    });
    form.addEventListener('change', actualizar);
    form.addEventListener('submit', function () { form.dataset.cambios = ''; });
    window.addEventListener('beforeunload', function (ev) { if (form.dataset.cambios) { ev.preventDefault(); ev.returnValue = ''; } });
    actualizar();
  });

  // Agenda: buscador de pacientes (llena el datalist con "Exp. … · NOMBRE")
  document.querySelectorAll('[data-buscar-paciente]').forEach(function (inp) {
    var lista = document.getElementById(inp.getAttribute('list'));
    var tel = inp.form && inp.form.elements.telefono;
    var t = null, datos = {};
    if (!lista) return;
    inp.addEventListener('input', function () {
      var q = inp.value.trim();
      if (datos[q] && tel && !tel.value) tel.value = datos[q];
      if (q.length < 2 || /^Exp\./.test(q)) return;
      clearTimeout(t);
      t = setTimeout(function () {
        fetch(inp.dataset.buscarPaciente + '?q=' + encodeURIComponent(q), { credentials: 'same-origin' })
          .then(function (r) { return r.ok ? r.json() : []; })
          .then(function (rs) {
            lista.innerHTML = '';
            rs.forEach(function (x) {
              var o = document.createElement('option');
              o.value = x.texto; o.label = (x.edad != null ? x.edad + ' años' : '') + (x.tel ? ' · ' + x.tel : '');
              datos[x.texto] = x.tel; lista.appendChild(o);
            });
          }).catch(function () {});
      }, 250);
    });
  });

  // Autocompletar con los catálogos oficiales (data-buscar-catalogo="url?c=…")
  document.querySelectorAll('[data-buscar-catalogo]').forEach(function (inp) {
    var lista = document.getElementById(inp.getAttribute('list'));
    var t = null;
    if (!lista) return;
    inp.addEventListener('input', function () {
      var q = inp.value.trim();
      if (q.length < 2 || q.indexOf(' · ') > 0) return;
      clearTimeout(t);
      t = setTimeout(function () {
        fetch(inp.dataset.buscarCatalogo + (inp._extra ? inp._extra() : '') + '&q=' + encodeURIComponent(q), { credentials: 'same-origin' })
          .then(function (r) { return r.ok ? r.json() : []; })
          .then(function (rs) {
            lista.innerHTML = '';
            rs.forEach(function (x) { var o = document.createElement('option'); o.value = x.texto; lista.appendChild(o); });
          }).catch(function () {});
      }, 250);
    });
  });

  // Medidor de contraseña
  document.querySelectorAll('[data-medidor]').forEach(function (inp) {
    var barra = inp.closest('form').querySelector('.medidor span');
    if (!barra) return;
    inp.addEventListener('input', function () {
      var v = inp.value, n = 0;
      if (v.length >= 10) n++; if (v.length >= 14) n++;
      if (/[a-z]/.test(v) && /[A-Z]/.test(v)) n++; if (/[0-9]/.test(v)) n++; if (/[^A-Za-z0-9]/.test(v)) n++;
      barra.style.width = (n * 20) + '%';
      barra.style.background = n < 3 ? '#D64545' : (n < 4 ? '#E0A100' : '#2E9E5B');
    });
  });

  // Ventanas que se abren solas al cargar (credenciales de un usuario nuevo)
  document.querySelectorAll('dialog[data-abrir-solo]').forEach(function (v) { v.showModal(); });
  // Copiar texto al portapapeles: data-copiar="texto"
  document.querySelectorAll('[data-copiar]').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = b.dataset.copiar.replace(/\\n/g, '\n');
      var listo = function () { var o = b.innerHTML; b.textContent = '¡Copiado!'; setTimeout(function () { b.innerHTML = o; }, 1500); };
      if (navigator.clipboard) navigator.clipboard.writeText(t).then(listo, function () {}); else listo();
    });
  });

  // Editor de permisos por módulo (Roles y Permisos por persona): pestañas, celdas Ver/Capturar/Firmar
  document.querySelectorAll('[data-permisos-matriz]').forEach(function (form) {
    var pe = form.querySelector('[data-pe]');
    if (!pe) return;
    var persona = pe.dataset.modo === 'persona';
    var contador = form.querySelector('[data-contador]');
    var inicial = new URLSearchParams(new FormData(form)).toString();
    var tabs = pe.querySelectorAll('[data-pe-tab]');
    var paneles = pe.querySelectorAll('[data-pe-panel]');

    function abrir(clave) {
      var hay = false;
      paneles.forEach(function (p) { var si = p.dataset.pePanel === clave; p.hidden = !si; hay = hay || si; });
      if (!hay) return abrir(tabs[0].dataset.peTab);
      tabs.forEach(function (t) { var si = t.dataset.peTab === clave; t.classList.toggle('activo', si); t.setAttribute('aria-pressed', si ? 'true' : 'false'); });
      try { history.replaceState(null, '', '#m=' + clave); } catch (e) {}
    }
    tabs.forEach(function (t) { t.addEventListener('click', function () { abrir(t.dataset.peTab); }); });
    var m = /#m=([a-z_]+)/.exec(location.hash);
    abrir(m ? m[1] : (tabs[0] && tabs[0].dataset.peTab));

    // Lo que tiene cada clave (después de los cambios en pantalla)
    function tieneMapa() {
      var t = {};
      if (persona) {
        pe.querySelectorAll('button.pe-c[data-k]').forEach(function (b) {
          var ef = b.dataset.ef || '';
          t[b.dataset.k] = ef === 'dar' || (b.dataset.rol === '1' && ef !== 'quitar');
        });
      } else {
        pe.querySelectorAll('input[data-k]').forEach(function (c) { t[c.dataset.k] = t[c.dataset.k] || c.checked; });
      }
      return t;
    }
    function pintar() {
      var t = tieneMapa();
      pe.querySelectorAll('.pe-c[data-k], label.pe-c').forEach(function (c) {
        var k = c.dataset.k || (c.querySelector('input') || {}).dataset && c.querySelector('input').dataset.k;
        if (!k) return;
        c.classList.toggle('si', !!t[k]);
        if (persona) { c.classList.toggle('dar', c.dataset.ef === 'dar'); c.classList.toggle('quitar', c.dataset.ef === 'quitar'); }
      });
      // Aviso: captura/firma sin poder ver la opción
      pe.querySelectorAll('[data-pe-fila]').forEach(function (fila) {
        var v = fila.querySelector('[data-col=v] [data-k], [data-col=v] input');
        var kv = v ? (v.dataset.k) : null;
        var sinVer = kv && !t[kv];
        fila.querySelectorAll('[data-col=c] .pe-c, [data-col=f] .pe-c').forEach(function (c) {
          var k = c.dataset.k || c.querySelector('input').dataset.k;
          c.classList.toggle('pe-c--aviso', !!(sinVer && t[k]));
        });
      });
      // Cuentas por sección plegable
      pe.querySelectorAll('tbody.pe-seccion').forEach(function (tb) {
        var ks = {};
        tb.querySelectorAll('[data-k]').forEach(function (x) { ks[x.dataset.k] = 1; });
        var tot = Object.keys(ks).length, n = Object.keys(ks).filter(function (k) { return t[k]; }).length;
        var c = tb.querySelector('[data-pe-sec-cuenta]');
        if (c) { c.textContent = n + '/' + tot; c.className = n ? (n === tot ? 'todo' : 'parte') : ''; }
      });
      // Cuentas por módulo
      tabs.forEach(function (tab) {
        var panel = pe.querySelector('[data-pe-panel="' + tab.dataset.peTab + '"]');
        var ks = {};
        panel.querySelectorAll('[data-k]').forEach(function (x) { ks[x.dataset.k] = 1; });
        var total = Object.keys(ks).length, n = Object.keys(ks).filter(function (k) { return t[k]; }).length;
        tab.querySelector('[data-pe-cuenta]').textContent = n + '/' + total;
        tab.classList.toggle('pe-nav__btn--vacio', n === 0);
      });
      // Vista previa
      form.querySelectorAll('[data-requiere]').forEach(function (li) {
        if (pe.hasAttribute('data-bloqueado')) return;
        var ok = li.dataset.requiere.split('|').some(function (k) { return t[k]; });
        li.className = ok ? 'si' : 'no';
        li.querySelector('.vista-previa__marca').textContent = ok ? '✓' : '–';
      });
      var cambios = new URLSearchParams(new FormData(form)).toString() !== inicial;
      if (contador) contador.textContent = cambios ? 'Tienes cambios sin guardar' : '';
      form.dataset.cambios = cambios ? '1' : '';
    }
    function fijarPersona(k, ef) {
      pe.querySelectorAll('button.pe-c[data-k="' + k + '"]').forEach(function (b) { b.dataset.ef = ef; });
      pe.querySelectorAll('input[data-k-ef="' + k + '"]').forEach(function (h) { h.value = ef; });
    }
    if (persona) {
      pe.querySelectorAll('button.pe-c[data-k]').forEach(function (b) {
        b.dataset.ef = (pe.querySelector('input[data-k-ef="' + b.dataset.k + '"]') || {}).value || '';
        b.addEventListener('click', function () {
          var ef = b.dataset.ef ? '' : (b.dataset.rol === '1' ? 'quitar' : 'dar');
          fijarPersona(b.dataset.k, ef); pintar();
        });
      });
    } else {
      pe.addEventListener('change', function (ev) {
        var c = ev.target;
        if (!c.dataset || !c.dataset.k) return;
        pe.querySelectorAll('input[data-k="' + c.dataset.k + '"]').forEach(function (o) { o.checked = c.checked; });
        pintar();
      });
    }
    pe.querySelectorAll('[data-pe-rapido]').forEach(function (b) {
      b.addEventListener('click', function () {
        var panel = b.closest('[data-pe-panel]'), modo = b.dataset.peRapido;
        if (persona) {
          panel.querySelectorAll('button.pe-c[data-k]').forEach(function (x) { fijarPersona(x.dataset.k, ''); });
        } else {
          panel.querySelectorAll('td[data-col] input[data-k]').forEach(function (x) {
            var col = x.closest('td').dataset.col;
            var v = modo === 'todo' || (modo === 'ver' && col === 'v');
            pe.querySelectorAll('input[data-k="' + x.dataset.k + '"]').forEach(function (o) { o.checked = v; });
          });
          // "Solo ver" no debe borrar lo que se marcó como Ver en otra columna
        }
        pintar();
      });
    });
    pe.querySelectorAll('[data-pe-expandir]').forEach(function (b) {
      b.addEventListener('click', function () {
        var panel = b.closest('[data-pe-panel]');
        var abrir = b.textContent.indexOf('Abrir') === 0;
        panel.querySelectorAll('tbody.pe-seccion').forEach(function (tb) {
          tb.classList.toggle('pe-seccion--plegada', !abrir);
          tb.querySelector('[data-pe-plegar]').setAttribute('aria-expanded', abrir ? 'true' : 'false');
        });
        b.textContent = abrir ? 'Plegar todo' : 'Abrir todo';
      });
    });
    pe.querySelectorAll('[data-pe-plegar]').forEach(function (b) {
      b.addEventListener('click', function () {
        var abierto = b.getAttribute('aria-expanded') === 'true';
        b.setAttribute('aria-expanded', abierto ? 'false' : 'true');
        b.closest('tbody').classList.toggle('pe-seccion--plegada', abierto);
      });
    });
    form.addEventListener('submit', function () { form.dataset.cambios = ''; });
    window.addEventListener('beforeunload', function (ev) { if (form.dataset.cambios) { ev.preventDefault(); ev.returnValue = ''; } });
    pintar();
  });

  // Permisos por persona: estado final de cada permiso (rol + dar − quitar) y vista previa
  document.querySelectorAll('[data-permisos-persona]').forEach(function (form) {
    var inicial = new URLSearchParams(new FormData(form)).toString();
    var contador = form.querySelector('[data-contador]');
    var solo = form.querySelector('[data-solo-ajustes]');
    function actualizar() {
      var tiene = [];
      form.querySelectorAll('[data-pp]').forEach(function (fila) {
        var marcado = fila.querySelector('input:checked');
        var ef = marcado ? marcado.value : '';
        var si = ef === 'dar' || (fila.dataset.rol === '1' && ef !== 'quitar');
        fila.classList.toggle('pp--si', si);
        fila.classList.toggle('pp--dar', ef === 'dar');
        fila.classList.toggle('pp--quitar', ef === 'quitar');
        if (si) tiene.push(fila.dataset.clave);
      });
      form.querySelectorAll('[data-requiere]').forEach(function (li) {
        var ok = li.dataset.requiere.split('|').some(function (p) { return tiene.indexOf(p) !== -1; });
        li.className = ok ? 'si' : 'no';
        li.querySelector('.vista-previa__marca').textContent = ok ? '✓' : '–';
      });
      var cambios = new URLSearchParams(new FormData(form)).toString() !== inicial;
      if (contador) contador.textContent = cambios ? 'Tienes cambios sin guardar' : '';
      form.dataset.cambios = cambios ? '1' : '';
    }
    if (solo) solo.addEventListener('change', function () { form.toggleAttribute('data-solo-ajustes-on', solo.checked); });
    form.addEventListener('change', actualizar);
    form.addEventListener('submit', function () { form.dataset.cambios = ''; });
    window.addEventListener('beforeunload', function (ev) { if (form.dataset.cambios) { ev.preventDefault(); ev.returnValue = ''; } });
    actualizar();
  });

  // Filtro de texto para listas de enlaces: <input data-filtrar-lista="idDeLaLista">, cada elemento con data-texto
  document.querySelectorAll('[data-filtrar-lista]').forEach(function (inp) {
    var lista = document.getElementById(inp.dataset.filtrarLista);
    if (!lista) return;
    inp.addEventListener('input', function () {
      var t = inp.value.trim().toLowerCase();
      lista.querySelectorAll('[data-texto]').forEach(function (el) { el.hidden = t !== '' && el.dataset.texto.indexOf(t) === -1; });
    });
  });

  // Ventana de rol: nuevo, editar o duplicar (data-rol trae los datos)
  document.querySelectorAll('[data-abrir]').forEach(function (b) {
    b.addEventListener('click', function () {
      var v = document.getElementById(b.dataset.abrir);
      var f = v.querySelector('form');
      var datos = JSON.parse(b.dataset.rol || '{}');
      f.reset();
      ['rol_id', 'nombre', 'descripcion', 'color', 'copiar_de'].forEach(function (k) {
        if (f.elements[k]) f.elements[k].value = datos[k] || (k === 'color' ? '#1F63E0' : '');
      });
      var t = v.querySelector('[data-titulo-rol]');
      if (t) t.textContent = datos.rol_id ? 'Editar rol' : (datos.copiar_de ? 'Duplicar rol' : 'Nuevo rol');
      v.querySelectorAll('[data-solo-nuevo]').forEach(function (c) { c.hidden = !!datos.rol_id; });
      v.showModal();
      v.querySelectorAll('[data-cerrar]').forEach(function (c) { c.onclick = function () { v.close(); }; });
    });
  });

  // Auditoría: panel lateral con el detalle del evento
  var panel = document.getElementById('panel-evento');
  if (panel) {
    document.querySelectorAll('[data-evento]').forEach(function (b) {
      b.addEventListener('click', function () {
        var tpl = document.getElementById(b.dataset.evento);
        var cont = panel.querySelector('[data-contenido]');
        cont.innerHTML = '';
        cont.appendChild(tpl.content.cloneNode(true));
        panel.showModal();
      });
    });
    panel.querySelector('[data-cerrar]').addEventListener('click', function () { panel.close(); });
    panel.addEventListener('click', function (ev) { if (ev.target === panel) panel.close(); });
  }

  // Ventanas genéricas: data-abrir-ventana="id" + data-valores='{"campo":"valor","_texto":"se muestra"}'
  //   campo   → se escribe en el input/select del formulario con ese name
  //   _clave  → se muestra en [data-mostrar="_clave"]; [data-si="_clave"] / [data-no="_clave"] se ocultan según sea verdadero
  document.querySelectorAll('[data-abrir-ventana]').forEach(function (b) {
    b.addEventListener('click', function () {
      var v = document.getElementById(b.dataset.abrirVentana);
      if (!v) return;
      var datos = JSON.parse(b.dataset.valores || '{}');
      var f = v.querySelector('form');
      if (f && b.dataset.valores) f.reset();
      Object.keys(datos).forEach(function (k) {
        if (k.charAt(0) === '_') return;
        if (f && f.elements[k] && f.elements[k].type !== 'checkbox') f.elements[k].value = datos[k] == null ? '' : datos[k];
      });
      v.querySelectorAll('[data-mostrar]').forEach(function (el) { el.textContent = datos[el.dataset.mostrar] || ''; });
      v.querySelectorAll('[data-si]').forEach(function (el) { el.hidden = !datos[el.dataset.si]; });
      v.querySelectorAll('[data-no]').forEach(function (el) { el.hidden = !!datos[el.dataset.no]; });
      v.showModal();
      var primero = v.querySelector('select:not([disabled]), input:not([type=hidden]):not([disabled]), textarea');
      if (primero) primero.focus();
    });
  });
  document.querySelectorAll('dialog.ventana').forEach(function (v) {
    v.querySelectorAll('[data-cerrar]').forEach(function (c) { c.addEventListener('click', function () { v.close(); }); });
    v.addEventListener('click', function (ev) { if (ev.target === v) v.close(); });
  });

  // Líneas dinámicas (pedidos, paquetes): [data-lineas-pedido] con [data-linea], botones agregar/quitar
  document.querySelectorAll('[data-lineas-pedido]').forEach(function (cont) {
    var f = cont.closest('form');
    var agregar = f && f.querySelector('[data-agregar-linea]');
    cont.addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-quitar-linea]');
      if (!b) return;
      var lineas = cont.querySelectorAll('[data-linea]');
      var l = b.closest('[data-linea]');
      if (lineas.length > 1) l.remove();
      else { l.querySelectorAll('select, input').forEach(function (i) { i.value = ''; }); var s = l.querySelector('small'); if (s) s.textContent = ''; }
    });
    if (agregar) agregar.addEventListener('click', function () {
      var base = cont.querySelector('[data-linea]');
      var nueva = base.cloneNode(true);
      nueva.querySelectorAll('select, input').forEach(function (i) { i.value = ''; });
      var s = nueva.querySelector('small'); if (s) s.textContent = '';
      cont.appendChild(nueva);
      if (agregar.hasAttribute('data-renumerar')) {
        cont.querySelectorAll('[data-linea]').forEach(function (l, i) {
          l.querySelectorAll('[name]').forEach(function (el) { el.name = el.name.replace(/^(\w+)\[\d+\]/, '$1[' + i + ']'); });
        });
      }
      var sel = nueva.querySelector('select'); if (sel) sel.focus();
    });
  });

  // Venta al público: importes, total y cambio en vivo
  document.querySelectorAll('[data-venta]').forEach(function (f) {
    var fmt = function (n) { return '$' + n.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    function calcular() {
      var sub = 0, iva = 0;
      f.querySelectorAll('[data-linea]').forEach(function (l) {
        var o = l.querySelector('[data-venta-producto]').selectedOptions[0];
        var c = parseFloat(l.querySelector('[data-venta-cantidad]').value) || 0;
        var imp = l.querySelector('[data-venta-importe]');
        if (!o || !o.value) { imp.textContent = ''; return; }
        var pr = parseFloat(o.dataset.precio) || 0, t = parseFloat(o.dataset.iva) || 0, max = parseFloat(o.dataset.max) || 0;
        sub += pr * c; iva += Math.round(pr * c * t * 100) / 100;
        imp.textContent = fmt(pr * c * (1 + t)) + (c > max ? ' · solo hay ' + max : '');
        imp.classList.toggle('texto-peligro', c > max);
      });
      var total = sub + iva;
      f.querySelector('[data-venta-total]').textContent = fmt(total);
      f.querySelector('[data-venta-desglose]').textContent = 'Subtotal ' + fmt(sub) + ' · IVA ' + fmt(iva);
      var efectivo = f.querySelector('[data-venta-forma]').value === 'efectivo';
      f.querySelectorAll('[data-venta-efectivo]').forEach(function (e) { e.hidden = !efectivo; });
      var pago = parseFloat(f.querySelector('[data-venta-pago]').value) || 0;
      var cambio = f.querySelector('[data-venta-cambio]');
      cambio.textContent = pago ? (pago >= total ? fmt(pago - total) : 'Faltan ' + fmt(total - pago)) : '$0.00';
    }
    f.addEventListener('input', calcular); f.addEventListener('change', calcular);
    f.addEventListener('click', function () { setTimeout(calcular, 0); });
    calcular();
  });

  // Portada de farmacia: buscador de opciones ("/" para enfocar, Enter abre la primera)
  document.querySelectorAll('[data-buscar-opcion]').forEach(function (inp) {
    var cont = document.querySelector('[data-opciones]');
    if (!cont) return;
    var vacio = cont.querySelector('[data-opciones-vacio]');
    var norm = function (t) { return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); };
    inp.addEventListener('input', function () {
      var q = norm(inp.value.trim()), hay = 0;
      cont.querySelectorAll('.opcion, .fp__opcion').forEach(function (o) {
        var ve = !q || norm(o.dataset.texto).indexOf(q) !== -1;
        o.classList.toggle('opcion--oculta', !ve); if (ve) hay++;
      });
      if (vacio) vacio.hidden = hay > 0;
    });
    inp.addEventListener('keydown', function (ev) {
      if (ev.key !== 'Enter') return;
      var q = norm(inp.value.trim());
      var visibles = Array.prototype.slice.call(cont.querySelectorAll('.opcion:not(.opcion--oculta), .fp__opcion:not(.opcion--oculta)'));
      var empieza = function (t) { return norm(t || '').split(/[^a-z0-9ñ]+/).some(function (w) { return w.indexOf(q) === 0; }); };
      var primera = visibles.filter(function (o) { return empieza(o.dataset.titulo); })[0] || visibles.filter(function (o) { return empieza(o.dataset.texto); })[0] || visibles[0];
      if (primera) { ev.preventDefault(); window.location.href = primera.href; }
    });
    document.addEventListener('keydown', function (ev) {
      if (ev.key === '/' && document.activeElement && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) { ev.preventDefault(); inp.focus(); }
    });
  });

  // Filtro de texto para listas largas: <input data-filtrar-select="idDelSelect">
  document.querySelectorAll('[data-filtrar-select]').forEach(function (inp) {
    var sel = document.getElementById(inp.dataset.filtrarSelect);
    if (!sel) return;
    var norm = function (t) { return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); };
    inp.addEventListener('input', function () {
      var q = norm(inp.value.trim()), primero = null;
      Array.prototype.forEach.call(sel.options, function (o) {
        if (!o.value) return;
        var ve = !q || norm(o.textContent).indexOf(q) !== -1;
        o.hidden = !ve;
        if (ve && !primero && !o.disabled) primero = o;
      });
      var cur = sel.selectedOptions[0];
      if (q && primero && (!cur || !cur.value || cur.hidden)) { sel.value = primero.value; sel.dispatchEvent(new Event('change')); }
    });
  });
  // Muestra la existencia del producto elegido: <input data-existencia-de="idDelSelect">
  document.querySelectorAll('[data-existencia-de]').forEach(function (out) {
    var sel = document.getElementById(out.dataset.existenciaDe);
    if (!sel) return;
    var poner = function () { var o = sel.selectedOptions[0]; out.value = o && o.dataset.existencia ? o.dataset.existencia : '0'; };
    sel.addEventListener('change', poner); poner();
  });

  // Municipios del estado elegido (catálogo INEGI)
  document.querySelectorAll('[data-estado-municipios]').forEach(function (est) {
    var mun = document.getElementById(est.dataset.estadoMunicipios);
    var base = document.querySelector('meta[name="mdn-base"]');
    if (!mun || !base) return;
    var opcion = function (v, t) { var o = document.createElement('option'); o.value = v; o.textContent = t; return o; };
    function cargar(actual) {
      mun.innerHTML = '';
      if (!est.value || est.value === '88') {
        mun.appendChild(opcion('', est.value ? 'No aplica' : 'Primero elige el estado donde vive'));
        return;
      }
      mun.appendChild(opcion('', 'Cargando municipios…'));
      fetch(base.content + 'api/municipios?e=' + encodeURIComponent(est.value), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (lista) {
          mun.innerHTML = '';
          if (!Array.isArray(lista) || !lista.length) {
            mun.appendChild(opcion('', 'No hay municipios para ese estado'));
            return;
          }
          mun.appendChild(opcion('', 'Seleccionar municipio… (' + lista.length + ')'));
          lista.forEach(function (m) { var o = opcion(m.id, m.nombre); if (String(m.id) === String(actual)) o.selected = true; mun.appendChild(o); });
        })
        .catch(function () { mun.innerHTML = ''; mun.appendChild(opcion('', 'No se pudieron cargar los municipios')); });
    }
    est.addEventListener('change', function () { cargar(''); });
    // Mientras no se indique otro, el estado donde vive es el mismo de nacimiento
    var nac = est.dataset.copiarDe && document.getElementById(est.dataset.copiarDe);
    var caja = est.closest('[data-vive-otro]');
    var boton = est.form && est.form.querySelector('[data-mostrar-vive]');
    function mostrarOtro() {
      est.dataset.sigue = '0';
      if (caja) caja.hidden = false;
      if (boton) boton.hidden = true;
    }
    function seguir() {
      if (!nac || est.dataset.sigue !== '1') return;
      var existe = Array.prototype.some.call(est.options, function (o) { return o.value === nac.value; });
      if (nac.value && !existe) { est.value = ''; cargar(''); mostrarOtro(); return; }   // nacido en el extranjero
      if (est.value !== nac.value) { est.value = nac.value; cargar(''); }
    }
    if (nac) nac.addEventListener('change', seguir);
    if (boton) boton.addEventListener('click', function () { mostrarOtro(); est.focus(); });
    if (nac && est.dataset.sigue === '1' && !est.value && nac.value) seguir();
    if (est.value) cargar(mun.dataset.actual || '');
    est._cargar = cargar; est._mostrarOtro = mostrarOtro;
  });

  // Código postal → estado, municipio y colonias (catálogo de Correos de México)
  document.querySelectorAll('[data-codigo-postal]').forEach(function (cp) {
    var f = cp.form, ayuda = f.querySelector('[data-cp-ayuda]'), dl = document.getElementById('dl-colonias');
    var est = f.querySelector('[data-estado-municipios]'), nac = f.elements.entidad_nacimiento_clave, col = f.elements.colonia;
    var ultimo = cp.value;
    function consultar(soloColonias) {
      fetch(cp.dataset.codigoPostal + '?cp=' + cp.value, { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (!d || d.error || !d.estado) { if (ayuda) ayuda.textContent = d && d.error ? d.error : 'Código postal no encontrado.'; return; }
          if (ayuda) ayuda.textContent = d.municipio + ', ' + d.estado_nombre + ' · ' + d.colonias.length + (d.colonias.length === 1 ? ' colonia' : ' colonias');
          if (dl) {
            dl.innerHTML = '';
            d.colonias.forEach(function (c) { var o = document.createElement('option'); o.value = c.nombre; o.label = c.tipo; dl.appendChild(o); });
          }
          if (soloColonias) return;   // ficha ya capturada: no cambia lo guardado
          if (col && d.colonias.length === 1) col.value = d.colonias[0].nombre;
          if (col && d.colonias.length > 1 && !d.colonias.some(function (c) { return c.nombre === col.value; })) col.value = '';
          if (!est || !est._cargar) return;
          var mun = document.getElementById(est.dataset.estadoMunicipios);
          if (est.value === d.estado && mun && Array.prototype.some.call(mun.options, function (o) { return o.value === String(d.municipio_id); })) {
            mun.value = String(d.municipio_id); mun.dispatchEvent(new Event('change', { bubbles: true })); return;
          }
          if (!(est.dataset.sigue === '1' && nac && nac.value === d.estado)) est._mostrarOtro();
          est.value = d.estado;
          est._cargar(d.municipio_id);
        }).catch(function () {});
    }
    cp.addEventListener('input', function () {
      cp.value = cp.value.replace(/\D/g, '').slice(0, 5);
      if (cp.value.length !== 5 || cp.value === ultimo) return;
      ultimo = cp.value;
      consultar(false);
    });
    if (/^\d{5}$/.test(cp.value)) consultar(true);
  });

  // Localidad: busca solo dentro del estado y municipio elegidos
  document.querySelectorAll('[data-localidad]').forEach(function (loc) {
    var f = loc.form;
    loc._extra = function () {
      var est = f.querySelector('[data-estado-municipios]'), mun = est && document.getElementById(est.dataset.estadoMunicipios);
      return '&m=' + encodeURIComponent(mun ? mun.value : '');
    };
  });

  // Escolaridad → formación académica (solo cuando el grado tiene varias opciones)
  document.querySelectorAll('[data-escolaridad]').forEach(function (esc) {
    var caja = esc.form.querySelector('[data-formacion]'), inp = caja && caja.querySelector('input');
    if (!inp) return;
    esc.addEventListener('change', function () {
      var o = esc.selectedOptions[0], n = o ? +(o.dataset.n || 0) : 0;
      caja.hidden = n < 2;
      inp.value = '';
      inp.dataset.buscarCatalogo = inp.dataset.buscarCatalogo.replace(/([?&]g=)[^&]*/, '$1' + esc.value);
      var dl = document.getElementById(inp.getAttribute('list')); if (dl) dl.innerHTML = '';
    });
  });

  // Campos que aparecen según otra respuesta: data-depende="idCampo=VALOR [idCampo2=VALOR]"
  document.querySelectorAll('form').forEach(function (f) {
    var deps = f.querySelectorAll('[data-depende]');
    if (!deps.length) return;
    function aplicar() {
      deps.forEach(function (c) {
        c.hidden = !c.dataset.depende.split(' ').every(function (r) {
          var p = r.split('='), el = document.getElementById(p[0]);
          return el && el.value === p[1];
        });
      });
    }
    f.addEventListener('change', aplicar);
  });

  // CURP automática (RENAPO). Los 2 últimos caracteres los asigna RENAPO: se propone 0/A + dígito verificador.
  document.querySelectorAll('[data-curp-auto]').forEach(function (curp) {
    var f = curp.form;
    if (!f) return;
    var ayuda = f.querySelector('[data-curp-ayuda]');
    var manual = curp.value !== '';
    var PART = ['DA', 'DAS', 'DE', 'DEL', 'DER', 'DI', 'DIE', 'DD', 'EL', 'LA', 'LOS', 'LAS', 'LE', 'LES', 'MAC', 'MC', 'VAN', 'VON', 'Y'];
    var MALAS = 'BACA BAKA BUEI BUEY CACA CACO CAGA CAGO CAKA CAKO COGE COGI COJA COJE COJI COJO COLA CULO FALO FETO GETA GUEI GUEY JETA JOTO KACA KACO KAGA KAGO KAKA KAKO KOGE KOGI KOJA KOJE KOJI KOJO KOLA KULO LILO LOCA LOCO LOKA LOKO MAME MAMO MEAR MEAS MEON MIAR MION MOCO MOKO MULA MULO NACA NACO PEDA PEDO PENE PIPI PITO POPO PUTA PUTO QULO RATA ROBA ROBE ROBO RUIN SENO TETA VACA VAGA VAGO VAKA VUEI VUEY WUEI WUEY'.split(' ');
    function limpia(t) {
      t = (t || '').toUpperCase().replace(/Ñ/g, 'X').normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^A-Z ]/g, ' ');
      return t.split(/\s+/).filter(function (w) { return w && PART.indexOf(w) === -1; });
    }
    function vocal(w) { var m = w.slice(1).match(/[AEIOU]/); return m ? m[0] : 'X'; }
    function consonante(w) { var m = (w || '').slice(1).match(/[B-DF-HJ-NP-TV-Z]/); return m ? m[0] : 'X'; }
    function calcular() {
      var p = limpia(f.elements.primer_apellido && f.elements.primer_apellido.value).join('');
      var m = limpia(f.elements.segundo_apellido && f.elements.segundo_apellido.value).join('');
      var ns = limpia(f.elements.nombre && f.elements.nombre.value);
      var fn = f.elements.fecha_nacimiento && f.elements.fecha_nacimiento.value;
      var sx = f.elements.sexo && f.elements.sexo.value;
      var est = f.elements.entidad_nacimiento_clave;
      var ent = est && est.selectedOptions[0] ? est.selectedOptions[0].dataset.curp : '';
      if (!p || !ns.length || !/^\d{4}-\d{2}-\d{2}$/.test(fn) || !sx || !ent) return '';
      var n = ns.length > 1 && ['MARIA', 'MA', 'M', 'JOSE', 'J'].indexOf(ns[0]) !== -1 ? ns[1] : ns[0];
      var c = p[0] + vocal(p) + (m ? m[0] : 'X') + n[0];
      if (MALAS.indexOf(c) !== -1) c = c[0] + 'X' + c.slice(2);
      c += fn.slice(2, 4) + fn.slice(5, 7) + fn.slice(8, 10);
      c += { M: 'M', H: 'H', I: 'X' }[sx] || 'X';
      c += ent + consonante(p) + consonante(m) + consonante(n);
      c += parseInt(fn.slice(0, 4), 10) < 2000 ? '0' : 'A';
      var dic = '0123456789ABCDEFGHIJKLMNÑOPQRSTUVWXYZ', suma = 0;
      for (var i = 0; i < 17; i++) suma += dic.indexOf(c[i]) * (18 - i);
      return c + ((10 - suma % 10) % 10);
    }
    function actualizar() {
      var c = calcular();
      if (!manual) curp.value = c;
      if (ayuda) {
        if (!c) ayuda.textContent = 'Se calcula sola con nombre, apellidos, fecha, sexo y estado de nacimiento.';
        else if (manual && curp.value && curp.value.slice(0, 16) !== c.slice(0, 16)) ayuda.innerHTML = '<b class="texto-peligro">No coincide con los datos capturados</b> (sugerida: ' + c + ')';
        else ayuda.textContent = 'Verifica los 2 últimos caracteres con el documento del paciente (los asigna RENAPO).';
      }
    }
    curp.addEventListener('input', function () { manual = curp.value !== ''; actualizar(); });
    ['primer_apellido', 'segundo_apellido', 'nombre', 'fecha_nacimiento', 'sexo', 'entidad_nacimiento_clave'].forEach(function (k) {
      var el = f.elements[k];
      if (el) { el.addEventListener('input', actualizar); el.addEventListener('change', actualizar); }
    });
    actualizar();
  });

  // Formularios que muestran campos según una opción: [data-segun-form] con [data-mostrar-si="nombre"][data-valores="a b"]
  document.querySelectorAll('[data-segun-form]').forEach(function (f) {
    function actualizar() {
      f.querySelectorAll('[data-mostrar-si]').forEach(function (box) {
        var n = box.dataset.mostrarSi;
        var el = f.querySelector('[name="' + n + '"]:checked') || f.querySelector('select[name="' + n + '"]');
        var ok = box.dataset.valores.split(' ').indexOf(el ? el.value : '') !== -1;
        box.hidden = !ok;
        box.querySelectorAll('input, select, textarea').forEach(function (i) { i.disabled = !ok; });
      });
    }
    f.addEventListener('change', actualizar);
    actualizar();
  });

  // Receta: al elegir del catálogo se llenan el nombre y la presentación
  document.addEventListener('change', function (ev) {
    var sel = ev.target.closest && ev.target.closest('[data-receta-producto]');
    if (!sel) return;
    var o = sel.selectedOptions[0], l = sel.closest('[data-linea]');
    if (!o || !o.value || !l) return;
    l.querySelector('[data-receta-nombre]').value = o.dataset.nombre || '';
    l.querySelector('[data-receta-presentacion]').value = o.dataset.presentacion || '';
  });

  // Casilla "Seleccionar todo" de un formulario
  document.querySelectorAll('[data-marcar-todo]').forEach(function (t) {
    t.addEventListener('change', function () {
      t.form.querySelectorAll('input[type="checkbox"]').forEach(function (c) { if (c !== t) c.checked = t.checked; });
    });
  });

  // Médico: en celular el panel de opciones empieza cerrado
  document.querySelectorAll('[data-panel-menu]').forEach(function (d) {
    if (window.matchMedia('(max-width: 1000px)').matches) d.open = false;
  });

  // Escalas de enfermería: suma en vivo e interpretación
  document.querySelectorAll('[data-escala]').forEach(function (sec) {
    var tipo = sec.dataset.escala;
    var reglas = {
      glasgow: function (t) { return t <= 8 ? ['Grave (≤ 8)', 'alto'] : t <= 12 ? ['Moderado (9 a 12)', 'medio'] : ['Leve (13 a 15)', 'bajo']; },
      downton: function (t) { return t >= 3 ? ['Alto riesgo de caída', 'alto'] : ['Bajo riesgo de caída', 'bajo']; },
      humpty:  function (t) { return t >= 12 ? ['Alto riesgo de caída', 'alto'] : ['Bajo riesgo de caída', 'bajo']; },
      norton:  function (t) { return t <= 9 ? ['Riesgo muy alto', 'alto'] : t <= 12 ? ['Riesgo alto', 'alto'] : t <= 14 ? ['Riesgo medio', 'medio'] : ['Riesgo mínimo', 'bajo']; }
    };
    var total = sec.querySelector('[data-escala-total]'), texto = sec.querySelector('[data-escala-texto]');
    function calcular() {
      var suma = 0, simples = {}, contestadas = {};
      sec.querySelectorAll('input[data-puntos]').forEach(function (i) {
        if (i.type === 'radio') simples[i.name] = true;
        if (i.checked) { suma += parseInt(i.dataset.puntos, 10) || 0; if (i.type === 'radio') contestadas[i.name] = true; }
      });
      var faltan = Object.keys(simples).length - Object.keys(contestadas).length;
      if (!Object.keys(contestadas).length) { total.textContent = '—'; texto.textContent = 'Sin calcular'; sec.dataset.nivel = ''; return; }
      total.textContent = suma;
      if (faltan > 0) { texto.textContent = 'Faltan ' + faltan + (faltan === 1 ? ' variable' : ' variables'); sec.dataset.nivel = ''; return; }
      var r = reglas[tipo] ? reglas[tipo](suma) : ['', ''];
      texto.textContent = r[0]; sec.dataset.nivel = r[1];
    }
    sec.addEventListener('change', calcular);
    calcular();
  });

  // Mapa de camas: filtros por área y estado, búsqueda y detalle de cada cama.
  document.querySelectorAll('[data-mapa-camas]').forEach(function (mapa) {
    var area = '0', estado = '', q = '';
    var inicial = mapa.querySelector('.mc-area.activo'); if (inicial) area = inicial.dataset.filtroArea;
    var norm = function (t) { return (t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
    var vacio = mapa.querySelector('[data-camas-vacio]');
    function aplicar() {
      var hay = 0;
      mapa.querySelectorAll('.mc-fila').forEach(function (fila) {
        var visibles = 0;
        fila.querySelectorAll('.mc-cama').forEach(function (c) {
          var ve = (!estado || c.dataset.estado === estado) && (!q || norm(c.dataset.texto).indexOf(q) !== -1);
          c.hidden = !ve; if (ve) visibles++;
        });
        var ok = (area === '0' || fila.dataset.area === area) && visibles > 0;
        fila.hidden = !ok; if (ok) hay++;
      });
      if (vacio) vacio.hidden = hay > 0;
    }
    mapa.querySelectorAll('[data-filtro-area]').forEach(function (b) {
      b.addEventListener('click', function () {
        area = b.dataset.filtroArea;
        mapa.querySelectorAll('[data-filtro-area]').forEach(function (o) { o.classList.toggle('activo', o === b); });
        try { history.replaceState(null, '', area === '0' ? location.pathname : '?area=' + area); } catch (e) {}
        aplicar();
      });
    });
    mapa.querySelectorAll('[data-filtro-estado]').forEach(function (b) {
      b.addEventListener('click', function () {
        estado = estado === b.dataset.filtroEstado ? '' : b.dataset.filtroEstado;
        mapa.querySelectorAll('[data-filtro-estado]').forEach(function (o) { o.setAttribute('aria-pressed', o.dataset.filtroEstado === estado ? 'true' : 'false'); });
        mapa.classList.toggle('mc--filtrado', !!estado);
        aplicar();
      });
    });
    var buscar = mapa.querySelector('[data-buscar-cama]');
    if (buscar) buscar.addEventListener('input', function () { q = norm(buscar.value.trim()); aplicar(); });
    var dlg = mapa.querySelector('#mc-detalle'), cuerpo = dlg && dlg.querySelector('[data-detalle-cuerpo]');
    mapa.querySelectorAll('[data-cama]').forEach(function (c) {
      c.addEventListener('click', function () {
        var t = document.getElementById('cama-' + c.dataset.cama);
        if (!t || !dlg) return;
        cuerpo.innerHTML = ''; cuerpo.appendChild(t.content.cloneNode(true));
        cuerpo.querySelectorAll('[data-area-actual]').forEach(function (i) { i.value = area === '0' ? '' : area; });
        cuerpo.querySelectorAll('[data-cerrar]').forEach(function (x) { x.addEventListener('click', function () { dlg.close(); }); });
        dlg.showModal();
      });
    });
    if (dlg) dlg.addEventListener('click', function (ev) { if (ev.target === dlg) dlg.close(); });
    aplicar();
  });

  // Revisión NOM-004 en vivo dentro del formulario de nota
  var form = document.querySelector('[data-nota]');
  if (!form) return;

  var items = document.querySelectorAll('[data-revision]');
  var barra = document.querySelector('[data-progreso]');
  var aviso = document.querySelector('[data-faltan]');
  var listo = document.querySelector('[data-completa]');
  var firmar = document.querySelector('[data-firmar]');
  var cuenta = document.querySelector('[data-cuenta]');
  var listaFaltan = null;
  var sigBtn = document.querySelector('[data-siguiente]');
  var sigNom = document.querySelector('[data-sig-nombre]');
  var verLista = document.querySelector('[data-ver-lista]');
  function irCampo(campo) {
    var caja = form.querySelector('[data-campo="' + campo + '"]');
    if (!caja) return;
    caja.scrollIntoView({ behavior: 'smooth', block: 'center' });
    var f = caja.querySelector('textarea, input:not([type=hidden]), select');
    if (f) setTimeout(function () { f.focus({ preventScroll: true }); }, 300);
  }
  if (sigBtn) sigBtn.addEventListener('click', function () { irCampo(sigBtn.dataset.campo); });
  items.forEach(function (it) { it.addEventListener('click', function () { irCampo(it.dataset.revision); }); });

  function lleno(nombre) {
    if (form.querySelector('[name="c[' + nombre + '][]"]')) return !!form.querySelector('[name="c[' + nombre + '][]"]:checked');
    var el = form.querySelector('[name="c[' + nombre + ']"]');
    return el && el.value.trim() !== '';
  }

  function revisar() {
    var total = 0, ok = 0;
    items.forEach(function (it) {
      var req = it.dataset.requerido === '1';
      var campo = it.dataset.revision;
      var bien = lleno(campo);
      var caja = form.querySelector('[data-campo="' + campo + '"]');
      if (req) { total++; if (bien) ok++; }
      it.classList.toggle('revision__item--falta', req && !bien);
      it.classList.toggle('revision__item--opcional', !req && !bien);
      it.querySelector('.revision__marca').textContent = bien ? '✓' : (req ? '!' : '–');
      if (caja) caja.classList.toggle('campo--falta', req && !bien && form.dataset.intento === '1');
    });
    var faltan = total - ok;
    if (barra) barra.style.width = (total ? Math.round(ok / total * 100) : 100) + '%';
    if (cuenta) { cuenta.textContent = ok + '/' + total; cuenta.classList.toggle('listo', faltan === 0); }
    if (aviso) {
      aviso.classList.toggle('oculto', faltan === 0);
      aviso.textContent = sigBtn
        ? (faltan === 1 ? 'Falta 1 campo para firmar' : 'Faltan ' + faltan + ' campos para firmar')
        : (faltan === 1 ? 'Falta 1 campo obligatorio para poder firmar.' : 'Faltan ' + faltan + ' campos obligatorios para poder firmar.');
    }
    // Un solo botón al siguiente pendiente (en vez de una lista de chips)
    var primero = null;
    items.forEach(function (it) { if (!primero && it.classList.contains('revision__item--falta')) primero = it; });
    if (sigBtn) {
      sigBtn.classList.toggle('oculto', !primero);
      sigBtn.dataset.campo = primero ? primero.dataset.revision : '';
      if (sigNom) sigNom.textContent = primero ? (primero.dataset.etiqueta || '') : '';
    }
    if (verLista) verLista.textContent = faltan ? 'Ver pendientes (' + faltan + ')' : 'Ver lista';
    if (listo) listo.classList.toggle('oculto', faltan !== 0);
    if (firmar) firmar.disabled = faltan !== 0;
  }

  // Signos vitales capturados por casilla: el campo oculto lleva el resumen para la revisión
  function resumenSignos(caja) {
    var v = {};
    caja.querySelectorAll('[data-sv]').forEach(function (i) { if (i.value.trim() !== '') v[i.dataset.sv] = i.value.trim(); });
    var p = [];
    if (v.ta_s) p.push('T/A ' + v.ta_s + '/' + (v.ta_d || '—'));
    if (v.fc) p.push('FC ' + v.fc); if (v.fr) p.push('FR ' + v.fr); if (v.temp) p.push('Temp ' + v.temp + ' °C');
    if (v.spo2) p.push('SpO2 ' + v.spo2 + ' %'); if (v.peso) p.push('Peso ' + v.peso + ' kg'); if (v.talla) p.push('Talla ' + v.talla);
    var h = caja.querySelector('[data-sv-resumen]'); if (h) h.value = p.join(' · ');
  }
  form.querySelectorAll('.md-sv-form').forEach(function (caja) {
    resumenSignos(caja);
    caja.addEventListener('input', function () { resumenSignos(caja); });
  });

  form.addEventListener('input', revisar);
  form.addEventListener('change', revisar);

  // Botón "Traer últimos signos" → copia el resumen al campo de signos
  form.querySelectorAll('[data-traer-signos]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var destino = form.querySelector('[name="c[' + btn.dataset.traerSignos + ']"]');
      var caja = destino ? destino.closest('.md-sv-form') : null;
      if (caja && btn.dataset.svJson) {
        var sv = JSON.parse(btn.dataset.svJson);
        caja.querySelectorAll('[data-sv]').forEach(function (i) { var x = sv[i.dataset.sv]; if (x !== null && x !== undefined && x !== '') i.value = String(+x); });
        resumenSignos(caja);
        caja.dispatchEvent(new Event('input', { bubbles: true }));
      } else if (destino) { destino.value = btn.dataset.valor; destino.dispatchEvent(new Event('input', { bubbles: true })); }
    });
  });

  // Agregar diagnóstico CIE-10 al campo de diagnósticos
  form.querySelectorAll('[data-agregar-dx]').forEach(function (sel) {
    // Al elegir una opción de la lista ("K358 · APENDICITIS…") se agrega como línea al diagnóstico
    function agregar() {
      var v = sel.value, m = v.match(/^([A-Z][0-9A-Z]{2,3}) · (.+)$/);
      if (!m) return;
      var destino = form.querySelector('[name="c[' + sel.dataset.agregarDx + ']"]');
      destino.value = (destino.value.trim() ? destino.value.trim() + '\n' : '') + m[1] + ' ' + m[2];
      sel.value = '';
      destino.dispatchEvent(new Event('input', { bubbles: true }));
    }
    sel.addEventListener('change', agregar);
    sel.addEventListener('input', function () { if (/ · /.test(sel.value)) agregar(); });
  });

  form.addEventListener('submit', function (ev) {
    if (ev.submitter && ev.submitter.value === 'firmar') {
      form.dataset.intento = '1';
      revisar();
      if (firmar && firmar.disabled) ev.preventDefault();
      else if (!confirm('Al firmar, la nota queda bloqueada y ya no se puede modificar. ¿Firmar ahora?')) ev.preventDefault();
    }
  });

  revisar();
})();
