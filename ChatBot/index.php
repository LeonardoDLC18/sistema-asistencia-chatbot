<?php

date_default_timezone_set('America/Lima');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/enviar_whatsapp.php';
require_once __DIR__ . '/funciones_chatbot.php';
require_once __DIR__ . '/../ConsultasSQL/conexion.php';

$responderAutomaticamente = true;

$body = file_get_contents("php://input");

file_put_contents(
    WHATSAPP_WEBHOOK_LOG,
    "FECHA: " . date("Y-m-d H:i:s") . PHP_EOL .
    "METODO: " . ($_SERVER['REQUEST_METHOD'] ?? '') . PHP_EOL .
    "GET: " . json_encode($_GET, JSON_UNESCAPED_UNICODE) . PHP_EOL .
    "BODY: " . $body . PHP_EOL .
    "RUTA: " . __DIR__ . PHP_EOL .
    "-----------------------------" . PHP_EOL,
    FILE_APPEND
);

if (isset($_GET['test'])) {
    echo "OK: ChatBot activo.";
    exit;
}

/*
|--------------------------------------------------------------------------
| VERIFICACIÓN DEL WEBHOOK
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $hubVerifyToken = $_GET['hub_verify_token'] ?? $_GET['hub.verify_token'] ?? null;
    $hubChallenge = $_GET['hub_challenge'] ?? $_GET['hub.challenge'] ?? null;

    if ($hubVerifyToken === VERIFY_TOKEN && $hubChallenge !== null) {
        http_response_code(200);
        echo $hubChallenge;
        exit;
    }

    http_response_code(200);
    echo "GET recibido";
    exit;
}

/*
|--------------------------------------------------------------------------
| RECEPCIÓN POST
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode($body, true);

    if (!$data) {
        guardarWebhookLog($conexion, 'POST', 'json_invalido', '', $body);

        http_response_code(200);
        echo "JSON_INVALIDO";
        exit;
    }

    $value = $data['entry'][0]['changes'][0]['value'] ?? null;
    $phoneNumberId = $value['metadata']['phone_number_id'] ?? '';

    guardarWebhookLog($conexion, 'POST', 'webhook', $phoneNumberId, $body);

    if (!$value) {
        http_response_code(200);
        echo "EVENT_RECEIVED";
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS: sent, delivered, read, failed
    |--------------------------------------------------------------------------
    */

    if (isset($value['statuses'][0])) {
        guardarEstadoMensaje($conexion, $value['statuses'][0], $body);

        http_response_code(200);
        echo "EVENT_RECEIVED";
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | MENSAJE ENTRANTE
    |--------------------------------------------------------------------------
    */

    $mensajeData = $value['messages'][0] ?? null;

    if (!$mensajeData) {
        http_response_code(200);
        echo "EVENT_RECEIVED";
        exit;
    }

    $nombreCliente = $value['contacts'][0]['profile']['name'] ?? '';
    $telefonoCliente = normalizarTelefonoWhatsApp($mensajeData['from'] ?? '');
    $idMensaje = $mensajeData['id'] ?? '';
    $timestamp = $mensajeData['timestamp'] ?? '';
    $tipoMensaje = $mensajeData['type'] ?? 'otro';
    $telefonoBot = normalizarTelefonoWhatsApp($value['metadata']['display_phone_number'] ?? '');

    $fechaWhatsapp = null;

    if ($timestamp !== '') {
        $fechaWhatsapp = date('Y-m-d H:i:s', intval($timestamp));
    }

    if ($tipoMensaje === 'text') {
        $mensajeTexto = $mensajeData['text']['body'] ?? '';
    } else {
        $mensajeTexto = '[Mensaje no textual: ' . $tipoMensaje . ']';
    }

    $respuestaGenerada = generarRespuestaChatbot(
        $conexion,
        $telefonoCliente,
        $mensajeTexto,
        $nombreCliente
    );

    $idApoderado = $respuestaGenerada['id_Apoderado'];
    $intencion = $respuestaGenerada['intencion'];
    $respuestaBot = $respuestaGenerada['respuesta'];

    $idConversacion = obtenerOCrearConversacion(
        $conexion,
        $telefonoCliente,
        $nombreCliente,
        $idApoderado
    );

    $idMensajeEntrante = guardarMensajeChatbot(
        $conexion,
        $idConversacion,
        $idApoderado,
        null,
        'entrante',
        $idMensaje,
        $telefonoCliente,
        $telefonoBot,
        $tipoMensaje,
        $mensajeTexto,
        $intencion,
        $body,
        'recibido',
        $fechaWhatsapp
    );

    if ($responderAutomaticamente && $telefonoCliente !== '') {
        $resultadoEnvio = enviarMensajeWhatsApp($telefonoCliente, $respuestaBot);

        registrarEnvioChatbot(
            $conexion,
            $idMensajeEntrante,
            $idApoderado,
            null,
            $telefonoCliente,
            'text',
            $respuestaBot,
            $resultadoEnvio
        );

        $wamidSalida = null;

        if (isset($resultadoEnvio['respuesta']['messages'][0]['id'])) {
            $wamidSalida = $resultadoEnvio['respuesta']['messages'][0]['id'];
        }

        guardarMensajeChatbot(
            $conexion,
            $idConversacion,
            $idApoderado,
            null,
            'saliente',
            $wamidSalida,
            $telefonoBot,
            $telefonoCliente,
            'text',
            $respuestaBot,
            $intencion,
            json_encode($resultadoEnvio, JSON_UNESCAPED_UNICODE),
            $resultadoEnvio['ok'] ? 'enviado' : 'fallido',
            date('Y-m-d H:i:s')
        );
    }

    http_response_code(200);
    echo "EVENT_RECEIVED";
    exit;
}

http_response_code(200);
echo "OK";