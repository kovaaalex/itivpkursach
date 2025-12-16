// API Configuration
const API_CONFIG = {
    AUTH_SERVICE: 'http://localhost:8000',
    PLAYER_SERVICE: 'http://localhost:8001'
};

// API Functions
const API = {
    // Auth endpoints
    async login(email, password) {
        const response = await fetch(`${API_CONFIG.AUTH_SERVICE}/login`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ email, password })
        });
        
        if (!response.ok) {
            const error = await response.json();
            throw new Error(error.error || 'Login failed');
        }
        
        return response.json();
    },

    async register(email, password) {
        const response = await fetch(`${API_CONFIG.AUTH_SERVICE}/register`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ email, password })
        });
        
        if (!response.ok) {
            const error = await response.json();
            throw new Error(error.error || 'Registration failed');
        }
        
        return response.json();
    },

    async verifyToken(token) {
        const response = await fetch(`${API_CONFIG.AUTH_SERVICE}/verify?token=${token}`, {
            method: 'GET'
        });
        return response.json();
    },

    // Player endpoints
    async getPlayers() {
        const response = await fetch(`${API_CONFIG.PLAYER_SERVICE}/players`);
        return response.json();
    },

    async getPlayersWithStats() {
        const response = await fetch(`${API_CONFIG.PLAYER_SERVICE}/players/stats/all`);
        return response.json();
    },

    async getPlayerById(id) {
        const response = await fetch(`${API_CONFIG.PLAYER_SERVICE}/players/${id}`);
        return response.json();
    },

    async getPlayerWithStats(id) {
        const response = await fetch(`${API_CONFIG.PLAYER_SERVICE}/players/${id}/stats`);
        return response.json();
    },

    async updatePlayerStats(playerId, statsData) {
        const response = await fetch(`${API_CONFIG.PLAYER_SERVICE}/players/${playerId}/stats`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(statsData)
        });
        
        if (!response.ok) {
            const error = await response.json();
            throw new Error(error.error || 'Update failed');
        }
        
        return response.json();
    },

    async generateSquad() {
        const response = await fetch(`${API_CONFIG.PLAYER_SERVICE}/squad/generate`, {
            method: 'GET'
        });
        
        if (!response.ok) {
            const error = await response.json();
            throw new Error(error.error || 'Generation failed');
        }
        
        return response.json();
    },

    // Medic endpoints
    async getPlayersWithClearance() {
        const response = await fetch(`${API_CONFIG.PLAYER_SERVICE}/medic/players`);
        
        if (!response.ok) {
            const error = await response.json();
            throw new Error(error.error || 'Failed to get players');
        }
        
        return response.json();
    },

    async updateMedicalClearance(playerId, clearanceData) {
        const response = await fetch(`${API_CONFIG.PLAYER_SERVICE}/medic/players/${playerId}/clearance`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(clearanceData)
        });
        
        if (!response.ok) {
            const error = await response.json();
            throw new Error(error.error || 'Update failed');
        }
        
        return response.json();
    },

    // Admin endpoints
    async getAllPersons() {
        const response = await fetch(`${API_CONFIG.AUTH_SERVICE}/admin/persons`);
        
        if (!response.ok) {
            const error = await response.json();
            throw new Error(error.error || 'Failed to get persons');
        }
        
        return response.json();
    },

    async getPersonById(id) {
        const response = await fetch(`${API_CONFIG.AUTH_SERVICE}/admin/persons/${id}`);
        
        if (!response.ok) {
            const error = await response.json();
            throw new Error(error.error || 'Failed to get person');
        }
        
        return response.json();
    },

    async createPerson(personData) {
        const response = await fetch(`${API_CONFIG.AUTH_SERVICE}/admin/persons`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(personData)
        });
        
        if (!response.ok) {
            const error = await response.json();
            throw new Error(error.error || 'Create failed');
        }
        
        return response.json();
    },

    async updatePerson(personId, personData) {
        const response = await fetch(`${API_CONFIG.AUTH_SERVICE}/admin/persons/${personId}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(personData)
        });
        
        if (!response.ok) {
            const error = await response.json();
            throw new Error(error.error || 'Update failed');
        }
        
        return response.json();
    },

    async deletePerson(personId) {
        const response = await fetch(`${API_CONFIG.AUTH_SERVICE}/admin/persons/${personId}`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json'
            }
        });
        
        if (!response.ok) {
            const error = await response.json();
            throw new Error(error.error || 'Delete failed');
        }
        
        return response.json();
    },

    // Player analysis endpoints
    async getPlayerAnalysis(playerId) {
        const response = await fetch(`${API_CONFIG.PLAYER_SERVICE}/players/${playerId}/analysis`);
        
        if (!response.ok) {
            const error = await response.json();
            throw new Error(error.error || 'Failed to get analysis');
        }
        
        return response.json();
    }
};

