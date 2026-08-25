# Configuración del formulario de correo en Hostinger

El formulario envía dos mensajes mediante SMTP autenticado:

1. Un correo al administrador con todos los datos del registro.
2. Una confirmación personalizada a la persona que completó el formulario.

Las credenciales nunca se envían al navegador ni se guardan en `script.js`.

## 1. Crear el correo emisor

En hPanel, crea una cuenta como `formularios@tu-dominio.com` y conserva su contraseña. Revisa en **Correos → Administrar → Conectar aplicaciones y dispositivos** que los datos SMTP sean:

- Servidor: `smtp.hostinger.com`
- Puerto: `465`
- Encriptación: `SSL`
- Usuario: la dirección de correo completa

También puedes usar puerto `587` con `TLS`.

## 2. Subir PHPMailer incluido

PHPMailer 7.1.1 ya está incluido en el proyecto, por lo que no necesitas terminal ni Composer. Al subir el sitio mediante el Administrador de archivos, asegúrate de incluir completa esta estructura:

```text
public_html/
└── vendor/
    ├── autoload.php
    └── phpmailer/
        └── phpmailer/
            ├── LICENSE
            └── src/
                ├── Exception.php
                ├── PHPMailer.php
                └── SMTP.php
```

`send-email.php` cargará esos archivos automáticamente. `composer.json` se conserva solamente como alternativa para futuras actualizaciones realizadas con Composer.

## 3. Completar los datos privados

Edita `private/email.php` en el servidor y reemplaza **todos** los textos que comienzan por `COMPLETAR_EN_HOSTINGER`.

Los campos principales son:

- `smtp.username`: correo emisor creado en Hostinger.
- `smtp.password`: contraseña del correo emisor.
- `mail.from_email`: el mismo correo emisor.
- `mail.admin_email`: correo que recibirá los datos de cada lead.
- `mail.reply_email`: correo al que llegarán las respuestas de los usuarios.
- `mail.contact_email`, `mail.contact_phone` y `mail.whatsapp_url`: datos visibles en la respuesta personalizada; pueden quedar vacíos si no deseas mostrarlos.

La carpeta `private/` tiene un `.htaccess` que impide el acceso desde la web. `private/email.php` también está excluido de Git para no publicar las credenciales.

## 4. Verificar el dominio y probar

Comprueba en hPanel que el dominio tenga correctamente configurados MX, SPF y DKIM. Después completa el formulario con un correo real y verifica:

- Que el administrador reciba la ficha completa.
- Que el usuario reciba la confirmación personalizada.
- Que al responder la confirmación se use `mail.reply_email`.
- Las carpetas de spam en la primera prueba.

El endpoint aplica validación en el servidor, un campo honeypot y un límite inicial de 5 envíos por IP cada 15 minutos. Puedes ajustar esos dos valores en `private/email.php`.
