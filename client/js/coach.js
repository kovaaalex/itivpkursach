// Coach Functions
let allPlayers = [];
let currentPlayer = null;

// Initialize coach page
document.addEventListener('DOMContentLoaded', function() {
    // Prevent redirect loop - check if we're already on index page
    const currentPath = window.location.pathname;
    if (currentPath.includes('index.html')) {
        return; // Let main.js handle its own initialization
    }
    
    // Check if user is coach
    if (!isAuthenticated()) {
        window.location.replace('index.html'); // Use replace to avoid history entry
        return;
    }

    // Verify token and check role
    const token = getToken();
    API.verifyToken(token).then(result => {
        console.log('Coach page - verify token result:', result); // Debug
        if (!result.valid) {
            window.location.replace('index.html');
            return;
        }
        const role = result.data?.role || result.data?.role_category;
        console.log('Coach page - user role:', role); // Debug
        // Check role (case-insensitive)
        if (!role || role.toLowerCase() !== 'coach') {
            window.location.replace('index.html');
            return;
        }
        // User is coach, proceed with initialization
        updateAuthUI();
        loadPlayers();
    }).catch((error) => {
        console.error('Coach page - verify token error:', error);
        // Only redirect if it's not a UI error (like missing DOM elements)
        if (!error.message || !error.message.includes('Cannot read properties')) {
            window.location.replace('index.html');
        }
    });
});

// Show page
function showPage(page) {
    // Hide all pages
    document.querySelectorAll('.coach-page').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.sidebar-link').forEach(l => l.classList.remove('active'));

    // Show selected page
    document.getElementById(page + 'Page').classList.add('active');
    event.target.closest('.sidebar-link').classList.add('active');

    // Load data if needed
    if (page === 'squad') {
        // Squad page - can be loaded on demand
    }
}

