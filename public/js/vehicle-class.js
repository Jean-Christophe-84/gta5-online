const vehicleClassConfig = JSON.parse(document.getElementById('vehicle-class-config').textContent);

tippy(document.getElementById('returnMenu'), {content: vehicleClassConfig.labels.returnMenu});
tippy(document.getElementById('addVehicleClass'), {content: vehicleClassConfig.labels.addAVehicleClass});
tippy(document.getElementById('removeAllFilters'), {content: vehicleClassConfig.labels.removeAllFilters});

let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(vehicleClassConfig.urls.filter + '?search=&page=' + vehicleClassConfig.page)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkVehicleClasses(data.vehicleClasses);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleClassConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPage = (page !== null) ? '&page=' + page : '&page=' + vehicleClassConfig.page;

    fetch(vehicleClassConfig.urls.filter + '?search=' + encodeURIComponent(filterSearch.value) + urlPage + urlOrder)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkVehicleClasses(data.vehicleClasses);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleClassConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkVehicleClasses(vehicleClassConfig.vehicleClasses);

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

function checkVehicleClasses(vehicleClasses) {
    vehicleClasses.forEach(vehicleClass => {
        tippy(document.getElementById('formVehicleClass_' + vehicleClass.id), {content: vehicleClassConfig.labels.editTheVehicleClass + ' "' + vehicleClass.name + '"'});
        if (vehicleClassConfig.canDelete) {
            tippy(document.getElementById('deleteVehicleClass_' + vehicleClass.id), {content: vehicleClassConfig.labels.deleteTheVehicleClass + ' "' + vehicleClass.name + '"'});
        }
    });
}

function formVehicleClass() {
    showLoader();

    let name                = document.querySelector('#vehicleClassModal').querySelector('input[name="name"]');
    let vehicleClassId = document.querySelector('#vehicleClassModal').querySelector('input[name="id"]');
    let bicycle           = document.querySelector('#vehicleClassModal').querySelector('input[name="bicycle"]');

    if (!name.value) {
        document.querySelector('#vehicleClassModal').querySelector('#error_name').classList.add('show');

        hideLoader();
    } else {
        postRequest(vehicleClassConfig.urls.form + '?name=' + encodeURIComponent(name.value) + '&vehicleClassId=' + vehicleClassId.value
            + '&bicycle=' + (bicycle.checked ? 1 : 0)
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#vehicleClassModal'));
                refreshList(data);
                checkFilter();
                checkVehicleClasses(data.vehicleClasses);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, vehicleClassConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function deleteVehicleClass() {
    showLoader();

    postRequest(vehicleClassConfig.urls.delete + '?vehicleClassId=' + document.querySelector('#vehicleClassModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#vehicleClassModal'));
            refreshList(data);
            checkFilter();
            checkVehicleClasses(data.vehicleClasses);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleClassConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute("data-vehicle-class-id") ?? '';
    const modal      = document.querySelector(opener.getAttribute("data-modal-open"));
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#vehicleClassModalTitle').textContent = vehicleClassConfig.labels.deleteTheVehicleClass + ' "' + opener.getAttribute("data-vehicle-class-name") + '"';
    } else if (id) {
        modal.querySelector('#vehicleClassModalTitle').textContent = vehicleClassConfig.labels.editTheVehicleClass + ' "' + opener.getAttribute("data-vehicle-class-name") + '"';
    } else {
        modal.querySelector('#vehicleClassModalTitle').textContent = vehicleClassConfig.labels.addAVehicleClass;
    }

    fetch(vehicleClassConfig.urls.get + '?vehicleClassId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleClassConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
