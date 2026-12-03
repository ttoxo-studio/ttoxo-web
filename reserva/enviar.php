<?php
// Recibe el formulario de reserva de HOLLOW y lo envía por email a Antonio.
// El cliente queda como Reply-To, así que basta con darle a "Responder".

$to = 'info@antoniomarin.art';
$back = '/reserva/';

// Envío de emails. Si existe el token de la Mail API de Hostinger (archivo
// mail-token.php, fuera de Git), se envía desde el buzón real de
// info@antoniomarin.art: firmado (DKIM), con copia en Enviados y sin caer en spam.
// Si no hay token o la API falla, se usa mail() como antes.
const BUZON_ID = 'AC1a3b153992ef726f975d97734d85'; // info@antoniomarin.art

function enviarEmail($para, $asunto, $texto, $nombreRemitente, $replyTo = null) {
    $tokenFile = __DIR__ . '/mail-token.php';
    $token = is_file($tokenFile) ? (include $tokenFile) : '';
    if (is_string($token) && $token !== '' && function_exists('curl_init')) {
        $cuerpo = $texto;
        if ($replyTo) {
            $cuerpo .= "\n\n(Para contestar a esta persona, escribe a: $replyTo)";
        }
        $ch = curl_init('https://api.mail.hostinger.com/api/v1/mailboxes/' . BUZON_ID . '/send');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'to' => [$para],
                'displayName' => $nombreRemitente,
                'subject' => $asunto,
                'text' => $cuerpo,
            ], JSON_UNESCAPED_UNICODE),
        ]);
        curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code >= 200 && $code < 300) {
            return true;
        }
        error_log("ttoxo reserva: Mail API devolvió $code, uso mail()");
    }
    $cab = [
        'From: ' . $nombreRemitente . ' <info@antoniomarin.art>',
        'Reply-To: ' . ($replyTo ?: 'info@antoniomarin.art'),
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    return mail($para, '=?UTF-8?B?' . base64_encode($asunto) . '?=', $texto, implode("\r\n", $cab), '-finfo@antoniomarin.art');
}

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
    'HOLLOW № 01',
    'HOLLOW № 02',
    'Díptico № 01 + № 02',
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

$asunto = 'Piden precio HOLLOW: ' . $obra . ' — ' . $nombre;
$cuerpo = "Nueva petición de precio desde ttoxo.art/reserva\n"
    . "(Ya le ha llegado un email automático con el precio y los datos de la señal.)\n\n"
    . "Obra: $obra\n"
    . "Nombre: $nombre\n"
    . "Email: $email\n"
    . "Teléfono: " . ($telefono ?: '—') . "\n"
    . "Ciudad: " . ($ciudad ?: '—') . "\n\n"
    . "Mensaje:\n" . ($mensaje ?: '—') . "\n\n"
    . "Fecha: " . date('d/m/Y H:i') . "\n"
    . "Responde a este email para escribir directamente a $nombre.\n";

$ok = enviarEmail($to, $asunto, $cuerpo, 'ttoxo.art', $nombre . ' <' . $email . '>');

// Email automático al cliente con el precio y los datos de la señal por Bizum.
// Los precios solo aparecen aquí, nunca en la web.
if ($ok) {
    $datos = [
        'HOLLOW № 01' => ['HOLLOW № 01', 'la obra', '1.400 €', '420 €', '980 €', 'Señal HOLLOW 01', 'óleo sobre lienzo, 80 × 110 cm'],
        'HOLLOW № 02' => ['HOLLOW № 02', 'la obra', '1.400 €', '420 €', '980 €', 'Señal HOLLOW 02', 'óleo y spray sobre lienzo, 80 × 110 cm'],
        'Díptico № 01 + № 02' => ['el díptico HOLLOW № 01 + № 02', 'las obras', '2.600 € (en lugar de 2.800 €)', '780 €', '1.820 €', 'Señal HOLLOW díptico', 'óleo y óleo y spray sobre lienzo, 80 × 110 cm cada una'],
    ];
    [$titulo, $lo, $precio, $senal, $resto, $concepto, $tecnica] = $datos[$obra];
    $nombrePila = explode(' ', $nombre)[0];
    $asuntoC = 'Precio y reserva: ' . $titulo;
    $cuerpoC = "Hola, $nombrePila:\n\n"
        . "Muchas gracias por tu interés en $titulo. Aquí tienes el precio y cómo reservarla.\n\n"
        . "Detalles:\n"
        . "· Obra: $titulo — $tecnica, con bastidor y enmarcada\n"
        . "· Precio: $precio\n"
        . "· Señal (30 %): $senal\n"
        . "· Resto: $resto, en efectivo el día de la entrega\n\n"
        . "Si quieres que $lo quede reservada a tu nombre, haz un Bizum con la señal:\n"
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
    enviarEmail($email, $asuntoC, $cuerpoC, 'Antonio Marín (ttoxo)');
}

header('Location: ' . $back . ($ok ? '?ok=1#caja' : '?error=1#caja'));
exit;
