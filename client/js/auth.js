// Auth Functions
function getToken() {
    return localStorage.getItem('token');
}

function setToken(token) {
    localStorage.setItem('token', token);
}

function removeToken() {
    localStorage.removeItem('token');
}

function getUserEmail() {
    return localStorage.getItem('userEmail');
}

function setUserEmail(email) {
    localStorage.setItem('userEmail', email);
}

function removeUserEmail() {
    localStorage.removeItem('userEmail');
}

function isAuthenticated() {
    return !!getToken();
}

// Modal functions
function openLoginModal() {
    document.getElementById('loginModal').style.display = 'block';
}

function closeLoginModal() {
    document.getElementById('loginModal').style.display = 'none';
    document.getElementById('loginForm').reset();
}

function openRegisterModal() {
    document.getElementById('registerModal').style.display = 'block';
}

function closeRegisterModal() {
    document.getElementById('registerModal').style.display = 'none';
    document.getElementById('registerForm').reset();
}

// Login handler
async function handleLogin(event) {
    event.preventDefault();
    const email = document.getElementById('loginEmail').value;
    const password = document.getElementById('loginPassword').value;

    try {
        const result = await API.login(email, password);
        
        if (result.token) {
            setToken(result.token);
            setUserEmail(result.user?.email || email);
            updateAuthUI();
            closeLoginModal();
            showMessage('Успешный вход!', 'success');
            
            // Check role and redirect to appropriate page
            const role = result.user?.role || result.user?.role_category;
            if (role) {
                const roleLower = role.toLowerCase();
                setTimeout(() => {
                    if (roleLower === 'coach') {
                        window.location.href = 'coach.html';
                    } else if (roleLower === 'medic') {
                        window.location.href = 'medic.html';
                    } else if (roleLower === 'admin') {
                        window.location.href = 'admin.html';
                    } else if (roleLower === 'player') {
                        window.location.href = 'player.html';
                    } else {
                        // Reload players for regular users
                        if (typeof loadPlayers === 'function') {
                            loadPlayers();
                        }
                    }
                }, 500);
            } else {
                // Reload players for regular users
                if (typeof loadPlayers === 'function') {
                    loadPlayers();
                }
            }
        } else {
            showMessage(result.error || 'Ошибка входа', 'error');
        }
    } catch (error) {
        const errorMessage = error.message || 'Ошибка подключения к серверу';
        showMessage(errorMessage, 'error');
        console.error('Login error:', error);
    }
}

// Register handler
async function handleRegister(event) {
    event.preventDefault();
    const email = document.getElementById('registerEmail').value;
    const password = document.getElementById('registerPassword').value;

    try {
        const result = await API.register(email, password);
        
        if (result.status === 'created' || result.status === 'updated') {
            showMessage(result.message || 'Регистрация успешна! Теперь войдите.', 'success');
            closeRegisterModal();
            setTimeout(() => openLoginModal(), 1000);
        } else {
            showMessage(result.message || result.error || 'Ошибка регистрации', 'error');
        }
    } catch (error) {
        const errorMessage = error.message || 'Ошибка подключения к серверу';
        showMessage(errorMessage, 'error');
        console.error('Register error:', error);
    }
}

// Logout handler
function logout() {
    removeToken();
    removeUserEmail();
    updateAuthUI();
    showMessage('Вы вышли из системы', 'success');
}

// Update auth UI
function updateAuthUI() {
    const authButtons = document.getElementById('authButtons');
    const userInfo = document.getElementById('userInfo');
    const userEmail = document.getElementById('userEmail');

    // Check if elements exist (they might not be on all pages)
    if (isAuthenticated()) {
        if (authButtons) {
            authButtons.style.display = 'none';
        }
        if (userInfo) {
            userInfo.style.display = 'flex';
        }
        if (userEmail) {
            userEmail.textContent = getUserEmail();
        }
    } else {
        if (authButtons) {
            authButtons.style.display = 'flex';
        }
        if (userInfo) {
            userInfo.style.display = 'none';
        }
    }
}

// Show message
function showMessage(message, type) {
    const messageDiv = document.createElement('div');
    messageDiv.className = type;
    messageDiv.textContent = message;
    messageDiv.style.position = 'fixed';
    messageDiv.style.top = '20px';
    messageDiv.style.right = '20px';
    messageDiv.style.zIndex = '10000';
    messageDiv.style.minWidth = '300px';
    
    document.body.appendChild(messageDiv);
    
    setTimeout(() => {
        messageDiv.remove();
    }, 3000);
}

