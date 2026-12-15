const loginConfig = JSON.parse(document.getElementById('login-config').textContent);

function disableLoginSubmit() {
    document.getElementById('loginSubmit').disabled = true;
}

function enableLoginSubmit() {
    document.getElementById('loginSubmit').disabled = false;
}

function openAccountModal(id) {
    const modal = document.getElementById(id);

    modal.querySelectorAll('input').forEach(input => input.value = '');
    modal.querySelectorAll('input[type="checkbox"]').forEach(input => input.checked = false);
    modal.querySelectorAll('div.error').forEach(error => error.classList.remove('show'));

    openModal(modal);
}

function registerUser() {
    const modal  = document.querySelector('#registerModal');
    const fields = {
        registerLastname     : modal.querySelector('#registerLastname').value.trim() !== '',
        registerFirstname    : modal.querySelector('#registerFirstname').value.trim() !== '',
        registerUsername     : modal.querySelector('#registerUsername').value.trim() !== '',
        registerMail         : modal.querySelector('#registerMail').value.trim() !== '',
        registerPassword     : isValidPassword(modal.querySelector('#registerPassword').value),
        registerPersonalDatas: modal.querySelector('#registerPersonalDatas').checked
    };

    Object.entries(fields).forEach(([field, valid]) => {
        modal.querySelector('#error_' + field).classList.toggle('show', !valid);
    });

    if (Object.values(fields).includes(false)) {
        return;
    }

    showLoader();

    postRequest(loginConfig.urls.register
        + '?lastname=' + encodeURIComponent(modal.querySelector('#registerLastname').value)
        + '&firstname=' + encodeURIComponent(modal.querySelector('#registerFirstname').value)
        + '&username=' + encodeURIComponent(modal.querySelector('#registerUsername').value)
        + '&mail=' + encodeURIComponent(modal.querySelector('#registerMail').value)
        + '&password=' + encodeURIComponent(modal.querySelector('#registerPassword').value)
        + '&personalDatas=1'
    )
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(modal);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, loginConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function forgotPassword() {
    const modal = document.querySelector('#forgotPasswordModal');
    const mail  = modal.querySelector('#forgotPasswordMail');

    modal.querySelector('#error_forgotPasswordMail').classList.toggle('show', mail.value.trim() === '');

    if (mail.value.trim() === '') {
        return;
    }

    showLoader();

    postRequest(loginConfig.urls.forgotPassword + '?mail=' + encodeURIComponent(mail.value))
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(modal);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, loginConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}
