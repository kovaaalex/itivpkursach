// Players Functions
let playersData = [];

// Load players
async function loadPlayers() {
    const playersGrid = document.getElementById('playersGrid');
    playersGrid.innerHTML = '<div class="loading">Загрузка игроков...</div>';

    try {
        const result = await API.getPlayersWithStats();
        
        if (result.success && result.data) {
            playersData = result.data;
            renderPlayers(playersData);
        } else {
            playersGrid.innerHTML = '<div class="error">Ошибка загрузки игроков</div>';
        }
    } catch (error) {
        playersGrid.innerHTML = '<div class="error">Ошибка подключения к серверу</div>';
        console.error('Load players error:', error);
    }
}

// Render players
function renderPlayers(players) {
    const playersGrid = document.getElementById('playersGrid');
    
    if (!players || players.length === 0) {
        playersGrid.innerHTML = '<div class="error">Игроки не найдены</div>';
        return;
    }

    playersGrid.innerHTML = players.map(player => `
        <div class="player-card ${player.player_info?.is_injured ? 'injured' : ''}" onclick="openPlayerModal(${player.person_id})">
            <div class="player-card-header">
                <div class="player-number">${player.player_info?.jersey_number || player.person_id || '?'}</div>
                ${player.player_info?.is_injured ? '<div class="injury-badge" title="Травмирован">⚠️</div>' : ''}
            </div>
            <div class="player-name">${player.first_name} ${player.last_name}</div>
            <div class="player-position">${getPositionName(player)}</div>
            <div class="player-country">${player.nationality || 'Не указана'}</div>
        </div>
    `).join('');
}

// Get position name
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
    
    if (player.player_info?.detailed_positions) {
        return player.player_info.detailed_positions;
    }
    
    // Fallback на логику из статистики
    if (player.stats) {
        const stats = player.stats;
        const attacking = (stats.shooting + stats.finishing + stats.dribbling) / 3;
        const defending = (stats.tackling + stats.interceptions + stats.blocked_shots) / 3;
        const midfield = (stats.passing + stats.creativity + stats.teamwork) / 3;
        
        if (attacking > defending && attacking > midfield) {
            return 'Нападающий';
        } else if (defending > attacking && defending > midfield) {
            return 'Защитник';
        } else {
            return 'Полузащитник';
        }
    }
    
    return 'Позиция не определена';
}

// Calculate overall rating
function calculateOverallRating(stats) {
    if (!stats) return 0;
    
    const total = stats.pace + stats.crossing + stats.shooting + stats.finishing +
                  stats.shot_accuracy + stats.passing + stats.creativity + stats.teamwork +
                  stats.dribbling + stats.strength + stats.tackling + stats.interceptions +
                  stats.blocked_shots + stats.forward_heading + stats.stamina;
    
    return Math.round(total / 15);
}

// Open player modal
async function openPlayerModal(playerId) {
    const modal = document.getElementById('playerModal');
    const content = document.getElementById('playerModalContent');
    
    content.innerHTML = '<div class="loading">Загрузка данных игрока...</div>';
    modal.style.display = 'block';

    try {
        const result = await API.getPlayerWithStats(playerId);
        
        if (result.success && result.data) {
            renderPlayerModal(result.data);
        } else {
            content.innerHTML = '<div class="error">Ошибка загрузки данных игрока</div>';
        }
    } catch (error) {
        content.innerHTML = '<div class="error">Ошибка подключения к серверу</div>';
        console.error('Load player error:', error);
    }
}

