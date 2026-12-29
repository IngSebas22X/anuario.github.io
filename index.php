<?php
$moments = ['Nuestros comienzos','Salidas juntos','La playa','Tu cumpleaños','Noches juntos','Lima','Por organizar'];
$albumState = json_decode(@file_get_contents(__DIR__ . '/data/album.json') ?: '{}', true) ?: [];
$moments = array_values(array_unique($albumState['categories'] ?? $moments));
$moments = array_values(array_filter($moments, fn($moment) => $moment !== 'Por organizar'));
$moments[] = 'Por organizar';
$captureDates = [
    'recuerdo-04.jpg' => '2026-05-12', 'recuerdo-05.jpg' => '2026-05-19',
    'recuerdo-07.jpg' => '2026-06-09', 'recuerdo-08.jpg' => '2026-06-09',
    'recuerdo-09.jpg' => '2026-06-23', 'recuerdo-11.jpg' => '2026-07-09',
    'recuerdo-12.jpg' => '2026-07-09', 'recuerdo-13.jpg' => '2026-07-09',
    'recuerdo-14.jpg' => '2026-07-12', 'recuerdo-16.jpg' => '2026-07-12',
    'recuerdo-17.jpg' => '2026-07-31', 'recuerdo-19.jpg' => '2026-07-31',
    'recuerdo-21.jpg' => '2026-08-04', 'recuerdo-22.jpg' => '2026-10-16',
    'recuerdo-23.jpg' => '2026-11-24', 'recuerdo-24.jpg' => '2026-12-03',
    'recuerdo-25.jpg' => '2026-12-09'
];
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>NUESTRO 2026</title>
<link rel="icon" type="image/jpeg" href="audio/piscanos-cover.jpg?v=1">
<link rel="stylesheet" href="css/style.css?v=13">
</head>
<body>
<aside class="sound-player" aria-label="Música del anuario">
<div class="player-heading"><img class="player-disc" src="audio/piscanos-cover.jpg" alt="Portada de Piscanos"><div><strong>Piscanos</strong><small>Bipoxx</small></div><button id="minimizeAudio" type="button" aria-label="Minimizar reproductor" aria-expanded="true" title="Minimizar">⌄</button></div>
<div class="player-body">
<div class="player-track"><div class="waveform" id="waveform" aria-hidden="true"></div><input id="seekAudio" type="range" min="0" max="1000" value="0" aria-label="Posición de la canción"><div class="player-times"><span id="elapsedAudio">0:00</span><span id="durationAudio">0:00</span></div></div>
<div class="player-controls"><button id="backAudio" type="button" title="Retroceder 10 segundos" aria-label="Retroceder 10 segundos">↶</button><button id="playAudio" type="button" aria-label="Reproducir">▶</button><button id="forwardAudio" type="button" title="Avanzar 10 segundos" aria-label="Avanzar 10 segundos">↷</button><button id="loopAudio" type="button" aria-label="Repetir" aria-pressed="true">↻</button><input id="volumeAudio" type="range" min="0" max="100" value="70" aria-label="Volumen"></div>
</div>
<audio id="albumAudio" preload="metadata" loop src="audio/piscanos.mp3"></audio>
</aside>
<div class="love-sky" aria-hidden="true">
<?php foreach (['♥','♡','♥','✧','♥','♡','♥','♥','♡','♥','✦','♥','♡','♥','♥','♡','♥','✧','♥','♡'] as $i => $symbol): ?>
<span style="--i:<?php echo $i; ?>"><?php echo $symbol; ?></span>
<?php endforeach; ?>
</div>
<header><a href="#portada" class="brand"><img class="brand-cover" src="audio/piscanos-cover.jpg" alt=""> NUESTRO 2026</a><nav><a href="#capitulos">Capítulos</a><a href="#carta">Carta</a><button id="edit">Editar recuerdos</button></nav></header>
<main>
<section class="cover photo-cover" id="portada"><div class="cover-copy"><p class="label">SEBASTIÁN &amp; NICOLT · 2026</p><h1>NUESTRO<br>2026</h1><p class="intro">Nicolt, este año guardo nuestros primeros recuerdos. Es el comienzo de todos los años que sueño vivir a tu lado.</p><a class="cta" href="#capitulos">Abrir el álbum ↓</a></div><figure class="photo-cover-frame"><img src="img/portada-nosotros.jpg" alt="Sebastián y Nicolt juntos"><figcaption><span>♥</span> Nosotros · 19.11.2026</figcaption></figure></section>
<div class="love-divider" aria-hidden="true"><span>✧</span> ─── ♡ ─── <span>✧</span></div>
<section id="capitulos" class="chapters"><p class="label">EL ÁLBUM · 2026</p><h2>Momentos nuestros</h2><p>Cada salida, cada risa y cada instante son páginas de nuestro primer capítulo.</p><div class="month-nav" id="months"><?php foreach ($moments as $i => $moment): if ($moment === 'Por organizar') continue; ?><button data-moment="<?php echo htmlspecialchars($moment); ?>" aria-pressed="false"><?php echo htmlspecialchars($moment); ?></button><?php endforeach; ?><button type="button" id="createCategory">+ Crear categoría</button></div><div id="entries" class="entries"></div></section>
<section id="archivo" class="chapters"><p class="label">ARCHIVO DE RECUERDOS</p><h2>Fotos y videos</h2><p>Sube un recuerdo o clasifica los que aún están pendientes.</p><button type="button" class="cta" id="uploadPhoto">Subir foto y categoría</button><div class="entries" id="pendingMedia">
<?php foreach (glob(__DIR__ . '/img/album/*') ?: [] as $index => $path): ?>
<?php $src = 'img/album/' . rawurlencode(basename($path)); $capture = $captureDates[basename($path)] ?? ''; ?>
<article class="memory" data-media="<?php echo htmlspecialchars(basename($path)); ?>" hidden>
<?php if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'mp4'): ?>
<video controls preload="metadata" src="<?php echo htmlspecialchars($src); ?>"></video>
<?php else: ?>
<img loading="lazy" src="<?php echo htmlspecialchars($src); ?>" alt="Recuerdo <?php echo $index + 1; ?>">
<?php endif; ?>
<?php $detail = $albumState['details'][basename($path)] ?? []; $displayDate = $detail['date'] ?? $capture; ?>
<small><?php echo htmlspecialchars($displayDate); ?></small><h3><?php echo htmlspecialchars(($detail['title'] ?? '') ?: 'Sin descripción'); ?></h3>
<button type="button" class="edit-detail" data-file="<?php echo htmlspecialchars(basename($path)); ?>" data-title="<?php echo htmlspecialchars($detail['title'] ?? ''); ?>" data-date="<?php echo htmlspecialchars($displayDate); ?>">Editar título y fecha</button>
<select class="assign" data-file="<?php echo htmlspecialchars(basename($path)); ?>" aria-label="Asignar momento"><?php foreach ($moments as $moment): ?><option <?php echo (($albumState['assignments'][basename($path)] ?? ($capture === '2026-07-09' ? 'Tu cumpleaños' : 'Por organizar')) === $moment) ? 'selected' : ''; ?>><?php echo htmlspecialchars($moment); ?></option><?php endforeach; ?><option value="__delete">Eliminar recuerdo</option></select>
</article>
<?php endforeach; ?>
</div></section>
<section id="carta" class="letter"><div class="letter-ornament" aria-hidden="true">❧ ♥ ❧</div><p class="label">PARA NICOLT</p><h2>Una carta para ti</h2><p id="letterText"></p><button id="editLetter">Editar carta</button></section>
<section class="chapters intimate"><p class="label">UN ESPACIO ÍNTIMO</p><h2>Un recuerdo nuestro</h2><form id="secretForm"><label>Clave<input type="password" name="key" required></label><button class="cta">Abrir</button></form><div id="secretContent" hidden><img id="secretImage" alt="Recuerdo íntimo"><p id="secretText" role="status"></p><button id="closeSecret" type="button" class="cta">Cerrar recuerdo</button></div><p id="secretError" role="alert"></p></section>
<section class="future"><div class="future-years" aria-hidden="true"><span>2026</span><i>♥</i><span>2027</span><i>♡</i><span>2028</span><i>♥</i><span>∞</span></div><p class="label">LOS AÑOS QUE NOS ESPERAN</p><h2>Y esto apenas comienza</h2><p>Mi amor, este álbum guarda lo que vivimos en 2026. Me ilusiona imaginar todos los recuerdos que todavía podemos crear juntos, las nuevas aventuras, las noches conversando y los abrazos después de un día largo.</p><p>Quiero seguir eligiéndote año tras año, celebrar nuestros logros y acompañarte mientras construimos nuestra vida. Te amo, mi vida.</p><a class="cta" href="#portada">Volver al comienzo ↑</a></section>
</main>
<footer><span aria-hidden="true">♡</span> NUESTRO 2026 · Sebastián &amp; Nicolt <span aria-hidden="true">♡</span></footer>
<dialog id="editor"><form id="memoryForm"><h2>Agregar recuerdo</h2><label>Momento<select name="moment"><?php foreach ($moments as $moment): ?><option><?php echo htmlspecialchars($moment); ?></option><?php endforeach; ?></select></label><label>Fecha<input name="date" type="date" required></label><label>Título<input name="title" required maxlength="100"></label><label>Texto<textarea name="text" required rows="4"></textarea></label><label>Foto<input name="photo" type="file" accept="image/*"></label><p id="error" role="alert"></p><div class="actions"><button type="button" id="close">Cancelar</button><button type="submit" class="cta">Guardar</button></div></form></dialog>
<dialog id="uploadEditor"><form id="uploadForm"><h2>Subir foto</h2><label>Foto<input name="photo" type="file" accept="image/jpeg,image/png,image/webp" required></label><label>Categoría<select name="moment" required><option value="">Selecciona una categoría</option><?php foreach (array_slice($moments, 0, -1) as $moment): ?><option><?php echo htmlspecialchars($moment); ?></option><?php endforeach; ?><option value="__new">+ Crear nueva categoría</option></select></label><label id="newCategoryLabel" hidden>Nombre de la nueva categoría<input id="newCategory" maxlength="80"></label><label>Título opcional<input name="title" maxlength="100"></label><label>Fecha opcional<input name="date" type="date"></label><p id="uploadError" role="alert"></p><div class="actions"><button type="button" id="closeUpload">Cancelar</button><button class="cta">Guardar foto</button></div></form></dialog>
<dialog id="letterEditor"><form id="letterForm"><h2>Editar carta</h2><label>Tu carta<textarea name="letter" rows="8" required></textarea></label><div class="actions"><button type="button" id="closeLetter">Cancelar</button><button class="cta">Guardar</button></div></form></dialog>
<dialog id="mediaViewer" aria-label="Visor del álbum"><div class="viewer-top"><span id="viewerCount"></span><button id="viewerClose" type="button" aria-label="Cerrar visor">×</button></div><div id="viewerMedia"></div><div class="viewer-nav"><button id="viewerPrev" type="button">← Anterior</button><button id="viewerNext" type="button">Siguiente →</button></div></dialog>
<dialog id="detailEditor"><form id="detailForm"><h2>Editar recuerdo</h2><label>Título<input name="title" maxlength="100"></label><label>Fecha<input name="date" type="date"></label><p id="detailError" role="alert"></p><div class="actions"><button type="button" id="closeDetail">Cancelar</button><button class="cta">Guardar cambios</button></div></form></dialog>
<dialog id="categoryEditor"><form id="categoryForm"><h2>Crear categoría</h2><label>Nombre<input name="category" maxlength="80" required></label><p id="categoryError" role="alert"></p><div class="actions"><button type="button" id="closeCategory">Cancelar</button><button class="cta">Crear</button></div></form></dialog>
<script src="js/player.js?v=2"></script>
<script src="js/app.js?v=9"></script>
<script src="js/viewer.js?v=1"></script>
</body>
</html>
