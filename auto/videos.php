<?php
// Devuelve los episodios, especiales y canciones NUEVOS para que la landing
// los agregue sola. Lo llama index.html.
// Episodios: todo video largo que esté en la lista de su temporada (LISTAS),
//   o con título "Episodio 5 | T2 | Nombre" / "... | Especial Navidad".
// Canciones: los singles nuevos del artista en Deezer (llegan desde la
//   distribuidora, igual que a Spotify), con su arte de tapa.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const CANAL = 'UCGR5pt_STVhNJwMKQZZFZTg';
const GUARDADOS = __DIR__ . '/videos-cache.json';
const CADA = 900;             // revisa YouTube como mucho cada 15 minutos
const DESDE = '2026-12-19';   // lo anterior ya está cargado a mano en index.html
const TEMPORADA_ACTUAL = 2;   // para un especial, si todavía no hay episodios nuevos
// Lista de reproducción de cada temporada: todo video que se agregue ahí es un
// episodio, se llame como se llame. Temporada nueva = sumar su lista acá.
const LISTAS = [2 => 'PLTuCe4nZkdP8'];
const YA_CARGADOS = [2 => 4]; // último episodio de cada temporada que está en index.html
const ARTISTA_DEEZER = 64218882;          // Las Trillizas de Oro
const CANCIONES_DESDE = '2026-12-26';     // lo anterior ya está en index.html

// Singles publicados (no los anunciados a futuro) desde CANCIONES_DESDE.
function canciones() {
    $ch = curl_init('https://api.deezer.com/artist/' . ARTISTA_DEEZER . '/albums?limit=100');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5]);
    $json = json_decode((string) curl_exec($ch), true);
    $lista = [];
    foreach (($json['data'] ?? []) as $a) {
        $fecha = $a['release_date'] ?? '';
        if (($a['record_type'] ?? '') !== 'single' || $fecha < CANCIONES_DESDE || $fecha > date('Y-m-d')) continue;
        $nombre = trim(preg_replace('/\s*[\(\[][^\)\]]*[\)\]]/u', '', $a['title']));
        $lista[(string) $a['id']] = ['title' => $nombre, 'thumbnail' => $a['cover_big'], 'published' => $fecha];
    }
    return $lista;
}

function limpiar($t) {
    $t = preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}]/u', '', $t);
    return trim(preg_replace('/\s+/u', ' ', $t));
}

function interpretar($titulo, $temporada) {
    if (preg_match('/^\W*Episodio\s+(\d{1,3})\s*\|\s*T(?:emporada)?\s*(\d{1,2})\s*\|\s*([^|]+)/iu', $titulo, $m)) {
        return ['season' => (int) $m[2], 'episode' => (int) $m[1], 'title' => limpiar($m[3])];
    }
    if (preg_match('/(?:^|\|)\s*Especial\s+(?:de\s+)?(\p{L}+)/iu', $titulo, $m)) {
        $nombre = mb_convert_case($m[1], MB_CASE_TITLE, 'UTF-8');
        return ['season' => $temporada, 'special' => true, 'title' => $nombre];
    }
    // Canciones: el título dice "canción/canciones" o "videoclip" (no lyric video).
    if (preg_match('/canci[oó]n|canciones|videoclip/iu', $titulo) && !preg_match('/^\W*episodio|lyric/iu', $titulo)) {
        $nombre = preg_split('/\||\(|\s[-–]\s|canci[oó]n|[\x{1F300}-\x{1FAFF}]/iu', preg_replace('/^\s*Trixipop\s*\W*/iu', '', $titulo))[0];
        $nombre = trim(limpiar($nombre), " \t¡!-–");
        if ($nombre !== '' && $nombre === mb_strtoupper($nombre, 'UTF-8')) {
            $nombre = mb_strtoupper(mb_substr($nombre, 0, 1)) . mb_strtolower(mb_substr($nombre, 1));
        }
        return $nombre === '' ? null : ['song' => true, 'title' => $nombre];
    }
    return null;
}

// Próximo número de episodio libre de una temporada.
function siguiente($videos, $temporada) {
    $max = YA_CARGADOS[$temporada] ?? 0;
    foreach ($videos as $v) {
        if (($v['season'] ?? 0) === $temporada && isset($v['episode'])) $max = max($max, $v['episode']);
    }
    return $max + 1;
}

