const togglePassword = document.getElementById("togglePassword");
const passwordInput = document.getElementById("password");
const loginForm = document.getElementById("loginForm");
const registerForm = document.getElementById("registerForm");
const passwordHint = document.getElementById("passwordHint");

if (togglePassword && passwordInput) {
    togglePassword.addEventListener("click", () => {
        if (passwordInput.type === "password") {
            passwordInput.type = "text";
            togglePassword.textContent = "Cacher";
        } else {
            passwordInput.type = "password";
            togglePassword.textContent = "Voir";
        }
    });
}

if (passwordInput && passwordHint) {
    passwordInput.addEventListener("input", () => {
        if (passwordInput.value.length >= 6) {
            passwordHint.textContent = "Mot de passe acceptable.";
            passwordHint.classList.add("valid");
        } else {
            passwordHint.textContent = "Le mot de passe doit contenir au moins 6 caractères.";
            passwordHint.classList.remove("valid");
        }
    });
}

if (loginForm) {
    loginForm.addEventListener("submit", () => {
        const button = loginForm.querySelector("button[type='submit']");
        button.textContent = "Connexion...";
        button.disabled = true;
    });
}

if (registerForm) {
    registerForm.addEventListener("submit", (e) => {
        if (passwordInput.value.length < 6) {
            e.preventDefault();
            passwordHint.textContent = "Mot de passe trop court.";
            passwordHint.classList.remove("valid");
            passwordInput.focus();
            return;
        }

        const button = registerForm.querySelector("button[type='submit']");
        button.textContent = "Création...";
        button.disabled = true;
    });
}