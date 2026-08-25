<?php

declare(strict_types=1);

/**
 * Copia este archivo como private/email.php y completa únicamente los valores
 * marcados con COMPLETAR_EN_HOSTINGER. Nunca pongas estas credenciales en JS.
 */
return [
    'smtp' => [
        'host' => 'smtp.hostinger.com',
        'port' => 465,
        // Usa "ssl" con el puerto 465 o "tls" con el puerto 587.
        'encryption' => 'ssl',
        'username' => 'COMPLETAR_EN_HOSTINGER@tu-dominio.com',
        'password' => 'COMPLETAR_EN_HOSTINGER_CONTRASENA',
    ],

    'mail' => [
        // En Hostinger conviene que from_email sea igual a smtp.username.
        'from_email' => 'COMPLETAR_EN_HOSTINGER@tu-dominio.com',
        'from_name' => 'Elevate',

        // A este correo llegará cada registro con todos los datos del formulario.
        'admin_email' => 'COMPLETAR_EN_HOSTINGER_CORREO_DESTINO@tu-dominio.com',
        'admin_name' => 'Equipo Elevate',

        // Cuando el usuario responda al correo automático, llegará aquí.
        'reply_email' => 'COMPLETAR_EN_HOSTINGER_CORREO_RESPUESTAS@tu-dominio.com',
        'reply_name' => 'Asesoría Elevate',

        'admin_subject' => 'Nuevo registro desde la landing de Elevate',
        'user_subject' => 'Recibimos tus datos | Elevate',

        // Estos datos aparecen en el correo personalizado que recibe el usuario.
        // contact_email y contact_phone pueden quedar vacíos si no deseas mostrarlos.
        'contact_email' => 'COMPLETAR_EN_HOSTINGER_CORREO_CONTACTO@tu-dominio.com',
        'contact_phone' => 'COMPLETAR_EN_HOSTINGER_TELEFONO',
        // Déjalo vacío si no deseas mostrar un botón de WhatsApp.
        'whatsapp_url' => 'https://wa.me/57COMPLETAR_EN_HOSTINGER_NUMERO',
    ],

    'app' => [
        'timezone' => 'America/Bogota',
        // Máximo de envíos admitidos por una misma IP dentro de la ventana.
        'rate_limit_max' => 5,
        'rate_limit_window_seconds' => 900,
    ],
];
