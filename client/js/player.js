// Player Functions
let currentPlayerId = null;

// Initialize player page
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
        if (!role || role.toLowerCase() !== 'player') {
            window.location.replace('index.html');
            return;
        }
        
        // Get player ID from token
        currentPlayerId = result.data?.person_id;
        
        updateAuthUI();
        loadPlayerAnalysis();
    }).catch((error) => {
        console.error('Player page - verify token error:', error);
        window.location.replace('index.html');
    });
});

// Load player analysis
async function loadPlayerAnalysis() {
    try {
        const result = await API.getPlayerAnalysis(currentPlayerId);
        
        if (result.success && result.data) {
            document.getElementById('loadingMessage').style.display = 'none';
            document.getElementById('playerContent').style.display = 'block';
            
            renderPlayerInfo(result.data.player_info);
            renderAnalysis(result.data.analysis);
            renderInjuries(result.data.injuries);
        } else {
            document.getElementById('loadingMessage').textContent = 'Ошибка загрузки данных';
        }
    } catch (error) {
        document.getElementById('loadingMessage').textContent = 'Ошибка подключения к серверу';
        console.error('Load player analysis error:', error);
    }
}

// Render player info
function renderPlayerInfo(player) {
    document.getElementById('playerName').textContent = `${player.first_name} ${player.last_name}`;
    
    const positionMap = {
        'Goalkeeper': 'Вратарь',
        'Defender': 'Защитник',
        'Midfielder': 'Полузащитник',
        'Forward': 'Нападающий'
    };
    
    const positionName = positionMap[player.player_info?.position] || player.player_info?.position || 'Не указана';
    
    const basicInfo = `
        <div><strong>Позиция:</strong> ${positionName}</div>
        <div><strong>Номер:</strong> ${player.player_info?.jersey_number || 'Не указан'}</div>
        ${player.nationality ? `<div><strong>Национальность:</strong> ${player.nationality}</div>` : ''}
        ${player.date_of_birth ? `<div><strong>Дата рождения:</strong> ${new Date(player.date_of_birth).toLocaleDateString('ru-RU')}</div>` : ''}
        ${player.player_info?.is_injured ? '<div><strong>Статус:</strong> <span style="color: #f44336;">Травмирован</span></div>' : ''}
    `;
    
    document.getElementById('playerBasicInfo').innerHTML = basicInfo;
}

// Render analysis
function renderAnalysis(analysis) {
    if (!analysis) {
        document.getElementById('overallRating').textContent = '0';
        return;
    }
    
    // Overall rating
    document.getElementById('overallRating').textContent = analysis.overall_rating || 0;
    
    // Strengths
    const strengthsList = document.getElementById('strengthsList');
    if (analysis.strengths && analysis.strengths.length > 0) {
        strengthsList.innerHTML = analysis.strengths.map(strength => `
            <div class="stat-item">
                <div>
                    <div class="stat-item-name">${strength.stat}</div>
                    ${strength.is_important ? '<div class="stat-item-important">Важно для позиции</div>' : ''}
                </div>
                <div class="stat-item-value ${strength.category}">${strength.value}</div>
            </div>
        `).join('');
    } else {
        strengthsList.innerHTML = '<div style="color: #999; font-style: italic;">Сильные стороны не определены</div>';
    }
    
    // Weaknesses
    const weaknessesList = document.getElementById('weaknessesList');
    if (analysis.weaknesses && analysis.weaknesses.length > 0) {
        weaknessesList.innerHTML = analysis.weaknesses.map(weakness => `
            <div class="stat-item">
                <div>
                    <div class="stat-item-name">${weakness.stat}</div>
                    ${weakness.is_important ? '<div class="stat-item-important">Важно для позиции</div>' : ''}
                </div>
                <div class="stat-item-value ${weakness.category}">${weakness.value}</div>
            </div>
        `).join('');
    } else {
        weaknessesList.innerHTML = '<div style="color: #999; font-style: italic;">Слабые стороны не определены</div>';
    }
    
    // Stats breakdown
    const statsBreakdown = document.getElementById('statsBreakdown');
    if (analysis.stats_breakdown && analysis.stats_breakdown.length > 0) {
        statsBreakdown.innerHTML = analysis.stats_breakdown.map(stat => `
            <div class="stat-card ${stat.is_important ? 'important' : ''}">
                <div class="stat-card-name">${stat.name}</div>
                <div class="stat-card-value">${stat.value}</div>
            </div>
        `).join('');
    } else {
        statsBreakdown.innerHTML = '<div style="color: #999; font-style: italic;">Статистика недоступна</div>';
    }
}

// Render injuries
// Render injuries
function renderInjuries(injuries) {
    const injuriesList = document.getElementById('injuriesList');
    
    if (!injuries || injuries.length === 0) {
        injuriesList.innerHTML = '<div class="no-injuries">История травм отсутствует</div>';
        return;
    }
    
    // Сортируем по дате травмы (от новых к старым)
    injuries.sort((a, b) => new Date(b.date_injured) - new Date(a.date_injured));
    
    injuriesList.innerHTML = injuries.map(injury => {
        // Форматируем даты
        const injuryDate = injury.date_injured ? 
            new Date(injury.date_injured).toLocaleDateString('ru-RU') : 
            'Не указана';
        
        let recoveryStatus = '';
        let statusClass = '';
        
        if (injury.date_recovered) {
            const recoveryDate = new Date(injury.date_recovered).toLocaleDateString('ru-RU');
            recoveryStatus = `<div class="recovery-status recovered">Выздоровел: ${recoveryDate}</div>`;
            statusClass = 'recovered';
        } else {
            // Рассчитываем примерные дни восстановления
            const injuredDate = new Date(injury.date_injured);
            const today = new Date();
            const daysInjured = Math.floor((today - injuredDate) / (1000 * 60 * 60 * 24));
            
            recoveryStatus = `
                <div class="recovery-status active">
                    <div>В процессе восстановления</div>
                    <div class="recovery-days">${daysInjured} дней с момента травмы</div>
                </div>
            `;
            statusClass = 'active';
        }
        
        return `
            <div class="injury-item ${statusClass}">
                <div class="injury-header">
                    <div class="injury-name">${injury.injury_name || 'Травма'}</div>
                    <div class="injury-date">${injuryDate}</div>
                </div>
                
                <div class="injury-details">
                    ${injury.min_recovery_days ? 
                        `<div class="recovery-info">
                            <strong>Минимальный срок восстановления:</strong> ${injury.min_recovery_days} дней
                        </div>` 
                        : ''
                    }
                </div>
                
                ${recoveryStatus}
            </div>
        `;
    }).join('');
}
