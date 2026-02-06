// API Configuration
const API_BASE_URL = 'http://localhost/auth-system/backend/api';

// Utility Functions
class AuthUtils {
    static showMessage(elementId, message, isError = true) {
        const element = document.getElementById(elementId);
        if (element) {
            element.textContent = message;
            element.className = `message ${isError ? 'error' : 'success'}`;
            element.style.display = 'block';
            
            if (!isError) {
                setTimeout(() => {
                    element.style.display = 'none';
                }, 5000);
            }
        }
    }
    
    static hideMessage(elementId) {
        const element = document.getElementById(elementId);
        if (element) {
            element.style.display = 'none';
        }
    }
    
    static redirectTo(url) {
        window.location.href = url;
    }
    
    static getQueryParam(param) {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get(param);
    }
    
    static validateEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    static checkPasswordStrength(password) {
        const strength = {
            score: 0,
            level: 'weak',
            messages: []
        };
        
        if (password.length >= 8) strength.score += 1;
        if (/[A-Z]/.test(password)) strength.score += 1;
        if (/[a-z]/.test(password)) strength.score += 1;
        if (/[0-9]/.test(password)) strength.score += 1;
        if (/[^A-Za-z0-9]/.test(password)) strength.score += 1;
        
        if (strength.score >= 4) {
            strength.level = 'strong';
        } else if (strength.score >= 3) {
            strength.level = 'medium';
        } else {
            strength.level = 'weak';
        }
        
        return strength;
    }
    
    static updatePasswordStrength(password, strengthElementId) {
        const element = document.getElementById(strengthElementId);
        if (!element) return;
        
        if (password.length === 0) {
            element.textContent = '';
            element.className = 'password-strength';
            return;
        }
        
        const strength = this.checkPasswordStrength(password);
        element.textContent = `Strength: ${strength.level.toUpperCase()}`;
        element.className = `password-strength ${strength.level}`;
    }
}

// API Functions
class AuthAPI {
    static async signup(username, email, password, confirmPassword) {
        try {
            const response = await fetch(`${API_BASE_URL}/signup.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    username,
                    email,
                    password,
                    confirm_password: confirmPassword
                })
            });
            return await response.json();
        } catch (error) {
            return {
                success: false,
                message: 'Network error. Please check your connection.'
            };
        }
    }
    
    static async login(emailUsername, password) {
        try {
            const response = await fetch(`${API_BASE_URL}/login.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    email_username: emailUsername,
                    password
                })
            });
            return await response.json();
        } catch (error) {
            return {
                success: false,
                message: 'Network error. Please check your connection.'
            };
        }
    }
    
    static async logout() {
        try {
            const response = await fetch(`${API_BASE_URL}/logout.php`, {
                method: 'POST'
            });
            return await response.json();
        } catch (error) {
            return {
                success: false,
                message: 'Network error'
            };
        }
    }
    
    static async forgotPassword(email) {
        try {
            const response = await fetch(`${API_BASE_URL}/forgot-password.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ email })
            });
            return await response.json();
        } catch (error) {
            return {
                success: false,
                message: 'Network error. Please check your connection.'
            };
        }
    }
    
    static async resetPassword(token, newPassword, confirmPassword) {
        try {
            const response = await fetch(`${API_BASE_URL}/reset-password.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    token,
                    new_password: newPassword,
                    confirm_password: confirmPassword
                })
            });
            return await response.json();
        } catch (error) {
            return {
                success: false,
                message: 'Network error. Please check your connection.'
            };
        }
    }
}

