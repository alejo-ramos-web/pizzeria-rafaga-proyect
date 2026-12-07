/* Uso seguro de formularios (todas las pantallas):
   - al enviar, el botón se bloquea y dice «Procesando…» (evita el doble clic);
   - si el navegador muestra una página guardada al volver «atrás», se recarga con los datos actuales;
   - al volver «atrás» a un formulario que registra algo (compra, pedido, cobro), se vacía:
     así no se vuelve a registrar lo mismo sin darse cuenta. */
(function () {
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if ((form.method || '').toLowerCase() !== 'post' || e.defaultPrevented) return;
        if (form.dataset.enviando) { e.preventDefault(); return; }
        form.dataset.enviando = '1';
        const boton = e.submitter || form.querySelector('button:not([type=button])');
        setTimeout(function () {
            form.querySelectorAll('button:not([type=button])').forEach(function (b) { b.disabled = true; });
            if (boton && boton.tagName === 'BUTTON') boton.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Procesando…';
        }, 0);
    }, false);
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) { location.reload(); return; }
        const nav = (performance.getEntriesByType && performance.getEntriesByType('navigation')[0]) || {};
        if (nav.type !== 'back_forward') return;
        document.querySelectorAll('form').forEach(function (form) {
            if (!form.querySelector('input[name=_unico]')) return;
            form.reset();
            form.querySelectorAll('input, select, textarea').forEach(function (c) { c.dispatchEvent(new Event('change', { bubbles: true })); });
        });
    });
})();
