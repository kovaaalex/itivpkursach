// Admin Functions
let allPersons = [];
let currentPersonId = null;
let isEditMode = false;

// Initialize admin page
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
        if (!role || role.toLowerCase() !== 'admin') {
            window.location.replace('index.html');
            return;
        }
        
        updateAuthUI();
        loadPersons();
    }).catch((error) => {
        console.error('Admin page - verify token error:', error);
        window.location.replace('index.html');
    });
});

// Load all persons
async function loadPersons() {
    try {
        const result = await API.getAllPersons();
        
        if (result.success && result.data) {
            allPersons = result.data;
            renderPersonsList(allPersons);
        } else {
            document.getElementById('personsList').innerHTML = '<div class="error">Ошибка загрузки участников</div>';
        }
    } catch (error) {
        document.getElementById('personsList').innerHTML = '<div class="error">Ошибка подключения к серверу</div>';
        console.error('Load persons error:', error);
    }
}

// Render persons list
function renderPersonsList(persons) {
    const list = document.getElementById('personsList');
    
    if (!persons || persons.length === 0) {
        list.innerHTML = '<div class="error">Участники не найдены</div>';
        return;
    }

    const roleMap = {
        'player': 'Игрок',
        'coach': 'Тренер',
        'medic': 'Медик',
        'staff': 'Персонал'
    };

    list.innerHTML = persons.map(person => {
        const roleName = roleMap[person.role_category] || person.role_category;
        const details = [];
        
        if (person.email) details.push(`Email: ${person.email}`);
        if (person.nationality) details.push(`Национальность: ${person.nationality}`);
        if (person.contract_start_date) {
            details.push(`Контракт: ${new Date(person.contract_start_date).toLocaleDateString('ru-RU')}`);
        }
        
        return `
            <div class="person-item">
                <div class="person-info">
                    <div class="person-name">${person.first_name} ${person.last_name}</div>
                    <div class="person-details">${details.join(' | ')}</div>
                    <span class="person-role ${person.role_category || ''}">${roleName}</span>
                </div>
                <div class="person-actions">
                    <button class="btn-edit" onclick="editPerson(${person.person_id})">Редактировать</button>
                    <button class="btn-delete" onclick="deletePerson(${person.person_id})">Удалить</button>
                </div>
            </div>
        `;
    }).join('');
}

// Filter persons
function filterPersons() {
    const search = document.getElementById('personSearch').value.toLowerCase();
    const filtered = allPersons.filter(person => {
        const name = `${person.first_name} ${person.last_name}`.toLowerCase();
        const email = (person.email || '').toLowerCase();
        const role = (person.role_category || '').toLowerCase();
        return name.includes(search) || email.includes(search) || role.includes(search);
    });
    renderPersonsList(filtered);
}

// Open create modal
function openCreateModal() {
    isEditMode = false;
    currentPersonId = null;
    document.getElementById('modalTitle').textContent = 'Добавить участника';
    document.getElementById('personForm').reset();
    document.getElementById('personModal').style.display = 'block';
}

// Edit person
function editPerson(personId) {
    const person = allPersons.find(p => p.person_id === personId);
    if (!person) return;
    
    isEditMode = true;
    currentPersonId = personId;
    document.getElementById('modalTitle').textContent = 'Редактировать участника';
    
    // Fill form
    document.getElementById('firstName').value = person.first_name || '';
    document.getElementById('lastName').value = person.last_name || '';
    document.getElementById('email').value = person.email || '';
    document.getElementById('roleCategory').value = person.role_category || 'player';
    document.getElementById('dateOfBirth').value = person.date_of_birth ? person.date_of_birth.split(' ')[0] : '';
    document.getElementById('nationality').value = person.nationality || '';
    document.getElementById('contractStartDate').value = person.contract_start_date ? person.contract_start_date.split(' ')[0] : '';
    document.getElementById('contractEndDate').value = person.contract_end_date ? person.contract_end_date.split(' ')[0] : '';
    document.getElementById('salary').value = person.salary || '';
    
    document.getElementById('personModal').style.display = 'block';
}

// Close modal
function closePersonModal() {
    document.getElementById('personModal').style.display = 'none';
    document.getElementById('personForm').reset();
    currentPersonId = null;
    isEditMode = false;
}

// Save person
async function savePerson(event) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    
    const personData = {};
    for (const [key, value] of formData.entries()) {
        if (value) {
            personData[key] = value;
        }
    }
    
    try {
        let result;
        if (isEditMode && currentPersonId) {
            result = await API.updatePerson(currentPersonId, personData);
        } else {
            result = await API.createPerson(personData);
        }
        
        if (result.success) {
            showMessage(isEditMode ? 'Участник успешно обновлен!' : 'Участник успешно создан!', 'success');
            closePersonModal();
            loadPersons();
        } else {
            showMessage(result.error || 'Ошибка сохранения', 'error');
        }
    } catch (error) {
        showMessage(error.message || 'Ошибка подключения к серверу', 'error');
        console.error('Save person error:', error);
    }
}

// Delete person
async function deletePerson(personId) {
    if (!confirm('Вы уверены, что хотите удалить этого участника?')) {
        return;
    }
    
    try {
        const result = await API.deletePerson(personId);
        
        if (result.success) {
            showMessage('Участник успешно удален!', 'success');
            loadPersons();
        } else {
            showMessage(result.error || 'Ошибка удаления', 'error');
        }
    } catch (error) {
        showMessage(error.message || 'Ошибка подключения к серверу', 'error');
        console.error('Delete person error:', error);
    }
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('personModal');
    if (event.target === modal) {
        closePersonModal();
    }
}
