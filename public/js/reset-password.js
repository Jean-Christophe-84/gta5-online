const resetPasswordConfig = JSON.parse(document.getElementById('reset-password-config').textContent);

function resetPassword() {
    const password             = document.getElementById('password');
    const passwordConfirmation = document.getElementById('passwordConfirmation');
    const validPassword        = isValidPassword(password.value);
    const identical            = password.value === passwordConfirmation.value;

    document.getElementById('error_password').classList.toggle('show', !validPassword);
    document.getElementById('error_passwordConfirmation').classList.toggle('show', validPassword && !identical);

    if (!validPassword || !identical) {
        return;
    }

    showLoader();

    postRequest(resetPasswordConfig.urls.checkResetPassword
        + '?userId=' + resetPasswordConfig.userId
        + '&code=' + resetPasswordConfig.code
        + '&password=' + encodeURIComponent(password.value)
        + '&passwordConfirmation=' + encodeURIComponent(passwordConfirmation.value)
    )
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            window.location.href = data.redirect;

            return;
        }
        showAlert(false, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, resetPasswordConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}
