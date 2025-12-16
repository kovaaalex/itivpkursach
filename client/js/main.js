// Main initialization
document.addEventListener('DOMContentLoaded', function() {
    // Prevent redirect loop - check if we're already on coach page
    const currentPath = window.location.pathname;
    if (currentPath.includes('coach.html')) {
        return; // Let coach.js handle its own initialization
    }
    
    // Check authentication status
    updateAuthUI();
    
    // Verify token if exists and redirect coach to coach page
    if (isAuthenticated()) {
        const token = getToken();
        API.verifyToken(token).then(result => {
            console.log('Verify token result:', result); // Debug
            if (!result.valid) {
                logout();
            } else {
                const role = result.data?.role || result.data?.role_category;
                console.log('User role:', role); // Debug
                // Check role (case-insensitive) and redirect only if not already on coach page
                if (role && role.toLowerCase() === 'coach' && !currentPath.includes('coach.html')) {
                    // Redirect coach to coach page only if not already there
                    window.location.replace('coach.html'); // Use replace to avoid history entry
                    return;
                }
                // Load players for regular users
                if (typeof loadPlayers === 'function') {
                    loadPlayers();
                }
            }
        }).catch((error) => {
            console.error('Verify token error:', error);
            logout();
        });
    } else {
        // Load players for guests
        if (typeof loadPlayers === 'function') {
            loadPlayers();
        }
    }
});

