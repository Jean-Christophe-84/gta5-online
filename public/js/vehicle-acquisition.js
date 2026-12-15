const vehicleAcquisitionConfig = JSON.parse(document.getElementById('vehicle-acquisition-config').textContent);

tippy(document.getElementById('returnMenu'), {content: vehicleAcquisitionConfig.labels.returnMenu});
tippy(document.getElementById('addVehicleAcquisition'), {content: vehicleAcquisitionConfig.labels.addAVehicleAcquisition});
tippy(document.getElementById('removeAllFilters'), {content: vehicleAcquisitionConfig.labels.removeAllFilters});

let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(vehicleAcquisitionConfig.urls.filter + '?search=&page=' + vehicleAcquisitionConfig.page)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkVehicleAcquisitions(data.vehicleAcquisitions);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleAcquisitionConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPage = (page !== null) ? '&page=' + page : '&page=' + vehicleAcquisitionConfig.page;

    fetch(vehicleAcquisitionConfig.urls.filter + '?search=' + encodeURIComponent(filterSearch.value) + urlPage + urlOrder)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkVehicleAcquisitions(data.vehicleAcquisitions);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleAcquisitionConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkVehicleAcquisitions(vehicleAcquisitionConfig.vehicleAcquisitions);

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

function checkVehicleAcquisitions(vehicleAcquisitions) {
    vehicleAcquisitions.forEach(vehicleAcquisition => {
        tippy(document.getElementById('formVehicleAcquisition_' + vehicleAcquisition.id), {content: vehicleAcquisitionConfig.labels.editTheVehicleAcquisition + ' "' + vehicleAcquisition.name + '"'});
        if (vehicleAcquisitionConfig.canDelete) {
            tippy(document.getElementById('deleteVehicleAcquisition_' + vehicleAcquisition.id), {content: vehicleAcquisitionConfig.labels.deleteTheVehicleAcquisition + ' "' + vehicleAcquisition.name + '"'});
        }
    });
}

function formVehicleAcquisition() {
    showLoader();

    let name                 = document.querySelector('#vehicleAcquisitionModal').querySelector('input[name="name"]');
    let vehicleAcquisitionId = document.querySelector('#vehicleAcquisitionModal').querySelector('input[name="id"]');
    let promotion            = document.querySelector('#vehicleAcquisitionModal').querySelector('input[name="promotion"]');
    let acquirable           = document.querySelector('#vehicleAcquisitionModal').querySelector('input[name="acquirable"]');
    let available            = document.querySelector('#vehicleAcquisitionModal').querySelector('input[name="available"]');

    if (!name.value) {
        document.querySelector('#vehicleAcquisitionModal').querySelector('#error_name').classList.add('show');

        hideLoader();
    } else {
        postRequest(vehicleAcquisitionConfig.urls.form + '?name=' + encodeURIComponent(name.value) + '&vehicleAcquisitionId=' + vehicleAcquisitionId.value
            + '&acquirable=' + (acquirable.checked ? 1 : 0) + '&available=' + (available.checked ? 1 : 0) + '&promotion=' + (promotion.checked ? 1 : 0)
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#vehicleAcquisitionModal'));
                refreshList(data);
                checkFilter();
                checkVehicleAcquisitions(data.vehicleAcquisitions);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, vehicleAcquisitionConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function deleteVehicleAcquisition() {
    showLoader();

    postRequest(vehicleAcquisitionConfig.urls.delete + '?vehicleAcquisitionId=' + document.querySelector('#vehicleAcquisitionModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#vehicleAcquisitionModal'));
            refreshList(data);
            checkFilter();
            checkVehicleAcquisitions(data.vehicleAcquisitions);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleAcquisitionConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute("data-vehicle-acquisition-id") ?? '';
    const modal      = document.querySelector(opener.getAttribute("data-modal-open"));
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#vehicleAcquisitionModalTitle').textContent = vehicleAcquisitionConfig.labels.deleteTheVehicleAcquisition + ' "' + opener.getAttribute("data-vehicle-acquisition-name") + '"';
    } else if (id) {
        modal.querySelector('#vehicleAcquisitionModalTitle').textContent = vehicleAcquisitionConfig.labels.editTheVehicleAcquisition + ' "' + opener.getAttribute("data-vehicle-acquisition-name") + '"';
    } else {
        modal.querySelector('#vehicleAcquisitionModalTitle').textContent = vehicleAcquisitionConfig.labels.addAVehicleAcquisition;
    }

    fetch(vehicleAcquisitionConfig.urls.get + '?vehicleAcquisitionId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleAcquisitionConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
