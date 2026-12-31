<?php header('Content-Type: text/html; charset=utf-8'); ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>Lotería Mexicana</title>
<link rel="icon" href="cartas/46.jpg">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lobster&family=Nunito+Sans:wght@400;700;800;900&display=swap">
<link rel="stylesheet" href="estilos.css?v=<?= filemtime(__DIR__ . '/estilos.css') ?>">
</head>
<body>
<div class="deco" aria-hidden="true"><img class="d-mariachi" src="adornos/mariachi.webp" alt=""><img class="d-rosa" src="adornos/rosa.webp" alt=""><img class="d-iglesia" src="adornos/iglesia.webp" alt=""><img class="d-cactus" src="adornos/cactus.webp" alt=""></div>
<header id="tope"><div class="picado izq" aria-hidden="true"></div><div class="picado der" aria-hidden="true"></div>
<div class="marca"><img class="sombrero" src="adornos/sombrero.webp" alt="" aria-hidden="true"><h1><img class="flor" src="adornos/flor1.webp" alt="" aria-hidden="true">Lotería Mexicana<img class="flor der" src="adornos/flor1.webp" alt="" aria-hidden="true"></h1></div>
<div class="row" id="t-sala" hidden><span>Sala <code id="t-cod"></code></span><button class="rojo" id="salir">Salir</button></div></header>
<div id="red" class="band" role="status" hidden></div>

<main id="entrada" class="band" hidden><div id="fila" aria-hidden="true"></div><div class="two">
<div class="panel"><h2><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm7.5 0a3.2 3.2 0 1 0 0-6.4 3.2 3.2 0 0 0 0 6.4ZM1 20c0-4 3.6-7 8-7s8 3 8 7v1H1v-1Zm17.5 1v-1c0-2.3-.9-4.3-2.4-5.8 3.8-.4 6.9 2.2 6.9 5.8v1h-4.5Z"/></svg>Crear una sala</h2><p>Tú eres el líder: recibes un código y se lo pasas a los demás.</p><button class="rojo" id="crear"><b aria-hidden="true">+</b> Crear sala</button></div>
<form class="panel" id="unir"><h2><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5v-2h5V5h-5V3Zm-3.6 4.4L15 12l-4.6 4.6L9 15.2l2.2-2.2H3v-2h8.2L9 8.8l1.4-1.4Z"/></svg>Unirme a una sala</h2><label for="codigo">Código que te pasó el líder</label><input id="codigo" maxlength="6" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="ABC123"><button class="verde">Entrar</button></form>
</div><p id="en-msg" class="msg" role="alert" style="margin-top:14px"></p></main>

<main id="nombre-v" class="band" hidden><form class="panel" id="f-nombre"><h2>Pon tu nombre</h2><label for="nombre">Así te verán en la sala</label><input id="nombre" maxlength="24" autocomplete="nickname"><p class="err" id="nom-err" role="alert" hidden></p><button class="verde">Entrar a la sala</button></form></main>

<main id="sala" class="band" hidden><div class="two">
<div style="display:grid;gap:18px"><section class="panel"><h3>Código de la sala</h3><div id="c-grande"></div><div class="row"><button id="cop-c">Copiar código</button><button class="sec" id="cop-l">Copiar enlace</button><a class="btn wa" id="wa" target="_blank" rel="noopener">Mandar por WhatsApp</a></div></section>
<section class="panel"><h2 id="g-t">En la sala</h2><ul class="gente" id="gente"></ul></section>
<section class="panel"><h2>Marcador</h2><ol class="score" id="score"></ol></section></div>
<div style="display:grid;gap:18px"><p class="msg" id="s-aviso" role="status"></p>
<div class="ops" id="ops"><button class="op" data-sub="azar"><h3>Tabla al azar</h3><span class="tabla" id="muestra" aria-hidden="true"></span><span class="btn">Generar</span></button><button class="op" data-sub="elegir"><h3>Armar mi tabla</h3><span class="abanico" id="abanico" aria-hidden="true"></span><span class="btn">Elegir 16</span></button></div>
<section class="panel" id="mia"><div class="tabla" id="m-tabla"></div><div><h2>Tu tabla</h2><button class="verde" id="listo">Estoy listo</button><button class="sec" id="cambiar">Cambiar tabla</button></div></section>
<section class="panel"><p class="regla"><b>Se gana con tabla llena:</b> las 16 cartas de tu tabla marcadas.</p><p id="forma-t"></p>
<fieldset class="chips" id="forma"><legend>¿Quién canta las cartas?</legend>
<label for="f-app"><input type="radio" name="forma" id="f-app" value="0">La app las canta y las va contando</label>
<label for="f-casa"><input type="radio" name="forma" id="f-casa" value="1">Tenemos las cartas en físico y las cantamos en casa</label></fieldset><button class="verde" id="iniciar">▶ Iniciar partida</button><p class="msg" id="ini-t" role="status"></p></section></div></div></main>
<main id="azar" class="band" hidden><div class="cab"><h1>Tu tabla al azar</h1><button class="sec" data-sub="">Regresar</button></div>
<div class="tabla" id="a-tabla"></div><div class="row" style="justify-content:center"><button class="sec" id="a-otra">Generar otra</button><button class="verde" id="a-jugar">Usar esta tabla</button></div></main>

