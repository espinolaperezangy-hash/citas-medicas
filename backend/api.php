<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

// Configuración para entorno local (XAMPP / phpMyAdmin)
$host = "localhost";
$user = "root";
$pass = "";
$db   = "citas medicas";
$nombreServidor = "LocalHost (XAMPP)";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $user, $pass, $db);
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    echo json_encode(["error" => "Error de conexión a la base de datos local"]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $result = $conn->query("SELECT * FROM citas ORDER BY fecha ASC, hora ASC");
    $citas = [];
    while ($row = $result->fetch_assoc()) {
        // Agregamos un campo virtual para que el frontend sepa el estado exacto
        $row['estado'] = (empty($row['nombre'])) ? 'disponible' : 'reservada';
        $citas[] = $row;
    }
    echo json_encode(["servidor" => $nombreServidor, "citas" => $citas]);
} 
elseif ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    $action = isset($data['action']) ? $data['action'] : 'reservar';

    if ($action === 'reservar') {
        $id = intval($data['id'] ?? 0);
        $nombre = trim($data['nombre'] ?? '');
        $motivo = trim($data['motivo'] ?? '');

        if (empty($nombre)) {
            echo json_encode(["error" => "El nombre es obligatorio."]);
            exit;
        }

        $check = $conn->query("SELECT * FROM citas WHERE id = $id");
        $cita = $check->fetch_assoc();

        if (!$cita) {
            echo json_encode(["error" => "La cita seleccionada no existe."]);
        } elseif (!empty($cita['nombre'])) {
            echo json_encode(["error" => "¡Este horario ya fue reservado!"]);
        } else {
            $stmt = $conn->prepare("UPDATE citas SET nombre = ?, motivo = ? WHERE id = ?");
            $stmt->bind_param("ssi", $nombre, $motivo, $id);
            
            if ($stmt->execute()) {
                echo json_encode(["mensaje" => "Cita reservada con éxito"]);
            } else {
                echo json_encode(["error" => "No se pudo completar la reserva"]);
            }
        }
    } 
    elseif ($action === 'crear') {
        $fecha = $data['fecha'] ?? '';
        $hora = $data['hora'] ?? '';

        if (empty($fecha) || empty($hora)) {
            echo json_encode(["error" => "La fecha y la hora son obligatorias."]);
            exit;
        }

        // Inserta un nuevo horario dejando el nombre vacío para que esté disponible
        $stmt = $conn->prepare("INSERT INTO citas (fecha, hora, nombre, motivo) VALUES (?, ?, '', '')");
        $stmt->bind_param("ss", $fecha, $hora);
        
        if ($stmt->execute()) {
            echo json_encode(["mensaje" => "Nuevo horario habilitado correctamente"]);
        } else {
            echo json_encode(["error" => "Error al agregar el horario"]);
        }
    }
    elseif ($action === 'eliminar') {
        $id = intval($data['id']);
        $stmt = $conn->prepare("DELETE FROM citas WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            echo json_encode(["mensaje" => "Cita eliminada correctamente"]);
        } else {
            echo json_encode(["error" => "No se pudo eliminar la cita"]);
        }
    }
}

$conn->close();
?>