const deliveryMethodConfig = JSON.parse(document.getElementById('delivery-method-config').textContent);

tippy(document.getElementById('returnMenu'), {content: deliveryMethodConfig.labels.returnMenu});
tippy(document.getElementById('addDeliveryMethod'), {content: deliveryMethodConfig.labels.addADeliveryMethod});
tippy(document.getElementById('removeAllFilters'), {content: deliveryMethodConfig.labels.removeAllFilters});

let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(deliveryMethodConfig.urls.filter + '?search=&page=' + deliveryMethodConfig.page)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkDeliveryMethods(data.deliveryMethods);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, deliveryMethodConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPage = (page !== null) ? '&page=' + page : '&page=' + deliveryMethodConfig.page;

    fetch(deliveryMethodConfig.urls.filter + '?search=' + encodeURIComponent(filterSearch.value) + urlPage + urlOrder)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkDeliveryMethods(data.deliveryMethods);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, deliveryMethodConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkDeliveryMethods(deliveryMethodConfig.deliveryMethods);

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

function checkDeliveryMethods(deliveryMethods) {
    deliveryMethods.forEach(deliveryMethod => {
        tippy(document.getElementById('formDeliveryMethod_' + deliveryMethod.id), {content: deliveryMethodConfig.labels.editTheDeliveryMethod + ' "' + deliveryMethod.name + '"'});
        if (deliveryMethodConfig.canDelete) {
            tippy(document.getElementById('deleteDeliveryMethod_' + deliveryMethod.id), {content: deliveryMethodConfig.labels.deleteTheDeliveryMethod + ' "' + deliveryMethod.name + '"'});
        }
    });
}

function formDeliveryMethod() {
    showLoader();

    let name             = document.querySelector('#deliveryMethodModal').querySelector('input[name="name"]');
    let deliveryMethodId = document.querySelector('#deliveryMethodModal').querySelector('input[name="id"]');

    if (!name.value) {
        document.querySelector('#deliveryMethodModal').querySelector('#error_name').classList.add('show');

        hideLoader();
    } else {
        postRequest(deliveryMethodConfig.urls.form + '?name=' + encodeURIComponent(name.value) + '&deliveryMethodId=' + deliveryMethodId.value)
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#deliveryMethodModal'));
                refreshList(data);
                checkFilter();
                checkDeliveryMethods(data.deliveryMethods);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, deliveryMethodConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function deleteDeliveryMethod() {
    showLoader();

    postRequest(deliveryMethodConfig.urls.delete + '?deliveryMethodId=' + document.querySelector('#deliveryMethodModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#deliveryMethodModal'));
            refreshList(data);
            checkFilter();
            checkDeliveryMethods(data.deliveryMethods);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, deliveryMethodConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute("data-delivery-method-id") ?? '';
    const modal      = document.querySelector(opener.getAttribute("data-modal-open"));
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#deliveryMethodModalTitle').textContent = deliveryMethodConfig.labels.deleteTheDeliveryMethod + ' "' + opener.getAttribute("data-delivery-method-name") + '"';
    } else if (id) {
        modal.querySelector('#deliveryMethodModalTitle').textContent = deliveryMethodConfig.labels.editTheDeliveryMethod + ' "' + opener.getAttribute("data-delivery-method-name") + '"';
    } else {
        modal.querySelector('#deliveryMethodModalTitle').textContent = deliveryMethodConfig.labels.addADeliveryMethod;
    }

    fetch(deliveryMethodConfig.urls.get + '?deliveryMethodId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, deliveryMethodConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
