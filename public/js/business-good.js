const businessGoodConfig = JSON.parse(document.getElementById('business-good-config').textContent);

tippy(document.getElementById('returnMenu'), {content: businessGoodConfig.labels.returnMenu});
tippy(document.getElementById('addBusinessGood'), {content: businessGoodConfig.labels.addABusinessGood});
tippy(document.getElementById('removeAllFilters'), {content: businessGoodConfig.labels.removeAllFilters});

let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(businessGoodConfig.urls.filter + '?search=&page=' + businessGoodConfig.page)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkBusinessGoods(data.businessGoods);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, businessGoodConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPage = (page !== null) ? '&page=' + page : '&page=' + businessGoodConfig.page;

    fetch(businessGoodConfig.urls.filter + '?&search=' + encodeURIComponent(filterSearch.value) + urlPage + urlOrder)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkBusinessGoods(data.businessGoods);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, businessGoodConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkBusinessGoods(businessGoodConfig.businessGoods);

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

function checkBusinessGoods(businessGoods) {
    businessGoods.forEach(businessGood => {
        tippy(document.getElementById('formBusinessGood_' + businessGood.id), {content: businessGoodConfig.labels.editTheBusinessGood + ' "' + businessGood.businessName + '"'});
        if (businessGoodConfig.canDelete) {
            tippy(document.getElementById('deleteBusinessGood_' + businessGood.id), {content: businessGoodConfig.labels.deleteTheBusinessGood + ' "' + businessGood.businessName + '"'});
        }
    });
}

function formBusinessGood() {
    showLoader();

    let businessId                                     = document.querySelector('#businessGoodModal').querySelector('select[name="businessId"]');
    let additionalInformations                         = document.querySelector('#businessGoodModal').querySelector('input[name="additionalInformations"]');
    let stockDealer                                    = document.querySelector('#businessGoodModal').querySelector('input[name="stockDealer"]');
    let stockDealerTotal                               = document.querySelector('#businessGoodModal').querySelector('input[name="stockDealerTotal"]');
    let costOfRestock                                  = document.querySelector('#businessGoodModal').querySelector('input[name="costOfRestock"]');
    let replenishmentRate                              = document.querySelector('#businessGoodModal').querySelector('input[name="replenishmentRate"]');
    let replenishmentRateWithUpgradedEquipment         = document.querySelector('#businessGoodModal').querySelector('input[name="replenishmentRateWithUpgradedEquipment"]');
    let replenishmentRateWithUpgradedStaff             = document.querySelector('#businessGoodModal').querySelector('input[name="replenishmentRateWithUpgradedStaff"]');
    let replenishmentRateWithUpgradedEquipmentAndStaff = document.querySelector('#businessGoodModal').querySelector('input[name="replenishmentRateWithUpgradedEquipmentAndStaff"]');
    let sale                                           = document.querySelector('#businessGoodModal').querySelector('input[name="sale"]');
    let saleWithUpgradedEquipment                      = document.querySelector('#businessGoodModal').querySelector('input[name="saleWithUpgradedEquipment"]');
    let saleWithUpgradedStaff                          = document.querySelector('#businessGoodModal').querySelector('input[name="saleWithUpgradedStaff"]');
    let saleWithUpgradedEquipmentAndStaff              = document.querySelector('#businessGoodModal').querySelector('input[name="saleWithUpgradedEquipmentAndStaff"]');
    let timeForRestock                                 = document.querySelector('#businessGoodModal').querySelector('input[name="timeForRestock"]');
    let timeForRestockWithUpgradedEquipment            = document.querySelector('#businessGoodModal').querySelector('input[name="timeForRestockWithUpgradedEquipment"]');
    let timeForRestockWithUpgradedStaff                = document.querySelector('#businessGoodModal').querySelector('input[name="timeForRestockWithUpgradedStaff"]');
    let timeForRestockWithUpgradedEquipmentAndStaff    = document.querySelector('#businessGoodModal').querySelector('input[name="timeForRestockWithUpgradedEquipmentAndStaff"]');
    let businessGoodId                                 = document.querySelector('#businessGoodModal').querySelector('input[name="id"]');

    if (!businessId.value) {
        document.querySelector('#businessGoodModal').querySelector('#error_businessId').classList.add('show');

        hideLoader();
    } else {
        postRequest(businessGoodConfig.urls.form
            + '?businessId=' + businessId.value
            + '&additionalInformations=' + encodeURIComponent(additionalInformations.value)
            + '&stockDealer=' + stockDealer.value
            + '&stockDealerTotal=' + stockDealerTotal.value
            + '&costOfRestock=' + costOfRestock.value
            + '&replenishmentRate=' + replenishmentRate.value
            + '&replenishmentRateWithUpgradedEquipment=' + replenishmentRateWithUpgradedEquipment.value
            + '&replenishmentRateWithUpgradedStaff=' + replenishmentRateWithUpgradedStaff.value
            + '&replenishmentRateWithUpgradedEquipmentAndStaff=' + replenishmentRateWithUpgradedEquipmentAndStaff.value
            + '&sale=' + sale.value
            + '&saleWithUpgradedEquipment=' + saleWithUpgradedEquipment.value
            + '&saleWithUpgradedStaff=' + saleWithUpgradedStaff.value
            + '&saleWithUpgradedEquipmentAndStaff=' + saleWithUpgradedEquipmentAndStaff.value
            + '&timeForRestock=' + timeForRestock.value
            + '&timeForRestockWithUpgradedEquipment=' + timeForRestockWithUpgradedEquipment.value
            + '&timeForRestockWithUpgradedStaff=' + timeForRestockWithUpgradedStaff.value
            + '&timeForRestockWithUpgradedEquipmentAndStaff=' + timeForRestockWithUpgradedEquipmentAndStaff.value
            + '&businessGoodId=' + businessGoodId.value
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#businessGoodModal'));
                refreshList(data);
                checkFilter();
                checkBusinessGoods(data.businessGoods);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, businessGoodConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function deleteBusinessGood() {
    showLoader();

    postRequest(businessGoodConfig.urls.delete + '?businessGoodId=' + document.querySelector('#businessGoodModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#businessGoodModal'));
            refreshList(data);
            checkFilter();
            checkBusinessGoods(data.businessGoods);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, businessGoodConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute("data-business-good-id") ?? '';
    const modal      = document.querySelector(opener.getAttribute("data-modal-open"));
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#businessGoodModalTitle').textContent = businessGoodConfig.labels.deleteTheBusinessGood + ' "' + opener.getAttribute("data-business-good-name") + '"';
    } else if (id) {
        modal.querySelector('#businessGoodModalTitle').textContent = businessGoodConfig.labels.editTheBusinessGood + ' "' + opener.getAttribute("data-business-good-name") + '"';
    } else {
        modal.querySelector('#businessGoodModalTitle').textContent = businessGoodConfig.labels.addABusinessGood;
    }

    fetch(businessGoodConfig.urls.get + '?businessGoodId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        new TomSelect("#businessId", { allowEmptyOption: true, maxOptions: null });
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, businessGoodConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
