const propertyTypeConfig = JSON.parse(document.getElementById('property-type-config').textContent);

tippy(document.getElementById('returnMenu'), {content: propertyTypeConfig.labels.returnMenu});
tippy(document.getElementById('addPropertyType'), {content: propertyTypeConfig.labels.addAPropertyType});
tippy(document.getElementById('removeAllFilters'), {content: propertyTypeConfig.labels.removeAllFilters});

let filterStorageLocationIds;
let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(propertyTypeConfig.urls.filter + '?search=&page=' + propertyTypeConfig.page)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkPropertyTypes(data.propertyTypes);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, propertyTypeConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlStorageLocationIds = '';
    let urlPage               = (page !== null) ? '&page=' + page : '&page=' + propertyTypeConfig.page;

    if (filterStorageLocationIds) {
        filterStorageLocationIds.tomselect.items.forEach(storageLocationId => {
            urlStorageLocationIds += '&storageLocationIds[]=' + storageLocationId;
        });
    }

    fetch(propertyTypeConfig.urls.filter + '?search=' + encodeURIComponent(filterSearch.value) + urlStorageLocationIds + urlPage + urlOrder)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkPropertyTypes(data.propertyTypes);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, propertyTypeConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkPropertyTypes(propertyTypeConfig.propertyTypes);

function checkFilter() {
    filterStorageLocationIds = document.getElementById('filterStorageLocationIds');
    filterSearch             = document.getElementById('filterSearch');
    reloadTimerId            = null;

    new TomSelect("#filterStorageLocationIds", { maxOptions: null, plugins: ['remove_button'] });

    filterStorageLocationIds.addEventListener('change', () => {
        reloadFilter();
    });
    filterSearch.addEventListener("input", () => {
        clearTimeout(reloadTimerId);
        reloadTimerId = setTimeout(() => {
            reloadFilter();
        }, 500);
    });
}

function checkPropertyTypes(propertyTypes) {
    propertyTypes.forEach(propertyType => {
        tippy(document.getElementById('formPropertyType_' + propertyType.id), {content: propertyTypeConfig.labels.editThePropertyType + ' "' + propertyType.name + '"'});
        if (propertyTypeConfig.canDelete) {
            tippy(document.getElementById('deletePropertyType_' + propertyType.id), {content: propertyTypeConfig.labels.deleteThePropertyType + ' "' + propertyType.name + '"'});
        }
    });
}

function formPropertyType() {
    showLoader();

    let name               = document.querySelector('#propertyTypeModal').querySelector('input[name="name"]');
    let storageLocationIds = document.querySelector('#propertyTypeModal').querySelector('select[name="storageLocationIds[]"]');
    let propertyTypeId     = document.querySelector('#propertyTypeModal').querySelector('input[name="id"]');

    document.querySelector('#propertyTypeModal').querySelector('#error_name').classList.remove('show');

    if (!name.value) {
        document.querySelector('#propertyTypeModal').querySelector('#error_name').classList.add('show');

        hideLoader();
    } else {
        let urlStorageLocationIds = '';

        if (storageLocationIds) {
            storageLocationIds.tomselect.items.forEach(storageLocationId => {
                urlStorageLocationIds += '&storageLocationIds[]=' + storageLocationId;
            });
        }
        postRequest(propertyTypeConfig.urls.form
            + '?name=' + encodeURIComponent(name.value)
            + urlStorageLocationIds
            + '&propertyTypeId=' + propertyTypeId.value
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#propertyTypeModal'));
                refreshList(data);
                checkFilter();
                checkPropertyTypes(data.propertyTypes);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, propertyTypeConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function deletePropertyType() {
    showLoader();

    postRequest(propertyTypeConfig.urls.delete + '?propertyTypeId=' + document.querySelector('#propertyTypeModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#propertyTypeModal'));
            refreshList(data);
            checkFilter();
            checkPropertyTypes(data.propertyTypes);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, propertyTypeConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute("data-property-type-id") ?? '';
    const modal      = document.querySelector(opener.getAttribute("data-modal-open"));
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#propertyTypeModalTitle').textContent = propertyTypeConfig.labels.deleteThePropertyType + ' "' + opener.getAttribute("data-property-type-name") + '"';
    } else if (id) {
        modal.querySelector('#propertyTypeModalTitle').textContent = propertyTypeConfig.labels.editThePropertyType + ' "' + opener.getAttribute("data-property-type-name") + '"';
    } else {
        modal.querySelector('#propertyTypeModalTitle').textContent = propertyTypeConfig.labels.addAPropertyType;
    }

    fetch(propertyTypeConfig.urls.get + '?propertyTypeId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        new TomSelect("#storageLocationIds", { maxOptions: null, plugins: ['remove_button'] });
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, propertyTypeConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
