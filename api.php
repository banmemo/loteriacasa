<?php
/**
 * Lotería Mexicana: servidor de salas.
 * Recibe JSON por POST y contesta JSON. No usa base de datos: guarda un archivo por sala.
 * Requiere PHP 7.4 o superior.
 */

// Si puedes, mueve esta carpeta fuera del directorio público del servidor.
const CARPETA = __DIR__ . '/datos';
const HORAS_SALA = 12;        // una sala sin actividad se borra después de este tiempo
const MAX_JUGADORES = 60;
const MAX_SALAS = 500;
const SEG_DESCONECTADO = 15;  // sin señal por este tiempo: aparece como desconectado
const SEG_RELEVO = 60;        // líder sin señal por este tiempo: otro toma su lugar
const LETRAS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
const CERROJO = "<?php exit; ?>\n"; // si alguien abre el archivo por web, no se ve nada
const RITMOS = [0, 4, 6, 9];

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function responde(array $d, int $http = 200): void {
    http_response_code($http);
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}
class Aviso extends Exception {}
function falla(string $msg, int $http = 400): void { throw new Aviso($msg, $http); }

// ---------- reglas ----------
function formas(): array {
    $linea = [];
    for ($i = 0; $i < 4; $i++) {
        $linea[] = [$i * 4, $i * 4 + 1, $i * 4 + 2, $i * 4 + 3];
        $linea[] = [$i, $i + 4, $i + 8, $i + 12];
    }
    return [
        'linea'    => $linea,
        'diagonal' => [[0, 5, 10, 15], [3, 6, 9, 12]],
        'esquinas' => [[0, 3, 12, 15]],
        'pozo'     => [[5, 6, 9, 10]],
        'llena'    => [range(0, 15)],
    ];
}
/** Devuelve la forma con la que gana una tabla, contando solo cartas marcadas que ya salieron. */
function gana(array $tabla, array $marcadas, array $cantadas, array $modos): ?array {
    $valen = array_flip(array_intersect($marcadas, $cantadas));
    foreach (formas() as $modo => $patrones) {
        if (!in_array($modo, $modos, true)) continue;
        foreach ($patrones as $p) {
            $cartas = array_map(fn($i) => $tabla[$i], $p);
            if (count(array_intersect_key(array_flip($cartas), $valen)) === count($p)) {
                return ['modo' => $modo, 'cartas' => $cartas];
            }
        }
    }
    return null;
}
function codigo(int $n): string {
    $s = '';
    for ($i = 0; $i < $n; $i++) $s .= LETRAS[random_int(0, strlen(LETRAS) - 1)];
    return $s;
}
/** 16 cartas distintas entre las 54, con azar criptográfico: todas las tablas tienen la misma probabilidad. */
function tablaAlAzar(): array {
    $m = range(1, 54);
    for ($i = 0; $i < 16; $i++) {
        $j = random_int($i, 53);
        [$m[$i], $m[$j]] = [$m[$j], $m[$i]];
    }
    return array_slice($m, 0, 16);
}
function llave(array $tabla): string { sort($tabla); return implode(',', $tabla); }
function tablaValida($t): array {
    if (!is_array($t) || count($t) !== 16) falla('La tabla debe tener 16 cartas.');
    foreach ($t as $c) if (!is_int($c) || $c < 1 || $c > 54) falla('La tabla tiene una carta que no existe.');
    if (count(array_unique($t)) !== 16) falla('La tabla tiene cartas repetidas.');
    return array_values($t);
}
function ocupada(array $s, string $id, array $tabla): bool {
    foreach ($s['jugadores'] as $otro => $j) {
        if ($otro !== $id && $j['tabla'] && llave($j['tabla']) === llave($tabla)) return true;
    }
    return false;
}
function nombreValido($n): string {
    $n = is_string($n) ? trim(preg_replace('/[\p{C}\s]+/u', ' ', $n) ?? '') : '';
    if ($n === '') falla('Escribe tu nombre.');
    if (!preg_match('/^.{1,24}$/u', $n)) falla('El nombre puede tener hasta 24 letras.');
    return $n;
}
function minus(string $t): string { return function_exists('mb_strtolower') ? mb_strtolower($t, 'UTF-8') : strtolower($t); }

