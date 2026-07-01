<?php


//CONFIGURACIÓN GENERAL DEL WEBHOOK
define('VERIFY_TOKEN', 'ProyectoUPN');

// CONFIGURACIÓN DE WHATSAPP CLOUD API
define('WHATSAPP_TOKEN', 'EAALkIMDObZC0BRkKd4DYAPrebAHpJfBa019uVGZBjAOMRHelQbR9rbNJo7RroXi3GllxZBjKa5Rb82987qmuZAfhNDpYJMmlOSVZAYSZC8UjElIwtO1zfuNmRcgGIeNnGEMCNZCBwN6hZCZCVcnnoq7HEtMsFH3UFaIG0ZAUr0ynV2KTKDZCDN1CQ9J0EDg8ha4YcnUQNMCnmsQbRTiAWcYfR9ImmmJxFtcayDKhOm9N8rS2LrNnARZCOieZBRXMwoLtvZCSZA2mClTlFwypjJ98A6bTLCWBwuIWXaBuvpXciMofgZDZD');
define('WHATSAPP_PHONE_NUMBER_ID', '1199055176614455');
define('WHATSAPP_API_VERSION', 'v25.0');

/*
|--------------------------------------------------------------------------
| LOGS
|--------------------------------------------------------------------------
*/

define('WHATSAPP_LOG', __DIR__ . '/log_envios_whatsapp.txt');
define('WHATSAPP_WEBHOOK_LOG', __DIR__ . '/registro_total_meta.txt');
define('WHATSAPP_ERROR_LOG', __DIR__ . '/errores_whatsapp.txt');

//SSL
define('CURL_VERIFICAR_SSL', false);

/*
|--------------------------------------------------------------------------
| NOTIFICACIÓN DE INASISTENCIA
|--------------------------------------------------------------------------
| false = mensaje normal de texto.
| true = plantilla aprobada por Meta.
|--------------------------------------------------------------------------
*/

define('USAR_TEMPLATE_INASISTENCIA', false);
define('WHATSAPP_TEMPLATE_INASISTENCIA', 'aviso_inasistencia');
define('WHATSAPP_TEMPLATE_LANGUAGE', 'es');
