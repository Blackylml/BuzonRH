<?php
/**
 * Script para configurar la base de datos inicial
 * Ejecutar una sola vez para crear la estructura de la BD
 */

try {
    $db_path = 'opiniones_anonimas.db';
    $pdo = new PDO("sqlite:" . $db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Creando base de datos SQLite...\n";
    
    // Crear tabla de opiniones
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS opiniones (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tipo_opinion VARCHAR(20) NOT NULL CHECK (tipo_opinion IN ('rh', 'empresa')),
            categoria VARCHAR(50) NOT NULL,
            titulo VARCHAR(200) NOT NULL,
            mensaje TEXT NOT NULL,
            calificacion INTEGER CHECK (calificacion >= 1 AND calificacion <= 5),
            es_anonimo BOOLEAN DEFAULT 1,
            fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
            ip_hash VARCHAR(64),
            estado VARCHAR(20) DEFAULT 'activa' CHECK (estado IN ('activa', 'moderada', 'eliminada'))
        )
    ");
    
    // Crear tabla de categorías
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS categorias (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tipo VARCHAR(20) NOT NULL CHECK (tipo IN ('rh', 'empresa')),
            nombre VARCHAR(50) NOT NULL,
            descripcion TEXT,
            activa BOOLEAN DEFAULT 1,
            orden INTEGER DEFAULT 0
        )
    ");
    
    // Crear tabla de estadísticas (opcional)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS estadisticas (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tipo_opinion VARCHAR(20) NOT NULL,
            categoria VARCHAR(50) NOT NULL,
            total_opiniones INTEGER DEFAULT 0,
            promedio_calificacion DECIMAL(3,2) DEFAULT 0,
            ultima_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Crear índices
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_opiniones_tipo ON opiniones(tipo_opinion)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_opiniones_categoria ON opiniones(categoria)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_opiniones_fecha ON opiniones(fecha_creacion)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_opiniones_calificacion ON opiniones(calificacion)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_categorias_tipo ON categorias(tipo)");
    
    // Crear vista para estadísticas
    $pdo->exec("
        CREATE VIEW IF NOT EXISTS vista_estadisticas AS
        SELECT 
            o.tipo_opinion,
            o.categoria,
            COUNT(*) as total_opiniones,
            ROUND(AVG(o.calificacion), 2) as promedio_calificacion,
            MAX(o.fecha_creacion) as ultima_opinion
        FROM opiniones o
        WHERE o.estado = 'activa'
        GROUP BY o.tipo_opinion, o.categoria
    ");
    
    echo "Insertando categorías predefinidas...\n";
    
    // Verificar si ya existen categorías
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM categorias");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] == 0) {
        // Insertar categorías para RH
        $categorias_rh = [
            ['Proceso de Selección', 'Opiniones sobre entrevistas y procesos de contratación', 1],
            ['Capacitación', 'Comentarios sobre programas de formación y desarrollo', 2],
            ['Beneficios', 'Opiniones sobre prestaciones y beneficios laborales', 3],
            ['Comunicación', 'Feedback sobre comunicación del departamento de RH', 4],
            ['Resolución de Conflictos', 'Experiencias con manejo de problemas laborales', 5],
            ['Ambiente Laboral', 'Comentarios sobre clima organizacional', 6]
        ];
        
        $stmt = $pdo->prepare("INSERT INTO categorias (tipo, nombre, descripcion, orden) VALUES ('rh', ?, ?, ?)");
        foreach ($categorias_rh as $categoria) {
            $stmt->execute($categoria);
        }
        
        // Insertar categorías para Empresa
        $categorias_empresa = [
            ['Liderazgo', 'Opiniones sobre la dirección y liderazgo', 1],
            ['Cultura Organizacional', 'Comentarios sobre valores y cultura empresarial', 2],
            ['Oportunidades de Crecimiento', 'Feedback sobre desarrollo profesional', 3],
            ['Compensación', 'Opiniones sobre salarios y bonificaciones', 4],
            ['Trabajo Remoto', 'Experiencias con modalidades de trabajo', 5],
            ['Instalaciones', 'Comentarios sobre espacios de trabajo', 6],
            ['Innovación', 'Opiniones sobre procesos de innovación', 7],
            ['Responsabilidad Social', 'Comentarios sobre compromiso social de la empresa', 8]
        ];
        
        $stmt = $pdo->prepare("INSERT INTO categorias (tipo, nombre, descripcion, orden) VALUES ('empresa', ?, ?, ?)");
        foreach ($categorias_empresa as $categoria) {
            $stmt->execute($categoria);
        }
        
        echo "Categorías insertadas correctamente.\n";
    } else {
        echo "Las categorías ya existen en la base de datos.\n";
    }
    
    // Insertar algunas opiniones de ejemplo (opcional)
    echo "¿Deseas insertar opiniones de ejemplo? (y/n): ";
    $handle = fopen("php://stdin", "r");
    $input = trim(fgets($handle));
    fclose($handle);
    
    if (strtolower($input) === 'y') {
        $opiniones_ejemplo = [
            [
                'rh', 'Proceso de Selección', 'Excelente proceso de entrevistas',
                'El proceso fue muy transparente y profesional. Los entrevistadores fueron muy amables y me explicaron claramente cada etapa. Me sentí cómodo durante todo el proceso.',
                5, hash('sha256', 'ejemplo1')
            ],
            [
                'rh', 'Beneficios', 'Buenos beneficios pero podrían mejorar',
                'Los beneficios básicos están bien, pero creo que podrían incluir más opciones de desarrollo profesional y flexibilidad horaria.',
                3, hash('sha256', 'ejemplo2')
            ],
            [
                'empresa', 'Cultura Organizacional', 'Ambiente muy colaborativo',
                'Me encanta trabajar aquí. Todos los equipos colaboran entre sí y siempre hay disposición para ayudar. La cultura de la empresa realmente se vive día a día.',
                5, hash('sha256', 'ejemplo3')
            ],
            [
                'empresa', 'Liderazgo', 'Liderazgo inspirador',
                'Los líderes de la empresa son muy accesibles y siempre están dispuestos a escuchar ideas. Se nota que se preocupan genuinamente por el bienestar de los empleados.',
                4, hash('sha256', 'ejemplo4')
            ]
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO opiniones (tipo_opinion, categoria, titulo, mensaje, calificacion, ip_hash) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($opiniones_ejemplo as $opinion) {
            $stmt->execute($opinion);
        }
        
        echo "Opiniones de ejemplo insertadas.\n";
    }
    
    echo "\n✅ Base de datos configurada correctamente!\n";
    echo "Archivo creado: {$db_path}\n";
    
    echo "\nYa puedes usar la aplicación:\n";
    echo "- Página pública: index.html\n";
    echo "- Panel admin: admin/login.php\n";
    echo "- Credenciales: admin / admin123\n\n";
    
    echo "📁 Estructura de carpetas recomendada:\n";
    echo "tu-proyecto/\n";
    echo "├── index.html\n";
    echo "├── styles.css\n";
    echo "├── script.js\n";
    echo "├── api.php\n";
    echo "├── setup_database.php\n";
    echo "├── opiniones_anonimas.db\n";
    echo "└── admin/\n";
    echo "    ├── login.php\n";
    echo "    ├── panel.php\n";
    echo "    ├── panel.js\n";
    echo "    ├── auth.php\n";
    echo "    └── api.php\n\n";
    
    // Mostrar estadísticas
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM categorias");
    $categorias_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM opiniones");
    $opiniones_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo "📊 Estadísticas actuales:\n";
    echo "   - Categorías: {$categorias_count}\n";
    echo "   - Opiniones: {$opiniones_count}\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>