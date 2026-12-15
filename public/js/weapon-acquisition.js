const weaponAcquisitionConfig = JSON.parse(document.getElementById('weapon-acquisition-config').textContent);

tippy(document.getElementById('returnMenu'), {content: weaponAcquisitionConfig.labels.returnMenu});
tippy(document.getElementById('addWeaponAcquisition'), {content: weaponAcquisitionConfig.labels.addAWeaponAcquisition});
tippy(document.getElementById('removeAllFilters'), {content: weaponAcquisitionConfig.labels.removeAllFilters});

let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(weaponAcquisitionConfig.urls.filter + '?search=&page=' + weaponAcquisitionConfig.page)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkWeaponAcquisitions(data.weaponAcquisitions);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, weaponAcquisitionConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPage = (page !== null) ? '&page=' + page : '&page=' + weaponAcquisitionConfig.page;

    fetch(weaponAcquisitionConfig.urls.filter + '?search=' + encodeURIComponent(filterSearch.value) + urlPage + urlOrder)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkWeaponAcquisitions(data.weaponAcquisitions);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, weaponAcquisitionConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkWeaponAcquisitions(weaponAcquisitionConfig.weaponAcquisitions);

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

function checkWeaponAcquisitions(weaponAcquisitions) {
    weaponAcquisitions.forEach(weaponAcquisition => {
        tippy(document.getElementById('formWeaponAcquisition_' + weaponAcquisition.id), {content: weaponAcquisitionConfig.labels.editTheWeaponAcquisition + ' "' + weaponAcquisition.name + '"'});
        if (weaponAcquisitionConfig.canDelete) {
            tippy(document.getElementById('deleteWeaponAcquisition_' + weaponAcquisition.id), {content: weaponAcquisitionConfig.labels.deleteTheWeaponAcquisition + ' "' + weaponAcquisition.name + '"'});
        }
    });
}

function formWeaponAcquisition() {
    showLoader();

    let name                = document.querySelector('#weaponAcquisitionModal').querySelector('input[name="name"]');
    let weaponAcquisitionId = document.querySelector('#weaponAcquisitionModal').querySelector('input[name="id"]');
    let promotion           = document.querySelector('#weaponAcquisitionModal').querySelector('input[name="promotion"]');

    if (!name.value) {
        document.querySelector('#weaponAcquisitionModal').querySelector('#error_name').classList.add('show');

        hideLoader();
    } else {
        postRequest(weaponAcquisitionConfig.urls.form + '?name=' + encodeURIComponent(name.value) + '&weaponAcquisitionId=' + weaponAcquisitionId.value
            + '&promotion=' + (promotion.checked ? 1 : 0)
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#weaponAcquisitionModal'));
                refreshList(data);
                checkFilter();
                checkWeaponAcquisitions(data.weaponAcquisitions);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, weaponAcquisitionConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function deleteWeaponAcquisition() {
    showLoader();

    postRequest(weaponAcquisitionConfig.urls.delete + '?weaponAcquisitionId=' + document.querySelector('#weaponAcquisitionModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#weaponAcquisitionModal'));
            refreshList(data);
            checkFilter();
            checkWeaponAcquisitions(data.weaponAcquisitions);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, weaponAcquisitionConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute("data-weapon-acquisition-id") ?? '';
    const modal      = document.querySelector(opener.getAttribute("data-modal-open"));
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#weaponAcquisitionModalTitle').textContent = weaponAcquisitionConfig.labels.deleteTheWeaponAcquisition + ' "' + opener.getAttribute("data-weapon-acquisition-name") + '"';
    } else if (id) {
        modal.querySelector('#weaponAcquisitionModalTitle').textContent = weaponAcquisitionConfig.labels.editTheWeaponAcquisition + ' "' + opener.getAttribute("data-weapon-acquisition-name") + '"';
    } else {
        modal.querySelector('#weaponAcquisitionModalTitle').textContent = weaponAcquisitionConfig.labels.addAWeaponAcquisition;
    }

    fetch(weaponAcquisitionConfig.urls.get + '?weaponAcquisitionId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, weaponAcquisitionConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
