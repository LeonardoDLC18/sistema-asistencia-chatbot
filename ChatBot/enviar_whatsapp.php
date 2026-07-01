<?php

require_once __DIR__ . '/config.php';

/*
|--------------------------------------------------------------------------
| ENVIAR MENSAJE DE TEXTO
|--------------------------------------------------------------------------
*/

function enviarMensajeWhatsApp($telefonoDestino, $mensaje)
{
    $url = "https://graph.facebook.com/" . WHATSAPP_API_VERSION . "/" . WHATSAPP_PHONE_NUMBER_ID . "/messages";

    $data = [
        "messaging_product" => "whatsapp",
        "to" => $telefonoDestino,
        "type" => "text",
        "text" => [
            "body" => $mensaje
        ]
    ];

    return ejecutarEnvioWhatsApp($url, $data, $telefonoDestino, $mensaje, 'text');
}

/*
|--------------------------------------------------------------------------
| ENVIAR PLANTILLA SIMPLE
|--------------------------------------------------------------------------
*/

function enviarTemplateWhatsApp($telefonoDestino, $templateName, $languageCode = 'es')
{
    $url = "https://graph.facebook.com/" . WHATSAPP_API_VERSION . "/" . WHATSAPP_PHONE_NUMBER_ID . "/messages";

    $data = [
        "messaging_product" => "whatsapp",
        "to" => $telefonoDestino,
        "type" => "template",
        "template" => [
            "name" => $templateName,
            "language" => [
                "code" => $languageCode
            ]
        ]
    ];

    return ejecutarEnvioWhatsApp($url, $data, $telefonoDestino, $templateName, 'template');
}

/*
|--------------------------------------------------------------------------
| ENVIAR PLANTILLA CON VARIABLES
|--------------------------------------------------------------------------
| Ejemplo:
| enviarTemplateWhatsAppParametros(
|   '51902788276',
|   'aviso_inasistencia',
|   ['Juan Pérez', 'Luna Ancon', 'inasistencia', '27/05/2026', '4° Inicial U'],
|   'es'
| );
|--------------------------------------------------------------------------
*/

function enviarTemplateWhatsAppParametros($telefonoDestino, $templateName, $parametros = [], $languageCode = 'es')
{
    $url = "https://graph.facebook.com/" . WHATSAPP_API_VERSION . "/" . WHATSAPP_PHONE_NUMBER_ID . "/messages";

    $bodyParameters = [];

    foreach ($parametros as $parametro) {
        $bodyParameters[] = [
            "type" => "text",
            "text" => (string) $parametro
        ];
    }

    $data = [
        "messaging_product" => "whatsapp",
        "to" => $telefonoDestino,
        "type" => "template",
        "template" => [
            "name" => $templateName,
            "language" => [
                "code" => $languageCode
            ],
            "components" => [
                [
                    "type" => "body",
                    "parameters" => $bodyParameters
                ]
            ]
        ]
    ];

    return ejecutarEnvioWhatsApp($url, $data, $telefonoDestino, $templateName, 'template');
}

/*
|--------------------------------------------------------------------------
| EJECUTAR PETICIÓN A META
|--------------------------------------------------------------------------
*/

function ejecutarEnvioWhatsApp($url, $data, $telefonoDestino, $contenidoEnviado, $tipoEnvio)
{
    $ch = curl_init($url);

    if ($ch === false) {
        return [
            "ok" => false,
            "http_code" => 0,
            "respuesta" => null,
            "respuesta_raw" => null,
            "error_curl" => "No se pudo inicializar cURL"
        ];
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . WHATSAPP_TOKEN,
        "Content-Type: application/json"
    ]);

    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 20);
    curl_setopt($ch, CURLOPT_TIMEOUT, 40);
    curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
    curl_setopt($ch, CURLOPT_USERAGENT, 'NivelA-WhatsAppBot/1.0');

    if (defined('CURL_VERIFICAR_SSL') && CURL_VERIFICAR_SSL === false) {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    } else {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    }

    $respuesta = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $errorCurl = curl_error($ch);
    $infoCurl = curl_getinfo($ch);

    curl_close($ch);

    $respuestaArray = json_decode($respuesta, true);
    $ok = ($httpCode >= 200 && $httpCode < 300);

    $log =
        "FECHA: " . date("Y-m-d H:i:s") . PHP_EOL .
        "TIPO ENVIO: " . $tipoEnvio . PHP_EOL .
        "TELEFONO DESTINO: " . $telefonoDestino . PHP_EOL .
        "CONTENIDO: " . $contenidoEnviado . PHP_EOL .
        "HTTP CODE: " . $httpCode . PHP_EOL .
        "OK: " . ($ok ? 'SI' : 'NO') . PHP_EOL .
        "RESPUESTA META: " . $respuesta . PHP_EOL .
        "ERROR CURL: " . $errorCurl . PHP_EOL .
        "PRIMARY IP: " . ($infoCurl['primary_ip'] ?? '') . PHP_EOL .
        "TOTAL TIME: " . ($infoCurl['total_time'] ?? '') . PHP_EOL .
        "-----------------------------" . PHP_EOL;

    file_put_contents(WHATSAPP_LOG, $log, FILE_APPEND);

    return [
        "ok" => $ok,
        "http_code" => $httpCode,
        "respuesta" => $respuestaArray,
        "respuesta_raw" => $respuesta,
        "error_curl" => $errorCurl
    ];
}