// ---------- archivos ----------
function ruta(string $cod): string { return CARPETA . '/sala-' . $cod . '.php'; }
function limpiaCodigo($c): string {
    $c = is_string($c) ? strtoupper(trim($c)) : '';
    if (!preg_match('/^[' . LETRAS . ']{6}$/', $c)) falla('El código tiene seis letras o números. Revísalo con el líder.');
    return $c;
}
/** Abre la sala con candado, aplica $f y guarda. El candado evita que dos jugadas simultáneas se pisen. */
function conSala(string $cod, callable $f): array {
    $r = ruta($cod);
    $h = is_file($r) ? @fopen($r, 'r+') : false;
    if (!$h) falla('No hay ninguna sala abierta con ese código. Revísalo con el líder.', 404);
    flock($h, LOCK_EX);
    $txt = stream_get_contents($h);
    $s = json_decode(substr((string)$txt, strlen(CERROJO)), true);
    if (!is_array($s) || !$s['jugadores']) falla('Esa sala ya se cerró.', 404);
    $antes = json_encode($s);
    $res = $f($s);
    if (!$s['jugadores']) {
        ftruncate($h, 0);
        @unlink($r);
    } elseif (json_encode($s) !== $antes) {
        rewind($h);
        ftruncate($h, 0);
        fwrite($h, CERROJO . json_encode($s, JSON_UNESCAPED_UNICODE));
        fflush($h);
    }
    flock($h, LOCK_UN);
    fclose($h);
    return $res;
}
function creaSala(array $s): string {
    if (!is_dir(CARPETA) && !@mkdir(CARPETA, 0770, true)) falla('El servidor no puede crear la carpeta de datos.', 500);
    if (!is_writable(CARPETA)) falla('El servidor no puede escribir en la carpeta de datos.', 500);
    $hay = glob(CARPETA . '/sala-*.php') ?: [];
    foreach ($hay as $i => $a) {
        if (@filemtime($a) < time() - HORAS_SALA * 3600) { @unlink($a); unset($hay[$i]); }
    }
    if (count($hay) >= MAX_SALAS) falla('Hay demasiadas salas abiertas. Intenta más tarde.', 503);
    for ($i = 0; $i < 20; $i++) {
        $cod = codigo(6);
        $h = @fopen(ruta($cod), 'x'); // falla si el código ya existe
        if (!$h) continue;
        flock($h, LOCK_EX);
        fwrite($h, CERROJO . json_encode($s, JSON_UNESCAPED_UNICODE));
        fclose($h);
        return $cod;
    }
    falla('No se pudo crear la sala. Intenta otra vez.', 500);
}

// ---------- sala ----------
function jugadorNuevo(string $nombre, string $clave, bool $lider): array {
    return ['n' => $nombre, 'clave' => hash('sha256', $clave), 'lider' => $lider, 'tabla' => null, 'listo' => false,
            'juega' => false, 'viendo' => false, 'visto' => time()];
}
function sacaCarta(array &$s): void {
    $faltan = array_values(array_diff(range(1, 54), $s['cantadas']));
    if ($faltan) $s['cantadas'][] = $faltan[random_int(0, count($faltan) - 1)];
    if (count($faltan) <= 1) $s['ritmo'] = 0;
    $s['ultima'] = microtime(true);
}
/** Si se fueron los que jugaban, la ronda se cancela; si no hay líder, otro toma su lugar. */
function acomoda(array &$s): void {
    if (!$s['jugadores']) return;
    if ($s['estado'] === 'juego' && !array_filter($s['jugadores'], fn($j) => $j['juega'])) terminaRonda($s);
    $lider = null;
    foreach ($s['jugadores'] as $id => $j) if ($j['lider']) $lider = $id;
    if ($lider !== null && $s['jugadores'][$lider]['visto'] > time() - SEG_RELEVO) return;
    foreach ($s['jugadores'] as $id => $j) {
        if ($j['visto'] > time() - SEG_DESCONECTADO) {
            if ($lider !== null) $s['jugadores'][$lider]['lider'] = false;
            $s['jugadores'][$id]['lider'] = true;
            return;
        }
    }
    if ($lider === null) $s['jugadores'][array_key_first($s['jugadores'])]['lider'] = true;
}
function terminaRonda(array &$s): void {
    $s['estado'] = 'sala'; $s['ritmo'] = 0; $s['cantadas'] = []; $s['ganador'] = null;
    foreach ($s['jugadores'] as &$j) { $j['juega'] = $j['viendo'] = $j['listo'] = false; }
    unset($j);
}
/** Lo que ve un jugador. Nunca incluye las tablas de los demás. */
function vista(string $cod, array $s, string $id): array {
    $gente = [];
    foreach ($s['jugadores'] as $k => $j) {
        $gente[] = ['id' => $k, 'n' => $j['n'], 'lider' => $j['lider'], 'tabla' => (bool)$j['tabla'], 'listo' => $j['listo'],
                    'juega' => $j['juega'], 'viendo' => $j['viendo'], 'conectado' => $j['visto'] > time() - SEG_DESCONECTADO];
    }
    $yo = $s['jugadores'][$id];
    return ['sala' => $cod, 'estado' => $s['estado'], 'ronda' => $s['ronda'], 'cantadas' => $s['cantadas'], 'modos' => $s['modos'],
            'ritmo' => $s['ritmo'], 'ganador' => $s['ganador'], 'gente' => $gente,
            'yo' => ['id' => $id, 'n' => $yo['n'], 'lider' => $yo['lider'], 'tabla' => $yo['tabla'], 'listo' => $yo['listo'],
                     'juega' => $yo['juega'], 'viendo' => $yo['viendo']]];
}

