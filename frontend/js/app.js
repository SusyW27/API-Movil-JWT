// Configuración de la API
const API_URL = 'http://localhost/api_movil';
let tokenActual = '';

// Esperar que el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    console.log('🚀 Frontend cargado');
    
    // Verificar conexión con la API
    verificarConexion();
    
    // Configurar event listeners
    document.getElementById('btnRegistrar').addEventListener('click', registrarUsuario);
    document.getElementById('btnLogin').addEventListener('click', iniciarSesion);
    document.getElementById('btnPerfil').addEventListener('click', verPerfil);
    document.getElementById('btnUsuarios').addEventListener('click', listarUsuarios);
});

// Verificar conexión con la API
async function verificarConexion() {
    const statusDiv = document.getElementById('connectionStatus');
    
    try {
        console.log('Verificando conexión con:', `${API_URL}/`);
        
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 5000);
        
        const response = await fetch(`${API_URL}/`, {
            method: 'GET',
            signal: controller.signal
        });
        
        clearTimeout(timeoutId);
        
        if (response.ok) {
            const data = await response.json();
            console.log('✅ Conexión exitosa:', data);
            statusDiv.innerHTML = '✅ Conectado a la API - Todo funciona correctamente';
            statusDiv.className = 'connection-status connected';
        } else {
            throw new Error(`HTTP ${response.status}`);
        }
    } catch (error) {
        console.error('❌ Error de conexión:', error);
        statusDiv.innerHTML = '❌ No se pudo conectar con la API. Asegúrate de que XAMPP esté corriendo y la API esté disponible.';
        statusDiv.className = 'connection-status error';
    }
}

// Mostrar loading en botón
function setButtonLoading(button, loading) {
    if (loading) {
        button.disabled = true;
        button.dataset.originalText = button.innerText;
        button.innerText = 'Procesando...';
    } else {
        button.disabled = false;
        button.innerText = button.dataset.originalText;
    }
}

// Mostrar respuesta en un div
function mostrarRespuesta(elementId, mensaje, tipo) {
    const div = document.getElementById(elementId);
    div.innerHTML = mensaje;
    div.className = `response ${tipo}`;
    
    // Auto limpiar luego de 5 segundos para mensajes de éxito/error
    if (elementId !== 'perfilResponse' && elementId !== 'usuariosResponse') {
        setTimeout(() => {
            if (div.innerHTML === mensaje) {
                div.innerHTML = '';
                div.className = 'response';
            }
        }, 5000);
    }
}

// Registrar usuario
async function registrarUsuario() {
    const nombre = document.getElementById('regNombre').value;
    const email = document.getElementById('regEmail').value;
    const password = document.getElementById('regPassword').value;
    
    if (!nombre || !email || !password) {
        mostrarRespuesta('regResponse', '❌ Por favor completa todos los campos', 'error');
        return;
    }
    
    if (password.length < 6) {
        mostrarRespuesta('regResponse', '❌ La contraseña debe tener al menos 6 caracteres', 'error');
        return;
    }
    
    const button = document.getElementById('btnRegistrar');
    setButtonLoading(button, true);
    
    try {
        console.log('Registrando usuario:', email);
        
        const response = await fetch(`${API_URL}/api/register`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ nombre, email, password })
        });
        
        const data = await response.json();
        console.log('Respuesta registro:', data);
        
        if (response.ok) {
            mostrarRespuesta('regResponse', `✅ ${data.message}<br>📧 Email: ${data.usuario.email}<br>🆔 ID: ${data.usuario.id}`, 'success');
            
            // Limpiar campos
            document.getElementById('regNombre').value = '';
            document.getElementById('regEmail').value = '';
            document.getElementById('regPassword').value = '';
        } else {
            mostrarRespuesta('regResponse', `❌ Error: ${data.error || 'Error desconocido'}`, 'error');
        }
    } catch (error) {
        console.error('Error en registro:', error);
        mostrarRespuesta('regResponse', `❌ Error de conexión: ${error.message}`, 'error');
    } finally {
        setButtonLoading(button, false);
    }
}

