const modificationLocationConfig = JSON.parse(document.getElementById('modification-location-config').textContent);

tippy(document.getElementById('returnMenu'), {content: modificationLocationConfig.labels.returnMenu});
tippy(document.getElementById('addModificationLocation'), {content: modificationLocationConfig.labels.addAModificationLocation});
tippy(document.getElementById('removeAllFilters'), {content: modificationLocationConfig.labels.removeAllFilters});

let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(modificationLocationConfig.urls.filter + '?search=&page=' + modificationLocationConfig.page)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkModificationLocations(data.modificationLocations);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, modificationLocationConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPage = (page !== null) ? '&page=' + page : '&page=' + modificationLocationConfig.page;

    fetch(modificationLocationConfig.urls.filter + '?search=' + encodeURIComponent(filterSearch.value) + urlPage + urlOrder)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkModificationLocations(data.modificationLocations);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, modificationLocationConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkModificationLocations(modificationLocationConfig.modificationLocations);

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

function checkModificationLocations(modificationLocations) {
    modificationLocations.forEach(modificationLocation => {
        tippy(document.getElementById('formModificationLocation_' + modificationLocation.id), {content: modificationLocationConfig.labels.editTheModificationLocation + ' "' + modificationLocation.name + '"'});
        if (modificationLocationConfig.canDelete) {
            tippy(document.getElementById('deleteModificationLocation_' + modificationLocation.id), {content: modificationLocationConfig.labels.deleteTheModificationLocation + ' "' + modificationLocation.name + '"'});
        }
    });
}

function formModificationLocation() {
    showLoader();

    let name                   = document.querySelector('#modificationLocationModal').querySelector('input[name="name"]');
    let modificationLocationId = document.querySelector('#modificationLocationModal').querySelector('input[name="id"]');

    if (!name.value) {
        document.querySelector('#modificationLocationModal').querySelector('#error_name').classList.add('show');

        hideLoader();
    } else {
        postRequest(modificationLocationConfig.urls.form + '?name=' + encodeURIComponent(name.value) + '&modificationLocationId=' + modificationLocationId.value)
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#modificationLocationModal'));
                refreshList(data);
                checkFilter();
                checkModificationLocations(data.modificationLocations);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, modificationLocationConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function deleteModificationLocation() {
    showLoader();

    postRequest(modificationLocationConfig.urls.delete + '?modificationLocationId=' + document.querySelector('#modificationLocationModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#modificationLocationModal'));
            refreshList(data);
            checkFilter();
            checkModificationLocations(data.modificationLocations);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, modificationLocationConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute("data-modification-location-id") ?? '';
    const modal      = document.querySelector(opener.getAttribute("data-modal-open"));
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#modificationLocationModalTitle').textContent = modificationLocationConfig.labels.deleteTheModificationLocation + ' "' + opener.getAttribute("data-modification-location-name") + '"';
    } else if (id) {
        modal.querySelector('#modificationLocationModalTitle').textContent = modificationLocationConfig.labels.editTheModificationLocation + ' "' + opener.getAttribute("data-modification-location-name") + '"';
    } else {
        modal.querySelector('#modificationLocationModalTitle').textContent = modificationLocationConfig.labels.addAModificationLocation;
    }

    fetch(modificationLocationConfig.urls.get + '?modificationLocationId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, modificationLocationConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
