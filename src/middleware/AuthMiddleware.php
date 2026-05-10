<?php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthMiddleware {
    private static $secret_key = "TU_CLAVE_SECRETA_MUY_DIFICIL_12345_ABC";
    
    public static function validateToken() {
        $headers = getallheaders();
        
        if (!isset($headers['Authorization'])) {
            sendJSON(["error" => "Acceso denegado. Se requiere token de autenticación"], 401);
        }
        
        $authHeader = $headers['Authorization'];
        $arr = explode(" ", $authHeader);
        $jwt = $arr[1] ?? null;
        
        if (!$jwt) {
            sendJSON(["error" => "Token mal formado. Usa: Authorization: Bearer {token}"], 401);
        }
        
        try {
            $decoded = JWT::decode($jwt, new Key(self::$secret_key, 'HS256'));
            return $decoded;
        } catch (Exception $e) {
            sendJSON(["error" => "Token inválido: " . $e->getMessage()], 401);
        }
    }
}
?>