<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Observabilidad · LibroLocura</title>
    <style>
        :root { --bg: #f7f7f5; --card: #fff; --text: #1f2328; --muted: #656d76; --line: #d8dee4; --bad: #c62828; --ok: #2e7d32; }
        * { box-sizing: border-box; }
        body { margin: 0; font: 15px/1.5 system-ui, sans-serif; background: var(--bg); color: var(--text); }
        main { max-width: 1100px; margin: 0 auto; padding: 24px 16px; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        h2 { font-size: 17px; margin: 32px 0 12px; }
        .muted { color: var(--muted); }
        form { display: flex; flex-wrap: wrap; gap: 12px; align-items: end; margin: 16px 0; }
        label { display: flex; flex-direction: column; font-size: 13px; color: var(--muted); }
        input, button { font: inherit; padding: 6px 10px; border: 1px solid var(--line); border-radius: 6px; }
        button { background: var(--text); color: #fff; cursor: pointer; }
        .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: 8px; padding: 16px; }
        .card b { display: block; font-size: 26px; }
        .table-wrap { overflow-x: auto; background: var(--card); border: 1px solid var(--line); border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 8px 12px; border-bottom: 1px solid var(--line); white-space: nowrap; }
        th { font-size: 13px; color: var(--muted); font-weight: 600; }
        td.num { text-align: right; font-variant-numeric: tabular-nums; }
        .bad { color: var(--bad); font-weight: 600; }
        .ok { color: var(--ok); }
        #status { margin-top: 8px; }
    </style>
</head>
<body>
<main>
    <h1>Observabilidad de integraciones</h1>
    <p class="muted">Volumen, fallos y tiempos de respuesta por sistema, leídos de la bitácora.</p>

    <form id="filters">
        <label>Desde <input type="datetime-local" name="desde"></label>
        <label>Hasta <input type="datetime-local" name="hasta"></label>
        <button type="submit">Actualizar</button>
    </form>
    <p id="status" class="muted">Cargando…</p>

    <div class="cards">
        <div class="card"><span class="muted">Intercambios</span><b id="total">–</b></div>
        <div class="card"><span class="muted">Fallos</span><b id="fallos">–</b></div>
        <div class="card"><span class="muted">Tasa de fallo</span><b id="tasa">–</b></div>
    </div>

    <h2>Por sistema</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Sistema</th><th>Total</th><th>Éxito</th><th>Fallo</th><th>Duplicado</th><th>Firma inválida</th><th>Tasa de fallo</th><th>Duración prom.</th></tr></thead>
            <tbody id="systems"></tbody>
        </table>
    </div>

    <h2>Errores recientes</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Fecha</th><th>Sistema</th><th>Operación</th><th>Estado</th><th>HTTP</th><th>Error</th></tr></thead>
            <tbody id="errors"></tbody>
        </table>
    </div>
</main>

<script>
    const percent = (rate) => (rate * 100).toFixed(1) + ' %';
    // textContent never interprets HTML, so a log message cannot inject markup.
    const cell = (text, className) => {
        const td = document.createElement('td');
        td.textContent = text ?? '–';
        if (className) td.className = className;
        return td;
    };

    async function load() {
        const params = new URLSearchParams();
        for (const [key, value] of new FormData(document.getElementById('filters'))) {
            if (value) params.set(key, new Date(value).toISOString());
        }
        const status = document.getElementById('status');
        status.textContent = 'Cargando…';

        const response = await fetch('/api/v1/bitacora/resumen?' + params, { headers: { Accept: 'application/json' } });
        const data = await response.json();
        if (!response.ok) {
            status.textContent = data.error?.mensaje ?? 'No se pudo cargar el resumen. Revisa las fechas e inténtalo de nuevo.';
            return;
        }

        status.textContent = 'Periodo: ' + new Date(data.periodo.desde).toLocaleString() + ' – ' + new Date(data.periodo.hasta).toLocaleString();
        document.getElementById('total').textContent = data.total;
        document.getElementById('fallos').textContent = data.fallos;
        document.getElementById('tasa').textContent = percent(data.tasa_fallo);

        const systems = document.getElementById('systems');
        systems.replaceChildren(...data.sistemas.map((s) => {
            const tr = document.createElement('tr');
            tr.append(
                cell(s.sistema),
                cell(s.total, 'num'),
                cell(s.por_estado.exito, 'num'),
                cell(s.por_estado.fallo, 'num' + (s.por_estado.fallo ? ' bad' : '')),
                cell(s.por_estado.duplicado, 'num'),
                cell(s.por_estado.firma_invalida, 'num' + (s.por_estado.firma_invalida ? ' bad' : '')),
                cell(percent(s.tasa_fallo), 'num'),
                cell(s.duracion_promedio_ms + ' ms', 'num'),
            );
            return tr;
        }));

        const errors = document.getElementById('errors');
        if (data.errores_recientes.length === 0) {
            const tr = document.createElement('tr');
            const td = cell('Sin errores en este periodo.', 'ok');
            td.colSpan = 6;
            tr.append(td);
            errors.replaceChildren(tr);
            return;
        }
        errors.replaceChildren(...data.errores_recientes.map((e) => {
            const tr = document.createElement('tr');
            tr.append(cell(new Date(e.fecha).toLocaleString()), cell(e.sistema), cell(e.operacion), cell(e.estado, 'bad'), cell(e.codigo_http), cell(e.error));
            return tr;
        }));
    }

    document.getElementById('filters').addEventListener('submit', (event) => { event.preventDefault(); load(); });
    load();
</script>
</body>
</html>
