// ── FORM VALIDATION ──

function validatePseudo(value) {
    return /^[a-zA-Z]+$/.test(value);
}

function validatePassword(value) {
    return /^[a-zA-Z0-9]{7,}[$#]$/.test(value);
}

function validateCIN(value) {
    return /^\d{8}$/.test(value);
}

function validateEmail(value) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
}

function showError(fieldId, message) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    field.classList.add('error');
    let errEl = field.parentNode.querySelector('.error-msg');
    if (!errEl) {
        errEl = document.createElement('span');
        errEl.className = 'error-msg';
        field.parentNode.appendChild(errEl);
    }
    errEl.textContent = message;
}

function clearError(fieldId) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    field.classList.remove('error');
    const errEl = field.parentNode.querySelector('.error-msg');
    if (errEl) errEl.textContent = '';
}

// ── REGISTRATION VALIDATION ──
function validateRegister(type) {
    let valid = true;

    const pseudo = document.getElementById('pseudo');
    const password = document.getElementById('password');
    const cin = document.getElementById('CIN');
    const email = document.getElementById('email');
    const nom = document.getElementById('nom');
    const prenom = document.getElementById('prenom');

    // Clear all
    ['pseudo','password','CIN','email','nom','prenom'].forEach(clearError);

    if (nom && nom.value.trim() === '') {
        showError('nom', 'Le nom est obligatoire.');
        valid = false;
    }
    if (prenom && prenom.value.trim() === '') {
        showError('prenom', 'Le prénom est obligatoire.');
        valid = false;
    }
    if (cin && !validateCIN(cin.value.trim())) {
        showError('CIN', 'Le CIN doit être composé exactement de 8 chiffres.');
        valid = false;
    }
    if (email && !validateEmail(email.value.trim())) {
        showError('email', 'Adresse email invalide.');
        valid = false;
    }
    if (pseudo && !validatePseudo(pseudo.value.trim())) {
        showError('pseudo', 'Le pseudo doit contenir uniquement des lettres.');
        valid = false;
    }
    if (password && !validatePassword(password.value)) {
        showError('password', 'Le mot de passe doit avoir au moins 8 caractères (lettres/chiffres) et finir par $ ou #.');
        valid = false;
    }

    return valid;
}

// ── OFFRE FORM VALIDATION ──
function validateOffre() {
    let valid = true;
    const fields = ['id_type_fruit','id_gouvernorat','adresse','date_debut','date_fin','nombre_ouvriers','prix_journee','date_limite'];
    fields.forEach(clearError);

    const dateDebut = document.getElementById('date_debut');
    const dateFin = document.getElementById('date_fin');
    const dateLimite = document.getElementById('date_limite');
    const nombre = document.getElementById('nombre_ouvriers');
    const prix = document.getElementById('prix_journee');
    const adresse = document.getElementById('adresse');

    if (adresse && adresse.value.trim() === '') {
        showError('adresse', "L'adresse est obligatoire."); valid = false;
    }
    if (nombre && (isNaN(nombre.value) || parseInt(nombre.value) < 1)) {
        showError('nombre_ouvriers', 'Nombre invalide.'); valid = false;
    }
    if (prix && (isNaN(prix.value) || parseFloat(prix.value) <= 0)) {
        showError('prix_journee', 'Prix invalide.'); valid = false;
    }
    if (dateDebut && dateFin && dateFin.value < dateDebut.value) {
        showError('date_fin', 'La date de fin doit être après la date de début.'); valid = false;
    }
    if (dateDebut && dateLimite && dateLimite.value > dateDebut.value) {
        showError('date_limite', 'La date limite doit être avant ou égale à la date de début.'); valid = false;
    }
    return valid;
}

// ── EVALUATION FORM ──
function validateEvaluation() {
    const note = document.getElementById('note');
    if (note && (isNaN(note.value) || parseInt(note.value) < 0 || parseInt(note.value) > 10)) {
        showError('note', 'La note doit être entre 0 et 10.'); return false;
    }
    return true;
}

// ── STARS DISPLAY ──
function noteToStars(note) {
    const full = Math.floor(note / 2);
    const half = (note % 2 >= 1) ? 1 : 0;
    const empty = 5 - full - half;
    return '★'.repeat(full) + (half ? '½' : '') + '☆'.repeat(empty);
}

// ── CONFIRM DELETE ──
function confirmDelete(msg) {
    return confirm(msg || 'Êtes-vous sûr de vouloir supprimer ?');
}

// ── LIVE FILTER ──
function initSearch(inputId, tableId) {
    const input = document.getElementById(inputId);
    if (!input) return;
    input.addEventListener('input', function() {
        const filter = this.value.toLowerCase();
        const rows = document.querySelectorAll(`#${tableId} tbody tr`);
        rows.forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(filter) ? '' : 'none';
        });
    });
}

// ── ON DOM READY ──
document.addEventListener('DOMContentLoaded', function() {
    // Auto-dismiss alerts after 4s
    document.querySelectorAll('.success-banner, .error-banner').forEach(el => {
        setTimeout(() => { el.style.opacity = '0'; el.style.transition = 'opacity 0.5s'; setTimeout(() => el.remove(), 500); }, 4000);
    });

    // Password toggle
    document.querySelectorAll('.toggle-pwd').forEach(btn => {
        btn.addEventListener('click', function() {
            const input = this.previousElementSibling;
            if (input.type === 'password') { input.type = 'text'; this.textContent = '🙈'; }
            else { input.type = 'password'; this.textContent = '👁'; }
        });
    });
});
