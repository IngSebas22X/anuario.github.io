<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$directory = __DIR__ . '/data';
if (!is_dir($directory)) mkdir($directory, 0755, true);
$file = $directory . '/album.json';
$handle = fopen($file, 'c+');
if (!$handle || !flock($handle, LOCK_EX)) {
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo abrir el álbum.']);
    exit;
}
$state = json_decode(stream_get_contents($handle), true) ?: ['memories' => [], 'letter' => ''];
$state['assignments'] = $state['assignments'] ?? [];
$state['details'] = $state['details'] ?? [];
$defaults = ['Nuestros comienzos','Salidas juntos','La playa','Tu cumpleaños','Noches juntos','Lima','Por organizar'];
$state['categories'] = array_values(array_unique($state['categories'] ?? $defaults));
if (!in_array('Por organizar', $state['categories'], true)) $state['categories'][] = 'Por organizar';
function fail($message) {
    http_response_code(400);
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'memoryDetails') {
        $photo = $_POST['photo'] ?? '';
        $title = trim($_POST['title'] ?? '');
        $date = $_POST['date'] ?? '';
        if ($photo === '' || strlen($title) > 200 || ($date !== '' && (!($parsed = DateTime::createFromFormat('!Y-m-d', $date)) || $parsed->format('Y-m-d') !== $date))) fail('Revisa los datos.');
        $found = false;
        foreach ($state['memories'] as &$memory) {
            if (($memory['photo'] ?? '') === $photo) {
                $memory['title'] = $title;
                $memory['date'] = $date;
                $found = true;
                break;
            }
        }
        unset($memory);
        if (!$found) fail('Recuerdo inválido.');
    } elseif ($action === 'details') {
        $name = $_POST['file'] ?? '';
        $title = trim($_POST['title'] ?? '');
        $date = $_POST['date'] ?? '';
        if ($name === '' || basename($name) !== $name || !is_file(__DIR__ . '/img/album/' . $name)) fail('Recuerdo inválido.');
        if (strlen($title) > 200 || ($date !== '' && (!($parsed = DateTime::createFromFormat('!Y-m-d', $date)) || $parsed->format('Y-m-d') !== $date))) fail('Revisa el título y la fecha.');
        $state['details'][$name] = compact('title', 'date');
    } elseif ($action === 'deleteMedia') {
        $name = $_POST['file'] ?? '';
        $source = __DIR__ . '/img/album/' . $name;
        if ($name === '' || basename($name) !== $name || !is_file($source)) fail('Recuerdo inválido.');
        $trash = __DIR__ . '/data/papelera';
        if (!is_dir($trash) && !mkdir($trash, 0755, true)) fail('No se pudo abrir la papelera.');
        if (!rename($source, $trash . '/' . bin2hex(random_bytes(8)) . '-' . $name)) fail('No se pudo eliminar el recuerdo.');
        unset($state['assignments'][$name]);
    } elseif ($action === 'deleteCategory') {
        $category = $_POST['category'] ?? '';
        if ($category === 'Por organizar' || !in_array($category, $state['categories'], true)) fail('Categoría inválida.');
        $state['categories'] = array_values(array_filter($state['categories'], fn($item) => $item !== $category));
        foreach ($state['assignments'] as $file => $moment) {
            if ($moment === $category) $state['assignments'][$file] = 'Por organizar';
        }
        foreach ($state['memories'] as &$memory) {
            if (($memory['moment'] ?? '') === $category) $memory['moment'] = 'Por organizar';
        }
        unset($memory);
    } elseif ($action === 'category') {
        $category = trim($_POST['category'] ?? '');
        if ($category === '' || strlen($category) > 80 || in_array($category, $state['categories'], true)) fail('Escribe un nombre nuevo de hasta 80 caracteres.');
        $state['categories'][] = $category;
    } elseif ($action === 'secret') {
        if (!hash_equals('2403', (string)($_POST['key'] ?? ''))) fail('La clave no es correcta.');
        $intimateImage = __DIR__ . '/data/recuerdo-intimo.jpg';
        echo json_encode([
            'message' => "Mi vida, quiero guardar también este pedacito de nuestra historia. Recuerdo la ilusión, las preguntas y todo lo que sentimos cuando supimos de nuestro bebé. Para mí fue un momento lleno de emociones que todavía merecen cariño.\n\nDecidimos interrumpir el embarazo porque seguimos siendo dos estudiantes y sentíamos que aún no estábamos preparados. Fue una decisión difícil que tomamos pensando en nuestra realidad y en el futuro. Quiero que sepas que te amo, que valoro lo que vivimos y que quiero escucharte siempre que necesites hablar de ello.\n\nMe ilusiona pensar en el día en que, si los dos seguimos deseándolo y estamos listos, podamos formar nuestra familia y tener hijos sanos. Sueño con acompañarte en cada paso, cuidar de ti y construir contigo un hogar lleno de amor.\n\nGracias por compartir conmigo incluso los momentos más difíciles. Te amo, mi amor. Estoy aquí contigo.",
            'image' => is_file($intimateImage) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($intimateImage)) : ''
        ], JSON_UNESCAPED_UNICODE);
        flock($handle, LOCK_UN);
        fclose($handle);
        exit;
    } elseif ($action === 'assign') {
        $name = $_POST['file'] ?? '';
        $moment = $_POST['moment'] ?? '';
        $allowed = $state['categories'];
        if (basename($name) !== $name || !is_file(__DIR__ . '/img/album/' . $name) || !in_array($moment, $allowed, true)) fail('Momento inválido.');
        $state['assignments'][$name] = $moment;
    } elseif ($action === 'letter') {
        $letter = trim($_POST['letter'] ?? '');
        if ($letter === '') fail('Escribe una carta.');
        $state['letter'] = $letter;
    } elseif ($action === 'memory' || $action === 'upload') {
        $date = $_POST['date'] ?? '';
        $title = trim($_POST['title'] ?? '');
        $text = trim($_POST['text'] ?? '');
        $moment = $_POST['moment'] ?? 'Por organizar';
        if (!in_array($moment, $state['categories'], true)) fail('Momento inválido.');
        if ($action === 'upload') {
            if ($moment === 'Por organizar' || $date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) fail('Selecciona una categoría y revisa la fecha.');
            if (($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) fail('Selecciona una foto.');
        } else {
            $parsed = DateTime::createFromFormat('!Y-m-d', $date);
            if (!$parsed || $parsed->format('Y-m-d') !== $date || $title === '' || $text === '') fail('Completa los datos del recuerdo.');
        }
        $photo = '';
        $upload = $_FILES['photo'] ?? null;
        if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 10 * 1024 * 1024) fail('La foto debe pesar menos de 10 MB.');
            $info = @getimagesize($upload['tmp_name']);
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $extension = $extensions[$info['mime'] ?? ''] ?? '';
            if (!$extension) fail('Usa una foto JPG, PNG o WebP.');
            $folder = __DIR__ . '/img/uploads';
            if (!is_dir($folder)) mkdir($folder, 0755, true);
            $photo = 'img/uploads/' . bin2hex(random_bytes(16)) . '.' . $extension;
            if (!move_uploaded_file($upload['tmp_name'], __DIR__ . '/' . $photo)) fail('No se pudo guardar la foto.');
        }
        $state['memories'][] = compact('date', 'title', 'text', 'photo', 'moment');
    } else {
        fail('Acción desconocida.');
    }
    $json = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    rewind($handle);
    ftruncate($handle, 0);
    if (fwrite($handle, $json) === false) fail('No se pudo guardar el álbum.');
    fflush($handle);
}
flock($handle, LOCK_UN);
fclose($handle);
echo json_encode($state, JSON_UNESCAPED_UNICODE);
