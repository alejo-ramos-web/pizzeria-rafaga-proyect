/* Gráficos de Pizzería Ráfaga (Chart.js local). Un solo estilo para el resumen y los reportes. */
(function () {
    const ROJO = '#b5372a', ROJO_CLARO = '#f0b3a8', TINTA = '#6b625e', REGLA = '#f1ebe9';
    const bs = v => 'Bs ' + Number(v).toLocaleString('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    Chart.defaults.font.family = '"DM Sans", system-ui, sans-serif';
    Chart.defaults.color = TINTA;

    // escribe el valor encima de cada barra (sin plugins externos)
    const etiquetas = {
        id: 'etiquetas',
        afterDatasetsDraw(chart, _, opts) {
            if (!opts || !opts.mostrar) return;
            const { ctx } = chart;
            chart.data.datasets.forEach((ds, i) => chart.getDatasetMeta(i).data.forEach((barra, j) => {
                const v = ds.data[j];
                if (!v) return;
                ctx.save();
                ctx.fillStyle = '#1c1715'; ctx.font = '600 11px "DM Sans", sans-serif';
                const texto = opts.formato ? opts.formato(v) : v;
                if (opts.horizontal) { ctx.textAlign = 'left'; ctx.textBaseline = 'middle'; ctx.fillText(texto, barra.x + 6, barra.y); }
                else { ctx.textAlign = 'center'; ctx.textBaseline = 'bottom'; ctx.fillText(texto, barra.x, barra.y - 4); }
                ctx.restore();
            }));
        }
    };

    function degradado(ctx, area, fuerte) {
        const g = ctx.createLinearGradient(0, area.bottom, 0, area.top);
        g.addColorStop(0, fuerte ? '#9c2e23' : '#f5c9c0');
        g.addColorStop(1, fuerte ? '#d9533f' : ROJO_CLARO);
        return g;
    }

    /** Barras verticales en Bs; "destacar" marca en rojo fuerte (hora o día en curso). */
    window.graficoBarras = function (id, etiquetasX, valores, destacar) {
        return new Chart(document.getElementById(id), {
            type: 'bar',
            data: { labels: etiquetasX, datasets: [{ data: valores, borderRadius: 6, borderSkipped: false, maxBarThickness: 44,
                backgroundColor: c => c.chart.chartArea ? degradado(c.chart.ctx, c.chart.chartArea, destacar[c.dataIndex]) : ROJO_CLARO }] },
            options: { maintainAspectRatio: false, layout: { padding: { top: 22 } },
                plugins: { legend: { display: false }, etiquetas: { mostrar: true, formato: v => Math.round(v) },
                    tooltip: { callbacks: { label: c => bs(c.parsed.y) } } },
                scales: { x: { grid: { display: false }, border: { display: false } },
                    y: { beginAtZero: true, grid: { color: REGLA }, border: { display: false }, ticks: { callback: v => 'Bs ' + v, maxTicksLimit: 5 } } } },
            plugins: [etiquetas]
        });
    };

    /** Barras horizontales (ranking): unidades. */
    window.graficoRanking = function (id, nombres, valores) {
        return new Chart(document.getElementById(id), {
            type: 'bar',
            data: { labels: nombres, datasets: [{ data: valores, borderRadius: 6, borderSkipped: false, maxBarThickness: 22,
                backgroundColor: valores.map((_, i) => i === 0 ? ROJO : ROJO_CLARO) }] },
            options: { indexAxis: 'y', maintainAspectRatio: false, layout: { padding: { right: 36 } },
                plugins: { legend: { display: false }, etiquetas: { mostrar: true, horizontal: true, formato: v => v + ' u.' },
                    tooltip: { callbacks: { label: c => c.parsed.x + ' unidades' } } },
                scales: { x: { display: false, beginAtZero: true }, y: { grid: { display: false }, border: { display: false } } } },
            plugins: [etiquetas]
        });
    };

    /** Dona con el total al centro. */
    window.graficoDona = function (id, nombres, valores, colores, unidad) {
        const total = valores.reduce((a, b) => a + b, 0);
        const centro = { id: 'centro', afterDraw(chart) {
            const { ctx, chartArea: a } = chart; const x = (a.left + a.right) / 2, y = (a.top + a.bottom) / 2;
            ctx.save(); ctx.textAlign = 'center'; ctx.fillStyle = '#1c1715'; ctx.font = '700 20px "DM Sans", sans-serif';
            ctx.fillText(unidad === 'Bs' ? Math.round(total) : total, x, y + 2); ctx.font = '12px "DM Sans", sans-serif'; ctx.fillStyle = TINTA;
            ctx.fillText(unidad, x, y + 18); ctx.restore(); } };
        return new Chart(document.getElementById(id), {
            type: 'doughnut',
            data: { labels: nombres, datasets: [{ data: valores, backgroundColor: colores, borderWidth: 3, borderColor: '#fff', hoverOffset: 6 }] },
            options: { maintainAspectRatio: false, cutout: '66%',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, padding: 14 } },
                    tooltip: { callbacks: { label: c => ' ' + c.label + ': ' + (unidad === 'Bs' ? bs(c.parsed) : c.parsed + ' ' + unidad) } } } },
            plugins: [centro]
        });
    };
})();