<main id="elegir" class="band" hidden><div class="cab" style="margin-bottom:10px"><h1>Elige tus 16 cartas</h1><button class="sec" data-sub="">Regresar</button></div>
<div class="zona"><div id="lado"><div class="tabla" id="e-tabla"></div><div class="datos"><h3 id="e-cuenta" role="status"></h3><button class="verde" id="e-jugar">Usar esta tabla</button><button class="sec" id="e-llenar">Completar al azar</button><button class="sec" id="e-mover">Revolver lugares</button><button class="sec" id="e-vaciar">Vaciar</button><p class="msg" id="e-msg" role="alert"></p></div></div>
<div id="todas"></div></div></main>

<main id="juego" class="band" hidden><div class="two"><div style="display:grid;gap:14px;align-content:start">
<section class="panel" id="j-fin" hidden><h2 id="jf-t"></h2><p>Así quedó tu tabla: con frijol las que marcaste<span id="jf-paso"></span>.</p><div class="row"><button id="jf-res">Ver el resultado</button><button class="verde" id="jf-otra">Jugar de nuevo</button></div></section>
<div class="tabla" id="mi-tabla"></div></div>
<div class="lat" style="display:grid;gap:14px"><div class="panel"><div id="ultima" aria-live="polite"></div>
<p class="pausa" id="j-pausa" role="status" hidden>En pausa</p>
<div id="mando" style="display:grid;gap:10px"><div id="m-app" style="display:grid;gap:10px"><button class="rojo" id="sacar">Contar carta</button><div class="row"><label for="ritmo">Ritmo</label><select id="ritmo" aria-label="Ritmo" style="width:auto"><option value="0">Manual</option><option value="4">Cada 4 s</option><option value="6">Cada 6 s</option><option value="9">Cada 9 s</option></select><button class="sec" id="pausa" aria-pressed="false">Pausa</button></div></div><button class="sec" id="terminar">Terminar sin ganador</button></div></div>
<div class="panel"><p class="msg" id="j-msg" role="status"></p><p id="j-modos"></p><button class="verde" id="voz" aria-pressed="false">Cantar con voz</button></div>
<section class="panel" id="salidas"><h3 id="s-t">Cartas que ya salieron</h3><p id="s-ayuda"></p><div class="minis" id="s-cartas"></div></section>
<section class="panel"><h3>Marcador</h3><ol class="score" id="j-score"></ol></section></div></div></main>
<dialog id="fin" aria-labelledby="f-t"><div><h2 id="f-t">¡Lotería!</h2><h3 id="f-n"></h3><p id="f-m"></p><div id="f-cartas"></div><ol class="score" id="f-score"></ol><button id="ver-tabla">Ver cómo quedó mi tabla</button><button class="rojo" id="otra">Jugar de nuevo</button><button class="sec" id="f-salir">Salir de la sala</button></div></dialog>
<footer id="pie" aria-hidden="true"><span>Lotería Mexicana</span></footer>
<script src="app.js?v=<?= filemtime(__DIR__ . '/app.js') ?>"></script>
</body>
</html>
