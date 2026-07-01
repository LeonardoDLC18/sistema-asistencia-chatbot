<?php session_start(); 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión</title>

    <!-- Favicon NA -->
    <link  rel= "apple-touch-icon"  tamaños= "57x57"  href= "../IMGS/favicon/apple-icon-57x57.png" > 
    <link  rel= "apple-touch-icon"  tamaños= "60x60"  href= "../IMGS/favicon/apple-icon-60x60.png" > 
    <link  rel= "apple-touch-icon"  tamaños= "72x72"  href= "../IMGS/favicon/apple-icon-72x72.png" > 
    <link  rel= "apple-touch-icon"  tamaños= "76x76"  href= "../IMGS/favicon/apple-icon-76x76.png" > 
    <link  rel= "apple-touch-icon"  tamaños= "114x114"  href= "../IMGS/favicon/apple-icon-114x114.png" > 
    <link  rel= "apple-touch-icon"  tamaños= "120x120"  href= "../IMGS/favicon/apple-icon-120x120.png" > 
    <link  rel= "apple-touch-icon"  tamaños = "144x144"  href = "../IMGS/favicon/apple-icon-144x144.png" > 
    <link  rel= "apple-touch-icon"  tamaños= "152x152"  href= "../IMGS/favicon/apple-icon-152x152.png" > 
    <link  rel= "apple-touch-icon"  tamaños= "180x180"  href= "../IMGS/favicon/apple-icon-180x180.png" > 
    <link  rel= "icon"  tipo= "image/png"  tamaños= "192x192"   href= "../IMGS/favicon/android-icon-192x192.png" > 
    <link  rel= "icon"  tipo= "image/png"  tamaños= "32x32"  href= "../IMGS/favicon/favicon-32x32.png" > 
    <link  rel= "icono"  tipo= "imagen/png"  tamaños= "96x96"  href= "../IMGS/favicon/favicon-96x96.png" > 
    <link  rel= "icono"  tipo= "imagen/png"  tamaños= "16x16"  href= "../IMGS/favicon/favicon-16x16.png" > 
    <link  rel= "manifiesto"  href= "../IMGS/favicon/manifiesto.json" > 
    <meta  nombre= "msapplication-TileColor"  contenido= "#ffffff" > 
    <meta  nombre= "msapplication-TileImage"  contenido= "../IMGS/favicon/ms-icon-144x144.png" > 
    <meta  nombre= "theme-color"  contenido= "#ffffff" >
    
    <link rel="stylesheet" href="../Autenticacion/CSS/login.css"> <!-- 🔗 Enlace al CSS separado -->
</head>
<body>
    <div class="container">
        <h1 class="login-title">
            <span class="icono">🔐</span> Iniciar Sesión
        </h1>
        <?php
        if (isset($_SESSION['error'])) {
            echo "<p class='error'>{$_SESSION['error']}</p>";
            unset($_SESSION['error']); // Eliminar mensaje después de mostrarlo
        }
        ?>
        
        <form method="post" action="../Autenticacion/procesar-login.php">
            <label for="correo">Correo:</label>
            <input type="email" name="correo" id="correo" required>
            <label for="password">Contraseña:</label>
            <input type="password" name="password" id="password" required>
            <button type="submit">Entrar</button>
        </form>
    </div>
</body>
</html>
