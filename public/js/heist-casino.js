const heistCasinoConfig = JSON.parse(document.getElementById('heist-casino-config').textContent);

if (heistCasinoConfig.canEdit) {
    checkTemplate();
}

function resetHeistCasino() {
    postRequest(heistCasinoConfig.urls.resetCasinoHeist)
    .then(response => response.json())
    .then(data => {
        showAlert(data.success, data.message);
        document.querySelector('div#loots').innerHTML = data.template;
        checkTemplate();
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, heistCasinoConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function checkTemplate() {
    tippy(document.getElementById('resetHeistCasino'), {content: heistCasinoConfig.labels.resetTheHeist});

    new TomSelect("#firstTimeInWeek", { maxOptions: null });
    new TomSelect("#mainLootId", { maxOptions: null });
    new TomSelect("#difficulty", { maxOptions: null });
    new TomSelect("#approach", { maxOptions: null });
    new TomSelect("#hackerId", { maxOptions: null });
    new TomSelect("#driverId", { maxOptions: null });
    new TomSelect("#gunmanId", { maxOptions: null });

    document.querySelectorAll('.form_casino_heist[name]').forEach(function(input) {
        input.addEventListener('change', function() {
            if (this.value == '') {
                this.value = 0;
            }
            postRequest(heistCasinoConfig.urls.formCasinoHeist + '?place=' + this.getAttribute('name') + '&value=' + this.value)
            .then(response => response.json())
            .then(data => {
                showAlert(data.success, data.message);
                document.querySelector('div#loots').innerHTML = data.template;
                checkTemplate();
            })
            .catch((error) => {
                console.error(error);
                showAlert(false, heistCasinoConfig.labels.error);
            })
            .finally(() => {
                hideLoader();
            });
        })
    });
}
