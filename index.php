<?php
require_once "conexion.php";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comida Típica de México - Pruebas completas</title>
</head>
<body>
    <header>
        <h1>Comida Típica de México (estructura y conexion a base de datos)</h1>
    </header>

    <main>
        <?php
        if (!isset($conexion) || $conexion === null) {
            echo "<p style='color:red;'>❌ Error de conexión a la base de datos.</p>";
        } else {
            echo "<p style='color:green;'>✅ Conectado correctamente a la base de datos.</p>";
        }
        ?>

        <hr>

        <!-- =============================================== -->
        <!-- 1️⃣ Sección: Agregar usuario y comentario general -->
        <!-- =============================================== -->
        <h2>1️⃣ Comentario general del usuario</h2>
        <form method="POST" action="">
            <label>Nombre:</label><br>
            <input type="text" name="nombre_usuario" required><br><br>

            <label>Correo electrónico:</label><br>
            <input type="email" name="correo" required><br><br>

            <label>Carrera universitaria:</label><br>
            <input type="text" name="carrera"><br><br>

            <label>Comentario general sobre la comida mexicana:</label><br>
            <textarea name="comentario_general" rows="4" cols="40" required></textarea><br><br>

            <button type="submit" name="guardar_general">Guardar comentario general</button>
        </form>

        <?php
        if (isset($_POST['guardar_general']) && $conexion) {
            $nombre = trim($_POST['nombre_usuario']);
            $correo = trim($_POST['correo']);
            $carrera = trim($_POST['carrera']);
            $comentario = trim($_POST['comentario_general']);

            // Verificar si el usuario ya existe
            $check = $conexion->prepare("SELECT id_usuario FROM usuario WHERE correo = ?");
            $check->bind_param("s", $correo);
            $check->execute();
            $res = $check->get_result();

            if ($res && $res->num_rows > 0) {
                $u = $res->fetch_assoc();
                $id_usuario = $u['id_usuario'];
            } else {
                $add_user = $conexion->prepare("INSERT INTO usuario (nombre_usuario, correo, carrera) VALUES (?, ?, ?)");
                $add_user->bind_param("sss", $nombre, $correo, $carrera);
                $add_user->execute();
                $id_usuario = $conexion->insert_id;
            }

            // Insertar comentario general (sin id_platillo)
            $stmt = $conexion->prepare("INSERT INTO comentario (texto, id_usuario, id_platillo) VALUES (?, ?, NULL)");
            $stmt->bind_param("si", $comentario, $id_usuario);
            if ($stmt->execute()) {
                echo "<p style='color:green;'>✅ Comentario general guardado correctamente.</p>";
            } else {
                echo "<p style='color:red;'>❌ Error al guardar el comentario general.</p>";
            }
        }
        ?>

        <hr>

        <!-- =============================================== -->
        <!-- 2️⃣ Sección: Agregar platillo -->
        <!-- =============================================== -->
        <h2>2️⃣ Agregar Platillo</h2>
        <form method="POST" action="">
            <label>Nombre del platillo:</label><br>
            <input type="text" name="nombre_platillo" required><br><br>

            <label>Descripción:</label><br>
            <textarea name="descripcion" rows="3" cols="40"></textarea><br><br>

            <label>Región:</label><br>
            <input type="text" name="region"><br><br>

            <label>Imagen (URL o nombre de archivo):</label><br>
            <input type="text" name="imagen"><br><br>

            <button type="submit" name="agregar_platillo">Agregar Platillo</button>
        </form>

        <?php
        if (isset($_POST['agregar_platillo']) && $conexion) {
            $nombre = trim($_POST['nombre_platillo']);
            $descripcion = trim($_POST['descripcion']);
            $region = trim($_POST['region']);
            $imagen = trim($_POST['imagen']);

            $stmt = $conexion->prepare("INSERT INTO platillo (nombre, descripcion, region, imagen) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $nombre, $descripcion, $region, $imagen);

            if ($stmt->execute()) {
                echo "<p style='color:green;'>✅ Platillo agregado correctamente.</p>";
            } else {
                echo "<p style='color:red;'>❌ Error al agregar platillo: " . htmlspecialchars($stmt->error) . "</p>";
            }
        }
        ?>

        <hr>

        <!-- =============================================== -->
        <!-- 3️⃣ Sección: Mostrar platillos y sus comentarios -->
        <!-- =============================================== -->
        <h2>3️⃣ Lista de Platillos y Comentarios</h2>
        <?php
        if ($conexion) {
            $resultado = $conexion->query("SELECT * FROM platillo ORDER BY id_platillo DESC");

            if ($resultado && $resultado->num_rows > 0) {
                while ($platillo = $resultado->fetch_assoc()) {
                    echo "<div style='border:1px solid #aaa; padding:10px; margin-bottom:10px;'>";
                    echo "<h3>" . htmlspecialchars($platillo['nombre']) . "</h3>";
                    echo "<p><strong>Región:</strong> " . htmlspecialchars($platillo['region']) . "</p>";
                    echo "<p>" . htmlspecialchars($platillo['descripcion']) . "</p>";
                    if (!empty($platillo['imagen'])) {
                        echo "<p><em>Imagen:</em> " . htmlspecialchars($platillo['imagen']) . "</p>";
                    }

                    // Formulario para agregar comentario a este platillo
                    echo "
                    <form method='POST' action=''>
                        <input type='hidden' name='id_platillo' value='{$platillo['id_platillo']}'>
                        <label>Tu nombre:</label><br>
                        <input type='text' name='nombre_usuario' required><br><br>
                        <label>Correo:</label><br>
                        <input type='email' name='correo' required><br><br>
                        <label>Carrera:</label><br>
                        <input type='text' name='carrera'><br><br>
                        <label>Comentario sobre este platillo:</label><br>
                        <textarea name='comentario' rows='3' cols='40' required></textarea><br><br>
                        <button type='submit' name='comentar_platillo'>Agregar Comentario</button>
                    </form>
                    ";

                    // Mostrar comentarios del platillo
                    $idp = $platillo['id_platillo'];
                    $sql_com = "SELECT u.nombre_usuario, c.texto, c.fecha
                                FROM comentario c
                                JOIN usuario u ON c.id_usuario = u.id_usuario
                                WHERE c.id_platillo = $idp
                                ORDER BY c.fecha DESC";
                    $comentarios = $conexion->query($sql_com);

                    if ($comentarios && $comentarios->num_rows > 0) {
                        echo "<h4>Comentarios:</h4><ul>";
                        while ($c = $comentarios->fetch_assoc()) {
                            echo "<li><strong>" . htmlspecialchars($c['nombre_usuario']) . ":</strong> " .
                                 htmlspecialchars($c['texto']) . " <em>({$c['fecha']})</em></li>";
                        }
                        echo "</ul>";
                    } else {
                        echo "<p><em>No hay comentarios aún para este platillo.</em></p>";
                    }

                    echo "</div>";
                }
            } else {
                echo "<p>No hay platillos registrados aún.</p>";
            }
        }
        ?>

        <hr>

        <?php
        // Guardar comentario vinculado a platillo
        if (isset($_POST['comentar_platillo']) && $conexion) {
            $id_platillo = intval($_POST['id_platillo']);
            $nombre = trim($_POST['nombre_usuario']);
            $correo = trim($_POST['correo']);
            $carrera = trim($_POST['carrera']);
            $comentario = trim($_POST['comentario']);

            // Verificar usuario existente
            $check = $conexion->prepare("SELECT id_usuario FROM usuario WHERE correo = ?");
            $check->bind_param("s", $correo);
            $check->execute();
            $res = $check->get_result();

            if ($res && $res->num_rows > 0) {
                $u = $res->fetch_assoc();
                $id_usuario = $u['id_usuario'];
            } else {
                $add_user = $conexion->prepare("INSERT INTO usuario (nombre_usuario, correo, carrera) VALUES (?, ?, ?)");
                $add_user->bind_param("sss", $nombre, $correo, $carrera);
                $add_user->execute();
                $id_usuario = $conexion->insert_id;
            }

            // Insertar comentario vinculado al platillo
            $stmt = $conexion->prepare("INSERT INTO comentario (texto, id_usuario, id_platillo) VALUES (?, ?, ?)");
            $stmt->bind_param("sii", $comentario, $id_usuario, $id_platillo);
            if ($stmt->execute()) {
                echo "<p style='color:green;'>✅ Comentario agregado correctamente al platillo seleccionado.</p>";
            } else {
                echo "<p style='color:red;'>❌ Error al guardar comentario: " . htmlspecialchars($stmt->error) . "</p>";
            }
        }

        if ($conexion) {
            $conexion->close();
        }
        ?>
    </main>

    <footer>
        <p>© 2025 Proyecto Final de Itzel - Comida Típica de México</p>
    </footer>
</body>
</html>