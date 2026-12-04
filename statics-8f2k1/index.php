<?php
require_once __DIR__ . '/auth.php';
require_login();
$panelUser = htmlspecialchars($_SESSION['panel_user'] ?? '', ENT_QUOTES);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>Panel · Analíticas Trillizas</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <script defer src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"
    integrity="sha384-vtjasyidUo0kW94K5MXDXntzOJpQgBKXmE7e2Ga4LG0skTTLeBi97eFAXsqewJjw"
    crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <style>
    :root {
      --bg: #150c26; --card: #221338; --line: #3a2957;
      --text: #f4ecd8; --muted: #b3a4cc; --gold: #ffd76b; --accent: #a678ff;
    }
    * { box-sizing: border-box; }
    body { margin: 0; background: var(--bg); color: var(--text);
      font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; }
    header { display: flex; flex-wrap: wrap; gap: 12px; align-items: center;
      justify-content: space-between; padding: 18px 24px; border-bottom: 1px solid var(--line); }
    header h1 { font-size: 18px; margin: 0; }
    header .right { display: flex; align-items: center; gap: 14px; font-size: 13px; }
    .live { display: inline-flex; align-items: center; gap: 6px; color: var(--muted); }
    .dot { width: 8px; height: 8px; border-radius: 50%; background: #48d17a; box-shadow: 0 0 8px #48d17a; }
    a.logout { color: var(--muted); text-decoration: none; }
    .wrap { padding: 20px 24px 60px; max-width: 1200px; margin: 0 auto; }
    .controls { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 22px; }
    .controls input[type=date], .controls button, .controls select {
      background: var(--card); color: var(--text); border: 1px solid var(--line);
      border-radius: 8px; padding: 8px 12px; font-size: 13px; }
    .controls button { cursor: pointer; }
    .controls button.preset:hover { border-color: var(--accent); }
    .controls .exp { margin-left: auto; background: linear-gradient(135deg,#ffd76b,#ff9f43);
      color: #2b1a00; border: 0; font-weight: 600; }
    .cards { display: grid; grid-template-columns: repeat(auto-fit,minmax(160px,1fr)); gap: 14px; margin-bottom: 24px; }
    .card { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 16px 18px; }
    .card .label { font-size: 12px; color: var(--muted); }
    .card .value { font-size: 28px; font-weight: 700; margin-top: 4px; }
    .card .diff { font-size: 12px; margin-top: 6px; color: var(--muted); }
    .card .diff.up { color: #48d17a; }
    .card .diff.down { color: #ff6b9d; }
    .grid2 { display: grid; grid-template-columns: repeat(auto-fit,minmax(320px,1fr)); gap: 18px; margin-bottom: 18px; }
    .panel { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 16px 18px; }
    .panel h2 { font-size: 14px; margin: 0 0 14px; color: var(--muted); font-weight: 600; }
    /* Tablas con muchas columnas (ej. conversión por capítulo) no entran
       en el ancho del panel — en vez de cortarse, se puede deslizar para
       el costado (scroll horizontal) sin romper el resto del layout. */
    .table-scroll { overflow-x: auto; }
    /* Acordeón de episodios: cada temporada es una columna resumen
       ("% vio T2") y un botón que despliega sus episodios uno por uno. */
    .ep-toggles { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin: 0 0 12px; }
    .ep-toggles .lbl { font-size: 12px; color: var(--muted); }
    .ep-toggle { font: inherit; font-size: 12px; color: var(--muted); background: transparent; border: 1px solid var(--line); border-radius: 999px; padding: 5px 12px; cursor: pointer; }
    .ep-toggle[aria-expanded="true"] { color: var(--text); border-color: var(--muted); }
    .ep-toggle::before { content: '▸ '; }
    .ep-toggle[aria-expanded="true"]::before { content: '▾ '; }
    td.c-detail, th.c-detail { background: rgba(166,120,255,.07); }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { text-align: left; padding: 7px 8px; border-bottom: 1px solid var(--line); }
    th { color: var(--muted); font-weight: 500; }
    td.n, th.n { text-align: right; }
    .funnel-step { display: flex; justify-content: space-between; padding: 8px 0; font-size: 14px; }
    .funnel-track { height: 8px; border-radius: 999px; background: rgba(255,255,255,0.08); margin-top: 4px; overflow: hidden; }
    .funnel-bar { height: 100%; border-radius: 999px; background: linear-gradient(90deg,var(--accent),var(--gold)); }
    canvas { max-height: 260px; }
    .muted { color: var(--muted); font-size: 12px; }
  </style>
</head>
<body>
  <header>
    <h1><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-3px; margin-right:6px;"><rect x="3" y="12" width="4" height="8"/><rect x="10" y="7" width="4" height="13"/><rect x="17" y="3" width="4" height="17"/></svg>Analíticas · Las Trillizas de Oro y El Libro Mágico</h1>
    <div class="right">
      <span class="live"><span class="dot"></span>Hay <span id="activeNow">0</span> personas visitando la landing ahora mismo</span>
      <!-- TODO: volver a agregar cuando se suba el panel de contenido (content.php, content-save.php, upload-image.php, backend/content.php) y el schema.sql:
      <a href="content.php" style="color:var(--gold); text-decoration:none;">✎ Editar contenido</a>
      -->
      <span class="muted"><?= $panelUser ?></span>
      <a class="logout" href="logout.php">Salir</a>
    </div>
  </header>

  <div class="wrap">
    <div class="controls">
      <input type="date" id="from" />
      <span class="muted">→</span>
      <input type="date" id="to" />
      <button class="preset" data-days="0">Hoy</button>
      <button class="preset" data-days="6">7 días</button>
      <button class="preset" data-days="29">30 días</button>
      <button id="presetAll" title="Desde que empezó a funcionar el seguimiento (16/07/2026) hasta hoy">Todo</button>
      <select id="adFilter"><option value="">Todos los anuncios</option></select>
      <select id="sourceFilter"><option value="">Todas las fuentes</option></select>
      <button class="exp" id="exportBtn">Visitas y clics CSV</button>
      <button class="exp" id="exportSubsBtn">Suscriptores CSV</button>
      <button class="exp" id="exportReportBtn">Informe completo (Excel)</button>
    </div>

    <p class="muted" id="comparisonNote" style="margin: -10px 0 14px;"></p>
    <div class="cards">
      <div class="card"><div class="label">Visitas (page views)</div><div class="value" id="kpiViews">–</div><div class="diff" id="diffViews"></div></div>
      <div class="card"><div class="label">Visitantes únicos</div><div class="value" id="kpiVisitors">–</div><div class="diff" id="diffVisitors"></div></div>
      <div class="card"><div class="label">Clics en botones</div><div class="value" id="kpiClicks">–</div><div class="diff" id="diffClicks"></div></div>
      <div class="card"><div class="label">Tasa de clic</div><div class="value" id="kpiCTR">–</div></div>
      <div class="card"><div class="label">Suscripciones</div><div class="value" id="kpiSubs">–</div><div class="diff" id="diffSubs"></div></div>
    </div>

    <div class="grid2">
      <div class="panel"><h2>Visitas por día</h2><canvas id="chartTimeline"></canvas></div>
      <div class="panel"><h2>Clics por botón</h2><canvas id="chartButtons"></canvas></div>
    </div>

    <div class="grid2">
      <div class="panel"><h2>Fuentes de tráfico</h2><canvas id="chartSources"></canvas></div>
      <div class="panel"><h2>Dispositivos</h2><canvas id="chartDevices"></canvas></div>
    </div>

    <div class="grid2">
      <div class="panel" style="grid-column: 1 / -1;">
        <h2>Fuentes por conversión</h2>
        <div class="table-scroll">
        <table id="tblSourceConversion">
          <thead></thead>
          <tbody></tbody>
        </table>
        </div>
        <p class="muted">Los objetivos reales de la landing, cada uno por separado: ver cada capítulo (y cuántos vieron 2 o más), escuchar el álbum/canción, suscribirse al canal de YouTube, y suscribirse al newsletter. Con menos de 30 visitas el % queda marcado como "pocos datos todavía" (atenuado) — con tan poco volumen, un solo caso de suerte cambia todo el porcentaje, así que no conviene decidir nada (cortar o invertir más en un canal) basándose en esos números todavía. A partir de 30 visitas el dato ya es confiable.</p>
      </div>
    </div>

    <div class="grid2">
      <div class="panel">
        <h2>Pagado vs. Orgánico</h2>
        <canvas id="chartPaidOrganic"></canvas>
        <p class="muted">"Pagado": vino de un anuncio real (Meta o Google Ads, con su click id). "Orgánico": cualquier otro ingreso (bio, historias, QR, directo, etc.), sin importar cuántas fuentes distintas tenga.</p>
        <div class="table-scroll">
        <table id="tblPaidOrganicConversion" style="margin-top:14px">
          <thead></thead>
          <tbody></tbody>
        </table>
        </div>
      </div>
      <div class="panel">
        <h2>Canal vs. newsletter</h2>
        <div class="table-scroll">
        <table id="tblSubsOverlap">
          <thead><tr><th>Tipo</th><th class="n">Solo canal</th><th class="n">Solo newsletter</th><th class="n">Los dos</th></tr></thead>
          <tbody></tbody>
        </table>
        </div>
        <p class="muted">Cuánta gente se sumó a uno solo de los dos vs. a los dos, separado por pagado/orgánico — si "los dos" es chico en relación al resto, son públicos bastante distintos y conviene seguir pidiendo ambas cosas por separado.</p>
      </div>
    </div>

    <div class="grid2">
      <div class="panel">
        <h2>Nuevos vs. recurrentes</h2>
        <canvas id="chartNewReturning"></canvas>
        <p class="muted">"Nuevo": es la primera vez que esa persona entra a la web. "Recurrente": ya había entrado antes (por ejemplo, volvió por un anuncio de remarketing).</p>
        <div class="table-scroll">
        <table id="tblNewReturningConversion" style="margin-top:14px">
          <thead></thead>
          <tbody></tbody>
        </table>
        </div>
      </div>
      <div class="panel">
        <h2>Embudo de conversión</h2>
        <p class="muted">Son 4 pasos, cada uno más exigente que el anterior: entran a la web → tocan algún botón → tocan el botón que de verdad importa (ver la serie, escuchar el álbum o sumarse al canal) → se suscriben. El % de cada paso es cuántos de los que llegaron al paso anterior siguieron hasta este — así se ve en qué punto se pierde más gente.</p>
        <div id="funnel"></div>
      </div>
    </div>

    <div class="grid2">
      <div class="panel">
        <h2>¿Cuánto tiempo se quedan?</h2>
        <div class="cards" style="grid-template-columns: repeat(1, 1fr); margin-bottom: 0;">
          <div class="card"><div class="label">Tiempo promedio en la página</div><div class="value" id="kpiTimeOnPage">–</div></div>
        </div>
        <p class="muted">Se mide desde que entran hasta que se van de la página (cierran, cambian de pestaña o navegan a otro lado).</p>
      </div>
    </div>


    <div class="grid2">
      <div class="panel">
        <h2>¿Ven la serie y escuchan el álbum?</h2>
        <table id="tblButtonInterest">
          <thead><tr><th>Botón</th><th>Tipo</th><th class="n">% que lo tocó</th><th class="n">Cuánto tardaron en tocarlo</th></tr></thead>
          <tbody></tbody>
        </table>
        <p class="muted">"% que lo tocó" = de cada 100 personas que entran a la web <strong>en ese grupo</strong> (pagado u orgánico), cuántas apretaron ese botón. Así los dos grupos se pueden comparar entre sí aunque uno tenga muchas más visitas que el otro. "Cuánto tardaron" = el tiempo promedio desde que entraron hasta que lo apretaron — más tiempo suele significar que lo pensaron, no que fue un clic apurado sin querer. Separado por pagado/orgánico.</p>
      </div>
      <div class="panel">
        <h2>¿El interés en la música se transforma en suscriptores?</h2>
        <table id="tblMusicEngagement">
          <thead><tr><th>Tipo</th><th></th><th class="n">Personas que lo tocaron</th><th class="n">De esas, cuántas dejaron el mail</th></tr></thead>
          <tbody></tbody>
        </table>
        <p class="muted" id="bothClicksNote"></p>
      </div>
    </div>

    <div class="grid2">
      <div class="panel">
        <h2>Ranking de episodios y canciones</h2>
        <div class="table-scroll">
        <table id="tblContentRanking">
          <thead><tr><th>Contenido</th><th class="n">Personas que lo tocaron</th><th class="n">% de las visitas</th><th class="n">Tardaron en tocarlo</th></tr></thead>
          <tbody></tbody>
        </table>
        </div>
        <p class="muted">Personas distintas que tocaron cada episodio o canción en el período elegido. Sirve para ver qué contenido engancha más, y cómo rinde cada episodio nuevo frente a los anteriores.</p>
      </div>
      <div class="panel">
        <h2>Conversión por dispositivo</h2>
        <div class="table-scroll">
        <table id="tblDeviceConversion">
          <thead><tr><th>Dispositivo</th><th class="n">Visitas</th><th class="n">% tocó algún objetivo</th><th class="n">% dejó el mail</th></tr></thead>
          <tbody></tbody>
        </table>
        </div>
        <p class="muted">"Objetivo" = ver un episodio, escuchar el álbum o una canción, o sumarse al canal. Si el celular convierte mucho menos que la compu, hay algo para mejorar en la versión mobile.</p>
      </div>
    </div>

    <div class="grid2">
      <div class="panel">
        <h2>¿Cuándo entra la gente?</h2>
        <div class="table-scroll">
        <table id="tblByDow"><thead><tr><th>Día</th><th class="n">Visitas</th><th class="n">%</th></tr></thead><tbody></tbody></table>
        </div>
        <div class="table-scroll" style="margin-top:14px">
        <table id="tblByHour"><thead><tr><th>Franja horaria</th><th class="n">Visitas</th><th class="n">%</th></tr></thead><tbody></tbody></table>
        </div>
        <p class="muted">En tu hora local. Sirve para elegir cuándo publicar o programar los anuncios.</p>
      </div>
      <div class="panel">
        <h2>Tendencia semanal</h2>
        <div class="table-scroll">
        <table id="tblWeekly"><thead><tr><th>Semana desde</th><th class="n">Visitas</th><th class="n">Mails dejados</th><th class="n">vs. semana anterior</th></tr></thead><tbody></tbody></table>
        </div>
        <p class="muted">Visitas y suscripciones por semana (lunes a domingo): muestra si el proyecto crece, se estanca o cae con el tiempo.</p>
      </div>
    </div>

    <div class="panel">
      <h2>Resultados por anuncio</h2>
      <div class="table-scroll">
      <table id="tblAds">
        <thead><tr><th>Anuncio</th><th>Campaña</th><th>Red social</th><th class="n">Visitas</th><th class="n">Clics</th><th class="n">Mails dejados</th></tr></thead>
        <tbody></tbody>
      </table>
      </div>
      <p class="muted">Cuánta gente entró, clickeó algo y dejó su mail, separado por cada anuncio de Meta.</p>
    </div>

    <div class="grid2">
      <div class="panel">
        <h2>Países</h2>
        <table id="tblCountries"><thead><tr><th>País</th><th class="n">Sesiones</th></tr></thead><tbody></tbody></table>
        <p class="muted">"Sesiones" = cantidad de visitas. Si la misma persona entra dos veces en momentos distintos, cuenta como dos sesiones (no es necesariamente gente distinta).</p>
      </div>
      <div class="panel">
        <h2>Ciudades</h2>
        <table id="tblCities"><thead><tr><th>Ciudad</th><th class="n">Sesiones</th></tr></thead><tbody></tbody></table>
      </div>
    </div>
  </div>

  <script>
    const $ = (id) => document.getElementById(id);
    const charts = {};
    let lastData = null;

    function fmt(n) { return (n ?? 0).toLocaleString('es-AR'); }

    // Solo para mostrar: "qr_academia" -> "qr academia". El valor real
    // (utm_source) no cambia, así que el filtro sigue funcionando igual.
    // Códigos cortos que arma Meta automáticamente (utm_source dinámico
    // según dónde se mostró el anuncio: Facebook, Instagram, Messenger
    // o Audience Network) — sin esto se ven crípticos ("an", "ig") y
    // no queda claro qué son para alguien que no conoce esa jerga.
    const KNOWN_SOURCE_LABELS = {
      fb: 'Facebook (Meta Ads)',
      ig: 'Instagram (Meta Ads)',
      an: 'Audience Network (Meta Ads)',
      msg: 'Messenger (Meta Ads)',
    };

    function prettySource(s) {
      if (!s) return '(sin dato)';
      const key = String(s).toLowerCase();
      if (KNOWN_SOURCE_LABELS[key]) return KNOWN_SOURCE_LABELS[key];
      return String(s).replace(/_/g, ' ');
    }

    function setPreset(days) {
      const to = new Date();
      const from = new Date();
      from.setDate(to.getDate() - days);
      $('from').value = from.toISOString().slice(0, 10);
      $('to').value = to.toISOString().slice(0, 10);
    }

    // Tablas de conversión por episodio. Los encabezados y columnas salen de
    // los datos (data.php): al sumar un episodio o una temporada nueva allá,
    // aparece solo acá. Cada temporada = columna resumen (% que vio al menos un
    // episodio) + botón para desplegar los episodios individuales.
    const epOpen = {}; // temporada/grupo -> desplegado?
    function epGroupOf(ep) { return ep.label ? 'sp' : String(ep.season || 1); }
    function renderConversionTable(id, data, long, nameFn, pctClassFn) {
      const table = $(id);
      const tb = table.querySelector('tbody');
      const pre = long ? '% vio ' : '% ';
      if (!data.length) { table.querySelector('thead').innerHTML = ''; tb.innerHTML = '<tr><td colspan="9" class="muted">Sin datos</td></tr>'; return; }
      const eps = data[0].episodios || [];
      const seasons = (data[0].temporadas || []).map((t) => String(t.season));
      // Orden de columnas: T1 (resumen + caps), especiales, T2, T3...
      const order = ['1', 'sp', ...seasons.filter((x) => x !== '1')];
      const cols = []; // {group, kind:'sum'|'ep', head, get(r)}
      order.forEach((g) => {
        if (g === 'sp') {
          eps.forEach((ep, i) => { if (epGroupOf(ep) === 'sp') cols.push({ group: 'sp', kind: 'one', head: pre + ep.label, get: (r) => r.episodios[i].pct }); });
          return;
        }
        if (!seasons.includes(g)) return;
        cols.push({ group: g, kind: 'sum', head: pre + 'T' + g, get: (r) => (r.temporadas.find((t) => String(t.season) === g) || {}).pct || 0 });
        eps.forEach((ep, i) => { if (epGroupOf(ep) === g) cols.push({ group: g, kind: 'ep', head: pre + 'T' + g + ' cap. ' + ep.n, get: (r) => r.episodios[i].pct }); });
      });
      const cell = (cls, pc, v) => `<td class="n ${cls}"${pc}>${v}%</td>`;
      table.querySelector('thead').innerHTML = '<tr><th>' + (long ? 'Fuente' : 'Tipo') + '</th><th class="n">Visitas</th>' +
        cols.map((c) => `<th class="n${c.kind === 'ep' ? ' c-detail g-' + c.group : ''}">${c.head}</th>`).join('') +
        `<th class="n">${long ? '% vio 2+ caps' : '% 2+ caps'}</th><th class="n">${long ? '% escuchó el álbum' : '% álbum'}</th><th class="n">${long ? '% canal YouTube' : '% canal'}</th><th class="n">% newsletter</th></tr>`;
      tb.innerHTML = '';
      data.forEach((r) => {
        const pc = pctClassFn(r);
        const tr = document.createElement('tr');
        tr.innerHTML = `<td>${nameFn(r)}</td><td class="n">${fmt(r.visitas)}</td>` +
          cols.map((c) => cell(c.kind === 'ep' ? 'c-detail g-' + c.group : '', pc, c.get(r))).join('') +
          cell('', pc, r.pct_2_mas_caps) + cell('', pc, r.pct_album) + cell('', pc, r.pct_youtube) + cell('', pc, r.pct_sub);
        tb.appendChild(tr);
      });
      // Botones del acordeón (uno por temporada)
      const wrap = table.closest('.table-scroll');
      let bar = wrap.previousElementSibling;
      if (!bar || !bar.classList.contains('ep-toggles')) {
        bar = document.createElement('div');
        bar.className = 'ep-toggles';
        wrap.parentNode.insertBefore(bar, wrap);
      }
      bar.innerHTML = '<span class="lbl">Ver episodio por episodio:</span>' +
        seasons.map((g) => `<button type="button" class="ep-toggle" data-g="${g}" aria-expanded="${epOpen[g] ? 'true' : 'false'}">Temporada ${g}</button>`).join('');
      bar.querySelectorAll('.ep-toggle').forEach((b) => b.addEventListener('click', () => {
        epOpen[b.dataset.g] = !epOpen[b.dataset.g];
        applyEpVisibility();
      }));
      applyEpVisibility();
    }
    function applyEpVisibility() {
      document.querySelectorAll('.c-detail').forEach((el) => {
        const g = (el.className.match(/g-(\w+)/) || [])[1];
        el.style.display = epOpen[g] ? '' : 'none';
      });
      document.querySelectorAll('.ep-toggle').forEach((b) => b.setAttribute('aria-expanded', epOpen[b.dataset.g] ? 'true' : 'false'));
    }

    function rows(tblId, data, cols) {
      const tb = $(tblId).querySelector('tbody');
      tb.innerHTML = '';
      if (!data.length) { tb.innerHTML = '<tr><td colspan="9" class="muted">Sin datos</td></tr>'; return; }
      data.forEach((d, i) => {
        const tr = document.createElement('tr');
        tr.innerHTML = cols(d, i);
        tb.appendChild(tr);
      });
    }

    // Paleta base para pocos segmentos (más linda que colores generados a
    // mano) — si hay más segmentos que colores en la paleta, se generan
    // tonos adicionales espaciados (ángulo dorado) para que nunca se
    // repita un color entre dos segmentos distintos de la misma torta.
    function chartPalette(n) {
      const base = ['#a678ff','#ffd76b','#ff9f43','#48d17a','#ff6b9d','#4db8ff','#c9a0ff','#ffcf6b'];
      if (n <= base.length) return base.slice(0, n);
      const out = base.slice();
      for (let i = base.length; i < n; i++) {
        const hue = (i * 137.508) % 360; // ángulo dorado: máxima separación visual
        out.push(`hsl(${hue.toFixed(0)}, 70%, 65%)`);
      }
      return out;
    }

    function drawChart(id, type, labels, values, opts) {
      if (charts[id]) charts[id].destroy();
      const palette = chartPalette(labels.length);
      charts[id] = new Chart($(id), {
        type,
        data: {
          labels,
          datasets: [{
            data: values,
            backgroundColor: type === 'line' ? 'rgba(166,120,255,.2)' : palette,
            borderColor: type === 'line' ? '#a678ff' : palette,
            borderWidth: type === 'line' ? 2 : 0,
            fill: type === 'line',
            tension: .3,
          }],
        },
        options: Object.assign({
          responsive: true,
          plugins: { legend: { display: type !== 'bar' && type !== 'line', labels: { color: '#b3a4cc' } } },
          scales: (type === 'bar' || type === 'line') ? {
            x: { ticks: { color: '#b3a4cc' }, grid: { color: '#2c1e45' } },
            y: { ticks: { color: '#b3a4cc' }, grid: { color: '#2c1e45' }, beginAtZero: true },
          } : {},
        }, opts || {}),
      });
    }

    async function load() {
      const from = $('from').value, to = $('to').value;
      const adId = $('adFilter').value;
      const source = $('sourceFilter').value;
      const qs = new URLSearchParams({ from, to });
      if (adId) qs.set('ad_id', adId);
      if (source) qs.set('utm_source', source);
      const res = await fetch(`data.php?${qs}`, { credentials: 'same-origin' });
      if (res.status === 401) { location.href = 'login.php'; return; }
      const d = await res.json();
      lastData = d;

      // Selector de anuncio: se completa una sola vez con el listado
      // completo (no filtrado), para no perder la selección al recargar.
      const adSel = $('adFilter');
      if (adSel.dataset.loaded !== '1') {
        d.ads_list.forEach((a) => {
          const opt = document.createElement('option');
          opt.value = a.ad_id;
          opt.textContent = a.ad_name;
          adSel.appendChild(opt);
        });
        adSel.dataset.loaded = '1';
      }
      const srcSel = $('sourceFilter');
      if (srcSel.dataset.loaded !== '1') {
        d.sources_list.forEach((s) => {
          const opt = document.createElement('option');
          opt.value = s.src;
          opt.textContent = prettySource(s.src);
          srcSel.appendChild(opt);
        });
        srcSel.dataset.loaded = '1';
      }

      // KPIs
      $('kpiViews').textContent = fmt(d.totals.page_views);
      $('kpiVisitors').textContent = fmt(d.totals.unique_visitors);
      $('kpiClicks').textContent = fmt(d.totals.clicks);
      $('kpiSubs').textContent = fmt(d.totals.subscriptions);
      $('activeNow').textContent = fmt(d.totals.active_now);
      const ctr = d.totals.unique_visitors ? (d.totals.clicks / d.totals.unique_visitors * 100) : 0;
      $('kpiCTR').textContent = ctr.toFixed(1) + '%';

      // Comparación con el período anterior (misma cantidad de días,
      // justo antes del rango elegido).
      const pr = d.comparison.prev_range;
      $('comparisonNote').textContent =
        `Comparado con el período anterior (${pr.from} a ${pr.to}):`;
      function setDiff(elId, actual, previo) {
        const el = $(elId);
        // previo=0 es un valor real (el período anterior tuvo cero), no
        // "sin datos" — hay que calcularlo aparte porque no se puede
        // sacar un % contra cero.
        if (previo === 0) {
          if (actual === 0) { el.textContent = 'sin cambios (0 en ambos períodos)'; el.className = 'diff'; return; }
          el.textContent = `antes 0, ahora ${fmt(actual)}`;
          el.className = 'diff up';
          return;
        }
        const pct = ((actual - previo) / previo) * 100;
        const sign = pct > 0 ? '+' : '';
        el.textContent = `${sign}${pct.toFixed(0)}% vs. anterior`;
        el.className = 'diff' + (pct > 0 ? ' up' : pct < 0 ? ' down' : '');
      }
      setDiff('diffViews', d.totals.page_views, d.comparison.prev_totals.page_views);
      setDiff('diffVisitors', d.totals.unique_visitors, d.comparison.prev_totals.unique_visitors);
      setDiff('diffClicks', d.totals.clicks, d.comparison.prev_totals.clicks);
      setDiff('diffSubs', d.totals.subscriptions, d.comparison.prev_totals.subscriptions);

      // Charts
      drawChart('chartTimeline', 'line',
        d.timeline.map(r => r.d), d.timeline.map(r => +r.views));
      drawChart('chartButtons', 'bar',
        d.clicks_by_button.map(r => r.button), d.clicks_by_button.map(r => +r.n));
      drawChart('chartSources', 'doughnut',
        d.sources.map(r => prettySource(r.src)), d.sources.map(r => +r.n));
      drawChart('chartDevices', 'doughnut',
        d.devices.map(r => r.device), d.devices.map(r => +r.n));
      drawChart('chartNewReturning', 'doughnut',
        d.new_vs_returning.map(r => r.tipo), d.new_vs_returning.map(r => +r.n));
      drawChart('chartPaidOrganic', 'doughnut',
        d.paid_vs_organic.map(r => r.tipo), d.paid_vs_organic.map(r => +r.n));

      // Embudo — 4 escalones: visitantes -> hicieron click en algo ->
      // hicieron click en el objetivo real (serie/álbum/canal) -> se
      // suscribieron (newsletter o canal, lo que pase primero cuenta).
      const v = d.funnel.visits || 0;
      const c = d.funnel.sessions_with_click || 0;
      const g = d.funnel.sessions_with_goal_click || 0;
      const s = d.funnel.sessions_subscribed || 0;
      // Mismo color en las 4 barras (como cualquier embudo: es "lo
      // mismo" achicándose a medida que baja) — el riel completo
      // detrás deja ver la proporción real aunque el % sea chico.
      const steps = [
        ['Visitantes', v],
        ['Hicieron clic en un botón', c],
        ['Hicieron clic en el objetivo real (serie/álbum/canal)', g],
        ['Se suscribieron (newsletter o canal)', s],
      ];
      $('funnel').innerHTML = steps.map(([label, n], i) => {
        const prevN = i ? steps[i - 1][1] : v;
        const pctOfPrev = prevN ? (n / prevN * 100) : 0;
        const widthPct = v ? (n / v * 100) : 0; // el ancho de la barra sigue siendo sobre el total, para que se vea la proporción real de principio a fin
        return `<div class="funnel-step"${i ? ' style="margin-top:14px"' : ''}><span>${label}</span><strong>${fmt(n)}${i ? ` (${pctOfPrev.toFixed(1)}% del escalón anterior)` : ''}</strong></div>` +
          `<div class="funnel-track"><div class="funnel-bar" style="width:${i ? Math.max(widthPct, 2) : 100}%"></div></div>`;
      }).join('');

      // Tablas
      rows('tblCountries', d.countries, r => `<td>${r.country}</td><td class="n">${fmt(+r.n)}</td>`);
      renderConversionTable('tblSourceConversion', d.source_conversion, true,
        (r) => `${prettySource(r.src)}${r.confiable ? '' : ' <span class="muted">(pocos datos todavía)</span>'}`,
        (r) => r.confiable ? '' : ' style="opacity:.45"');
      renderConversionTable('tblNewReturningConversion', d.new_vs_returning_conversion, false, (r) => r.tipo, () => '');
      renderConversionTable('tblPaidOrganicConversion', d.paid_vs_organic_conversion, false, (r) => r.tipo, () => '');

      rows('tblSubsOverlap', d.subs_overlap, (r) =>
        `<td>${r.tipo}</td><td class="n">${fmt(r.solo_canal)}</td>` +
        `<td class="n">${fmt(r.solo_newsletter)}</td>` +
        `<td class="n">${fmt(r.ambos)}</td>`);
      rows('tblCities', d.cities, r => `<td>${r.city}${r.cc ? ' · ' + r.cc : ''}</td><td class="n">${fmt(+r.n)}</td>`);
      rows('tblAds', d.ads, r =>
        `<td>${r.ad_name ?? r.ad_id}</td><td>${r.campaign_name ?? ''}</td><td>${prettySource(r.red)}</td><td class="n">${fmt(+r.visitas)}</td><td class="n">${fmt(+r.clics)}</td><td class="n">${fmt(+r.suscripciones)}</td>`);

      // Interés real en video/canción
      const buttonLabel = { ver_serie: 'Ver la serie', escuchar_album: 'Escuchar el álbum' };
      const fmtDwell = (ms) => {
        if (ms === null || ms === undefined) return '–';
        return ms < 1000 ? `${ms} ms` : `${(ms / 1000).toFixed(1)} s`;
      };
      rows('tblButtonInterest', d.button_interest, r =>
        `<td>${buttonLabel[r.button] ?? r.button}</td><td>${r.tipo}</td><td class="n">${r.pct_visitantes}%</td><td class="n">${fmtDwell(r.avg_dwell_ms)}</td>`);

      // Medición extra
      const contentLabel = (b) => {
        let m;
        if ((m = b.match(/^episodio_(\d+)$/))) return `Temporada 1 · Episodio ${m[1]}`;
        if ((m = b.match(/^episodio_t(\d+)_(\d+)$/))) return `Temporada ${m[1]} · Episodio ${m[2]}`;
        if ((m = b.match(/^episodio_especial_(.+)$/))) return `Especial ${m[1].replace(/_/g, ' ')}`;
        if ((m = b.match(/^tema_(.+)$/))) return `Canción: ${m[1].replace(/_/g, ' ')}`;
        return b;
      };
      const visitsTotal = d.funnel.visits || 0;
      const pctV = (n, t) => (t ? (n / t * 100).toFixed(1) : '0') + '%';
      rows('tblContentRanking', d.content_ranking || [], (r) =>
        `<td>${contentLabel(r.button)}</td><td class="n">${fmt(+r.personas)}</td><td class="n">${pctV(+r.personas, visitsTotal)}</td><td class="n">${r.dwell_ms ? fmtDwell(+r.dwell_ms) : '–'}</td>`);
      rows('tblDeviceConversion', d.device_conversion || [], (r) =>
        `<td>${({ mobile: 'Celular', desktop: 'Computadora', tablet: 'Tablet' })[r.device] || r.device}</td><td class="n">${fmt(+r.visitas)}</td><td class="n">${pctV(+r.con_objetivo, +r.visitas)}</td><td class="n">${pctV(+r.con_mail, +r.visitas)}</td>`);
      (function () {
        const shift = -new Date().getTimezoneOffset() / 60; // UTC -> hora local
        const dows = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
        const byDow = new Array(7).fill(0), byBand = new Array(4).fill(0);
        let total = 0;
        (d.visits_by_dow_hour || []).forEach((r) => {
          const hLocal = +r.h + shift;
          const day = (((+r.dow - 1 + Math.floor(hLocal / 24)) % 7) + 7) % 7;
          const h = ((Math.floor(hLocal) % 24) + 24) % 24;
          byDow[day] += +r.n; byBand[Math.floor(h / 6)] += +r.n; total += +r.n;
        });
        const dayRows = [1, 2, 3, 4, 5, 6, 0].map((i) => ({ k: dows[i], n: byDow[i] }));
        const bands = ['Madrugada (0 a 6 h)', 'Mañana (6 a 12 h)', 'Tarde (12 a 18 h)', 'Noche (18 a 24 h)'].map((k, i) => ({ k, n: byBand[i] }));
        rows('tblByDow', dayRows, (r) => `<td>${r.k}</td><td class="n">${fmt(r.n)}</td><td class="n">${pctV(r.n, total)}</td>`);
        rows('tblByHour', bands, (r) => `<td>${r.k}</td><td class="n">${fmt(r.n)}</td><td class="n">${pctV(r.n, total)}</td>`);
      })();
      rows('tblWeekly', d.weekly || [], (r, i) => {
        const prev = i ? d.weekly[i - 1].visitas : null;
        const diff = prev ? ((r.visitas - prev) / prev * 100) : null;
        return `<td>${r.desde}</td><td class="n">${fmt(r.visitas)}</td><td class="n">${fmt(r.mails)}</td><td class="n">${diff === null ? '–' : (diff > 0 ? '+' : '') + diff.toFixed(0) + '%'}</td>`;
      });

      // Cruce interés musical <-> suscripción, separado por pagado/orgánico
      const pctSubs = (subs, clicks) => clicks ? (subs / clicks * 100).toFixed(1) : '0.0';
      const meRows = [];
      d.music_engagement.forEach((me) => {
        meRows.push({ tipo: me.tipo, label: 'Ver la serie', clics: me.video.clics, subs: me.video.suscripciones });
        meRows.push({ tipo: me.tipo, label: 'Escuchar el álbum', clics: me.cancion.clics, subs: me.cancion.suscripciones });
      });
      rows('tblMusicEngagement', meRows, r =>
        `<td>${r.tipo}</td><td>${r.label}</td><td class="n">${fmt(r.clics)}</td><td class="n">${fmt(r.subs)} (${pctSubs(r.subs, r.clics)}%)</td>`);
      $('bothClicksNote').textContent = d.music_engagement
        .map((me) => `${me.tipo}: ${fmt(me.ambos_clics)} persona(s) tocaron "Ver la serie" Y "Escuchar el álbum"`)
        .join(' · ');

      // Tiempo en la página
      const pe = d.page_engagement;
      $('kpiTimeOnPage').textContent = fmtDwell(pe.avg_time_ms);
    }

    // Eventos UI
    document.querySelectorAll('.preset').forEach(b =>
      b.addEventListener('click', () => { setPreset(+b.dataset.days); load(); }));
    $('from').addEventListener('change', load);
    $('to').addEventListener('change', load);
    $('adFilter').addEventListener('change', load);
    $('sourceFilter').addEventListener('change', load);
    function exportQs() {
      const qs = new URLSearchParams({ from: $('from').value, to: $('to').value });
      if ($('adFilter').value) qs.set('ad_id', $('adFilter').value);
      if ($('sourceFilter').value) qs.set('utm_source', $('sourceFilter').value);
      return qs.toString();
    }
    $('exportBtn').addEventListener('click', () => {
      location.href = `export.php?${exportQs()}`;
    });
    $('exportSubsBtn').addEventListener('click', () => {
      location.href = `export-subscribers.php?${exportQs()}`;
    });

    // ------------------------------------------------------------
    // Informe completo en Excel: una hoja por tabla del panel, con los
    // mismos datos que se ven en pantalla (respeta el rango y los filtros
    // elegidos). Se arma acá en el navegador con la última respuesta de
    // data.php — no toca el servidor ni la base. Las fechas están en UTC.
    // ------------------------------------------------------------
    function cleanUtm(v) {
      if (v === null || v === undefined || v === '') return '';
      const t = String(v).replace(/\+/g, ' ');
      try { return decodeURIComponent(t); } catch (e) { return t; }
    }
    const num = (v) => (v === null || v === undefined || v === '' ? 0 : Number(v));

    function exportReport() {
      const d = lastData;
      if (!d) { alert('Todavía no cargaron los datos del panel. Probá de nuevo en un momento.'); return; }
      if (typeof XLSX === 'undefined') { alert('No se pudo cargar el generador de Excel (revisá tu conexión y recargá la página).'); return; }

      const wb = XLSX.utils.book_new();
      const addSheet = (name, aoa) => {
        const ws = XLSX.utils.aoa_to_sheet(aoa);
        const widths = [];
        aoa.forEach((row) => row.forEach((cell, i) => {
          const len = String(cell === null || cell === undefined ? '' : cell).length;
          widths[i] = Math.max(widths[i] || 10, Math.min(len + 2, 60));
        }));
        ws['!cols'] = widths.map((w) => ({ wch: w }));
        XLSX.utils.book_append_sheet(wb, ws, name);
      };

      // Resumen
      const adName = d.ad_filter
        ? cleanUtm((d.ads_list.find((a) => String(a.ad_id) === String(d.ad_filter)) || {}).ad_name || d.ad_filter)
        : 'Todos los anuncios';
      const srcName = d.source_filter ? prettySource(d.source_filter) : 'Todas las fuentes';
      const t = d.totals, pt = d.comparison.prev_totals, pr = d.comparison.prev_range;
      const ctr = (clicks, visitors) => (visitors ? Math.round(clicks / visitors * 1000) / 10 : 0);
      const delta = (a, b) => (b ? Math.round((a - b) / b * 1000) / 10 : 'n/d');
      const seg = d.page_engagement && d.page_engagement.avg_time_ms != null
        ? Math.round(d.page_engagement.avg_time_ms / 100) / 10 : null;
      addSheet('Resumen', [
        ['Informe de analíticas — Las Trillizas de Oro y El Libro Mágico'],
        [],
        ['Período', `${d.range.from} a ${d.range.to}`],
        ['Filtro de anuncio', adName],
        ['Filtro de fuente', srcName],
        ['Generado', new Date().toLocaleString('es-AR')],
        ['Nota', 'Las fechas y horas del panel están en UTC (Argentina = UTC-3).'],
        [],
        ['Indicador', 'Período elegido', `Período anterior (${pr.from} a ${pr.to})`, 'Variación (%)'],
        ['Visitas (page views)', t.page_views, pt.page_views, delta(t.page_views, pt.page_views)],
        ['Visitantes únicos', t.unique_visitors, pt.unique_visitors, delta(t.unique_visitors, pt.unique_visitors)],
        ['Clics en botones', t.clicks, pt.clicks, delta(t.clicks, pt.clicks)],
        ['Tasa de clic (%)', ctr(t.clicks, t.unique_visitors), ctr(pt.clicks, pt.unique_visitors), null],
        ['Suscripciones (newsletter)', t.subscriptions, pt.subscriptions, delta(t.subscriptions, pt.subscriptions)],
        ['Tiempo promedio en la página (segundos)', seg, null, null],
      ]);

      // Embudo
      const f = d.funnel;
      const steps = [
        ['Visitantes', f.visits],
        ['Hicieron clic en un botón', f.sessions_with_click],
        ['Hicieron clic en el objetivo real (serie/álbum/canal)', f.sessions_with_goal_click],
        ['Se suscribieron (newsletter o canal)', f.sessions_subscribed],
      ];
      addSheet('Embudo', [
        ['Paso', 'Personas', '% del paso anterior', '% del total de visitantes'],
        ...steps.map(([label, n], i) => [
          label, num(n),
          i ? (steps[i - 1][1] ? Math.round(n / steps[i - 1][1] * 1000) / 10 : 0) : 100,
          f.visits ? Math.round(n / f.visits * 1000) / 10 : 0,
        ]),
      ]);

      addSheet('Visitas por día', [['Fecha (UTC)', 'Visitas'], ...d.timeline.map((r) => [r.d, num(r.views)])]);
      addSheet('Fuentes de tráfico', [['Fuente', 'Sesiones'], ...d.sources.map((r) => [prettySource(r.src), num(r.n)])]);

      // Conversión (por fuente / por pagado-orgánico / por nuevo-recurrente)
      const epHead = (e) => (e.n ? (e.season > 1 ? `T${e.season} cap. ${e.n}` : `cap. ${e.n}`) : e.label);
      const convSheet = (list, firstCol, labelFn, withReliable) => {
        const eps = (list[0] && list[0].episodios) || [];
        const head = [firstCol, 'Visitas',
          ...eps.map((e) => `% vio ${epHead(e)}`),
          '% vio 2 o más episodios', '% escuchó el álbum', '% se sumó al canal de YouTube', '% se suscribió al newsletter',
          ...eps.map((e) => `Personas que vieron ${epHead(e)}`),
          'Personas que vieron 2 o más episodios', 'Personas que escucharon el álbum', 'Personas que se sumaron al canal', 'Personas que se suscribieron al newsletter'];
        if (withReliable) head.push('Muestra confiable (30+ visitas)');
        const body = list.map((r) => [
          labelFn(r), num(r.visitas),
          ...(r.episodios || []).map((e) => e.pct),
          r.pct_2_mas_caps, r.pct_album, r.pct_youtube, r.pct_sub,
          ...(r.episodios || []).map((e) => e.con),
          r.con_2_mas_caps, r.con_album, r.con_youtube, r.suscripciones,
          ...(withReliable ? [r.confiable ? 'Sí' : 'No (pocos datos)'] : []),
        ]);
        return [head, ...body];
      };
      addSheet('Conversión por fuente', convSheet(d.source_conversion, 'Fuente', (r) => prettySource(r.src), true));
      addSheet('Pagado vs Orgánico', convSheet(d.paid_vs_organic_conversion, 'Tipo', (r) => r.tipo, false));
      addSheet('Nuevos vs recurrentes', convSheet(d.new_vs_returning_conversion, 'Tipo', (r) => r.tipo, false));

      addSheet('Canal vs newsletter', [
        ['Tipo', 'Solo canal de YouTube', 'Solo newsletter', 'Los dos'],
        ...d.subs_overlap.map((r) => [r.tipo, num(r.solo_canal), num(r.solo_newsletter), num(r.ambos)]),
      ]);
      addSheet('Clics por botón', [['Botón', 'Clics'], ...d.clicks_by_button.map((r) => [r.button, num(r.n)])]);

      // Interés por botón + cruce con suscripción
      const btn = { ver_serie: 'Ver la serie', escuchar_album: 'Escuchar el álbum' };
      const dwell = (ms) => (ms === null || ms === undefined ? null : Math.round(ms / 100) / 10);
      const music = [
        ['¿Ven la serie y escuchan el álbum?'],
        ['Botón', 'Tipo', 'Sesiones que lo tocaron', 'Visitas de ese grupo', '% de las visitas de su grupo que lo tocó', 'Segundos promedio hasta tocarlo'],
        ...d.button_interest.map((r) => [btn[r.button] || r.button, r.tipo, num(r.sesiones), num(r.visitantes_tipo), r.pct_visitantes, dwell(r.avg_dwell_ms)]),
        [],
        ['¿El interés en la música se transforma en suscriptores?'],
        ['Tipo', 'Botón', 'Personas que lo tocaron', 'De esas, dejaron el mail', '% que dejó el mail'],
      ];
      d.music_engagement.forEach((me) => {
        [['Ver la serie', me.video], ['Escuchar el álbum', me.cancion]].forEach(([label, x]) => {
          music.push([me.tipo, label, x.clics, x.suscripciones, x.clics ? Math.round(x.suscripciones / x.clics * 1000) / 10 : 0]);
        });
      });
      music.push([], ['Personas que tocaron "Ver la serie" Y "Escuchar el álbum"']);
      d.music_engagement.forEach((me) => music.push([me.tipo, me.ambos_clics]));
      addSheet('Música y suscripción', music);

      addSheet('Resultados por anuncio', [
        ['Anuncio', 'Campaña', 'Red social', 'Visitas', 'Clics', 'Mails dejados'],
        ...d.ads.map((r) => [cleanUtm(r.ad_name ?? r.ad_id), cleanUtm(r.campaign_name ?? ''), prettySource(r.red), num(r.visitas), num(r.clics), num(r.suscripciones)]),
      ]);
      addSheet('Dispositivos', [['Dispositivo', 'Sesiones'], ...d.devices.map((r) => [r.device, num(r.n)])]);
      addSheet('Países', [['País', 'Sesiones'], ...d.countries.map((r) => [r.country, num(r.n)])]);
      addSheet('Ciudades', [['Ciudad', 'País', 'Sesiones'], ...d.cities.map((r) => [r.city, r.cc || '', num(r.n)])]);

      XLSX.writeFile(wb, `informe_trillizas_${d.range.from}_a_${d.range.to}.xlsx`);
    }
    $('exportReportBtn').addEventListener('click', exportReport);
    $('presetAll').addEventListener('click', () => {
      $('from').value = '2026-07-16';
      $('to').value = new Date().toISOString().slice(0, 10);
      load();
    });

    // Inicio: últimos 7 días + auto-refresh de "activos ahora"
    setPreset(6);
    load();
    setInterval(async () => {
      const res = await fetch(`data.php?from=${$('from').value}&to=${$('to').value}`, { credentials: 'same-origin' });
      if (res.ok) { const d = await res.json(); $('activeNow').textContent = fmt(d.totals.active_now); }
    }, 30000);
  </script>
</body>
</html>
