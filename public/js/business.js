const businessConfig = JSON.parse(document.getElementById('business-config').textContent);

tippy(document.getElementById('returnMenu'), {content: businessConfig.labels.returnMenu});
tippy(document.getElementById('addBusiness'), {content: businessConfig.labels.addABusiness});
tippy(document.getElementById('removeAllFilters'), {content: businessConfig.labels.removeAllFilters});

let filterPropertyTypeId;
let filterTitleUpdateId;
let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(businessConfig.urls.filter + '?propertyTypeId=0&titleUpdateId=0&search=&page=' + businessConfig.page)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkBusinesses(data.businesses);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, businessConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPage = (page !== null) ? '&page=' + page : '&page=' + businessConfig.page;

    fetch(businessConfig.urls.filter
        + '?propertyTypeId=' + filterPropertyTypeId.value
        + '&titleUpdateId=' + filterTitleUpdateId.value
        + '&search=' + encodeURIComponent(filterSearch.value)
        + urlPage
        + urlOrder
    )
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkBusinesses(data.businesses);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, businessConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkBusinesses(businessConfig.businesses);

function checkFilter() {
    filterPropertyTypeId = document.getElementById('filterPropertyTypeId');
    filterTitleUpdateId  = document.getElementById('filterTitleUpdateId');
    filterSearch         = document.getElementById('filterSearch');
    reloadTimerId        = null;

    new TomSelect("#filterPropertyTypeId", { maxOptions: null });
    new TomSelect("#filterTitleUpdateId", { maxOptions: null });

    filterPropertyTypeId.addEventListener('change', () => {
        reloadFilter();
    });
    filterTitleUpdateId.addEventListener('change', () => {
        reloadFilter();
    });
    filterSearch.addEventListener("input", () => {
        clearTimeout(reloadTimerId);
        reloadTimerId = setTimeout(() => {
            reloadFilter();
        }, 500);
    });
}

function checkBusinesses(businesses) {
    businesses.forEach(business => {
        tippy(document.getElementById('formBusiness_' + business.id), {content: businessConfig.labels.editTheBusiness + ' "' + business.name + '"'});
        if (businessConfig.canDelete) {
            tippy(document.getElementById('deleteBusiness_' + business.id), {content: businessConfig.labels.deleteTheBusiness + ' "' + business.name + '"'});
        }
    });
}

function formBusiness() {
    showLoader();

    let name           = document.querySelector('#businessModal').querySelector('input[name="name"]');
    let propertyTypeId = document.querySelector('#businessModal').querySelector('select[name="propertyTypeId"]');
    let contact        = document.querySelector('#businessModal').querySelector('input[name="contact"]');
    let maximumNumber  = document.querySelector('#businessModal').querySelector('input[name="maximumNumber"]');
    let titleUpdateId  = document.querySelector('#businessModal').querySelector('select[name="titleUpdateId"]');
    let dailyEarnings  = document.querySelector('#businessModal').querySelector('textarea[name="dailyEarnings"]');
    let dailyExpenses  = document.querySelector('#businessModal').querySelector('textarea[name="dailyExpenses"]');
    let improvement    = document.querySelector('#businessModal').querySelector('textarea[name="improvement"]');
    let businessId     = document.querySelector('#businessModal').querySelector('input[name="id"]');

    if (!name.value || !propertyTypeId.value || !maximumNumber.value || !titleUpdateId.value) {
        if (!name.value) {
            document.querySelector('#businessModal').querySelector('#error_name').classList.add('show');
        }

        if (!propertyTypeId.value) {
            document.querySelector('#businessModal').querySelector('#error_propertyTypeId').classList.add('show');
        }

        if (!maximumNumber.value) {
            document.querySelector('#businessModal').querySelector('#error_maximumNumber').classList.add('show');
        }

        if (!titleUpdateId.value) {
            document.querySelector('#businessModal').querySelector('#error_titleUpdateId').classList.add('show');
        }

        hideLoader();
    } else {
        postRequest(businessConfig.urls.form
            + '?name=' + encodeURIComponent(name.value)
            + '&propertyTypeId=' + propertyTypeId.value
            + '&contact=' + contact.value
            + '&maximumNumber=' + maximumNumber.value
            + '&titleUpdateId=' + titleUpdateId.value
            + '&dailyEarnings=' + encodeURIComponent(dailyEarnings.value)
            + '&dailyExpenses=' + encodeURIComponent(dailyExpenses.value)
            + '&improvement=' + encodeURIComponent(improvement.value)
            + '&businessId=' + businessId.value
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#businessModal'));
                refreshList(data);
                checkFilter();
                checkBusinesses(data.businesses);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, businessConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function deleteBusiness() {
    showLoader();

    postRequest(businessConfig.urls.delete + '?businessId=' + document.querySelector('#businessModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#businessModal'));
            refreshList(data);
            checkFilter();
            checkBusinesses(data.businesses);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, businessConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute("data-business-id") ?? '';
    const modal      = document.querySelector(opener.getAttribute("data-modal-open"));
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#businessModalTitle').textContent = businessConfig.labels.deleteTheBusiness + ' "' + opener.getAttribute("data-business-name") + '"';
    } else if (id) {
        modal.querySelector('#businessModalTitle').textContent = businessConfig.labels.editTheBusiness + ' "' + opener.getAttribute("data-business-name") + '"';
    } else {
        modal.querySelector('#businessModalTitle').textContent = businessConfig.labels.addABusiness;
    }

    fetch(businessConfig.urls.get + '?businessId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        new TomSelect("#propertyTypeId", { allowEmptyOption: true, maxOptions: null });
        new TomSelect("#titleUpdateId", { allowEmptyOption: true, maxOptions: null });
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, businessConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
