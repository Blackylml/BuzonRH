<?php
require_once 'auth.php';

$auth = new AdminAuth();

// Si ya está logueado, redirigir al panel
if ($auth->isLoggedIn()) {
    header('Location: panel.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Opiniones Anónimas</title>
    <link rel="stylesheet" href="../styles.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--burgundy), var(--crimson));
            padding: 2rem;
        }
        
        .login-card {
            background: white;
            padding: 3rem;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        
        .login-header {
            margin-bottom: 2rem;
        }
        
        .login-header h1 {
            color: var(--burgundy);
            font-size: 2rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .login-header p {
            color: var(--text-light);
            font-size: 0.9rem;
        }
        
        .login-form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            text-align: left;
            margin-top: 1rem;
        }
        
        .form-group {
            position: relative;
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--burgundy);
            font-weight: 600;
        }
        
        .form-group input {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid var(--cream);
            border-radius: 10px;
            font-size: 1rem;
            transition: var(--transition);
            background: var(--ivory);
            box-sizing: border-box;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: var(--crimson);
            background: white;
            box-shadow: 0 0 0 3px rgba(220, 32, 50, 0.1);
        }
        
        .form-group .input-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            pointer-events: none;
            z-index: 1;
        }
        
        .password-toggle {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--text-light);
            transition: var(--transition);
            z-index: 2;
            padding: 0.5rem;
        }
        
        .password-toggle:hover {
            color: var(--crimson);
        }
        
        .login-btn {
            background: linear-gradient(135deg, var(--crimson), var(--burgundy));
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(220, 32, 50, 0.3);
        }
        
        .login-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .error-message {
            background: #fee;
            color: #c33;
            padding: 1rem;
            border-radius: 10px;
            border-left: 4px solid #c33;
            font-size: 0.9rem;
            display: none;
            margin-bottom: 1rem;
        }
        
        .back-to-home {
            position: absolute;
            top: 2rem;
            left: 2rem;
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }
        
        .back-to-home:hover {
            background: rgba(255,255,255,0.2);
            transform: translateY(-2px);
        }
        
        .loading-spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 2px solid transparent;
            border-top: 2px solid white;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <a href="../index.html" class="back-to-home">
            <i class="fas fa-arrow-left"></i>
            Volver al inicio
        </a>
        
        <div class="login-card">
            <div class="login-header">
                <h1>
                    <i class="fas fa-shield-alt"></i>
                    Panel de Administración
                </h1>
                <p>Acceso para gestionar opiniones</p>
            </div>
            
            <div class="error-message" id="error-message"></div>
            
            <form class="login-form" id="login-form">
                <div class="form-group">
                    <label for="usuario">Usuario</label>
                    <div style="position: relative;">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" id="usuario" name="usuario" required autocomplete="username" value="admin" placeholder="Nombre de usuario">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <div style="position: relative;">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Contraseña de acceso">
                        <i class="fas fa-eye password-toggle" id="password-toggle"></i>
                    </div>
                </div>
                
                <button type="submit" class="login-btn" id="login-btn">
                    <i class="fas fa-sign-in-alt"></i>
                    <span class="btn-text">Iniciar Sesión</span>
                    <div class="loading-spinner" id="loading-spinner"></div>
                </button>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('login-form');
            const errorMessage = document.getElementById('error-message');
            const loginBtn = document.getElementById('login-btn');
            const spinner = document.getElementById('loading-spinner');
            const btnText = loginBtn.querySelector('.btn-text');
            const passwordToggle = document.getElementById('password-toggle');
            const passwordInput = document.getElementById('password');
            
            // Pre-fill password for testing convenience (remove in production)
            // Current credentials: admin / admin123
            passwordInput.value = '';
            
            // Toggle password visibility
            passwordToggle.addEventListener('click', function() {
                const type = passwordInput.type === 'password' ? 'text' : 'password';
                passwordInput.type = type;
                this.className = type === 'password' ? 'fas fa-eye password-toggle' : 'fas fa-eye-slash password-toggle';
            });
            
            // Handle form submission
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const formData = new FormData(form);
                const data = {
                    action: 'login',
                    usuario: formData.get('usuario'),
                    password: formData.get('password')
                };
                
                // Show loading state
                loginBtn.disabled = true;
                spinner.style.display = 'block';
                btnText.textContent = 'Verificando...';
                errorMessage.style.display = 'none';
                
                try {
                    const response = await fetch('auth.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(data)
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        btnText.textContent = 'Redirigiendo...';
                        window.location.href = 'panel.php';
                    } else {
                        showError(result.message);
                    }
                } catch (error) {
                    showError('Error de conexión. Intenta nuevamente.');
                } finally {
                    // Reset loading state
                    loginBtn.disabled = false;
                    spinner.style.display = 'none';
                    btnText.textContent = 'Iniciar Sesión';
                }
            });
            
            function showError(message) {
                errorMessage.textContent = message;
                errorMessage.style.display = 'block';
                
                // Shake animation for the card
                const card = document.querySelector('.login-card');
                card.style.animation = 'shake 0.5s ease-in-out';
                setTimeout(() => {
                    card.style.animation = '';
                }, 500);
            }
            
            // Auto-focus on password since username is pre-filled
            passwordInput.focus();
        });
        
        // Add shake animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes shake {
                0%, 100% { transform: translateX(0); }
                25% { transform: translateX(-5px); }
                75% { transform: translateX(5px); }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>