// ---------- acciones ----------
function atiende(array $p): array {
    $accion = is_string($p['accion'] ?? null) ? $p['accion'] : '';

    if ($accion === 'crear') {
        $nombre = nombreValido($p['nombre'] ?? '');
        $id = 'j' . bin2hex(random_bytes(5));
        $clave = bin2hex(random_bytes(16));
        $s = ['estado' => 'sala', 'ronda' => 0, 'cantadas' => [], 'modos' => ['linea', 'diagonal', 'esquinas', 'pozo'], 'ritmo' => 0,
              'ultima' => 0, 'ganador' => null, 'usadas' => [], 'jugadores' => [$id => jugadorNuevo($nombre, $clave, true)]];
        $cod = creaSala($s);
        return vista($cod, $s, $id) + ['clave' => $clave];
    }

    $cod = limpiaCodigo($p['sala'] ?? '');

    if ($accion === 'existe') return conSala($cod, fn(array &$s) => ['sala' => $cod]);

    if ($accion === 'unir') {
        $nombre = nombreValido($p['nombre'] ?? '');
        return conSala($cod, function (array &$s) use ($cod, $nombre) {
            if (count($s['jugadores']) >= MAX_JUGADORES) falla('La sala está llena.');
            foreach ($s['jugadores'] as $j) if (minus($j['n']) === minus($nombre)) falla('Ya hay alguien con ese nombre en la sala. Usa otro.', 409);
            $id = 'j' . bin2hex(random_bytes(5));
            $clave = bin2hex(random_bytes(16));
            $s['jugadores'][$id] = jugadorNuevo($nombre, $clave, false);
            acomoda($s);
            return vista($cod, $s, $id) + ['clave' => $clave];
        });
    }

    $id = is_string($p['id'] ?? null) ? $p['id'] : '';
    $clave = is_string($p['clave'] ?? null) ? $p['clave'] : '';

    return conSala($cod, function (array &$s) use ($cod, $id, $clave, $accion, $p) {
        if (!isset($s['jugadores'][$id]) || !hash_equals($s['jugadores'][$id]['clave'], hash('sha256', $clave))) falla('Ya no estás en esta sala.', 403);
        $yo = &$s['jugadores'][$id];
        // Otra pestaña del mismo navegador no debe tomar el lugar de alguien que sigue conectado.
        if ($accion === 'volver' && $yo['visto'] > time() - 8) falla('Ese jugador sigue conectado en otra ventana.', 409);
        if ($yo['visto'] < time() - 4) $yo['visto'] = time();
        $soloLider = function () use (&$yo) { if (!$yo['lider']) falla('Solo el líder puede hacer eso.', 403); };
        $enMesa = $yo['juega'] && ($s['estado'] === 'juego' || $yo['viendo']);

        switch ($accion) {
            case 'estado':
            case 'volver':
                break;
            case 'azar': // propone una tabla que nadie tiene y que no ha salido antes en esta sala
                do { $t = tablaAlAzar(); } while (in_array(llave($t), $s['usadas'], true) || ocupada($s, $id, $t));
                $s['usadas'][] = llave($t);
                $s['usadas'] = array_slice($s['usadas'], -500);
                return ['propuesta' => $t];
            case 'tabla':
                if ($enMesa) falla('No puedes cambiar de tabla durante la partida.');
                if (($p['tabla'] ?? null) === null) { $yo['tabla'] = null; $yo['listo'] = false; break; }
                $t = tablaValida($p['tabla']);
                if (ocupada($s, $id, $t)) falla('Otro jugador ya tiene esas mismas 16 cartas. Cambia al menos una.', 409);
                $yo['tabla'] = $t;
                $yo['listo'] = false;
                break;
            case 'listo':
                if ($enMesa) falla('Primero termina esta partida.');
                if (!$yo['tabla']) falla('Primero elige tu tabla.');
                $yo['listo'] = !empty($p['listo']);
                break;
            case 'modos':
                $soloLider();
                if ($s['estado'] === 'juego') falla('No se puede cambiar durante la partida.');
                $m = array_values(array_intersect(array_keys(formas()), is_array($p['modos'] ?? null) ? $p['modos'] : []));
                if (!$m) falla('Deja al menos una forma de ganar.');
                $s['modos'] = $m;
                break;
            case 'iniciar':
                $soloLider();
                if ($s['estado'] === 'juego') break;
                if (count($s['jugadores']) < 2) falla('Se necesitan al menos dos jugadores.');
                foreach ($s['jugadores'] as $j) if (!$j['listo'] || !$j['tabla']) falla('Todavía falta que ' . $j['n'] . ' esté listo.');
                $s['estado'] = 'juego'; $s['ronda']++; $s['cantadas'] = []; $s['ganador'] = null; $s['ritmo'] = 0;
                foreach ($s['jugadores'] as $k => $_) {
                    $s['jugadores'][$k]['juega'] = true;
                    $s['jugadores'][$k]['listo'] = $s['jugadores'][$k]['viendo'] = false;
                }
                break;
            case 'sacar':
                $soloLider();
                if ($s['estado'] === 'juego') sacaCarta($s);
                break;
            case 'ritmo':
                $soloLider();
                if ($s['estado'] === 'juego' && in_array($p['ritmo'] ?? null, RITMOS, true)) {
                    $s['ritmo'] = $p['ritmo'];
                    if ($s['ritmo']) sacaCarta($s);
                }
                break;
            case 'loteria':
                if ($s['estado'] !== 'juego' || !$yo['juega']) break; // alguien ganó un instante antes
                $w = gana($yo['tabla'], is_array($p['marcadas'] ?? null) ? array_filter($p['marcadas'], 'is_int') : [], $s['cantadas'], $s['modos']);
                if (!$w) falla('Aún no completas la lotería.');
                $s['estado'] = 'fin'; $s['ritmo'] = 0;
                $s['ganador'] = ['id' => $id, 'n' => $yo['n']] + $w;
                foreach ($s['jugadores'] as $k => $j) $s['jugadores'][$k]['viendo'] = $j['juega'];
                break;
            case 'otra':
                if ($s['estado'] === 'fin') $yo['viendo'] = $yo['juega'] = false;
                break;
            case 'terminar':
                $soloLider();
                if ($s['estado'] === 'juego') terminaRonda($s);
                break;
            case 'quitar':
                $soloLider();
                $q = $p['quien'] ?? '';
                if (is_string($q) && $q !== $id) unset($s['jugadores'][$q]);
                break;
            case 'salir':
                unset($s['jugadores'][$id]);
                acomoda($s);
                return ['fuera' => true];
            default:
                falla('Acción desconocida.');
        }
        // El ritmo automático lo lleva el servidor: sigue aunque se bloquee el teléfono del líder.
        if ($s['estado'] === 'juego' && $s['ritmo'] && microtime(true) - $s['ultima'] >= $s['ritmo']) sacaCarta($s);
        acomoda($s);
        return vista($cod, $s, $id);
    });
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') responde(['error' => 'Usa POST.'], 405);
$cuerpo = file_get_contents('php://input', false, null, 0, 8192);
$p = json_decode((string)$cuerpo, true);
if (!is_array($p)) responde(['error' => 'Petición no válida.'], 400);
try {
    responde(atiende($p));
} catch (Aviso $e) {
    responde(['error' => $e->getMessage()], $e->getCode() ?: 400);
} catch (Throwable $e) {
    error_log('loteria: ' . $e->getMessage());
    responde(['error' => 'Error del servidor. Intenta otra vez.'], 500);
}
