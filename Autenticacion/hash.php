<?php
require '../ConsultasSQL/conexion.php'; // 📡 Conexión activa

// 📥 Datos proporcionados (puedes usar $_POST si es desde un formulario)
$correo = 'hemelyn.gregorio@iepnivela.edu.pe';
$nuevaPasswordPlana = '76790479'; // ⚠️ Solo para ejemplo, luego reemplaza dinámicamente

// 🔒 Hashear la nueva contraseña
$nuevaPasswordHash = password_hash($nuevaPasswordPlana, PASSWORD_DEFAULT);

// 🔁 Actualizar en la base de datos
$query = "UPDATE Trabajador SET contra = ? WHERE correo = ?";
$stmt = $conexion->prepare($query);
$stmt->bind_param("ss", $nuevaPasswordHash, $correo);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo "✅ Contraseña actualizada correctamente para: $correo";
    } else {
        echo "⚠️ Ningún trabajador encontrado con ese correo.";
    }
} else {
    echo "❌ Error al actualizar: " . $stmt->error;
}

$stmt->close();
$conexion->close();
?>