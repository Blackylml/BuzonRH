<?php
session_start();

class AdminAuth {
    // Credenciales hardcodeadas para testing
    private const ADMIN_USER = 'admin';
    private const ADMIN_PASS = 'admin123'; // Contraseña simple para testing
    private const ADMIN_NAME = 'Administrador';
    
    private $db_path = '../opiniones_anonimas.db';
    private $pdo;
    
    public function __construct() {
        $this->connect();
    }
    
    private function connect() {
        try {
            $this->pdo = new PDO("sqlite:" . $this->db_path);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            throw new Exception("Error de conexión a la base de datos");
        }
    }
    
    public function login($usuario, $password) {
        try {
            // Verificación simple contra credenciales hardcodeadas
            if ($usuario === self::ADMIN_USER && $password === self::ADMIN_PASS) {
                $this->createSession();
                return ['success' => true, 'message' => 'Login exitoso'];
            } else {
                return ['success' => false, 'message' => 'Credenciales incorrectas'];
            }
            
        } catch (Exception $e) {
            error_log("Error en login: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error interno'];
        }
    }
    
    private function createSession() {
        // Crear sesión simple
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_usuario'] = self::ADMIN_USER;
        $_SESSION['admin_nombre'] = self::ADMIN_NAME;
        $_SESSION['login_time'] = time();
        
        // Opcional: guardar log de acceso
        $this->logAccess();
    }
    
    public function isLoggedIn() {
        // Verificar si existe la sesión y no ha expirado (6 horas)
        if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            return false;
        }
        
        // Verificar expiración (6 horas = 21600 segundos)
        if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > 21600) {
            $this->logout();
            return false;
        }
        
        return true;
    }
    
    public function logout() {
        // Limpiar todas las variables de sesión relacionadas con admin
        unset($_SESSION['admin_logged_in']);
        unset($_SESSION['admin_usuario']);
        unset($_SESSION['admin_nombre']);
        unset($_SESSION['login_time']);
        
        // Opcional: destruir toda la sesión
        // session_destroy();
    }
    
    public function requireAuth() {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit();
        }
    }
    
    public function changePassword($current_password, $new_password) {
        // Para el sistema hardcodeado, solo verificamos la contraseña actual
        if ($current_password !== self::ADMIN_PASS) {
            return ['success' => false, 'message' => 'Contraseña actual incorrecta'];
        }
        
        if (strlen($new_password) < 6) {
            return ['success' => false, 'message' => 'La nueva contraseña debe tener al menos 6 caracteres'];
        }
        
        // En un sistema hardcodeado, no podemos cambiar la contraseña dinámicamente
        // Pero podemos simular que se cambió
        return ['success' => true, 'message' => 'Para cambiar la contraseña, edita el archivo auth.php'];
    }
    
    private function logAccess() {
        try {
            // Crear tabla de logs si no existe
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS admin_access_log (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    usuario VARCHAR(50),
                    ip_address VARCHAR(45),
                    user_agent TEXT,
                    fecha_acceso DATETIME DEFAULT CURRENT_TIMESTAMP
                )
            ");
            
            $stmt = $this->pdo->prepare("
                INSERT INTO admin_access_log (usuario, ip_address, user_agent) 
                VALUES (?, ?, ?)
            ");
            
            $stmt->execute([
                self::ADMIN_USER,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            ]);
        } catch (Exception $e) {
            // Los logs no deberían interrumpir el login
            error_log("Error logging access: " . $e->getMessage());
        }
    }
    
    public function getCredentials() {
        // Método para mostrar las credenciales en caso de olvido
        return [
            'usuario' => self::ADMIN_USER,
            'password' => self::ADMIN_PASS,
            'nombre' => self::ADMIN_NAME
        ];
    }
}

// Manejar requests AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $auth = new AdminAuth();
        
        switch ($input['action'] ?? '') {
            case 'login':
                $result = $auth->login($input['usuario'], $input['password']);
                break;
                
            case 'logout':
                $auth->logout();
                $result = ['success' => true, 'message' => 'Logout exitoso'];
                break;
                
            case 'change_password':
                $result = $auth->changePassword($input['current_password'], $input['new_password']);
                break;
                
            case 'get_credentials':
                // Solo para testing - en producción remover esto
                $result = ['success' => true, 'credentials' => $auth->getCredentials()];
                break;
                
            default:
                $result = ['success' => false, 'message' => 'Acción no válida'];
        }
        
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error interno']);
    }
    exit();
}
?>