<?php header('Content-Type: text/html; charset=utf-8'); ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>Lotería Mexicana</title>
<link rel="icon" href="cartas/46.jpg">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lilita+One&family=Nunito+Sans:wght@400;700;800&display=swap">
<link rel="stylesheet" href="estilos.css?v=<?= filemtime(__DIR__ . '/estilos.css') ?>">
</head>
<body>
<header id="tope" class="band"><div class="cab"><h1>Lotería Mexicana</h1><div class="row" id="t-sala" hidden><span>Sala <code id="t-cod"></code></span><button class="sec" id="salir">Salir</button></div></div></header>
<div id="red" class="band" role="status" hidden></div>

<main id="entrada" class="band" hidden><div id="fila" aria-hidden="true"></div><div class="two">
<div class="panel"><h2>Crear una sala</h2><p>Tú eres el líder: recibes un código y se lo pasas a los demás.</p><button id="crear">Crear sala</button></div>
<form class="panel" id="unir"><h2>Unirme a una sala</h2><label for="codigo">Código que te pasó el líder</label><input id="codigo" maxlength="6" autocomplete="off" autocapitalize="characters" spellcheck="false"><button>Entrar</button></form>
</div><p id="en-msg" class="msg" role="alert" style="margin-top:14px"></p></main>

<main id="nombre-v" class="band" hidden><form class="panel" id="f-nombre"><h2>Pon tu nombre</h2><label for="nombre">Así te verán en la sala</label><input id="nombre" maxlength="24" autocomplete="nickname"><p class="err" id="nom-err" role="alert" hidden></p><button>Entrar a la sala</button></form></main>

<main id="sala" class="band" hidden><div class="two">
<div style="display:grid;gap:16px"><section class="panel"><p>Código de la sala</p><div id="c-grande"></div><div class="row"><button id="cop-c">Copiar código</button><button class="sec" id="cop-l">Copiar enlace</button><a class="btn wa" id="wa" target="_blank" rel="noopener">Mandar por WhatsApp</a></div></section>
<section class="panel"><h2 id="g-t">En la sala</h2><ul class="gente" id="gente"></ul></section></div>
<div style="display:grid;gap:16px"><p class="msg" id="s-aviso" role="status"></p>
<div class="ops" id="ops"><button class="op" data-sub="azar"><h2>Tabla al azar</h2><span class="tabla" id="muestra" aria-hidden="true"></span><span class="btn">Generar</span></button><button class="op" data-sub="elegir"><h2>Armar mi tabla</h2><span class="abanico" id="abanico" aria-hidden="true"></span><span class="btn">Elegir 16</span></button></div>
<section class="panel" id="mia"><div class="tabla" id="m-tabla"></div><div><h2>Tu tabla</h2><button id="listo">Estoy listo</button><button class="sec" id="cambiar">Cambiar tabla</button></div></section>
<section class="panel"><p id="modos-t"></p><fieldset class="chips" id="modos"><legend>Se gana con</legend></fieldset><button id="iniciar">Iniciar partida</button><p class="msg" id="ini-t" role="status"></p></section></div></div></main>
<main id="azar" class="band" hidden><div class="cab"><h1 style="font-size:clamp(28px,5vw,40px)">Tu tabla al azar</h1><button class="sec" data-sub="">Regresar</button></div>
<div class="tabla" id="a-tabla"></div><div class="row" style="justify-content:center"><button class="sec" id="a-otra">Generar otra</button><button id="a-jugar">Usar esta tabla</button></div></main>

<main id="elegir" class="band" hidden><div class="cab" style="margin-bottom:10px"><h1 style="font-size:clamp(28px,5vw,40px)">Elige tus 16 cartas</h1><button class="sec" data-sub="">Regresar</button></div>
<div class="zona"><div id="lado"><div class="tabla" id="e-tabla"></div><div class="datos"><h3 id="e-cuenta" role="status"></h3><button id="e-jugar">Usar esta tabla</button><button class="sec" id="e-llenar">Completar al azar</button><button class="sec" id="e-mover">Revolver lugares</button><button class="sec" id="e-vaciar">Vaciar</button><p class="msg" id="e-msg" role="alert"></p></div></div>
<div id="todas"></div></div></main>

<main id="juego" class="band" hidden><div class="two"><div class="tabla" id="mi-tabla"></div>
<div class="lat" style="display:grid;gap:14px"><div class="panel"><div id="ultima" aria-live="polite"></div><div class="minis" id="ultimas"></div>
<div id="mando" style="display:grid;gap:10px"><button id="sacar">Sacar carta</button><div class="row"><label for="ritmo">Ritmo</label><select id="ritmo" aria-label="Ritmo" style="width:auto"><option value="0">Manual</option><option value="4">Cada 4 s</option><option value="6">Cada 6 s</option><option value="9">Cada 9 s</option></select></div><button class="sec" id="terminar">Terminar sin ganador</button></div></div>
<div class="panel"><p class="msg" id="j-msg" role="status"></p><p id="j-modos"></p><button class="sec" id="voz" aria-pressed="false">Cantar con voz</button></div>
<div class="panel"><h3>Jugando</h3><p id="j-gente" style="overflow-wrap:anywhere"></p></div></div></div></main>
<dialog id="fin" aria-labelledby="f-t"><div><h2 id="f-t">¡Lotería!</h2><h3 id="f-n"></h3><p id="f-m"></p><div id="f-cartas"></div><button id="otra">Jugar de nuevo</button><button class="sec" id="f-salir">Salir de la sala</button></div></dialog>
<script src="app.js?v=<?= filemtime(__DIR__ . '/app.js') ?>"></script>
</body>
</html>
