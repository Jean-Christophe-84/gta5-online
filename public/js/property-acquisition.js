const propertyAcquisitionConfig = JSON.parse(document.getElementById('property-acquisition-config').textContent);

tippy(document.getElementById('returnMenu'), {content: propertyAcquisitionConfig.labels.returnMenu});
tippy(document.getElementById('addPropertyAcquisition'), {content: propertyAcquisitionConfig.labels.addAPropertyAcquisition});
tippy(document.getElementById('removeAllFilters'), {content: propertyAcquisitionConfig.labels.removeAllFilters});

let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(propertyAcquisitionConfig.urls.filter + '?search=&page=' + propertyAcquisitionConfig.page)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkPropertyAcquisitions(data.propertyAcquisitions);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, propertyAcquisitionConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPage = (page !== null) ? '&page=' + page : '&page=' + propertyAcquisitionConfig.page;

    fetch(propertyAcquisitionConfig.urls.filter + '?search=' + encodeURIComponent(filterSearch.value) + urlPage + urlOrder)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkPropertyAcquisitions(data.propertyAcquisitions);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, propertyAcquisitionConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkPropertyAcquisitions(propertyAcquisitionConfig.propertyAcquisitions);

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

function checkPropertyAcquisitions(propertyAcquisitions) {
    propertyAcquisitions.forEach(propertyAcquisition => {
        tippy(document.getElementById('formPropertyAcquisition_' + propertyAcquisition.id), {content: propertyAcquisitionConfig.labels.editThePropertyAcquisition + ' "' + propertyAcquisition.name + '"'});
        if (propertyAcquisitionConfig.canDelete) {
            tippy(document.getElementById('deletePropertyAcquisition_' + propertyAcquisition.id), {content: propertyAcquisitionConfig.labels.deleteThePropertyAcquisition + ' "' + propertyAcquisition.name + '"'});
        }
    });
}

function formPropertyAcquisition() {
    showLoader();

    let name                  = document.querySelector('#propertyAcquisitionModal').querySelector('input[name="name"]');
    let propertyAcquisitionId = document.querySelector('#propertyAcquisitionModal').querySelector('input[name="id"]');
    let promotion             = document.querySelector('#propertyAcquisitionModal').querySelector('input[name="promotion"]');

    if (!name.value) {
        document.querySelector('#propertyAcquisitionModal').querySelector('#error_name').classList.add('show');

        hideLoader();
    } else {
        postRequest(propertyAcquisitionConfig.urls.form + '?name=' + encodeURIComponent(name.value) + '&propertyAcquisitionId=' + propertyAcquisitionId.value
            + '&promotion=' + (promotion.checked ? 1 : 0)
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#propertyAcquisitionModal'));
                refreshList(data);
                checkFilter();
                checkPropertyAcquisitions(data.propertyAcquisitions);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, propertyAcquisitionConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function deletePropertyAcquisition() {
    showLoader();

    postRequest(propertyAcquisitionConfig.urls.delete + '?propertyAcquisitionId=' + document.querySelector('#propertyAcquisitionModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#propertyAcquisitionModal'));
            refreshList(data);
            checkFilter();
            checkPropertyAcquisitions(data.propertyAcquisitions);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, propertyAcquisitionConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute("data-property-acquisition-id") ?? '';
    const modal      = document.querySelector(opener.getAttribute("data-modal-open"));
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#propertyAcquisitionModalTitle').textContent = propertyAcquisitionConfig.labels.deleteThePropertyAcquisition + ' "' + opener.getAttribute("data-property-acquisition-name") + '"';
    } else if (id) {
        modal.querySelector('#propertyAcquisitionModalTitle').textContent = propertyAcquisitionConfig.labels.editThePropertyAcquisition + ' "' + opener.getAttribute("data-property-acquisition-name") + '"';
    } else {
        modal.querySelector('#propertyAcquisitionModalTitle').textContent = propertyAcquisitionConfig.labels.addAPropertyAcquisition;
    }

    fetch(propertyAcquisitionConfig.urls.get + '?propertyAcquisitionId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, propertyAcquisitionConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
