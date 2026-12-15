const verifyMailConfig = JSON.parse(document.getElementById('verify-mail-config').textContent);

function verifyMail() {
    showLoader();

    postRequest(verifyMailConfig.urls.checkVerifyMail + '?userId=' + verifyMailConfig.userId + '&code=' + verifyMailConfig.code)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            window.location.href = data.redirect;

            return;
        }

        if (data.resend) {
            document.getElementById('verifyMail').hidden       = true;
            document.getElementById('resendVerifyMail').hidden = false;
        }
        showAlert(false, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, verifyMailConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function resendVerifyMail() {
    showLoader();

    postRequest(verifyMailConfig.urls.resendVerifyMail + '?userId=' + verifyMailConfig.userId)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            document.getElementById('resendVerifyMail').hidden = true;
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, verifyMailConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}
