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

// Email automático al cliente con los datos de la señal por Bizum.
if ($ok) {
    $datos = [
        'HOLLOW № 01 (1.400 €)' => ['HOLLOW № 01', 'la obra', '1.400 €', '420 €', '980 €', 'Señal HOLLOW 01'],
        'HOLLOW № 02 (1.400 €)' => ['HOLLOW № 02', 'la obra', '1.400 €', '420 €', '980 €', 'Señal HOLLOW 02'],
        'Díptico № 01 + № 02 (2.600 €)' => ['el díptico HOLLOW № 01 + № 02', 'las obras', '2.600 € (en lugar de 2.800 €)', '780 €', '1.820 €', 'Señal HOLLOW díptico'],
    ];
    [$titulo, $lo, $precio, $senal, $resto, $concepto] = $datos[$obra];
    $nombrePila = explode(' ', $nombre)[0];
    $asuntoC = 'Tu solicitud de reserva: ' . $titulo;
    $cuerpoC = "Hola, $nombrePila:\n\n"
        . "Muchas gracias por tu interés en $titulo. He recibido tu solicitud de reserva.\n\n"
        . "Resumen:\n"
        . "· Obra: $titulo — óleo sobre lienzo, 80 × 110 cm, con bastidor y enmarcada\n"
        . "· Precio: $precio\n"
        . "· Señal (30 %): $senal\n"
        . "· Resto: $resto, en efectivo el día de la entrega\n\n"
        . "Para que $lo quede reservada a tu nombre, haz un Bizum con la señal:\n"
        . "· Bizum al 661 726 067 (Antonio Marín)\n"
        . "· Importe: $senal\n"
        . "· Concepto: $concepto – $nombrePila\n\n"
        . "La reserva queda confirmada cuando recibo la señal; te lo confirmaré por email. "
        . "Si en 5 días no la he recibido, $lo vuelve a estar disponible. "
        . "Y si alguien hubiera pagado antes la señal de esa misma obra, te aviso y te devuelvo el Bizum.\n\n"
        . "La entrega será a partir del 22 de febrero de 2027, cuando se presenta la serie. "
        . "Puedes recogerla en el estudio o te la llevo en mano si estás en Madrid, y ese día me pagas el resto en efectivo. Si estás en otra ciudad, vemos juntos el envío y la forma de pago.\n\n"
        . "Cualquier duda, responde a este email.\n\n"
        . "Un saludo,\n"
        . "Antonio Marín (ttoxo)\n"
        . "info@antoniomarin.art · @ttoxo_studio\n"
        . "https://ttoxo.art\n";
    $cabC = [
        'From: Antonio Marín (ttoxo) <' . $to . '>',
        'Reply-To: ' . $to,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    mail($email, '=?UTF-8?B?' . base64_encode($asuntoC) . '?=', $cuerpoC, implode("\r\n", $cabC), '-f' . $to);
}

header('Location: ' . $back . ($ok ? '?ok=1#caja' : '?error=1#caja'));
exit;
