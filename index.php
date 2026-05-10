<?php
header("Content-Type: application/json; charset=UTF-8");

// Configuración CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Respuesta inmediata a peticiones OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Carga de dependencias
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/src/controllers/UserController.php';
require_once __DIR__ . '/src/middleware/AuthMiddleware.php';

// Función global para respuestas JSON
function sendJSON($data, $status_code = 200) {
    http_response_code($status_code);
    echo json_encode($data);
    exit();
}

// Obtención de la ruta solicitada
$request_uri = $_SERVER['REQUEST_URI'];
$base_path = '/api_movil/';
$request = str_replace($base_path, '', $request_uri);
$request = explode('?', $request, 2)[0];
$path = explode('/', trim($request, '/'));

// Instanciar el controlador
$controller = new UserController();

// Ruteo
if ($path[0] === 'api') {
    $resource = $path[1] ?? null;
    $method = $_SERVER['REQUEST_METHOD'];

    switch ($resource) {
        case 'register':
            if ($method === 'POST') {
                $controller->register();
            } else {
                sendJSON(["error" => "Método no permitido"], 405);
            }
            break;
            
        case 'login':
            if ($method === 'POST') {
                $controller->login();
            } else {
                sendJSON(["error" => "Método no permitido"], 405);
            }
            break;
            
        case 'perfil':
            if ($method === 'GET') {
                AuthMiddleware::validateToken();  // Protegido por JWT
                $controller->perfil();
            } else {
                sendJSON(["error" => "Método no permitido"], 405);
            }
            break;
            
        case 'usuarios':  // NUEVO: Listar todos (solo admin)
            if ($method === 'GET') {
                AuthMiddleware::validateToken();
                $controller->listarUsuarios();
            } else {
                sendJSON(["error" => "Método no permitido"], 405);
            }
            break;
            
        default:
            sendJSON(["error" => "Endpoint no encontrado"], 404);
    }
} else {
    sendJSON([
        "success" => true,
        "message" => "API RESTful funcionando correctamente",
        "endpoints" => [
            "POST /api/register" => "Registrar nuevo usuario",
            "POST /api/login" => "Iniciar sesión",
            "GET /api/perfil" => "Ver perfil (requiere token)",
            "GET /api/usuarios" => "Listar todos los usuarios (requiere token)"
        ]
    ], 200);
}
?>