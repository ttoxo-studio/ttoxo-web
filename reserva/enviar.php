<?php
// Recibe el formulario de reserva de HOLLOW y lo envía por email a Antonio.
// El cliente queda como Reply-To, así que basta con darle a "Responder".

$to = 'info@antoniomarin.art';
$back = '/reserva/';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $back);
    exit;
}

// Trampa para bots: si el campo oculto viene relleno, fingimos éxito y no enviamos nada.
if (!empty($_POST['web'])) {
    header('Location: ' . $back . '?ok=1');
    exit;
}

function campo($k, $max) {
    $v = isset($_POST[$k]) ? trim((string) $_POST[$k]) : '';
    $v = str_replace(["\r", "\0"], '', $v);
    return mb_substr($v, 0, $max);
}

$obras = [
    'HOLLOW № 01 (1.400 €)',
    'HOLLOW № 02 (1.400 €)',
    'Díptico № 01 + № 02 (2.600 €)',
];

$obra = campo('obra', 80);
$nombre = str_replace("\n", ' ', campo('nombre', 120));
$email = str_replace("\n", '', campo('email', 160));
$telefono = str_replace("\n", ' ', campo('telefono', 40));
$ciudad = str_replace("\n", ' ', campo('ciudad', 80));
$mensaje = campo('mensaje', 2000);
$acepto = campo('acepto', 5);

if (!in_array($obra, $obras, true) || $nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $acepto !== 'si') {
    header('Location: ' . $back . '?error=1#caja');
    exit;
}

$asunto = 'Nueva reserva HOLLOW: ' . $obra . ' — ' . $nombre;
$cuerpo = "Nueva reserva desde ttoxo.art/reserva\n\n"
    . "Obra: $obra\n"
    . "Nombre: $nombre\n"
    . "Email: $email\n"
    . "Teléfono: " . ($telefono ?: '—') . "\n"
    . "Ciudad: " . ($ciudad ?: '—') . "\n\n"
    . "Mensaje:\n" . ($mensaje ?: '—') . "\n\n"
    . "Fecha: " . date('d/m/Y H:i') . "\n"
    . "Responde a este email para escribir directamente a $nombre.\n";

$cabeceras = [
    'From: ttoxo.art <' . $to . '>',
    'Reply-To: ' . $nombre . ' <' . $email . '>',
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
];

$ok = mail(
    $to,
    '=?UTF-8?B?' . base64_encode($asunto) . '?=',
    $cuerpo,
    implode("\r\n", $cabeceras),
    '-f' . $to
);

header('Location: ' . $back . ($ok ? '?ok=1#caja' : '?error=1#caja'));
exit;
