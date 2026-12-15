const heistCayoPericoConfig = JSON.parse(document.getElementById('heist-cayo-perico-config').textContent);

if (heistCayoPericoConfig.canEdit) {
    checkTemplate();
}

function resetHeistCayoPerico() {
    postRequest(heistCayoPericoConfig.urls.resetCayoPericoHeist)
    .then(response => response.json())
    .then(data => {
        showAlert(data.success, data.message);
        document.querySelector('div#loots').innerHTML = data.template;
        checkTemplate();
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, heistCayoPericoConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function checkTemplate() {
    tippy(document.getElementById('resetHeistCayoPerico'), {content: heistCayoPericoConfig.labels.resetTheHeist});

    new TomSelect("#difficulty", { maxOptions: null });
    new TomSelect("#mainLootId", { maxOptions: null });

    document.querySelectorAll('.form_cayo_perico_heist[name]').forEach(function(input) {
        input.addEventListener('change', function() {
            if (this.value == '') {
                this.value = 0;
            }

            postRequest(heistCayoPericoConfig.urls.formCayoPericoHeist + '?place=' + this.getAttribute('name') + '&value=' + this.value)
            .then(response => response.json())
            .then(data => {
                showAlert(data.success, data.message);
                document.querySelector('div#loots').innerHTML = data.template;
                checkTemplate();
            })
            .catch((error) => {
                console.error(error);
                showAlert(false, heistCayoPericoConfig.labels.error);
            })
            .finally(() => {
                hideLoader();
            });
        })
    });
}