// Render player modal
function renderPlayerModal(player) {
    const content = document.getElementById('playerModalContent');
    
    content.innerHTML = `
        <h2>${player.first_name} ${player.last_name}</h2>
        <div class="player-details">
            <div class="player-info-section">
                <h3>Информация</h3>
                <div class="player-info-item">
                    <div class="player-info-label">Номер</div>
                    <div class="player-info-value">${player.player_info?.jersey_number || player.person_id || 'Не указан'}</div>
                </div>
                <div class="player-info-item">
                    <div class="player-info-label">Позиция</div>
                    <div class="player-info-value">${getPositionName(player)}</div>
                </div>
                ${player.player_info?.detailed_positions ? `
                <div class="player-info-item">
                    <div class="player-info-label">Детальная позиция</div>
                    <div class="player-info-value">${player.player_info.detailed_positions}</div>
                </div>
                ` : ''}
                <div class="player-info-item">
                    <div class="player-info-label">Национальность</div>
                    <div class="player-info-value">${player.nationality || 'Не указана'}</div>
                </div>
                <div class="player-info-item">
                    <div class="player-info-label">Дата рождения</div>
                    <div class="player-info-value">${player.date_of_birth || 'Не указана'}</div>
                </div>
                ${player.player_info?.height ? `
                <div class="player-info-item">
                    <div class="player-info-label">Рост</div>
                    <div class="player-info-value">${player.player_info.height} см</div>
                </div>
                ` : ''}
                ${player.player_info?.weight ? `
                <div class="player-info-item">
                    <div class="player-info-label">Вес</div>
                    <div class="player-info-value">${player.player_info.weight} кг</div>
                </div>
                ` : ''}
                <div class="player-info-item">
                    <div class="player-info-label">Контракт</div>
                    <div class="player-info-value">${formatContract(player)}</div>
                </div>
                <div class="player-info-item">
                    <div class="player-info-label">Зарплата</div>
                    <div class="player-info-value">${player.salary ? formatSalary(player.salary) : 'Не указана'}</div>
                </div>
                ${player.player_info?.market_value_eur ? `
                <div class="player-info-item">
                    <div class="player-info-label">Рыночная стоимость</div>
                    <div class="player-info-value">${formatSalary(player.player_info.market_value_eur)}</div>
                </div>
                ` : ''}
                ${player.player_info?.is_injured ? `
                <div class="player-info-item">
                    <div class="player-info-label">Статус</div>
                    <div class="player-info-value" style="color: red;">Травмирован</div>
                </div>
                ` : ''}
            </div>
            
            ${player.player_info ? `
            <div class="player-info-section">
                <h3>Матчевая статистика</h3>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-card-label">Голы</div>
                        <div class="stat-card-value">${player.player_info.goals_scored || 0}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card-label">Ассисты</div>
                        <div class="stat-card-value">${player.player_info.assists || 0}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card-label">Матчей</div>
                        <div class="stat-card-value">${player.player_info.count_matches || 0}</div>
                    </div>
                    ${player.player_info.position === 'Goalkeeper' ? `
                    <div class="stat-card">
                        <div class="stat-card-label">Пропущено голов</div>
                        <div class="stat-card-value">${player.player_info.goals_conceded || 0}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card-label">Сухие матчи</div>
                        <div class="stat-card-value">${player.player_info.clean_sheets || 0}</div>
                    </div>
                    ` : ''}
                </div>
            </div>
            ` : ''}
            
            ${player.player_info?.position === 'Goalkeeper' && player.goalkeeper_stats ? `
                <div class="player-info-section">
                    <h3>Статистика вратаря</h3>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-card-label">Ныряние</div>
                            <div class="stat-card-value">${player.goalkeeper_stats.diving}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-card-label">Игра руками</div>
                            <div class="stat-card-value">${player.goalkeeper_stats.handling}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-card-label">Удары ногой</div>
                            <div class="stat-card-value">${player.goalkeeper_stats.kicking}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-card-label">Рефлексы</div>
                            <div class="stat-card-value">${player.goalkeeper_stats.reflexes}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-card-label">Позиционирование</div>
                            <div class="stat-card-value">${player.goalkeeper_stats.positioning}</div>
                        </div>
                    </div>
                </div>
            ` : player.stats ? `
                <div class="player-info-section">
                    <h3>Статистика</h3>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-card-label">Общий рейтинг</div>
                            <div class="stat-card-value">${calculateOverallRating(player.stats)}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-card-label">Скорость</div>
                            <div class="stat-card-value">${player.stats.pace}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-card-label">Удар</div>
                            <div class="stat-card-value">${player.stats.shooting}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-card-label">Завершение</div>
                            <div class="stat-card-value">${player.stats.finishing}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-card-label">Передачи</div>
                            <div class="stat-card-value">${player.stats.passing}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-card-label">Дриблинг</div>
                            <div class="stat-card-value">${player.stats.dribbling}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-card-label">Сила</div>
                            <div class="stat-card-value">${player.stats.strength}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-card-label">Отбор</div>
                            <div class="stat-card-value">${player.stats.tackling}</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-card-label">Выносливость</div>
                            <div class="stat-card-value">${player.stats.stamina}</div>
                        </div>
                    </div>
                </div>
            ` : '<div class="player-info-section"><p>Статистика отсутствует</p></div>'}
        </div>
    `;
}

// Close player modal
function closePlayerModal() {
    document.getElementById('playerModal').style.display = 'none';
}

// Format contract
function formatContract(player) {
    if (!player.contract_start_date && !player.contract_end_date) {
        return 'Не указан';
    }
    const start = player.contract_start_date ? new Date(player.contract_start_date).getFullYear() : '?';
    const end = player.contract_end_date ? new Date(player.contract_end_date).getFullYear() : '?';
    return `${start} - ${end}`;
}

// Format salary
function formatSalary(salary) {
    return new Intl.NumberFormat('ru-RU', {
        style: 'currency',
        currency: 'EUR',
        maximumFractionDigits: 0
    }).format(salary);
}

// Close modal when clicking outside
window.onclick = function(event) {
    const loginModal = document.getElementById('loginModal');
    const registerModal = document.getElementById('registerModal');
    const playerModal = document.getElementById('playerModal');
    
    if (event.target === loginModal) {
        closeLoginModal();
    }
    if (event.target === registerModal) {
        closeRegisterModal();
    }
    if (event.target === playerModal) {
        closePlayerModal();
    }
}

