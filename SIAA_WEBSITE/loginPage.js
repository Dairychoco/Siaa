const modal = document.getElementById('loginModal');
const closeModalBtn = document.getElementById('closeModalBtn');
const authForm = document.getElementById('authForm');
const passwordInput = document.getElementById('passwordInput');
const submitBtn = document.getElementById('submitBtn');

const tabSignIn = document.getElementById('tabSignIn');
const tabRegister = document.getElementById('tabRegister');
const modalTitle = document.getElementById('modalTitle');
const modalSubtitle = document.getElementById('modalSubtitle');
const registerOnlyFields = document.getElementById('registerOnlyFields');
const forgotPasswordText = document.getElementById('forgotPasswordText');

const strengthBarFill = document.getElementById('strengthBarFill');
const strengthText = document.getElementById('strengthText');

const reqLength = document.getElementById('reqLength');
const reqUpper = document.getElementById('reqUpper');
const reqLower = document.getElementById('reqLower');
const reqNumber = document.getElementById('reqNumber');
const reqSpecial = document.getElementById('reqSpecial');

let currentMode = 'signin'; // 'signin' or 'register'

function closeModal() {
    modal.classList.remove('active');
    // Closing the modal returns the visitor to the landing page
    setTimeout(() => { window.location.href = 'landingpage.php'; }, 300);
}

// The X button is a link to landingpage.php, so no click handler is needed

modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal.classList.contains('active')) closeModal();
});

// Switch to Sign In mode
tabSignIn.addEventListener('click', () => {
    currentMode = 'signin';
    tabSignIn.classList.add('active');
    tabRegister.classList.remove('active');
    
    modalTitle.textContent = 'Sign In';
    modalSubtitle.textContent = ' ';
    submitBtn.textContent = 'Sign In';
    submitBtn.removeAttribute('disabled');
    
    registerOnlyFields.classList.remove('show');
    forgotPasswordText.style.display = 'block';
    passwordInput.value = '';
});

// Switch to Register mode
tabRegister.addEventListener('click', () => {
    currentMode = 'register';
    tabRegister.classList.add('active');
    tabSignIn.classList.remove('active');
    
    modalTitle.textContent = 'Create Account';
    modalSubtitle.textContent = ' ';
    submitBtn.textContent = 'Create Account';
    
    registerOnlyFields.classList.add('show');
    forgotPasswordText.style.display = 'none';
    passwordInput.value = '';
    
    validatePassword('');
});

// Password validation logic (active during registration)
passwordInput.addEventListener('input', (e) => {
    if (currentMode === 'register') {
        validatePassword(e.target.value);
    }
});

function validatePassword(val) {
    const hasLength = val.length >= 8;
    const hasUpper = /[A-Z]/.test(val);
    const hasLower = /[a-z]/.test(val);
    const hasNumber = /[0-9]/.test(val);
    const hasSpecial = /[\W_]/.test(val);

    updateRequirementUI(reqLength, hasLength);
    updateRequirementUI(reqUpper, hasUpper);
    updateRequirementUI(reqLower, hasLower);
    updateRequirementUI(reqNumber, hasNumber);
    updateRequirementUI(reqSpecial, hasSpecial);

    let score = 0;
    if (hasLength) score++;
    if (hasUpper) score++;
    if (hasLower) score++;
    if (hasNumber) score++;
    if (hasSpecial) score++;

    updateStrengthIndicator(score, val.length);

    if (score === 5) {
        submitBtn.removeAttribute('disabled');
    } else {
        submitBtn.setAttribute('disabled', 'true');
    }
}

function updateRequirementUI(element, isValid) {
    if (isValid) {
        element.classList.add('valid');
    } else {
        element.classList.remove('valid');
    }
}

function updateStrengthIndicator(score, length) {
    if (length === 0) {
        strengthBarFill.style.width = '0%';
        strengthBarFill.style.background = 'transparent';
        strengthText.textContent = 'Password strength: None';
        return;
    }

    switch (score) {
        case 1:
        case 2:
            strengthBarFill.style.width = '40%';
            strengthBarFill.style.background = '#ff5c5c';
            strengthText.textContent = 'Password strength: Weak';
            break;
        case 3:
        case 4:
            strengthBarFill.style.width = '75%';
            strengthBarFill.style.background = '#ffa726';
            strengthText.textContent = 'Password strength: Medium';
            break;
        case 5:
            strengthBarFill.style.width = '100%';
            strengthBarFill.style.background = 'linear-gradient(135deg, #00f2fe 0%, #a8ff78 100%)';
            strengthText.textContent = 'Password strength: Strong';
            break;
    }
}

// Form submit: NO preventDefault and NO redirect here.
// The form posts to loginpage.php, and PHP sends admins to homedb.php
// and regular users to siaahome.php.