const storageLocationConfig = JSON.parse(document.getElementById('storage-location-config').textContent);

tippy(document.getElementById('returnMenu'), {content: storageLocationConfig.labels.returnMenu});
tippy(document.getElementById('addStorageLocation'), {content: storageLocationConfig.labels.addAStorageLocation});
tippy(document.getElementById('removeAllFilters'), {content: storageLocationConfig.labels.removeAllFilters});

let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(storageLocationConfig.urls.filter + '?search=&page=' + storageLocationConfig.page)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkStorageLocations(data.storageLocations);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, storageLocationConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPage = (page !== null) ? '&page=' + page : '&page=' + storageLocationConfig.page;

    fetch(storageLocationConfig.urls.filter + '?search=' + encodeURIComponent(filterSearch.value) + urlPage + urlOrder)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkStorageLocations(data.storageLocations);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, storageLocationConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkStorageLocations(storageLocationConfig.storageLocations);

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

function checkStorageLocations(storageLocations) {
    storageLocations.forEach(storageLocation => {
        tippy(document.getElementById('formStorageLocation_' + storageLocation.id), {content: storageLocationConfig.labels.editTheStorageLocation + ' "' + storageLocation.name + '"'});
        if (storageLocationConfig.canDelete) {
            tippy(document.getElementById('deleteStorageLocation_' + storageLocation.id), {content: storageLocationConfig.labels.deleteTheStorageLocation + ' "' + storageLocation.name + '"'});
        }
    });
}

function formStorageLocation() {
    showLoader();

    let name              = document.querySelector('#storageLocationModal').querySelector('input[name="name"]');
    let storageLocationId = document.querySelector('#storageLocationModal').querySelector('input[name="id"]');
    let propertyRequired  = document.querySelector('#storageLocationModal').querySelector('input[name="propertyRequired"]');

    document.querySelector('#storageLocationModal').querySelector('#error_name').classList.remove('show');

    if (!name.value) {
        document.querySelector('#storageLocationModal').querySelector('#error_name').classList.add('show');

        hideLoader();
    } else {
        postRequest(storageLocationConfig.urls.form + '?name=' + encodeURIComponent(name.value) + '&storageLocationId=' + storageLocationId.value
            + '&propertyRequired=' + (propertyRequired.checked ? 1 : 0)
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#storageLocationModal'));
                refreshList(data);
                checkFilter();
                checkStorageLocations(data.storageLocations);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, storageLocationConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function deleteStorageLocation() {
    showLoader();

    postRequest(storageLocationConfig.urls.delete + '?storageLocationId=' + document.querySelector('#storageLocationModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#storageLocationModal'));
            refreshList(data);
            checkFilter();
            checkStorageLocations(data.storageLocations);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, storageLocationConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute("data-storage-location-id") ?? '';
    const modal      = document.querySelector(opener.getAttribute("data-modal-open"));
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#storageLocationModalTitle').textContent = storageLocationConfig.labels.deleteTheStorageLocation + ' "' + opener.getAttribute("data-storage-location-name") + '"';
    } else if (id) {
        modal.querySelector('#storageLocationModalTitle').textContent = storageLocationConfig.labels.editTheStorageLocation + ' "' + opener.getAttribute("data-storage-location-name") + '"';
    } else {
        modal.querySelector('#storageLocationModalTitle').textContent = storageLocationConfig.labels.addAStorageLocation;
    }

    fetch(storageLocationConfig.urls.get + '?storageLocationId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, storageLocationConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
