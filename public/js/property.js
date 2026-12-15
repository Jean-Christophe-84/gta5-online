const propertyConfig = JSON.parse(document.getElementById('property-config').textContent);

tippy(document.getElementById('returnMenu'), {content: propertyConfig.labels.returnMenu});
if (propertyConfig.backgroundJob) {
    initBackgroundJob('Property', propertyConfig.backgroundJob, propertyConfig.labels.error);
}
tippy(document.getElementById('addProperty'), {content: propertyConfig.labels.add});
tippy(document.getElementById('removeAllFilters'), {content: propertyConfig.labels.removeAllFilters});

let filterOwned;
let filterWanted;
let filterPropertyTypeId;
let filterBusinessId;
let filterPropertyAreaId;
let filterPropertyLocationId;
let filterTitleUpdateId;
let filterCapacityVehicles;
let filterCapacityBicycles;
let filterPropertyAcquisitionIds;
let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(propertyConfig.urls.filter
        + '?owned=null'
        + '&wanted=null'
        + '&propertyTypeId=0'
        + '&businessId=0'
        + '&propertyAreaId=0'
        + '&propertyLocationId=0'
        + '&titleUpdateId=0'
        + '&capacityVehicles=null'
        + '&capacityBicycles=null'
        + '&search='
        + '&page=' + propertyConfig.page
    )
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkProperties(data.properties);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, propertyConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPropertyAcquisitionIds = '';
    let urlPage                   = (page !== null) ? '&page=' + page : '&page=' + propertyConfig.page;

    if (filterPropertyAcquisitionIds) {
        filterPropertyAcquisitionIds.tomselect.items.forEach(propertyAcquisitionId => {
            urlPropertyAcquisitionIds += '&propertyAcquisitionIds[]=' + propertyAcquisitionId;
        });
    }

    fetch(propertyConfig.urls.filter
        + '?owned=' + filterOwned.value
        + '&wanted=' + filterWanted.value
        + '&propertyTypeId=' + filterPropertyTypeId.value
        + '&businessId=' + filterBusinessId.value
        + '&propertyAreaId=' + filterPropertyAreaId.value
        + '&propertyLocationId=' + filterPropertyLocationId.value
        + '&titleUpdateId=' + filterTitleUpdateId.value
        + '&capacityVehicles=' + filterCapacityVehicles.value
        + '&capacityBicycles=' + filterCapacityBicycles.value
        + urlPropertyAcquisitionIds
        + '&search=' + encodeURIComponent(filterSearch.value)
        + urlPage
        + urlOrder
    )
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkProperties(data.properties);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, propertyConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkProperties(propertyConfig.properties);

function checkFilter() {
    filterOwned                  = document.getElementById('filterOwned');
    filterWanted                 = document.getElementById('filterWanted');
    filterPropertyTypeId         = document.getElementById('filterPropertyTypeId');
    filterBusinessId             = document.getElementById('filterBusinessId');
    filterPropertyAreaId         = document.getElementById('filterPropertyAreaId');
    filterPropertyLocationId     = document.getElementById('filterPropertyLocationId');
    filterTitleUpdateId          = document.getElementById('filterTitleUpdateId');
    filterCapacityVehicles       = document.getElementById('filterCapacityVehicles');
    filterCapacityBicycles       = document.getElementById('filterCapacityBicycles');
    filterPropertyAcquisitionIds = document.getElementById('filterPropertyAcquisitionIds');
    filterSearch                 = document.getElementById('filterSearch');
    reloadTimerId                = null;

    if (propertyConfig.canOwn) {
        new TomSelect("#filterOwned", {maxOptions: null});
        new TomSelect("#filterWanted", {maxOptions: null});
    }
    new TomSelect("#filterPropertyTypeId", {maxOptions: null});
    new TomSelect("#filterBusinessId", {maxOptions: null});
    new TomSelect("#filterPropertyAreaId", {maxOptions: null});
    new TomSelect("#filterPropertyLocationId", {maxOptions: null});
    new TomSelect("#filterTitleUpdateId", {maxOptions: null});
    new TomSelect("#filterCapacityVehicles", {maxOptions: null});
    new TomSelect("#filterCapacityBicycles", {maxOptions: null});
    new TomSelect("#filterPropertyAcquisitionIds", {maxOptions: null, plugins: ['remove_button']});

    if (propertyConfig.canOwn) {
        filterOwned.addEventListener('change', () => {
            reloadFilter();
        });
        filterWanted.addEventListener('change', () => {
            reloadFilter();
        });
    }
    filterPropertyTypeId.addEventListener('change', () => {
        reloadFilter();
    });
    filterBusinessId.addEventListener('change', () => {
        reloadFilter();
    });
    filterPropertyAreaId.addEventListener('change', () => {
        reloadFilter();
    });
    filterPropertyLocationId.addEventListener('change', () => {
        reloadFilter();
    });
    filterTitleUpdateId.addEventListener('change', () => {
        reloadFilter();
    });
    filterCapacityVehicles.addEventListener('change', () => {
        reloadFilter();
    });
    filterCapacityBicycles.addEventListener('change', () => {
        reloadFilter();
    });
    filterPropertyAcquisitionIds.addEventListener('change', () => {
        reloadFilter();
    });
    filterSearch.addEventListener("input", () => {
        clearTimeout(reloadTimerId);
        reloadTimerId = setTimeout(() => {
            reloadFilter();
        }, 500);
    });
}

