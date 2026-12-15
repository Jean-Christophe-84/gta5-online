const heistKortzCenterConfig = JSON.parse(document.getElementById('heist-kortz-center-config').textContent);

if (heistKortzCenterConfig.canEdit) {
    checkTemplate();
}

function resetHeistKortzCenter() {
    postRequest(heistKortzCenterConfig.urls.resetKortzCenterHeist)
    .then(response => response.json())
    .then(data => {
        showAlert(data.success, data.message);
        document.querySelector('div#loots').innerHTML = data.template;
        checkTemplate();
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, heistKortzCenterConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function checkTemplate() {
    tippy(document.getElementById('resetHeistKortzCenter'), {content: heistKortzCenterConfig.labels.resetTheHeist});

    new TomSelect("#firstTimeInWeek", { maxOptions: null });
    new TomSelect("#difficulty", { maxOptions: null });
    new TomSelect("#material", { maxOptions: null });
    new TomSelect("#weapon", { maxOptions: null });
    new TomSelect("#vehicle", { maxOptions: null });
    new TomSelect("#mainLoot", { maxOptions: null });

    document.querySelectorAll('select[id^="heistKortzCenterSecondaryLootNameId_"]').forEach(select => {
        new TomSelect(select, { maxOptions: null });
    });

    document.querySelectorAll('.form_kortz_center_heist[name]').forEach(function(input) {
        input.addEventListener('change', function() {
            showLoader();

            postRequest(heistKortzCenterConfig.urls.formKortzCenterHeist + '?place=' + this.getAttribute('name') + '&value=' + this.value)
            .then(response => response.json())
            .then(data => {
                showAlert(data.success, data.message);
                document.querySelector('div#loots').innerHTML = data.template;
                checkTemplate();
            })
            .catch((error) => {
                console.error(error);
                showAlert(false, heistKortzCenterConfig.labels.error);
            })
            .finally(() => {
                hideLoader();
            });
        })
    });

    document.querySelectorAll('.form_secondary_loot_kortz_center_heist[data-type]').forEach(function(input) {
        input.addEventListener('change', function() {
            showLoader();

            let value;

            if (this.getAttribute('data-type') == 'active' || this.getAttribute('data-type') == 'buyer_request') {
                value = this.checked ? 1 : 0;
            } else {
                value = this.value;
            }

            postRequest(heistKortzCenterConfig.urls.formSecondaryLootKortzCenterHeist
                + '?type=' + this.getAttribute('data-type')
                + '&value=' + value
                + '&id=' + this.getAttribute('data-id')
            )
            .then(response => response.json())
            .then(data => {
                showAlert(data.success, data.message);
                document.querySelector('div#loots').innerHTML = data.template;
                checkTemplate();
            })
            .catch((error) => {
                console.error(error);
                showAlert(false, heistKortzCenterConfig.labels.error);
            })
            .finally(() => {
                hideLoader();
            });
        })
    });
}
