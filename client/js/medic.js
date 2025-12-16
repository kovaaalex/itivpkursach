// Medic Functions
let allPlayers = [];
let currentPlayer = null;
let currentMedicId = null;

// Initialize medic page
document.addEventListener('DOMContentLoaded', function() {
    // Check authentication
    if (!isAuthenticated()) {
        window.location.replace('index.html');
        return;
    }

    // Verify token and check role
    const token = getToken();
    API.verifyToken(token).then(result => {
        if (!result.valid) {
            window.location.replace('index.html');
            return;
        }
        const role = result.data?.role || result.data?.role_category;
        if (!role || role.toLowerCase() !== 'medic') {
            window.location.replace('index.html');
            return;
        }
        
        // Store medic ID
        currentMedicId = result.data?.person_id;
        
        updateAuthUI();
        loadPlayers();
    }).catch((error) => {
        console.error('Medic page - verify token error:', error);
        window.location.replace('index.html');
    });
});

// Load players with clearance status
async function loadPlayers() {
    try {
        const result = await API.getPlayersWithClearance();
        
        if (result.success && result.data) {
            allPlayers = result.data;
            renderPlayersList(allPlayers);
        } else {
            document.getElementById('playersList').innerHTML = '<div class="error">Ошибка загрузки игроков</div>';
        }
    } catch (error) {
        document.getElementById('playersList').innerHTML = '<div class="error">Ошибка подключения к серверу</div>';
        console.error('Load players error:', error);
    }
}

// Render players list
// Render players list
function renderPlayersList(players) {
    const list = document.getElementById('playersList');
    
    if (!players || players.length === 0) {
        list.innerHTML = '<div class="error">Игроки не найдены</div>';
        return;
    }

    list.innerHTML = players.map(player => {
        // Определяем статус на основе is_injured и clearance_status
        let statusClass = '';
        let statusText = player.clearance_status || 'Неизвестно';
        let badge = '';
        
        if (player.is_injured === 1 || player.is_injured === true) {
            statusClass = 'not-cleared'; // или 'injured'
            statusText = 'Запрещено ⚕️';
            badge = '<span class="injured-badge">ТРАВМИРОВАН</span>';
        } else {
            statusClass = 'cleared';
            statusText = 'Разрешено ✅';
        }
        
        const positionMap = {
            'Goalkeeper': 'Вратарь',
            'Defender': 'Защитник',
            'Midfielder': 'Полузащитник',
            'Forward': 'Нападающий'
        };
        
        const positionName = positionMap[player.position] || player.position;
        
        return `
            <div class="player-clearance-item" onclick="selectPlayer(${player.person_id})" data-player-id="${player.person_id}">
                <div class="player-clearance-info">
                    <div class="player-clearance-name">
                        ${player.jersey_number || '?'}. ${player.first_name} ${player.last_name}
                    </div>
                    <div class="player-clearance-position">${positionName}</div>
                    ${badge}
                </div>
                <div class="clearance-status ${statusClass}">${statusText}</div>
            </div>
        `;
    }).join('');
}

// Select player for clearance
function selectPlayer(playerId) {
    currentPlayer = allPlayers.find(p => p.person_id === playerId);
    
    if (!currentPlayer) return;

    // Update selected state
    document.querySelectorAll('.player-clearance-item').forEach(item => {
        item.classList.remove('selected');
    });
    document.querySelector(`[data-player-id="${playerId}"]`).classList.add('selected');

    // Show form section
    document.getElementById('clearanceFormSection').style.display = 'block';
    renderClearanceForm(currentPlayer);
}

// Render clearance form
function renderClearanceForm(player) {
    const clearance = player.clearance || {};
    const positionMap = {
        'Goalkeeper': 'Вратарь',
        'Defender': 'Защитник',
        'Midfielder': 'Полузащитник',
        'Forward': 'Нападающий'
    };
    
    document.getElementById('selectedPlayerInfo').innerHTML = `
        <div class="player-name">${player.first_name} ${player.last_name}</div>
        <div class="player-details">
            Позиция: ${positionMap[player.position] || player.position}<br>
            Номер: ${player.jersey_number || 'Не указан'}
        </div>
    `;
    
    document.getElementById('isCleared').value = clearance.is_cleared ? 'true' : 'false';
    document.getElementById('expiryDate').value = clearance.expiry_date ? clearance.expiry_date.split(' ')[0] : '';
    document.getElementById('notes').value = clearance.notes || '';
}

// Save clearance
async function saveClearance(event) {
    event.preventDefault();
    
    if (!currentPlayer || !currentMedicId) {
        showMessage('Ошибка: игрок или медик не выбран', 'error');
        return;
    }

    const form = event.target;
    const formData = new FormData(form);
    
    const clearanceData = {
        is_injured: formData.get('is_injured') === 'true',
        notes: formData.get('notes') || null
    };

    try {
        const result = await API.updateMedicalClearance(currentPlayer.person_id, clearanceData);
        
        if (result.success) {
            showMessage('Разрешение успешно обновлено!', 'success');
            // Reload players
            loadPlayers();
            // Re-select current player
            setTimeout(() => selectPlayer(currentPlayer.person_id), 500);
        } else {
            showMessage(result.error || 'Ошибка обновления разрешения', 'error');
        }
    } catch (error) {
        showMessage(error.message || 'Ошибка подключения к серверу', 'error');
        console.error('Save clearance error:', error);
    }
}

// Cancel clearance form
function cancelClearance() {
    document.getElementById('clearanceFormSection').style.display = 'none';
    document.querySelectorAll('.player-clearance-item').forEach(item => {
        item.classList.remove('selected');
    });
    currentPlayer = null;
}
