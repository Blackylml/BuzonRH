<?php
// Archivo temporal para debug del admin API
header('Content-Type: text/html; charset=utf-8');

echo "<h2>🔍 Debug Admin API</h2>";

// Test de autenticación
session_start();
echo "<h3>🔐 Estado de Autenticación:</h3>";
echo "<p><strong>Sesión activa:</strong> " . (isset($_SESSION['admin_logged_in']) ? '✅ Sí' : '❌ No') . "</p>";
if (isset($_SESSION['admin_usuario'])) {
    echo "<p><strong>Usuario:</strong> " . $_SESSION['admin_usuario'] . "</p>";
    echo "<p><strong>Tiempo de login:</strong> " . date('Y-m-d H:i:s', $_SESSION['login_time']) . "</p>";
}

// Test de base de datos
echo "<h3>💾 Conexión a Base de Datos:</h3>";
try {
    $pdo = new PDO("sqlite:../opiniones_anonimas.db");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p>✅ Conexión exitosa</p>";
    
    // Verificar tabla opiniones
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM opiniones");
    $total = $stmt->fetch()['total'];
    echo "<p><strong>Total opiniones:</strong> {$total}</p>";
    
    if ($total > 0) {
        $stmt = $pdo->query("SELECT estado, COUNT(*) as count FROM opiniones GROUP BY estado");
        echo "<p><strong>Por estado:</strong></p><ul>";
        while ($row = $stmt->fetch()) {
            echo "<li>{$row['estado']}: {$row['count']}</li>";
        }
        echo "</ul>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}

// Test de API endpoints
echo "<h3>🔗 Test de Endpoints:</h3>";
$endpoints = [
    'get_admin_stats',
    'get_recent_opinions',
    'check_session'
];

foreach ($endpoints as $endpoint) {
    echo "<p><a href='api.php?action={$endpoint}' target='_blank'>{$endpoint}</a></p>";
}

// Test directo de stats
echo "<h3>📊 Test Directo de Estadísticas:</h3>";
try {
    require_once 'auth.php';
    
    $auth = new AdminAuth();
    if (!$auth->isLoggedIn()) {
        echo "<p style='color: red;'>❌ No autenticado. <a href='login.php'>Ir al login</a></p>";
    } else {
        echo "<p>✅ Autenticado correctamente</p>";
        
        // Test manual de stats
        $pdo = new PDO("sqlite:../opiniones_anonimas.db");
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM opiniones WHERE estado = 'activa'");
        $activas = $stmt->fetch()['total'];
        
        $stmt = $pdo->query("SELECT AVG(calificacion) as promedio FROM opiniones WHERE estado = 'activa'");
        $promedio = $stmt->fetch()['promedio'];
        
        echo "<p><strong>Stats manuales:</strong></p>";
        echo "<ul>";
        echo "<li>Opiniones activas: {$activas}</li>";
        echo "<li>Promedio: " . round($promedio, 2) . "</li>";
        echo "</ul>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error en test: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><small>💡 Elimina este archivo después de verificar que todo funciona.</small></p>";
?>

<script>
console.log('🧪 Testing Admin API desde JavaScript...');

// Test del endpoint de stats
fetch('api.php?action=get_admin_stats')
    .then(response => {
        console.log('📡 Response status:', response.status);
        console.log('📡 Response headers:', response.headers);
        return response.text();
    })
    .then(text => {
        console.log('📄 Raw response:', text);
        try {
            const data = JSON.parse(text);
            console.log('✅ Parsed JSON:', data);
        } catch (e) {
            console.error('❌ JSON parse error:', e);
            console.error('📄 Invalid JSON content:', text);
        }
    })
    .catch(error => {
        console.error('❌ Fetch error:', error);
    });
</script>