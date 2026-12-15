const weaponManufacturerConfig = JSON.parse(document.getElementById('weapon-manufacturer-config').textContent);

tippy(document.getElementById('returnMenu'), {content: weaponManufacturerConfig.labels.returnMenu});
tippy(document.getElementById('addWeaponManufacturer'), {content: weaponManufacturerConfig.labels.addAWeaponManufacturer});
tippy(document.getElementById('removeAllFilters'), {content: weaponManufacturerConfig.labels.removeAllFilters});

let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(weaponManufacturerConfig.urls.filter + '?search=&page=' + weaponManufacturerConfig.page)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkWeaponManufacturers(data.weaponManufacturers);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, weaponManufacturerConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPage = (page !== null) ? '&page=' + page : '&page=' + weaponManufacturerConfig.page;

    fetch(weaponManufacturerConfig.urls.filter + '?search=' + encodeURIComponent(filterSearch.value) + urlPage + urlOrder)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkWeaponManufacturers(data.weaponManufacturers);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, weaponManufacturerConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkWeaponManufacturers(weaponManufacturerConfig.weaponManufacturers);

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

function checkWeaponManufacturers(weaponManufacturers) {
    weaponManufacturers.forEach(weaponManufacturer => {
        tippy(document.getElementById('formWeaponManufacturer_' + weaponManufacturer.id), {content: weaponManufacturerConfig.labels.editTheWeaponManufacturer + ' "' + weaponManufacturer.name + '"'});
        if (weaponManufacturerConfig.canDelete) {
            tippy(document.getElementById('deleteWeaponManufacturer_' + weaponManufacturer.id), {content: weaponManufacturerConfig.labels.deleteTheWeaponManufacturer + ' "' + weaponManufacturer.name + '"'});
        }
    });
}

function formWeaponManufacturer() {
    showLoader();

    let name                 = document.querySelector('#weaponManufacturerModal').querySelector('input[name="name"]');
    let weaponManufacturerId = document.querySelector('#weaponManufacturerModal').querySelector('input[name="id"]');

    if (!name.value) {
        document.querySelector('#weaponManufacturerModal').querySelector('#error_name').classList.add('show');

        hideLoader();
    } else {
        postRequest(weaponManufacturerConfig.urls.form
            + '?name=' + encodeURIComponent(name.value)
            + '&weaponManufacturerId=' + weaponManufacturerId.value
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#weaponManufacturerModal'));
                refreshList(data);
                checkFilter();
                checkWeaponManufacturers(data.weaponManufacturers);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, weaponManufacturerConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function deleteWeaponManufacturer() {
    showLoader();

    postRequest(weaponManufacturerConfig.urls.delete + '?weaponManufacturerId=' + document.querySelector('#weaponManufacturerModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#weaponManufacturerModal'));
            refreshList(data);
            checkFilter();
            checkWeaponManufacturers(data.weaponManufacturers);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, weaponManufacturerConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const selector   = opener.getAttribute("data-modal-open");
    const id         = opener.getAttribute("data-weapon-manufacturer-id") ?? '';
    const modal      = document.querySelector(selector);
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#weaponManufacturerModalTitle').textContent = weaponManufacturerConfig.labels.deleteTheWeaponManufacturer + ' "' + opener.getAttribute("data-weapon-manufacturer-name") + '"';
    } else if (id) {
        modal.querySelector('#weaponManufacturerModalTitle').textContent = weaponManufacturerConfig.labels.editTheWeaponManufacturer + ' "' + opener.getAttribute("data-weapon-manufacturer-name") + '"';
    } else {
        modal.querySelector('#weaponManufacturerModalTitle').textContent = weaponManufacturerConfig.labels.addAWeaponManufacturer;
    }

    fetch(weaponManufacturerConfig.urls.get + '?weaponManufacturerId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, weaponManufacturerConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
