const vehicleManufacturerConfig = JSON.parse(document.getElementById('vehicle-manufacturer-config').textContent);

tippy(document.getElementById('returnMenu'), {content: vehicleManufacturerConfig.labels.returnMenu});
tippy(document.getElementById('addVehicleManufacturer'), {content: vehicleManufacturerConfig.labels.addAVehicleManufacturer});
tippy(document.getElementById('removeAllFilters'), {content: vehicleManufacturerConfig.labels.removeAllFilters});

let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(vehicleManufacturerConfig.urls.filter + '?search=&page=' + vehicleManufacturerConfig.page)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkVehicleManufacturers(data.vehicleManufacturers);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleManufacturerConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPage = (page !== null) ? '&page=' + page : '&page=' + vehicleManufacturerConfig.page;

    fetch(vehicleManufacturerConfig.urls.filter + '?search=' + encodeURIComponent(filterSearch.value) + urlPage + urlOrder)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkVehicleManufacturers(data.vehicleManufacturers);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleManufacturerConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkVehicleManufacturers(vehicleManufacturerConfig.vehicleManufacturers);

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

function checkVehicleManufacturers(vehicleManufacturers) {
    vehicleManufacturers.forEach(vehicleManufacturer => {
        tippy(document.getElementById('formVehicleManufacturer_' + vehicleManufacturer.id), {content: vehicleManufacturerConfig.labels.editTheVehicleManufacturer + ' "' + vehicleManufacturer.name + '"'});
        if (vehicleManufacturerConfig.canDelete) {
            tippy(document.getElementById('deleteVehicleManufacturer_' + vehicleManufacturer.id), {content: vehicleManufacturerConfig.labels.deleteTheVehicleManufacturer + ' "' + vehicleManufacturer.name + '"'});
        }
    });
}

function formVehicleManufacturer() {
    showLoader();

    let name                  = document.querySelector('#vehicleManufacturerModal').querySelector('input[name="name"]');
    let realName              = document.querySelector('#vehicleManufacturerModal').querySelector('input[name="realName"]');
    let vehicleManufacturerId = document.querySelector('#vehicleManufacturerModal').querySelector('input[name="id"]');

    if (!name.value) {
        document.querySelector('#vehicleManufacturerModal').querySelector('#error_name').classList.add('show');

        hideLoader();
    } else {
        postRequest(vehicleManufacturerConfig.urls.form
            + '?name=' + encodeURIComponent(name.value)
            + '&realName=' + encodeURIComponent(realName.value)
            + '&vehicleManufacturerId=' + vehicleManufacturerId.value
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#vehicleManufacturerModal'));
                refreshList(data);
                checkFilter();
                checkVehicleManufacturers(data.vehicleManufacturers);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, vehicleManufacturerConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function deleteVehicleManufacturer() {
    showLoader();

    postRequest(vehicleManufacturerConfig.urls.delete + '?vehicleManufacturerId=' + document.querySelector('#vehicleManufacturerModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#vehicleManufacturerModal'));
            refreshList(data);
            checkFilter();
            checkVehicleManufacturers(data.vehicleManufacturers);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleManufacturerConfig.labels.error);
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
    const id         = opener.getAttribute("data-vehicle-manufacturer-id") ?? '';
    const modal      = document.querySelector(selector);
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#vehicleManufacturerModalTitle').textContent = vehicleManufacturerConfig.labels.deleteTheVehicleManufacturer + ' "' + opener.getAttribute("data-vehicle-manufacturer-name") + '"';
    } else if (id) {
        modal.querySelector('#vehicleManufacturerModalTitle').textContent = vehicleManufacturerConfig.labels.editTheVehicleManufacturer + ' "' + opener.getAttribute("data-vehicle-manufacturer-name") + '"';
    } else {
        modal.querySelector('#vehicleManufacturerModalTitle').textContent = vehicleManufacturerConfig.labels.addAVehicleManufacturer;
    }

    fetch(vehicleManufacturerConfig.urls.get + '?vehicleManufacturerId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleManufacturerConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
