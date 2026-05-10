<?php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class UserController {
    private $db;
    private $conn;
    private $secret_key = "TU_CLAVE_SECRETA_MUY_DIFICIL_12345_ABC";
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    // 1. Registrar nuevo usuario
    public function register() {
        $data = json_decode(file_get_contents("php://input"));
        
        // Validar campos obligatorios
        if (!isset($data->email) || !isset($data->password) || !isset($data->nombre)) {
            sendJSON(["error" => "Faltan datos: nombre, email y password son obligatorios"], 400);
        }
        
        // Validar formato de email
        if (!filter_var($data->email, FILTER_VALIDATE_EMAIL)) {
            sendJSON(["error" => "Formato de email inválido"], 400);
        }
        
        // Validar longitud de contraseña
        if (strlen($data->password) < 6) {
            sendJSON(["error" => "La contraseña debe tener al menos 6 caracteres"], 400);
        }
        
        // Verificación de email existente
        $checkQuery = "SELECT id FROM usuarios WHERE email = :email";
        $checkStmt = $this->conn->prepare($checkQuery);
        $checkStmt->bindParam(':email', $data->email);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() > 0) {
            sendJSON(["error" => "El email ya está registrado"], 409); // 409 Conflict
        }
        
        // Insertar nuevo usuario
        $query = "INSERT INTO usuarios (nombre, email, password) VALUES (:nombre, :email, :password)";
        $stmt = $this->conn->prepare($query);
        
        $hashed_password = password_hash($data->password, PASSWORD_DEFAULT);
        
        $stmt->bindParam(':nombre', $data->nombre);
        $stmt->bindParam(':email', $data->email);
        $stmt->bindParam(':password', $hashed_password);
        
        if ($stmt->execute()) {
            $usuario_id = $this->conn->lastInsertId();
            sendJSON([
                "success" => true,
                "message" => "Usuario registrado exitosamente",
                "usuario" => [
                    "id" => $usuario_id,
                    "nombre" => $data->nombre,
                    "email" => $data->email
                ]
            ], 201);
        } else {
            sendJSON(["error" => "Error al registrar usuario"], 500);
        }
    }
    
    // 2. Iniciar sesión (cualquier usuario registrado)
    public function login() {
        $data = json_decode(file_get_contents("php://input"));
        
        if (!isset($data->email) || !isset($data->password)) {
            sendJSON(["error" => "Email y password son requeridos"], 400);
        }
        
        $query = "SELECT id, nombre, email, password FROM usuarios WHERE email = :email AND activo = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $data->email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (password_verify($data->password, $user['password'])) {
                // Crear JWT
                $issued_at = time();
                $expiration_time = $issued_at + (60 * 60 * 24); // Expira en 24 horas
                
                $payload = array(
                    "iat" => $issued_at,
                    "exp" => $expiration_time,
                    "data" => array(
                        "id" => $user['id'],
                        "email" => $user['email'],
                        "nombre" => $user['nombre']
                    )
                );
                
                $jwt = JWT::encode($payload, $this->secret_key, 'HS256');
                
                sendJSON([
                    "success" => true,
                    "message" => "Login exitoso",
                    "jwt" => $jwt,
                    "usuario" => [
                        "id" => $user['id'],
                        "nombre" => $user['nombre'],
                        "email" => $user['email']
                    ],
                    "expira_en" => date("Y-m-d H:i:s", $expiration_time)
                ], 200);
            } else {
                sendJSON(["error" => "Credenciales inválidas"], 401);
            }
        } else {
            sendJSON(["error" => "Usuario no encontrado o inactivo"], 401);
        }
    }
    
    // 3. Ver mi propio perfil (requiere token)
    public function perfil() {
        $headers = getallheaders();
        $jwt = str_replace('Bearer ', '', $headers['Authorization'] ?? '');
        
        try {
            $decoded = JWT::decode($jwt, new Key($this->secret_key, 'HS256'));
            
            $query = "SELECT id, nombre, email, fecha_registro FROM usuarios WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $decoded->data->id);
            $stmt->execute();
            $userData = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($userData) {
                sendJSON([
                    "success" => true,
                    "perfil" => $userData
                ], 200);
            } else {
                sendJSON(["error" => "Usuario no encontrado"], 404);
            }
            
        } catch(Exception $e) {
            sendJSON(["error" => "Token inválido o expirado: " . $e->getMessage()], 401);
        }
    }
    
    // 4. NUEVO: Listar todos los usuarios (requiere token - útil para admin)
    public function listarUsuarios() {
        $query = "SELECT id, nombre, email, fecha_registro, activo FROM usuarios ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        sendJSON([
            "success" => true,
            "total" => count($usuarios),
            "usuarios" => $usuarios
        ], 200);
    }
}
?>