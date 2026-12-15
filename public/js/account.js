const accountConfig = JSON.parse(document.getElementById('account-config').textContent);

function deleteAccount() {
    showLoader();

    postRequest(accountConfig.urls.deleteAccount + '?password=' + encodeURIComponent(document.getElementById('deleteAccountPassword').value))
    .then(response => response.json())
    .then(data => {
        showAlert(data.success, data.message);

        if (data.success === true) {
            window.location.href = data.redirect;
        }
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, accountConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}
