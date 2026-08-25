<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

function respond(int $status, bool $success, string $message, array $extra = []): never
{
    http_response_code($status);
    echo json_encode(
        array_merge(['success' => $success, 'message' => $message], $extra),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

function cleanText(mixed $value, int $maxLength): string
{
    if (!is_string($value)) {
        return '';
    }

    $value = trim(preg_replace('/[\r\n\t]+/u', ' ', $value) ?? '');
    return function_exists('mb_substr')
        ? mb_substr($value, 0, $maxLength, 'UTF-8')
        : substr($value, 0, $maxLength);
}

function html(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function hasPlaceholder(mixed $value): bool
{
    return is_string($value) && str_contains($value, 'COMPLETAR_EN_HOSTINGER');
}

function configurationHasPlaceholder(mixed $value): bool
{
    if (hasPlaceholder($value)) {
        return true;
    }

    if (is_array($value)) {
        foreach ($value as $item) {
            if (configurationHasPlaceholder($item)) {
                return true;
            }
        }
    }

    return false;
}

function allowRequest(string $ip, int $maximum, int $windowSeconds): bool
{
    if ($maximum < 1 || $windowSeconds < 1) {
        return true;
    }

    $path = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR
        . 'elevate-form-'
        . hash('sha256', $ip)
        . '.json';
    $handle = @fopen($path, 'c+');

    // Si el hosting no permite escribir en temporales, no bloqueamos un lead real.
    if ($handle === false || !flock($handle, LOCK_EX)) {
        if (is_resource($handle)) {
            fclose($handle);
        }
        return true;
    }

    $raw = stream_get_contents($handle);
    $stored = json_decode($raw ?: '[]', true);
    $timestamps = is_array($stored) ? $stored : [];
    $now = time();
    $timestamps = array_values(array_filter(
        $timestamps,
        static fn (mixed $timestamp): bool => is_int($timestamp) && $timestamp > ($now - $windowSeconds)
    ));

    $allowed = count($timestamps) < $maximum;
    if ($allowed) {
        $timestamps[] = $now;
        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, json_encode($timestamps));
        fflush($handle);
    }

    flock($handle, LOCK_UN);
    fclose($handle);
    return $allowed;
}

function newMailer(array $config): PHPMailer
{
    $mailer = new PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = (string) $config['smtp']['host'];
    $mailer->Port = (int) $config['smtp']['port'];
    $mailer->SMTPAuth = true;
    $mailer->Username = (string) $config['smtp']['username'];
    $mailer->Password = (string) $config['smtp']['password'];
    $mailer->SMTPSecure = $config['smtp']['encryption'] === 'tls'
        ? PHPMailer::ENCRYPTION_STARTTLS
        : PHPMailer::ENCRYPTION_SMTPS;
    $mailer->CharSet = PHPMailer::CHARSET_UTF8;
    $mailer->Encoding = 'base64';
    $mailer->Timeout = 18;
    $mailer->setFrom((string) $config['mail']['from_email'], (string) $config['mail']['from_name']);
    return $mailer;
}

function emailShell(string $preheader, string $content): string
{
    return '<!doctype html><html lang="es"><head><meta charset="UTF-8"></head>'
        . '<body style="margin:0;padding:0;background:#f1f6f6;font-family:Arial,Helvetica,sans-serif;color:#555757">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0">' . html($preheader) . '</div>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f1f6f6;padding:28px 12px">'
        . '<tr><td align="center"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:620px;background:#ffffff;border-radius:18px;overflow:hidden">'
        . '<tr><td style="padding:25px 32px;background:#4f5150;color:#ffffff;font-size:36px;font-weight:700;letter-spacing:-1px">elevate</td></tr>'
        . '<tr><td style="padding:32px">' . $content . '</td></tr>'
        . '<tr><td style="padding:18px 32px;background:#72cbd0;color:#ffffff;font-size:12px;text-align:center">Elevate · Formación aplicada en medicina estética</td></tr>'
        . '</table></td></tr></table></body></html>';
}

function adminEmailBody(array $lead, string $submittedAt): string
{
    $rows = [
        'Nombre' => $lead['full_name'],
        'Correo' => $lead['email'],
        'Teléfono' => $lead['phone'],
        'Programa de interés' => $lead['program'],
        'Sede de preferencia' => $lead['location'],
        'Fecha de envío' => $submittedAt,
    ];
    $table = '';

    foreach ($rows as $label => $value) {
        $table .= '<tr><td style="padding:10px 12px;border-bottom:1px solid #e6eeee;font-weight:700;vertical-align:top">'
            . html($label)
            . '</td><td style="padding:10px 12px;border-bottom:1px solid #e6eeee">'
            . html($value)
            . '</td></tr>';
    }

    $content = '<h1 style="margin:0 0 12px;color:#52bec5;font-size:25px">Nuevo registro de asesoría</h1>'
        . '<p style="margin:0 0 22px;line-height:1.55">Una persona completó el formulario de la landing. Puedes responder directamente a este mensaje para escribirle.</p>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #e6eeee;border-radius:10px;border-collapse:separate;overflow:hidden">'
        . $table
        . '</table>';

    return emailShell('Nuevo registro: ' . $lead['full_name'], $content);
}

function userEmailBody(array $lead, array $mailConfig): string
{
    $contactParts = [];
    if ($mailConfig['contact_email'] !== '') {
        $contactParts[] = html($mailConfig['contact_email']);
    }
    if ($mailConfig['contact_phone'] !== '') {
        $contactParts[] = html($mailConfig['contact_phone']);
    }

    $contactLine = $contactParts === []
        ? ''
        : '<p style="margin:20px 0 0;line-height:1.55"><strong>También puedes contactarnos:</strong><br>'
            . implode(' · ', $contactParts)
            . '</p>';
    $whatsappButton = $mailConfig['whatsapp_url'] === ''
        ? ''
        : '<p style="margin:25px 0 5px"><a href="' . html($mailConfig['whatsapp_url']) . '" style="display:inline-block;padding:13px 22px;border-radius:9px;background:#72cbd0;color:#ffffff;text-decoration:none;font-weight:700">Hablar con un asesor</a></p>';

    $content = '<h1 style="margin:0 0 12px;color:#52bec5;font-size:25px">¡Hola, ' . html($lead['first_name']) . '!</h1>'
        . '<p style="margin:0 0 16px;line-height:1.6">Recibimos correctamente tus datos. Nuestro equipo revisará tu solicitud y se pondrá en contacto contigo para orientarte en el proceso.</p>'
        . '<div style="margin:22px 0;padding:18px 20px;border-radius:12px;background:#edf8f8">'
        . '<p style="margin:0 0 7px"><strong>Programa:</strong> ' . html($lead['program']) . '</p>'
        . '<p style="margin:0"><strong>Sede de preferencia:</strong> ' . html($lead['location']) . '</p>'
        . '</div>'
        . '<p style="margin:0;line-height:1.6">Gracias por confiar en Elevate para fortalecer tu formación en estética.</p>'
        . $contactLine
        . $whatsappButton;

    return emailShell('Recibimos tus datos, ' . $lead['first_name'], $content);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, false, 'Método no permitido.');
}

$payload = $_POST;
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (str_contains(strtolower($contentType), 'application/json')) {
    $decoded = json_decode((string) file_get_contents('php://input'), true);
    $payload = is_array($decoded) ? $decoded : [];
}

// Honeypot: los visitantes reales nunca ven ni completan este campo.
if (cleanText($payload['website'] ?? '', 120) !== '') {
    respond(200, true, '¡Gracias! Recibimos tus datos correctamente.');
}

$firstName = cleanText($payload['nombre'] ?? '', 80);
$lastName = cleanText($payload['apellido'] ?? '', 80);
$email = strtolower(cleanText($payload['correo'] ?? '', 160));
$phone = cleanText($payload['telefono'] ?? '', 30);
$phoneDigits = preg_replace('/\D+/', '', $phone) ?? '';
$programKey = cleanText($payload['programa'] ?? '', 50);
$locationKey = cleanText($payload['sede'] ?? '', 50);

$programs = [
    'dermocosmetica' => 'Dermocosmética aplicada',
    'estetica-integral' => 'Estética integral',
];
$locations = [
    'bogota' => 'Bogotá',
    'medellin' => 'Medellín',
    'cali' => 'Cali',
];

$errors = [];
if ($firstName === '') {
    $errors['nombre'] = 'El nombre es obligatorio.';
}
if ($lastName === '') {
    $errors['apellido'] = 'El apellido es obligatorio.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['correo'] = 'Ingresa un correo electrónico válido.';
}
if (
    !preg_match('/^[0-9+() .-]{7,30}$/', $phone)
    || strlen($phoneDigits) < 7
    || strlen($phoneDigits) > 15
) {
    $errors['telefono'] = 'Ingresa un número de contacto válido.';
}
if (!isset($programs[$programKey])) {
    $errors['programa'] = 'Selecciona un programa válido.';
}
if (!isset($locations[$locationKey])) {
    $errors['sede'] = 'Selecciona una sede válida.';
}

if ($errors !== []) {
    respond(422, false, reset($errors), ['errors' => $errors]);
}

$configPath = __DIR__ . '/private/email.php';
$autoloadPath = __DIR__ . '/vendor/autoload.php';

if (!is_file($configPath)) {
    respond(503, false, 'El correo del sitio todavía no está configurado.');
}

$config = require $configPath;
if (!is_array($config) || !isset($config['smtp'], $config['mail'], $config['app'])) {
    respond(503, false, 'La configuración del correo no es válida.');
}

$requiredConfig = [
    $config['smtp']['host'] ?? '',
    $config['smtp']['username'] ?? '',
    $config['smtp']['password'] ?? '',
    $config['mail']['from_email'] ?? '',
    $config['mail']['admin_email'] ?? '',
    $config['mail']['reply_email'] ?? '',
];
if (
    configurationHasPlaceholder($config['smtp'])
    || configurationHasPlaceholder($config['mail'])
    || in_array('', $requiredConfig, true)
) {
    respond(503, false, 'Completa los datos SMTP y los correos en private/email.php.');
}

foreach (['from_email', 'admin_email', 'reply_email', 'contact_email'] as $emailKey) {
    $configuredEmail = (string) ($config['mail'][$emailKey] ?? '');
    if ($configuredEmail !== '' && !filter_var($configuredEmail, FILTER_VALIDATE_EMAIL)) {
        respond(503, false, 'Hay una dirección inválida en private/email.php: ' . $emailKey . '.');
    }
}

if (!in_array($config['smtp']['encryption'] ?? '', ['ssl', 'tls'], true)) {
    respond(503, false, 'La encriptación SMTP debe ser ssl o tls.');
}

$smtpPort = (int) ($config['smtp']['port'] ?? 0);
if (!in_array($smtpPort, [465, 587], true)) {
    respond(503, false, 'El puerto SMTP debe ser 465 para SSL o 587 para TLS.');
}

$whatsappUrl = (string) ($config['mail']['whatsapp_url'] ?? '');
if ($whatsappUrl !== '' && !filter_var($whatsappUrl, FILTER_VALIDATE_URL)) {
    respond(503, false, 'La URL de WhatsApp en private/email.php no es válida.');
}

if (!is_file($autoloadPath)) {
    respond(503, false, 'Falta la carpeta vendor de PHPMailer. Vuelve a subirla completa al servidor.');
}
require $autoloadPath;

$ip = cleanText($_SERVER['REMOTE_ADDR'] ?? 'desconocida', 64);
$maximum = (int) ($config['app']['rate_limit_max'] ?? 5);
$window = (int) ($config['app']['rate_limit_window_seconds'] ?? 900);
if (!allowRequest($ip, $maximum, $window)) {
    respond(429, false, 'Has realizado varios envíos. Espera unos minutos antes de intentarlo nuevamente.');
}

$timezoneName = (string) ($config['app']['timezone'] ?? 'America/Bogota');
try {
    $timezone = new DateTimeZone($timezoneName);
} catch (Throwable) {
    $timezone = new DateTimeZone('America/Bogota');
}
$submittedAt = (new DateTimeImmutable('now', $timezone))->format('d/m/Y H:i:s');
$fullName = trim($firstName . ' ' . $lastName);
$formattedPhone = str_starts_with($phoneDigits, '57')
    ? '+' . $phoneDigits
    : '+57 ' . $phoneDigits;
$lead = [
    'first_name' => $firstName,
    'full_name' => $fullName,
    'email' => $email,
    'phone' => $formattedPhone,
    'program' => $programs[$programKey],
    'location' => $locations[$locationKey],
];

$adminDelivered = false;

try {
    $mailer = newMailer($config);
    $mailer->addAddress((string) $config['mail']['admin_email'], (string) $config['mail']['admin_name']);
    $mailer->addReplyTo($email, $fullName);
    $mailer->isHTML(true);
    $mailer->Subject = (string) $config['mail']['admin_subject'];
    $mailer->Body = adminEmailBody($lead, $submittedAt);
    $mailer->AltBody = "Nuevo registro de asesoría\n\nNombre: {$fullName}\nCorreo: {$email}\nTeléfono: {$lead['phone']}\nPrograma: {$lead['program']}\nSede: {$lead['location']}\nFecha: {$submittedAt}";
    $mailer->send();
    $adminDelivered = true;

    $mailer = newMailer($config);
    $mailer->addAddress($email, $fullName);
    $mailer->addReplyTo((string) $config['mail']['reply_email'], (string) $config['mail']['reply_name']);
    $mailer->isHTML(true);
    $mailer->Subject = (string) $config['mail']['user_subject'];
    $mailer->Body = userEmailBody($lead, $config['mail']);
    $mailer->AltBody = "Hola {$firstName}, recibimos correctamente tus datos. Programa: {$lead['program']}. Sede de preferencia: {$lead['location']}. Nuestro equipo se pondrá en contacto contigo.";
    $mailer->send();

    respond(200, true, '¡Gracias! Recibimos tus datos y te enviamos una confirmación.');
} catch (MailerException $exception) {
    error_log('[Elevate formulario] Error SMTP: ' . $exception->getMessage());

    if ($adminDelivered) {
        // El lead no se pierde aunque la respuesta automática falle temporalmente.
        respond(200, true, '¡Gracias! Recibimos tus datos correctamente.');
    }

    respond(502, false, 'No pudimos enviar tus datos en este momento. Inténtalo nuevamente en unos minutos.');
} catch (Throwable $exception) {
    error_log('[Elevate formulario] Error inesperado: ' . $exception->getMessage());
    respond(500, false, 'Ocurrió un error inesperado. Inténtalo nuevamente.');
}
