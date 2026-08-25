<?php

declare(strict_types=1);

/**
 * Cargador mínimo para PHPMailer 7.1.1.
 * Permite desplegar el formulario en Hostinger sin Composer ni acceso SSH.
 */
require_once __DIR__ . '/phpmailer/phpmailer/src/Exception.php';
require_once __DIR__ . '/phpmailer/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/phpmailer/src/SMTP.php';
