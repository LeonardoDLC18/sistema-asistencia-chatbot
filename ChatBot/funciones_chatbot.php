<?php

/*
|--------------------------------------------------------------------------
| NORMALIZAR TELÉFONO
|--------------------------------------------------------------------------
*/

function normalizarTelefonoWhatsApp($telefono)
{
    $numero = preg_replace('/\D+/', '', (string) $telefono);

    if ($numero === '') {
        return '';
    }

    if (strlen($numero) === 9 && substr($numero, 0, 1) === '9') {
        return '51' . $numero;
    }

    return $numero;
}

/*
|--------------------------------------------------------------------------
| NORMALIZAR TEXTO
|--------------------------------------------------------------------------
*/

function normalizarTextoBot($texto)
{
    $texto = mb_strtolower(trim((string) $texto), 'UTF-8');

    $buscar = ['á', 'é', 'í', 'ó', 'ú', 'ñ'];
    $reemplazar = ['a', 'e', 'i', 'o', 'u', 'n'];

    return str_replace($buscar, $reemplazar, $texto);
}

/*
|--------------------------------------------------------------------------
| GUARDAR WEBHOOK COMPLETO
|--------------------------------------------------------------------------
*/

function guardarWebhookLog($conexion, $metodo, $evento, $phoneNumberId, $payload)
{
    $query = "
        INSERT INTO Chatbot_Webhook_Log
        (metodo, evento, phone_number_id, payload, ip_origen)
        VALUES (?, ?, ?, ?, ?)
    ";

    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    $stmt = $conexion->prepare($query);
    $stmt->bind_param("sssss", $metodo, $evento, $phoneNumberId, $payload, $ip);
    $stmt->execute();
    $stmt->close();
}

/*
|--------------------------------------------------------------------------
| BUSCAR APODERADO POR WHATSAPP
|--------------------------------------------------------------------------
*/

function buscarApoderadoPorTelefono($conexion, $telefono)
{
    $telefono = normalizarTelefonoWhatsApp($telefono);

    $query = "
        SELECT 
            id_Apoderado,
            dni,
            nombres,
            apellido_paterno,
            apellido_materno,
            telefono_whatsapp_normalizado,
            autoriza_whatsapp
        FROM Apoderado
        WHERE telefono_whatsapp_normalizado = ?
          AND estado = 'activo'
          AND autoriza_whatsapp = 1
        LIMIT 1
    ";

    $stmt = $conexion->prepare($query);
    $stmt->bind_param("s", $telefono);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $apoderado = $resultado->fetch_assoc();

    $stmt->close();

    return $apoderado;
}

/*
|--------------------------------------------------------------------------
| OBTENER O CREAR CONVERSACIÓN
|--------------------------------------------------------------------------
*/

function obtenerOCrearConversacion($conexion, $telefono, $nombrePerfil, $idApoderado = null)
{
    $telefonoNormalizado = normalizarTelefonoWhatsApp($telefono);

    $query = "
        INSERT INTO Chatbot_Conversacion
        (
            telefono_whatsapp,
            telefono_normalizado,
            id_Apoderado,
            nombre_perfil_whatsapp,
            estado_conversacion,
            ultima_interaccion
        )
        VALUES (?, ?, ?, ?, 'abierta', NOW())
        ON DUPLICATE KEY UPDATE
            id_Apoderado = VALUES(id_Apoderado),
            nombre_perfil_whatsapp = VALUES(nombre_perfil_whatsapp),
            ultima_interaccion = NOW(),
            id_Conversacion = LAST_INSERT_ID(id_Conversacion)
    ";

    $stmt = $conexion->prepare($query);
    $stmt->bind_param("ssis", $telefono, $telefonoNormalizado, $idApoderado, $nombrePerfil);
    $stmt->execute();

    $idConversacion = $stmt->insert_id;

    $stmt->close();

    return $idConversacion;
}

/*
|--------------------------------------------------------------------------
| GUARDAR MENSAJE
|--------------------------------------------------------------------------
*/