// Page-Specific JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Signup Page
    const signupForm = document.getElementById('signup-form');
    if (signupForm) {
        // Password strength indicator
        const passwordInput = document.getElementById('password');
        if (passwordInput) {
            passwordInput.addEventListener('input', function() {
                AuthUtils.updatePasswordStrength(this.value, 'password-strength');
            });
        }
        
        signupForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const username = document.getElementById('username').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm-password').value;
            
            // Clear previous messages
            AuthUtils.hideMessage('signup-message');
            
            // Basic validation
            if (!username || !email || !password || !confirmPassword) {
                AuthUtils.showMessage('signup-message', 'All fields are required', true);
                return;
            }
            
            if (!AuthUtils.validateEmail(email)) {
                AuthUtils.showMessage('signup-message', 'Please enter a valid email address', true);
                return;
            }
            
            if (password !== confirmPassword) {
                AuthUtils.showMessage('signup-message', 'Passwords do not match', true);
                return;
            }
            
            const passwordStrength = AuthUtils.checkPasswordStrength(password);
            if (passwordStrength.level === 'weak') {
                AuthUtils.showMessage('signup-message', 'Please use a stronger password', true);
                return;
            }
            
            // Disable submit button
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Creating Account...';
            
            // Call API
            const result = await AuthAPI.signup(username, email, password, confirmPassword);
            
            if (result.success) {
                AuthUtils.showMessage('signup-message', result.message, false);
                
                // For demo purposes, show verification link in console
                if (result.verification_link) {
                    console.log('Verification Link:', result.verification_link);
                    alert('For demo purposes, verification link has been logged to console.');
                }
                
                // Redirect to login after 3 seconds
                setTimeout(() => {
                    AuthUtils.redirectTo('login.html');
                }, 3000);
            } else {
                AuthUtils.showMessage('signup-message', result.message, true);
            }
            
            // Re-enable button
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        });
    }
    
    // Login Page
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const emailUsername = document.getElementById('email-username').value;
            const password = document.getElementById('password').value;
            
            // Clear previous messages
            AuthUtils.hideMessage('login-message');
            
            if (!emailUsername || !password) {
                AuthUtils.showMessage('login-message', 'Please fill in all fields', true);
                return;
            }
            
            // Disable submit button
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Logging in...';
            
            // Call API
            const result = await AuthAPI.login(emailUsername, password);
            
            if (result.success) {
                AuthUtils.showMessage('login-message', 'Login successful! Redirecting...', false);
                
                // Store user data in localStorage (for demo purposes)
                localStorage.setItem('user', JSON.stringify(result.user));
                localStorage.setItem('isLoggedIn', 'true');
                
                // Redirect to dashboard after 1.5 seconds
                setTimeout(() => {
                    AuthUtils.redirectTo('dashboard.html');
                }, 1500);
            } else {
                AuthUtils.showMessage('login-message', result.message, true);
            }
            
            // Re-enable button
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        });
    }
    
    // Forgot Password Page
    const forgotForm = document.getElementById('forgot-password-form');
    if (forgotForm) {
        forgotForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const email = document.getElementById('email').value;
            
            // Clear previous messages
            AuthUtils.hideMessage('forgot-message');
            
            if (!email || !AuthUtils.validateEmail(email)) {
                AuthUtils.showMessage('forgot-message', 'Please enter a valid email address', true);
                return;
            }
            
            // Disable submit button
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Sending...';
            
            // Call API
            const result = await AuthAPI.forgotPassword(email);
            
            if (result.success) {
                AuthUtils.showMessage('forgot-message', result.message, false);
                
                // For demo purposes, show reset link in console
                if (result.reset_link) {
                    console.log('Reset Link:', result.reset_link);
                    alert('For demo purposes, reset link has been logged to console.');
                }
            } else {
                AuthUtils.showMessage('forgot-message', result.message, true);
            }
            
            // Re-enable button
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        });
    }
    
    // Reset Password Page
    const resetForm = document.getElementById('reset-password-form');
    if (resetForm) {
        // Get token from URL
        const token = AuthUtils.getQueryParam('token');
        if (token) {
            document.getElementById('token').value = token;
        } else {
            AuthUtils.showMessage('reset-message', 'Invalid reset link', true);
            resetForm.style.display = 'none';
        }
        
        // Password strength indicator
        const newPasswordInput = document.getElementById('new-password');
        if (newPasswordInput) {
            newPasswordInput.addEventListener('input', function() {
                AuthUtils.updatePasswordStrength(this.value, 'new-password-strength');
            });
        }
        
        resetForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const token = document.getElementById('token').value;
            const newPassword = document.getElementById('new-password').value;
            const confirmPassword = document.getElementById('confirm-password').value;
            
            // Clear previous messages
            AuthUtils.hideMessage('reset-message');
            
            if (!token) {
                AuthUtils.showMessage('reset-message', 'Invalid reset token', true);
                return;
            }
            
            if (!newPassword || !confirmPassword) {
                AuthUtils.showMessage('reset-message', 'Please fill in all fields', true);
                return;
            }
            
            if (newPassword !== confirmPassword) {
                AuthUtils.showMessage('reset-message', 'Passwords do not match', true);
                return;
            }
            
            const passwordStrength = AuthUtils.checkPasswordStrength(newPassword);
            if (passwordStrength.level === 'weak') {
                AuthUtils.showMessage('reset-message', 'Please use a stronger password', true);
                return;
            }
            
            // Disable submit button
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Resetting...';
            
            // Call API
            const result = await AuthAPI.resetPassword(token, newPassword, confirmPassword);
            
            if (result.success) {
                AuthUtils.showMessage('reset-message', result.message, false);
                
                // Redirect to login after 3 seconds
                setTimeout(() => {
                    AuthUtils.redirectTo('login.html');
                }, 3000);
            } else {
                AuthUtils.showMessage('reset-message', result.message, true);
            }
            
            // Re-enable button
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        });
    }
    
    // Dashboard Page
    if (window.location.pathname.includes('dashboard.html')) {
        // Check if user is logged in
        const userData = localStorage.getItem('user');
        const isLoggedIn = localStorage.getItem('isLoggedIn');
        
        if (!userData || isLoggedIn !== 'true') {
            AuthUtils.redirectTo('login.html');
            return;
        }
        
        const user = JSON.parse(userData);
        
        // Display user info
        const usernameDisplay = document.getElementById('username-display');
        const emailDisplay = document.getElementById('email-display');
        
        if (usernameDisplay) {
            usernameDisplay.textContent = user.username;
        }
        
        if (emailDisplay) {
            emailDisplay.textContent = user.email;
        }
        
        // Logout button
        const logoutBtn = document.getElementById('logout-btn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', async function() {
                const result = await AuthAPI.logout();
                if (result.success) {
                    localStorage.removeItem('user');
                    localStorage.removeItem('isLoggedIn');
                    AuthUtils.redirectTo('login.html');
                } else {
                    alert('Logout failed: ' + result.message);
                }
            });
        }
        
        // Back to home button
        const homeBtn = document.getElementById('home-btn');
        if (homeBtn) {
            homeBtn.addEventListener('click', function() {
                // Could redirect to a home page
                alert('This would go to the home page in a real application');
            });
        }
    }
});