// Entradas de un feed de YouTube, de la más vieja a la más nueva, sin shorts.
function leer($consulta) {
    $xml = bajarFeed($consulta);
    $feed = $xml ? @simplexml_load_string($xml) : false;
    if (!$feed) return [];
    $lista = [];
    foreach ($feed->entry as $e) {
        $id = (string) $e->children('yt', true)->videoId;
        $fecha = (string) $e->published;
        if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $id) || strcmp($fecha, DESDE) < 0) continue;
        if (strpos((string) $e->link['href'], '/shorts/') !== false) continue;
        $lista[] = ['id' => $id, 'fecha' => $fecha, 'titulo' => (string) $e->title];
    }
    usort($lista, fn($a, $b) => strcmp($a['fecha'], $b['fecha']));
    return $lista;
}

function bajarFeed($consulta) {
    $ch = curl_init('https://www.youtube.com/feeds/videos.xml?' . $consulta);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5]);
    $xml = curl_exec($ch);
    $ok = curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200;
    return $ok ? $xml : null;
}

$datos = is_file(GUARDADOS) ? json_decode(file_get_contents(GUARDADOS), true) : null;
if (!is_array($datos)) $datos = ['revisado' => 0, 'videos' => []];

$ajustes = require __DIR__ . '/links.php';

if (!isset($datos['canciones']) || time() - $datos['revisado'] >= CADA) {
    $datos['canciones'] = canciones() + ($datos['canciones'] ?? []);
    // 1) Canal: lo que se reconoce por el título.
    $temporada = TEMPORADA_ACTUAL;
    foreach ($datos['videos'] as $v) $temporada = max($temporada, $v['season'] ?? 0);
    foreach (leer('channel_id=' . CANAL) as $e) {
        $info = interpretar($e['titulo'], $temporada);
        if (!$info) continue;
        $temporada = max($temporada, $info['season'] ?? 0);
        $datos['videos'][$e['id']] = $info + ['published' => $e['fecha']];
    }
    // 2) Listas de temporada: lo que no se reconoció por el título es episodio.
    foreach (LISTAS as $t => $lista) {
        foreach (leer('playlist_id=' . $lista) as $e) {
            if (isset($datos['videos'][$e['id']]) || isset($ajustes['episodios'][$e['id']])) continue;
            if (interpretar($e['titulo'], $t) || preg_match('/lyric/iu', $e['titulo'])) continue;
            $nombre = trim(limpiar(preg_split('/\||\s[-–—]\s/u', $e['titulo'])[0]));
            $datos['videos'][$e['id']] = ['season' => $t, 'episode' => siguiente($datos['videos'], $t),
                'title' => $nombre, 'published' => $e['fecha']];
        }
    }
    // Si YouTube falla, se conserva lo último que se leyó bien.
    $datos['revisado'] = time();
    @file_put_contents(GUARDADOS, json_encode($datos, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

// Episodios anotados a mano en links.php (mandan sobre lo automático).
foreach (($ajustes['episodios'] ?? []) as $id => [$t, $n, $nombre, $fecha]) {
    $datos['videos'][$id] = ['season' => $t, 'episode' => $n, 'title' => $nombre, 'published' => $fecha];
}
if (!empty($ajustes['episodios'])) {
    @file_put_contents(GUARDADOS, json_encode($datos, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

uasort($datos['videos'], fn($a, $b) => strcmp($a['published'], $b['published']));
$salida = [];
foreach ($datos['videos'] as $id => $v) {
    if (!empty($v['song']) || in_array($id, $ajustes['ocultar'], true)) continue;
    unset($v['published']);
    $v['thumbnail'] = "https://i.ytimg.com/vi/$id/maxresdefault.jpg";
    $v['youtubeUrl'] = $ajustes['links'][$id] ?? "https://youtu.be/$id";
    $salida[] = $v;
}
// Canciones: el botón abre la búsqueda en Spotify, salvo que en links.php esté
// el link directo (con el número de disco de Deezer como ID).
$lista = $datos['canciones'] ?? [];
uasort($lista, fn($a, $b) => strcmp($a['published'], $b['published']));
$temas = [];
foreach ($lista as $id => $c) {
    if (in_array((string) $id, $ajustes['ocultar'], true)) continue;
    $temas[] = ['title' => $c['title'], 'thumbnail' => $c['thumbnail'],
        'youtubeUrl' => $ajustes['links'][$id]
            ?? 'https://open.spotify.com/search/' . rawurlencode($c['title'] . ' Las Trillizas de Oro')];
}
echo json_encode(['episodes' => $salida, 'songs' => $temas], JSON_UNESCAPED_UNICODE);