// Iniciar sesión
async function iniciarSesion() {
    const email = document.getElementById('loginEmail').value;
    const password = document.getElementById('loginPassword').value;
    
    if (!email || !password) {
        mostrarRespuesta('loginResponse', '❌ Por favor completa email y contraseña', 'error');
        return;
    }
    
    const button = document.getElementById('btnLogin');
    setButtonLoading(button, true);
    
    try {
        console.log('Iniciando sesión:', email);
        
        const response = await fetch(`${API_URL}/api/login`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password })
        });
        
        const data = await response.json();
        console.log('Respuesta login:', data);
        
        if (response.ok) {
            tokenActual = data.jwt;
            mostrarRespuesta('loginResponse', `✅ ${data.message}<br>👋 ¡Bienvenido/a ${data.usuario.nombre}!`, 'success');
            
            const tokenDisplay = document.getElementById('tokenDisplay');
            tokenDisplay.style.display = 'block';
            tokenDisplay.innerHTML = `🔑 Token JWT válido por 24 horas<br>${tokenActual.substring(0, 80)}...`;
            
            const sessionStatus = document.getElementById('sessionStatus');
            sessionStatus.innerHTML = '✅ Sesión activa - Puedes acceder a datos protegidos';
            sessionStatus.style.background = '#c6f6d5';
            
            document.getElementById('loginPassword').value = '';
        } else {
            mostrarRespuesta('loginResponse', `❌ Error: ${data.error || 'Credenciales inválidas'}`, 'error');
            tokenActual = '';
        }
    } catch (error) {
        console.error('Error en login:', error);
        mostrarRespuesta('loginResponse', `❌ Error de conexión: ${error.message}`, 'error');
    } finally {
        setButtonLoading(button, false);
    }
}

// Ver perfil
async function verPerfil() {
    if (!tokenActual) {
        mostrarRespuesta('perfilResponse', '❌ Primero debes iniciar sesión', 'error');
        return;
    }
    
    const button = document.getElementById('btnPerfil');
    setButtonLoading(button, true);
    
    try {
        console.log('Obteniendo perfil...');
        
        const response = await fetch(`${API_URL}/api/perfil`, {
            method: 'GET',
            headers: { 'Authorization': `Bearer ${tokenActual}` }
        });
        
        const data = await response.json();
        console.log('Respuesta perfil:', data);
        
        if (response.ok) {
            mostrarRespuesta('perfilResponse', `✅ Perfil de Usuario<br><br><pre>${JSON.stringify(data.perfil, null, 2)}</pre>`, 'success');
        } else if (response.status === 401) {
            mostrarRespuesta('perfilResponse', '❌ Token expirado o inválido. Por favor inicia sesión nuevamente', 'error');
            tokenActual = '';
            document.getElementById('sessionStatus').innerHTML = '⚠️ Sesión expirada - Inicia sesión nuevamente';
            document.getElementById('sessionStatus').style.background = '#fed7d7';
        } else {
            mostrarRespuesta('perfilResponse', `❌ Error: ${data.error || 'Error desconocido'}`, 'error');
        }
    } catch (error) {
        console.error('Error al obtener perfil:', error);
        mostrarRespuesta('perfilResponse', `❌ Error de conexión: ${error.message}`, 'error');
    } finally {
        setButtonLoading(button, false);
    }
}

// Listar usuarios
async function listarUsuarios() {
    if (!tokenActual) {
        mostrarRespuesta('usuariosResponse', '❌ Primero debes iniciar sesión', 'error');
        return;
    }
    
    const button = document.getElementById('btnUsuarios');
    setButtonLoading(button, true);
    
    try {
        console.log('Listando usuarios...');
        
        const response = await fetch(`${API_URL}/api/usuarios`, {
            method: 'GET',
            headers: { 'Authorization': `Bearer ${tokenActual}` }
        });
        
        const data = await response.json();
        console.log('Respuesta usuarios:', data);
        
        if (response.ok) {
            mostrarRespuesta('usuariosResponse', `✅ Total de usuarios registrados: ${data.total}<br><br><pre>${JSON.stringify(data.usuarios, null, 2)}</pre>`, 'success');
        } else if (response.status === 401) {
            mostrarRespuesta('usuariosResponse', '❌ Token expirado o inválido. Por favor inicia sesión nuevamente', 'error');
        } else {
            mostrarRespuesta('usuariosResponse', `❌ Error: ${data.error || 'Error desconocido'}`, 'error');
        }
    } catch (error) {
        console.error('Error al listar usuarios:', error);
        mostrarRespuesta('usuariosResponse', `❌ Error de conexión: ${error.message}`, 'error');
    } finally {
        setButtonLoading(button, false);
    }
}