function checkProperties(properties) {
    document.querySelectorAll('div.table-scroll.properties [data-maximum-message]').forEach(cell => {
        tippy(cell, {content: cell.getAttribute('data-maximum-message')});
    });

    properties.forEach(property => {
        tippy(document.getElementById('formProperty_' + property.id), {content: propertyConfig.labels.edit + ' "' + property.name + '"'});
        if (propertyConfig.canDelete) {
            tippy(document.getElementById('deleteProperty_' + property.id), {content: propertyConfig.labels.delete + ' "' + property.name + '"'});
        }

        if (property.webPath) {
            const content = '<img src="' + escapeHtml(property.webPath) + '" alt="' + escapeHtml(property.name) + '" class="img-fluid" style="height: 154px; margin-top: 10px; width: 274px;" />';

            tippy(document.getElementById('propertyName_' + property.id), {content: content, allowHTML: true});
        }

        if (property.comment) {
            const content = '<strong>' + propertyConfig.labels.comment + ' </strong><br/>' + escapeHtml(property.comment).replace(/\r?\n/g, '<br/>');

            tippy(document.getElementById('svgInfo_' + property.id), {content: content, allowHTML: true});
        }
    });
}

function editProperty(propertyId, element = null) {
    showLoader();

    let owned  = document.getElementById('propertyOwned_' + propertyId);
    let wanted = document.getElementById('propertyWanted_' + propertyId);

    postRequest(propertyConfig.urls.update + '?propertyId=' + propertyId + '&owned=' + (owned.checked ? 1 : 0) + '&wanted=' + (wanted.checked ? 1 : 0))
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            refreshList(data);
            checkFilter();
            checkProperties(data.properties);
        } else if (element) {
            element.checked = !element.checked;
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, propertyConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function formProperty() {
    showLoader();

    let name                   = document.querySelector('#propertyModal').querySelector('input[name="name"]');
    let owned                  = document.querySelector('#propertyModal').querySelector('input[name="owned"]');
    let wanted                 = document.querySelector('#propertyModal').querySelector('input[name="wanted"]');
    let propertyTypeId         = document.querySelector('#propertyModal').querySelector('select[name="propertyTypeId"]');
    let businessId             = document.querySelector('#propertyModal').querySelector('select[name="businessId"]');
    let propertyAreaId         = document.querySelector('#propertyModal').querySelector('select[name="propertyAreaId"]');
    let propertyLocationId     = document.querySelector('#propertyModal').querySelector('select[name="propertyLocationId"]');
    let titleUpdateId          = document.querySelector('#propertyModal').querySelector('select[name="titleUpdateId"]');
    let price                  = document.querySelector('#propertyModal').querySelector('input[name="price"]');
    let discountedPrice        = document.querySelector('#propertyModal').querySelector('input[name="discountedPrice"]');
    let discountedPercentage   = document.querySelector('#propertyModal').querySelector('input[name="discountedPercentage"]');
    let capacityVehicles       = document.querySelector('#propertyModal').querySelector('input[name="capacityVehicles"]');
    let capacityBicycles       = document.querySelector('#propertyModal').querySelector('input[name="capacityBicycles"]');
    let url                    = document.querySelector('#propertyModal').querySelector('input[name="url"]');
    let propertyAcquisitionIds = document.querySelector('#propertyModal').querySelector('select[name="propertyAcquisitionIds[]"]');
    let propertyTwoIds         = document.querySelector('#propertyModal').querySelector('select[name="propertyTwoIds[]"]');
    let comment                = document.querySelector('#propertyModal').querySelector('textarea[name="comment"]');
    let propertyId             = document.querySelector('#propertyModal').querySelector('input[name="id"]');

    document.querySelector('#propertyModal').querySelector('#error_name').classList.remove('show');
    document.querySelector('#propertyModal').querySelector('#error_price').classList.remove('show');

    if (!name.value || !price.value) {
        if (!name.value) {
            document.querySelector('#propertyModal').querySelector('#error_name').classList.add('show');
        }

        if (!price.value) {
            document.querySelector('#propertyModal').querySelector('#error_price').classList.add('show');
        }

        hideLoader();
    } else {
        let urlPropertyAcquisitionIds = '';
        let urlPropertyTwoIds         = '';

        if (propertyAcquisitionIds) {
            propertyAcquisitionIds.tomselect.items.forEach(propertyAcquisitionId => {
                urlPropertyAcquisitionIds += '&propertyAcquisitionIds[]=' + propertyAcquisitionId;
            });
        }

        if (propertyTwoIds) {
            propertyTwoIds.tomselect.items.forEach(propertyTwoId => {
                urlPropertyTwoIds += '&propertyTwoIds[]=' + propertyTwoId;
            });
        }
        postRequest(propertyConfig.urls.form
            + '?name=' + encodeURIComponent(name.value)
            + '&owned=' + (owned.checked ? 1 : 0)
            + '&wanted=' + (wanted.checked ? 1 : 0)
            + '&propertyTypeId=' + propertyTypeId.value
            + '&businessId=' + businessId.value
            + '&propertyAreaId=' + propertyAreaId.value
            + '&propertyLocationId=' + propertyLocationId.value
            + '&titleUpdateId=' + titleUpdateId.value
            + '&price=' + price.value
            + '&discountedPrice=' + discountedPrice.value
            + '&discountedPercentage=' + discountedPercentage.value
            + '&capacityVehicles=' + capacityVehicles.value
            + '&capacityBicycles=' + capacityBicycles.value
            + '&url=' + (url ? url.value : '')
            + urlPropertyAcquisitionIds
            + urlPropertyTwoIds
            + '&comment=' + encodeURIComponent(comment.value)
            + '&propertyId=' + propertyId.value
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#propertyModal'));
                refreshList(data);
                checkFilter();
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, propertyConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function checkPropertyModal() {
    let modal          = document.querySelector('#propertyModal');
    let propertyTypeId = modal.querySelector('#propertyTypeId');
    let businessId     = modal.querySelector('#businessId');

    businessId.querySelectorAll('option').forEach((option) => {
        if (option.value) {
            option.disabled = !option.selected && propertyTypeId.value !== ''
                              && option.getAttribute('data-property-type-id') !== propertyTypeId.value;
            syncTomSelectOption(businessId.tomselect, option);
        }
    });

    businessId.tomselect.refreshOptions(false);

    ['owned', 'wanted'].forEach((type) => {
        let checkbox  = modal.querySelector('#' + type);
        let formGroup = checkbox.closest('.form-group');
        let message   = (businessId.value ? businessId.selectedOptions[0].getAttribute('data-' + type + '-message') : '')
                        || checkbox.getAttribute('data-parent-message');

        if (formGroup._tippy) {
            formGroup._tippy.destroy();
        }

        if (message) {
            checkbox.checked  = false;
            checkbox.disabled = true;
            tippy(formGroup, {content: message});
        } else {
            checkbox.disabled = false;
        }
    });
}

function deleteProperty() {
    showLoader();

    postRequest(propertyConfig.urls.delete + '?propertyId=' + document.querySelector('#propertyModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#propertyModal'));
            refreshList(data);
            checkFilter();
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, propertyConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute("data-property-id") ?? '';
    const modal      = document.querySelector(opener.getAttribute("data-modal-open"));
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#propertyModalTitle').textContent = propertyConfig.labels.delete + ' "' + opener.getAttribute("data-property-name") + '"';
    } else if (id) {
        modal.querySelector('#propertyModalTitle').textContent = propertyConfig.labels.edit + ' "' + opener.getAttribute("data-property-name") + '"';
    } else {
        modal.querySelector('#propertyModalTitle').textContent = propertyConfig.labels.add;
    }

    fetch(propertyConfig.urls.get + '?propertyId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        new TomSelect("#propertyTypeId", { allowEmptyOption: true, maxOptions: null });
        new TomSelect("#businessId", { allowEmptyOption: true, maxOptions: null });
        new TomSelect("#propertyAreaId", { allowEmptyOption: true, maxOptions: null });
        new TomSelect("#propertyLocationId", { allowEmptyOption: true, maxOptions: null });
        new TomSelect("#titleUpdateId", { allowEmptyOption: true, maxOptions: null });
        new TomSelect("#propertyAcquisitionIds", { maxOptions: null, plugins: ['remove_button'] });
        new TomSelect("#propertyTwoIds", { maxOptions: null, plugins: ['remove_button'] });

        modal.querySelector('#propertyTypeId').addEventListener('change', () => {
            checkPropertyModal();
        });

        modal.querySelector('#businessId').addEventListener('change', () => {
            checkPropertyModal();
        });

        checkPropertyModal();
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, propertyConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
