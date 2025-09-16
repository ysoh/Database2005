// js/admin_form.js

document.addEventListener('DOMContentLoaded', function () {
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    const passwordMatchMessage = document.getElementById('password_match_message');

    function checkPasswords() {
        if (passwordInput.value === '' || confirmPasswordInput.value === '') {
            passwordMatchMessage.textContent = '';
            confirmPasswordInput.classList.remove('match', 'mismatch');
            return;
        }
        if (passwordInput.value === confirmPasswordInput.value) {
            passwordMatchMessage.textContent = '비밀번호가 일치합니다.';
            passwordMatchMessage.className = 'match';
        } else {
            passwordMatchMessage.textContent = '비밀번호가 일치하지 않습니다.';
            passwordMatchMessage.className = 'mismatch';
        }
    }

    passwordInput.addEventListener('keyup', checkPasswords);
    confirmPasswordInput.addEventListener('keyup', checkPasswords);
});

function validateForm() {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;

    if (password !== confirmPassword) {
        alert('비밀번호와 비밀번호 확인이 일치하지 않습니다.');
        return false;
    }
    return true;
}