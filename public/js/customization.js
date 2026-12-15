const customizationConfig = JSON.parse(document.getElementById('customization-config').textContent);

tippy(document.getElementById('returnMenu'), {content: customizationConfig.labels.returnMenu});
tippy(document.getElementById('addCustomization'), {content: customizationConfig.labels.addAWeaponCustomization});
tippy(document.getElementById('removeAllFilters'), {content: customizationConfig.labels.removeAllFilters});

let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(customizationConfig.urls.filter + '?search=&page=' + customizationConfig.page)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkCustomizations(data.customizations);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, customizationConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPage = (page !== null) ? '&page=' + page : '&page=' + customizationConfig.page;

    fetch(customizationConfig.urls.filter + '?search=' + encodeURIComponent(filterSearch.value) + urlPage + urlOrder)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkCustomizations(data.customizations);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, customizationConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkCustomizations(customizationConfig.customizations);

function checkFilter() {
    filterSearch  = document.getElementById('filterSearch');
    reloadTimerId = null;

    filterSearch.addEventListener("input", () => {
        clearTimeout(reloadTimerId);
        reloadTimerId = setTimeout(() => {
            reloadFilter();
        }, 500);
    });
}

function checkCustomizations(customizations) {
    customizations.forEach(customization => {
        tippy(document.getElementById('formCustomization_' + customization.id), {content: customizationConfig.labels.editTheWeaponCustomization + ' "' + customization.name + '"'});
        if (customizationConfig.canDelete) {
            tippy(document.getElementById('deleteCustomization_' + customization.id), {content: customizationConfig.labels.deleteTheWeaponCustomization + ' "' + customization.name + '"'});
        }
    });
}

function formCustomization() {
    showLoader();

    let name            = document.querySelector('#customizationModal').querySelector('input[name="name"]');
    let customizationId = document.querySelector('#customizationModal').querySelector('input[name="id"]');

    if (!name.value) {
        document.querySelector('#customizationModal').querySelector('#error_name').classList.add('show');

        hideLoader();
    } else {
        postRequest(customizationConfig.urls.form + '?name=' + encodeURIComponent(name.value) + '&customizationId=' + customizationId.value)
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#customizationModal'));
                refreshList(data);
                checkFilter();
                checkCustomizations(data.customizations);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, customizationConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function deleteCustomization() {
    showLoader();

    postRequest(customizationConfig.urls.delete + '?customizationId=' + document.querySelector('#customizationModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#customizationModal'));
            refreshList(data);
            checkFilter();
            checkCustomizations(data.customizations);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, customizationConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute("data-customization-id") ?? '';
    const modal      = document.querySelector(opener.getAttribute("data-modal-open"));
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#customizationModalTitle').textContent = customizationConfig.labels.deleteTheWeaponCustomization + ' "' + opener.getAttribute("data-customization-name") + '"';
    } else if (id) {
        modal.querySelector('#customizationModalTitle').textContent = customizationConfig.labels.editTheWeaponCustomization + ' "' + opener.getAttribute("data-customization-name") + '"';
    } else {
        modal.querySelector('#customizationModalTitle').textContent = customizationConfig.labels.addAWeaponCustomization;
    }

    fetch(customizationConfig.urls.get + '?customizationId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, customizationConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