function guardarMensajeChatbot(
    $conexion,
    $idConversacion,
    $idApoderado,
    $idAlumno,
    $direccion,
    $wamid,
    $telefonoOrigen,
    $telefonoDestino,
    $tipoMensaje,
    $cuerpoMensaje,
    $intencion,
    $payloadJson,
    $estadoEnvio,
    $fechaWhatsapp = null
) {
    $query = "
        INSERT INTO Chatbot_Mensaje
        (
            id_Conversacion,
            id_Apoderado,
            id_Alumno,
            direccion,
            canal,
            wamid,
            telefono_origen,
            telefono_destino,
            tipo_mensaje,
            cuerpo_mensaje,
            intencion_detectada,
            payload_json,
            estado_envio,
            fecha_whatsapp
        )
        VALUES (?, ?, ?, ?, 'whatsapp', ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            id_Mensaje = LAST_INSERT_ID(id_Mensaje)
    ";

    $stmt = $conexion->prepare($query);

    $stmt->bind_param(
        "iisssssssssss",
        $idConversacion,
        $idApoderado,
        $idAlumno,
        $direccion,
        $wamid,
        $telefonoOrigen,
        $telefonoDestino,
        $tipoMensaje,
        $cuerpoMensaje,
        $intencion,
        $payloadJson,
        $estadoEnvio,
        $fechaWhatsapp
    );

    $stmt->execute();

    $idMensaje = $stmt->insert_id;

    $stmt->close();

    return $idMensaje;
}

/*
|--------------------------------------------------------------------------
| GUARDAR ESTADO DE MENSAJE
|--------------------------------------------------------------------------
*/

function guardarEstadoMensaje($conexion, $statusData, $payloadJson)
{
    $wamid = $statusData['id'] ?? '';
    $estado = $statusData['status'] ?? '';
    $telefonoDestino = $statusData['recipient_id'] ?? '';
    $timestamp = $statusData['timestamp'] ?? '';

    if ($wamid === '' || $estado === '') {
        return;
    }

    $query = "
        INSERT INTO Chatbot_Estado_Mensaje
        (wamid, estado, telefono_destino, timestamp_whatsapp, payload_json)
        VALUES (?, ?, ?, ?, ?)
    ";

    $stmt = $conexion->prepare($query);
    $stmt->bind_param("sssss", $wamid, $estado, $telefonoDestino, $timestamp, $payloadJson);
    $stmt->execute();
    $stmt->close();

    $estadoLocal = null;

    if ($estado === 'sent') {
        $estadoLocal = 'enviado';
    } elseif ($estado === 'delivered') {
        $estadoLocal = 'entregado';
    } elseif ($estado === 'read') {
        $estadoLocal = 'leido';
    } elseif ($estado === 'failed') {
        $estadoLocal = 'fallido';
    }

    if ($estadoLocal !== null) {
        $queryUpdate = "
            UPDATE Chatbot_Envio
            SET estado = ?
            WHERE wamid_respuesta = ?
        ";

        $stmt = $conexion->prepare($queryUpdate);
        $stmt->bind_param("ss", $estadoLocal, $wamid);
        $stmt->execute();
        $stmt->close();
    }
}

/*
|--------------------------------------------------------------------------
| OBTENER ALUMNOS DEL APODERADO
|--------------------------------------------------------------------------
*/

function obtenerAlumnosApoderado($conexion, $idApoderado)
{
    $query = "
        SELECT 
            A.id_Alumno,
            A.codigo_estudiante,
            CONCAT(A.nombre1, ' ', IFNULL(A.nombre2, ''), ' ', A.apellido_paterno, ' ', A.apellido_materno) AS alumno,
            CONCAT(AU.grado, '° ', N.nombre, ' ', S.nombre) AS aula,
            AA.parentesco
        FROM Alumno_Apoderado AA
        INNER JOIN Alumno A ON AA.id_Alumno = A.id_Alumno
        LEFT JOIN Aula AU ON A.id_Aula = AU.id_Aula
        LEFT JOIN Nivel N ON AU.id_Nivel = N.id_Nivel
        LEFT JOIN Seccion S ON AU.id_Seccion = S.id_Seccion
        WHERE AA.id_Apoderado = ?
          AND AA.estado = 'activo'
          AND A.estado = 'activo'
        ORDER BY A.apellido_paterno ASC, A.apellido_materno ASC, A.nombre1 ASC
    ";

    $stmt = $conexion->prepare($query);
    $stmt->bind_param("i", $idApoderado);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $alumnos = [];

    while ($fila = $resultado->fetch_assoc()) {
        $alumnos[] = $fila;
    }

    $stmt->close();

    return $alumnos;
}

/*
|--------------------------------------------------------------------------
| OBTENER REGISTROS DE ASISTENCIA DEL APODERADO
|--------------------------------------------------------------------------
*/

function obtenerRegistrosAsistenciaApoderado($conexion, $idApoderado, $soloInasistencias = false)
{
    $filtroEstado = $soloInasistencias
        ? " AND ASI.estado IN ('Ausente', 'Tarde') "
        : "";

    $query = "
        SELECT 
            A.id_Alumno,
            CONCAT(A.nombre1, ' ', IFNULL(A.nombre2, ''), ' ', A.apellido_paterno, ' ', A.apellido_materno) AS alumno,
            CONCAT(AU.grado, '° ', N.nombre, ' ', S.nombre) AS aula,
            RA.fecha,
            ASI.estado,
            ASI.observaciones
        FROM Alumno_Apoderado AA
        INNER JOIN Alumno A ON AA.id_Alumno = A.id_Alumno
        INNER JOIN Asistencia ASI ON ASI.id_Alumno = A.id_Alumno
        INNER JOIN Registro_Asistencia RA ON ASI.id_Registro = RA.id_Registro
        LEFT JOIN Aula AU ON RA.id_Aula = AU.id_Aula
        LEFT JOIN Nivel N ON AU.id_Nivel = N.id_Nivel
        LEFT JOIN Seccion S ON AU.id_Seccion = S.id_Seccion
        WHERE AA.id_Apoderado = ?
          AND AA.estado = 'activo'
          AND A.estado = 'activo'
          $filtroEstado
        ORDER BY RA.fecha DESC, A.apellido_paterno ASC
        LIMIT 10
    ";

    $stmt = $conexion->prepare($query);
    $stmt->bind_param("i", $idApoderado);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $registros = [];

    while ($fila = $resultado->fetch_assoc()) {
        $registros[] = $fila;
    }

    $stmt->close();

    return $registros;
}

/*
|--------------------------------------------------------------------------
| GENERAR RESPUESTA DEL BOT
|--------------------------------------------------------------------------
*/

function generarRespuestaChatbot($conexion, $telefono, $mensajeTexto, $nombrePerfil)
{
    $telefonoNormalizado = normalizarTelefonoWhatsApp($telefono);
    $texto = normalizarTextoBot($mensajeTexto);

    $apoderado = buscarApoderadoPorTelefono($conexion, $telefonoNormalizado);

    if (!$apoderado) {
        return [
            "id_Apoderado" => null,
            "intencion" => "no_identificado",
            "respuesta" =>
                "Hola, recibimos tu mensaje. Sin embargo, este número no se encuentra registrado como apoderado.\n\n" .
                "Por favor comunícate con secretaría para actualizar tu número de WhatsApp.\n\n" .
                "Nivel A"
        ];
    }

    $idApoderado = intval($apoderado['id_Apoderado']);
    $nombreApoderado = trim($apoderado['nombres'] . ' ' . ($apoderado['apellido_paterno'] ?? ''));

    $alumnos = obtenerAlumnosApoderado($conexion, $idApoderado);

    if (empty($alumnos)) {
        return [
            "id_Apoderado" => $idApoderado,
            "intencion" => "sin_alumnos",
            "respuesta" =>
                "Hola {$nombreApoderado}, tu número está registrado, pero no tienes alumnos vinculados en el sistema.\n\n" .
                "Por favor comunícate con secretaría.\n\n" .
                "Nivel A"
        ];
    }

    if (
        $texto === 'hola' ||
        $texto === 'menu' ||
        $texto === 'inicio' ||
        strpos($texto, 'buenos') !== false ||
        strpos($texto, 'buenas') !== false
    ) {
        $lista = "";

        foreach ($alumnos as $index => $alumno) {
            $numero = $index + 1;
            $lista .= "{$numero}. {$alumno['alumno']} - {$alumno['aula']}\n";
        }

        return [
            "id_Apoderado" => $idApoderado,
            "intencion" => "menu",
            "respuesta" =>
                "Hola {$nombreApoderado}, soy el chatbot de Nivel A.\n\n" .
                "Alumnos vinculados:\n{$lista}\n" .
                "Puedes escribir:\n" .
                "• asistencia\n" .
                "• inasistencias\n" .
                "• alumnos\n\n" .
                "Nivel A"
        ];
    }

    if (
        strpos($texto, 'alumno') !== false ||
        strpos($texto, 'hijo') !== false ||
        strpos($texto, 'hija') !== false
    ) {
        $lista = "";

        foreach ($alumnos as $index => $alumno) {
            $numero = $index + 1;
            $lista .= "{$numero}. {$alumno['alumno']} - {$alumno['aula']}\n";
        }

        return [
            "id_Apoderado" => $idApoderado,
            "intencion" => "alumnos",
            "respuesta" =>
                "Estos son los alumnos vinculados a tu número:\n\n" .
                $lista .
                "\nNivel A"
        ];
    }

    if (
        strpos($texto, 'inasistencia') !== false ||
        strpos($texto, 'falta') !== false ||
        strpos($texto, 'falto') !== false ||
        strpos($texto, 'tarde') !== false
    ) {
        $registros = obtenerRegistrosAsistenciaApoderado($conexion, $idApoderado, true);

        if (empty($registros)) {
            return [
                "id_Apoderado" => $idApoderado,
                "intencion" => "inasistencias",
                "respuesta" =>
                    "Hola {$nombreApoderado}, no se encontraron inasistencias o tardanzas recientes de tus alumnos vinculados.\n\n" .
                    "Nivel A"
            ];
        }

        $respuesta = "Hola {$nombreApoderado}, estos son los últimos registros de inasistencia o tardanza:\n\n";

        foreach ($registros as $r) {
            $fecha = date('d/m/Y', strtotime($r['fecha']));
            $respuesta .= "• {$r['alumno']}\n";
            $respuesta .= "  Aula: {$r['aula']}\n";
            $respuesta .= "  Fecha: {$fecha}\n";
            $respuesta .= "  Estado: {$r['estado']}\n";

            if (!empty($r['observaciones'])) {
                $respuesta .= "  Observación: {$r['observaciones']}\n";
            }

            $respuesta .= "\n";
        }

        $respuesta .= "Nivel A";

        return [
            "id_Apoderado" => $idApoderado,
            "intencion" => "inasistencias",
            "respuesta" => $respuesta
        ];
    }

    if (strpos($texto, 'asistencia') !== false) {
        $registros = obtenerRegistrosAsistenciaApoderado($conexion, $idApoderado, false);

        if (empty($registros)) {
            return [
                "id_Apoderado" => $idApoderado,
                "intencion" => "asistencia",
                "respuesta" =>
                    "Hola {$nombreApoderado}, aún no se encontraron registros de asistencia para tus alumnos vinculados.\n\n" .
                    "Nivel A"
            ];
        }

        $respuesta = "Hola {$nombreApoderado}, estos son los últimos registros de asistencia:\n\n";

        foreach ($registros as $r) {
            $fecha = date('d/m/Y', strtotime($r['fecha']));
            $respuesta .= "• {$r['alumno']}\n";
            $respuesta .= "  Aula: {$r['aula']}\n";
            $respuesta .= "  Fecha: {$fecha}\n";
            $respuesta .= "  Estado: {$r['estado']}\n\n";
        }

        $respuesta .= "Nivel A";

        return [
            "id_Apoderado" => $idApoderado,
            "intencion" => "asistencia",
            "respuesta" => $respuesta
        ];
    }

    return [
        "id_Apoderado" => $idApoderado,
        "intencion" => "desconocida",
        "respuesta" =>
            "Hola {$nombreApoderado}, no logré identificar tu consulta.\n\n" .
            "Puedes escribir:\n" .
            "• asistencia\n" .
            "• inasistencias\n" .
            "• alumnos\n\n" .
            "Nivel A"
    ];
}

/*
|--------------------------------------------------------------------------
| REGISTRAR ENVÍO
|--------------------------------------------------------------------------
*/

function registrarEnvioChatbot($conexion, $idMensajeOrigen, $idApoderado, $idAlumno, $telefonoDestino, $tipoEnvio, $mensaje, $resultadoEnvio)
{
    $wamid = null;

    if (isset($resultadoEnvio['respuesta']['messages'][0]['id'])) {
        $wamid = $resultadoEnvio['respuesta']['messages'][0]['id'];
    }

    $httpCode = intval($resultadoEnvio['http_code'] ?? 0);
    $respuestaApi = $resultadoEnvio['respuesta_raw'] ?? '';
    $errorApi = $resultadoEnvio['error_curl'] ?? '';

    if (!$resultadoEnvio['ok'] && !empty($respuestaApi)) {
        $errorApi .= ' ' . $respuestaApi;
    }

    $estado = !empty($resultadoEnvio['ok']) ? 'enviado' : 'fallido';

    $query = "
        INSERT INTO Chatbot_Envio
        (
            id_Mensaje_Origen,
            id_Apoderado,
            id_Alumno,
            id_Plantilla,
            telefono_destino,
            tipo_envio,
            mensaje,
            parametros_template,
            wamid_respuesta,
            http_code,
            respuesta_api,
            estado,
            error_api
        )
        VALUES (?, ?, ?, NULL, ?, ?, ?, NULL, ?, ?, ?, ?, ?)
    ";

    $stmt = $conexion->prepare($query);

    $stmt->bind_param(
        "iisssssisss",
        $idMensajeOrigen,
        $idApoderado,
        $idAlumno,
        $telefonoDestino,
        $tipoEnvio,
        $mensaje,
        $wamid,
        $httpCode,
        $respuestaApi,
        $estado,
        $errorApi
    );

    $stmt->execute();

    $idEnvio = $stmt->insert_id;

    $stmt->close();

    return $idEnvio;
}

/*
|--------------------------------------------------------------------------
| NOTIFICAR INASISTENCIAS DE UN REGISTRO
|--------------------------------------------------------------------------
| Se llama desde guardarAsistencia.php después de guardar la asistencia.
|--------------------------------------------------------------------------
*/

function notificarInasistenciasDeRegistro($conexion, $idRegistro)
{
    $query = "
        SELECT 
            ASI.id_Asistencia,
            ASI.id_Alumno,
            ASI.estado AS estado_asistencia,
            ASI.observaciones,
            RA.fecha,

            CONCAT(A.nombre1, ' ', IFNULL(A.nombre2, ''), ' ', A.apellido_paterno, ' ', A.apellido_materno) AS alumno,
            CONCAT(AU.grado, '° ', N.nombre, ' ', S.nombre) AS aula,

            AP.id_Apoderado,
            AP.nombres,
            AP.apellido_paterno,
            AP.telefono_whatsapp_normalizado
        FROM Asistencia ASI
        INNER JOIN Registro_Asistencia RA ON ASI.id_Registro = RA.id_Registro
        INNER JOIN Alumno A ON ASI.id_Alumno = A.id_Alumno
        LEFT JOIN Aula AU ON RA.id_Aula = AU.id_Aula
        LEFT JOIN Nivel N ON AU.id_Nivel = N.id_Nivel
        LEFT JOIN Seccion S ON AU.id_Seccion = S.id_Seccion
        INNER JOIN Alumno_Apoderado AA ON A.id_Alumno = AA.id_Alumno
        INNER JOIN Apoderado AP ON AA.id_Apoderado = AP.id_Apoderado
        WHERE ASI.id_Registro = ?
          AND ASI.estado IN ('Ausente', 'Tarde')
          AND AA.estado = 'activo'
          AND AA.recibe_notificaciones = 1
          AND AP.estado = 'activo'
          AND AP.autoriza_whatsapp = 1
          AND AP.telefono_whatsapp_normalizado IS NOT NULL
          AND AP.telefono_whatsapp_normalizado <> ''
    ";

    $stmt = $conexion->prepare($query);
    $stmt->bind_param("i", $idRegistro);
    $stmt->execute();

    $resultado = $stmt->get_result();

    $resumen = [
        "enviadas" => 0,
        "fallidas" => 0,
        "omitidas" => 0,
        "total" => 0
    ];

    while ($fila = $resultado->fetch_assoc()) {
        $resumen["total"]++;

        if (yaExisteNotificacion($conexion, $fila['id_Asistencia'], $fila['id_Apoderado'])) {
            $resumen["omitidas"]++;
            continue;
        }

        $mensaje = construirMensajeAvisoInasistencia($fila);

        if (USAR_TEMPLATE_INASISTENCIA === true && function_exists('enviarTemplateWhatsAppParametros')) {
            $fechaFormato = date('d/m/Y', strtotime($fila['fecha']));
            $nombreApoderado = trim($fila['nombres'] . ' ' . ($fila['apellido_paterno'] ?? ''));

            $resultadoEnvio = enviarTemplateWhatsAppParametros(
                $fila['telefono_whatsapp_normalizado'],
                WHATSAPP_TEMPLATE_INASISTENCIA,
                [
                    $nombreApoderado,
                    $fila['alumno'],
                    strtolower($fila['estado_asistencia']),
                    $fechaFormato,
                    $fila['aula']
                ],
                WHATSAPP_TEMPLATE_LANGUAGE
            );

            $tipoEnvio = 'template';

        } else {
            $resultadoEnvio = enviarMensajeWhatsApp(
                $fila['telefono_whatsapp_normalizado'],
                $mensaje
            );

            $tipoEnvio = 'text';
        }

        $idEnvio = registrarEnvioChatbot(
            $conexion,
            null,
            intval($fila['id_Apoderado']),
            $fila['id_Alumno'],
            $fila['telefono_whatsapp_normalizado'],
            $tipoEnvio,
            $mensaje,
            $resultadoEnvio
        );

        $estadoNotificacion = $resultadoEnvio['ok'] ? 'enviada' : 'fallida';

        guardarNotificacionInasistencia($conexion, $fila, $idEnvio, $mensaje, $estadoNotificacion);

        if ($resultadoEnvio['ok']) {
            $resumen["enviadas"]++;
        } else {
            $resumen["fallidas"]++;
        }
    }

    $stmt->close();

    return $resumen;
}

function yaExisteNotificacion($conexion, $idAsistencia, $idApoderado)
{
    $query = "
        SELECT id_Notificacion_Inasistencia
        FROM Chatbot_Notificacion_Inasistencia
        WHERE id_Asistencia = ?
          AND id_Apoderado = ?
          AND estado_notificacion = 'enviada'
        LIMIT 1
    ";

    $stmt = $conexion->prepare($query);
    $stmt->bind_param("ii", $idAsistencia, $idApoderado);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $existe = $resultado->num_rows > 0;

    $stmt->close();

    return $existe;
}

function construirMensajeAvisoInasistencia($fila)
{
    $fechaFormato = date('d/m/Y', strtotime($fila['fecha']));
    $nombreApoderado = trim($fila['nombres'] . ' ' . ($fila['apellido_paterno'] ?? ''));

    $tipo = $fila['estado_asistencia'] === 'Ausente'
        ? 'inasistencia'
        : 'tardanza';

    $mensaje =
        "Estimado(a) {$nombreApoderado}, le informamos que el estudiante {$fila['alumno']} registra {$tipo} el día {$fechaFormato} en el aula {$fila['aula']}.";

    if (!empty($fila['observaciones'])) {
        $mensaje .= "\nObservación: {$fila['observaciones']}.";
    }

    $mensaje .= "\n\nAtentamente,\nNivel A";

    return $mensaje;
}

function guardarNotificacionInasistencia($conexion, $fila, $idEnvio, $mensaje, $estadoNotificacion)
{
    $query = "
        INSERT INTO Chatbot_Notificacion_Inasistencia
        (
            id_Asistencia,
            id_Alumno,
            id_Apoderado,
            id_Envio,
            fecha_asistencia,
            estado_asistencia,
            mensaje_enviado,
            estado_notificacion,
            fecha_envio
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE
            id_Envio = VALUES(id_Envio),
            mensaje_enviado = VALUES(mensaje_enviado),
            estado_notificacion = VALUES(estado_notificacion),
            fecha_envio = NOW()
    ";

    $stmt = $conexion->prepare($query);

    $stmt->bind_param(
        "isiissss",
        $fila['id_Asistencia'],
        $fila['id_Alumno'],
        $fila['id_Apoderado'],
        $idEnvio,
        $fila['fecha'],
        $fila['estado_asistencia'],
        $mensaje,
        $estadoNotificacion
    );

    $stmt->execute();
    $stmt->close();
}