// Load players
async function loadPlayers() {
    try {
        const result = await API.getPlayersWithStats();
        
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
function renderPlayersList(players) {
    const list = document.getElementById('playersList');
    
    if (!players || players.length === 0) {
        list.innerHTML = '<div class="error">Игроки не найдены</div>';
        return;
    }

    list.innerHTML = players.map(player => `
        <div class="player-list-item" onclick="selectPlayer(${player.person_id})" data-player-id="${player.person_id}">
            <div class="player-list-info">
                <div class="player-list-name">
                    ${player.player_info?.jersey_number || '?'}. ${player.first_name} ${player.last_name}
                </div>
                <div class="player-list-position">
                    ${getPositionName(player)} ${player.player_info?.is_injured ? '⚠️ Травмирован' : ''}
                </div>
            </div>
        </div>
    `).join('');
}

// Filter players
function filterPlayers() {
    const search = document.getElementById('playerSearch').value.toLowerCase();
    const filtered = allPlayers.filter(player => {
        const name = `${player.first_name} ${player.last_name}`.toLowerCase();
        const position = getPositionName(player).toLowerCase();
        return name.includes(search) || position.includes(search);
    });
    renderPlayersList(filtered);
}

// Select player for editing
function selectPlayer(playerId) {
    currentPlayer = allPlayers.find(p => p.person_id === playerId);
    
    if (!currentPlayer) return;

    // Update selected state
    document.querySelectorAll('.player-list-item').forEach(item => {
        item.classList.remove('selected');
    });
    document.querySelector(`[data-player-id="${playerId}"]`).classList.add('selected');

    // Show edit section
    document.getElementById('playerEditSection').style.display = 'block';
    renderEditForm(currentPlayer);
}

// Render edit form
function renderEditForm(player) {
    const content = document.getElementById('playerEditContent');
    const isGoalkeeper = player.player_info?.position === 'Goalkeeper';

    if (isGoalkeeper) {
        const stats = player.goalkeeper_stats || {};
        content.innerHTML = `
            <div class="player-edit-header">
                <h4>${player.first_name} ${player.last_name} - ${getPositionName(player)}</h4>
            </div>
            <form id="statsForm" onsubmit="saveStats(event)">
                <div class="stats-form">
                    <div class="stat-input-group">
                        <label>Ныряние (0-100)</label>
                        <input type="number" name="diving" min="0" max="100" value="${stats.diving || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Игра руками (0-100)</label>
                        <input type="number" name="handling" min="0" max="100" value="${stats.handling || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Удары ногой (0-100)</label>
                        <input type="number" name="kicking" min="0" max="100" value="${stats.kicking || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Рефлексы (0-100)</label>
                        <input type="number" name="reflexes" min="0" max="100" value="${stats.reflexes || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Позиционирование (0-100)</label>
                        <input type="number" name="positioning" min="0" max="100" value="${stats.positioning || 0}" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="margin-top: 1.5rem;">Сохранить изменения</button>
            </form>
        `;
    } else {
        const stats = player.stats || {};
        content.innerHTML = `
            <div class="player-edit-header">
                <h4>${player.first_name} ${player.last_name} - ${getPositionName(player)}</h4>
            </div>
            <form id="statsForm" onsubmit="saveStats(event)">
                <div class="stats-form">
                    <div class="stat-input-group">
                        <label>Скорость (0-100)</label>
                        <input type="number" name="pace" min="0" max="100" value="${stats.pace || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Навесы (0-100)</label>
                        <input type="number" name="crossing" min="0" max="100" value="${stats.crossing || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Удар (0-100)</label>
                        <input type="number" name="shooting" min="0" max="100" value="${stats.shooting || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Завершение (0-100)</label>
                        <input type="number" name="finishing" min="0" max="100" value="${stats.finishing || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Точность ударов (0-100)</label>
                        <input type="number" name="shot_accuracy" min="0" max="100" value="${stats.shot_accuracy || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Передачи (0-100)</label>
                        <input type="number" name="passing" min="0" max="100" value="${stats.passing || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Креативность (0-100)</label>
                        <input type="number" name="creativity" min="0" max="100" value="${stats.creativity || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Командная игра (0-100)</label>
                        <input type="number" name="teamwork" min="0" max="100" value="${stats.teamwork || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Дриблинг (0-100)</label>
                        <input type="number" name="dribbling" min="0" max="100" value="${stats.dribbling || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Сила (0-100)</label>
                        <input type="number" name="strength" min="0" max="100" value="${stats.strength || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Отбор (0-100)</label>
                        <input type="number" name="tackling" min="0" max="100" value="${stats.tackling || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Перехваты (0-100)</label>
                        <input type="number" name="interceptions" min="0" max="100" value="${stats.interceptions || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Блокировка ударов (0-100)</label>
                        <input type="number" name="blocked_shots" min="0" max="100" value="${stats.blocked_shots || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Игра головой в атаке (0-100)</label>
                        <input type="number" name="forward_heading" min="0" max="100" value="${stats.forward_heading || 0}" required>
                    </div>
                    <div class="stat-input-group">
                        <label>Выносливость (0-100)</label>
                        <input type="number" name="stamina" min="0" max="100" value="${stats.stamina || 0}" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="margin-top: 1.5rem;">Сохранить изменения</button>
            </form>
        `;
    }
}

// Save stats
async function saveStats(event) {
    event.preventDefault();
    
    if (!currentPlayer) {
        showMessage('Игрок не выбран', 'error');
        return;
    }

    const form = event.target;
    const formData = new FormData(form);
    const isGoalkeeper = currentPlayer.player_info?.position === 'Goalkeeper';

    let statsData = {};
    if (isGoalkeeper) {
        statsData.goalkeeper_stats = {
            diving: parseInt(formData.get('diving')),
            handling: parseInt(formData.get('handling')),
            kicking: parseInt(formData.get('kicking')),
            reflexes: parseInt(formData.get('reflexes')),
            positioning: parseInt(formData.get('positioning'))
        };
    } else {
        statsData.stats = {
            pace: parseInt(formData.get('pace')),
            crossing: parseInt(formData.get('crossing')),
            shooting: parseInt(formData.get('shooting')),
            finishing: parseInt(formData.get('finishing')),
            shot_accuracy: parseInt(formData.get('shot_accuracy')),
            passing: parseInt(formData.get('passing')),
            creativity: parseInt(formData.get('creativity')),
            teamwork: parseInt(formData.get('teamwork')),
            dribbling: parseInt(formData.get('dribbling')),
            strength: parseInt(formData.get('strength')),
            tackling: parseInt(formData.get('tackling')),
            interceptions: parseInt(formData.get('interceptions')),
            blocked_shots: parseInt(formData.get('blocked_shots')),
            forward_heading: parseInt(formData.get('forward_heading')),
            stamina: parseInt(formData.get('stamina'))
        };
    }

    try {
        const result = await API.updatePlayerStats(currentPlayer.person_id, statsData);
        
        if (result.success) {
            showMessage('Статистика успешно обновлена!', 'success');
            // Reload players to get updated data
            loadPlayers();
            // Re-select current player
            setTimeout(() => selectPlayer(currentPlayer.person_id), 500);
        } else {
            showMessage(result.error || 'Ошибка обновления статистики', 'error');
        }
    } catch (error) {
        showMessage(error.message || 'Ошибка подключения к серверу', 'error');
        console.error('Save stats error:', error);
    }
}

// Generate squad
async function generateSquad() {
    const resultDiv = document.getElementById('squadResult');
    resultDiv.innerHTML = '<div class="loading">Генерация состава...</div>';

    try {
        const result = await API.generateSquad();
        
        if (result.success && result.data) {
            renderSquad(result.data);
        } else {
            resultDiv.innerHTML = '<div class="error">Ошибка генерации состава</div>';
        }
    } catch (error) {
        resultDiv.innerHTML = '<div class="error">Ошибка подключения к серверу</div>';
        console.error('Generate squad error:', error);
    }
}

// Render squad
function renderSquad(squad) {
    const resultDiv = document.getElementById('squadResult');
    
    const positionLabels = {
        'goalkeeper': 'Вратарь',
        'left_back': 'Левый защитник',
        'right_back': 'Правый защитник',
        'center_backs': 'Центральные защитники',
        'defensive_midfielders': 'Опорные полузащитники',
        'attacking_midfielder': 'Атакующий полузащитник',
        'striker': 'Нападающий',
        'left_winger': 'Левый вингер',
        'right_winger': 'Правый вингер'
    };

    resultDiv.innerHTML = `
        <div class="squad-formation">
            ${Object.entries(squad).map(([key, players]) => {
                const label = positionLabels[key] || key;
                const playersArray = Array.isArray(players) ? players : [players];
                const count = playersArray.filter(p => p !== null).length;
                
                return `
                    <div class="squad-position-group">
                        <div class="squad-position-title">${label} ${count > 1 ? `(${count})` : ''}</div>
                        ${playersArray.length > 0 && playersArray[0] ? 
                            playersArray.map(player => `
                                <div class="squad-player-card">
                                    <div class="squad-player-number">${player.player_info?.jersey_number || '?'}</div>
                                    <div class="squad-player-name">${player.first_name} ${player.last_name}</div>
                                    <div class="squad-player-rating">Рейтинг: ${calculatePlayerRating(player)}</div>
                                </div>
                            `).join('') :
                            '<div class="empty-position">Нет игрока</div>'
                        }
                    </div>
                `;
            }).join('')}
        </div>
    `;
}

// Calculate player rating
function calculatePlayerRating(player) {
    if (player.player_info?.position === 'Goalkeeper' && player.goalkeeper_stats) {
        const stats = player.goalkeeper_stats;
        return Math.round((stats.diving + stats.handling + stats.kicking + stats.reflexes + stats.positioning) / 5);
    } else if (player.stats) {
        const stats = player.stats;
        return Math.round((stats.pace + stats.shooting + stats.finishing + stats.passing + 
                          stats.dribbling + stats.strength + stats.tackling + stats.stamina) / 8);
    }
    return 0;
}

// Get position name (reuse from players.js)
function getPositionName(player) {
    if (player.player_info?.position) {
        const positionMap = {
            'Goalkeeper': 'Вратарь',
            'Defender': 'Защитник',
            'Midfielder': 'Полузащитник',
            'Forward': 'Нападающий'
        };
        return positionMap[player.player_info.position] || player.player_info.position;
    }
    return 'Позиция не определена';
}

// showMessage is already defined in auth.js, so we can use it directly

