const vehicleConfig = JSON.parse(document.getElementById('vehicle-config').textContent);

tippy(document.getElementById('returnMenu'), {content: vehicleConfig.labels.returnMenu});
if (vehicleConfig.backgroundJob) {
    initBackgroundJob('Vehicle', vehicleConfig.backgroundJob, vehicleConfig.labels.error);
}
tippy(document.getElementById('addVehicle'), {content: vehicleConfig.labels.add});
tippy(document.getElementById('removeAllFilters'), {content: vehicleConfig.labels.removeAllFilters});

function removeAllFilters() {
    showLoader();

    fetch(vehicleConfig.urls.filter + '?page=' + vehicleConfig.page)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkVehicles(data.vehicles);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    fetch(vehicleConfig.urls.filter + '?' + getFilterQuery() + '&page=' + (page !== null ? page : vehicleConfig.page) + urlOrder)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkVehicles(data.vehicles);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkVehicles(vehicleConfig.vehicles);

function checkFilter() {
    initListFilters(() => reloadFilter());
}

function checkVehicles(vehicles) {
    vehicles.forEach(vehicle => {
        if (vehicleConfig.canOwn) {
            new TomSelect("#vehiclePropertyId_" + vehicle.id, { allowEmptyOption: true, labelField: 'text', maxOptions: null, searchField: ['text', 'search'], valueField: 'value' });
            new TomSelect("#vehicleWantedPropertyId_" + vehicle.id, { allowEmptyOption: true, labelField: 'text', maxOptions: null, searchField: ['text', 'search'], valueField: 'value' });
        }

        let content = '';

        if (vehicle.realLifeVehicle) {
            content += vehicleConfig.labels.realName + ' ' + escapeHtml(vehicle.realLifeVehicle);
        }

        if (vehicle.webPath) {
            content += '<img src="' + escapeHtml(vehicle.webPath) + '" alt="' + escapeHtml(vehicle.name) + '" class="img-fluid" style="height: 154px; margin-top: 10px; width: 274px;" />';
        }

        tippy(document.getElementById('vehicleName_' + vehicle.id), {content: content, allowHTML: true});
        tippy(document.getElementById('formVehicle_' + vehicle.id), {content: vehicleConfig.labels.edit + ' "' + vehicle.name + '"'});
        if (vehicleConfig.canDelete) {
            tippy(document.getElementById('deleteVehicle_' + vehicle.id), {content: vehicleConfig.labels.delete + ' "' + vehicle.name + '"'});
        }
        tippy(document.getElementById('duplicateVehicle_' + vehicle.id), {content: vehicleConfig.labels.duplicate + ' "' + vehicle.name + '"'});

        if (vehicle.comment || vehicle.unlockVehicle) {
            let infoContent = '';

            if (vehicle.comment) {
                infoContent += '<strong>' + vehicleConfig.labels.comment + ' </strong><br/>' + escapeHtml(vehicle.comment).replace(/\r?\n/g, '<br/>');
            }

            if (vehicle.unlockVehicle) {
                if (vehicle.comment) {
                    infoContent += '<br/><br/>';
                }

                infoContent += '<strong>' + vehicleConfig.labels.unlock + ' </strong><br/>' + escapeHtml(vehicle.unlockVehicle).replace(/\r?\n/g, '<br/>');
            }

            tippy(document.getElementById('svgInfo_' + vehicle.id), {content: infoContent, allowHTML: true});
        }

        if (vehicle.vehicleOneNames) {
            let vehicleOneNames = vehicle.vehicleOneNames ? vehicle.vehicleOneNames.split('+') : [];
            let parentContent   = '<strong>' + vehicleConfig.labels.parents + ' </strong><br/>' + vehicleOneNames.map(vehicleOneName => escapeHtml(vehicleOneName)).join('<br/>');

            tippy(document.getElementById('svgParent_' + vehicle.id), {content: parentContent, allowHTML: true});
        }

        tippy(document.getElementById('svgEvolution_' + vehicle.id), {content: vehicleConfig.labels.evolution, allowHTML: true});

        tippy(document.getElementById('svgOptimized_' + vehicle.id), {content: vehicleConfig.labels.totallyOptimized, allowHTML: true});

        if (vehicleConfig.canOwn) {
            checkVehicle(vehicle.id);
        }
    });
}

function editVehicle(vehicleId) {
    showLoader();
    checkVehicle(vehicleId);

    let owned            = document.getElementById('vehicleOwned_' + vehicleId);
    let propertyId       = document.getElementById('vehiclePropertyId_' + vehicleId);
    let wantedPropertyId = document.getElementById('vehicleWantedPropertyId_' + vehicleId);

    postRequest(vehicleConfig.urls.update
        + '?vehicleId=' + vehicleId
        + '&owned=' + (owned.checked ? 1 : 0)
        + '&propertyId=' + propertyId.value
        + '&wantedPropertyId=' + wantedPropertyId.value
    )
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            refreshList(data);
            checkFilter();
            checkVehicles(data.vehicles);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function formVehicle() {
    showLoader();

    let name                      = document.querySelector('#vehicleModal').querySelector('input[name="name"]');
    let vehicleManufacturerId     = document.querySelector('#vehicleModal').querySelector('select[name="vehicleManufacturerId"]');
    let owned                     = document.querySelector('#vehicleModal').querySelector('input[name="owned"]');
    let propertyId                = document.querySelector('#vehicleModal').querySelector('select[name="propertyId"]');
    let vehicleOneIds             = document.querySelector('#vehicleModal').querySelector('select[name="vehicleOneIds[]"]');
    let vehicleClassIds           = document.querySelector('#vehicleModal').querySelector('select[name="vehicleClassIds[]"]');
    let vehicleDrivetrainId       = document.querySelector('#vehicleModal').querySelector('select[name="vehicleDrivetrainId"]');
    let titleUpdateId             = document.querySelector('#vehicleModal').querySelector('select[name="titleUpdateId"]');
    let wantedPropertyId          = document.querySelector('#vehicleModal').querySelector('select[name="wantedPropertyId"]');
    let price                     = document.querySelector('#vehicleModal').querySelector('input[name="price"]');
    let discountedPrice           = document.querySelector('#vehicleModal').querySelector('input[name="discountedPrice"]');
    let seats                     = document.querySelector('#vehicleModal').querySelector('input[name="seats"]');
    let discountedPercentage      = document.querySelector('#vehicleModal').querySelector('input[name="discountedPercentage"]');
    let weight                    = document.querySelector('#vehicleModal').querySelector('input[name="weight"]');
    let gears                     = document.querySelector('#vehicleModal').querySelector('input[name="gears"]');
    let topSpeedKilometers        = document.querySelector('#vehicleModal').querySelector('input[name="topSpeedKilometers"]');
    let topSpeedKilometersMaximum = document.querySelector('#vehicleModal').querySelector('input[name="topSpeedKilometersMaximum"]');
    let speed                     = document.querySelector('#vehicleModal').querySelector('input[name="speed"]');
    let acceleration              = document.querySelector('#vehicleModal').querySelector('input[name="acceleration"]');
    let braking                   = document.querySelector('#vehicleModal').querySelector('input[name="braking"]');
    let handling                  = document.querySelector('#vehicleModal').querySelector('input[name="handling"]');
    let url                       = document.querySelector('#vehicleModal').querySelector('input[name="url"]');
    let realLifeVehicle           = document.querySelector('#vehicleModal').querySelector('input[name="realLifeVehicle"]');
    let vehicleAcquisitionIds     = document.querySelector('#vehicleModal').querySelector('select[name="vehicleAcquisitionIds[]"]');
    let storageLocationIds        = document.querySelector('#vehicleModal').querySelector('select[name="storageLocationIds[]"]');
    let deliveryMethodIds         = document.querySelector('#vehicleModal').querySelector('select[name="deliveryMethodIds[]"]');
    let modificationLocationIds   = document.querySelector('#vehicleModal').querySelector('select[name="modificationLocationIds[]"]');
    let optimized                 = document.querySelector('#vehicleModal').querySelector('input[name="optimized"]');
    let comment                   = document.querySelector('#vehicleModal').querySelector('textarea[name="comment"]');
    let unlockVehicle             = document.querySelector('#vehicleModal').querySelector('textarea[name="unlockVehicle"]');
    let evolution                 = document.querySelector('#vehicleModal').querySelector('input[name="evolution"]');
    let vehicleId                 = document.querySelector('#vehicleModal').querySelector('input[name="id"]');

    document.querySelector('#vehicleModal').querySelector('#error_name').classList.remove('show');

    if (!name.value) {
        document.querySelector('#vehicleModal').querySelector('#error_name').classList.add('show');

        hideLoader();
    } else {
        let urlVehicleOneIds           = '';
        let urlVehicleClassIds         = '';
        let urlVehicleAcquisitionIds   = '';
        let urlStorageLocationIds      = '';
        let urlDeliveryMethodIds       = '';
        let urlModificationLocationIds = '';

        if (vehicleOneIds) {
            vehicleOneIds.tomselect.items.forEach(vehicleOneId => {
                urlVehicleOneIds += '&vehicleOneIds[]=' + vehicleOneId;
            });
        }

        if (vehicleClassIds) {
            vehicleClassIds.tomselect.items.forEach(vehicleClassId => {
                urlVehicleClassIds += '&vehicleClassIds[]=' + vehicleClassId;
            });
        }

        if (vehicleAcquisitionIds) {
            vehicleAcquisitionIds.tomselect.items.forEach(vehicleAcquisitionId => {
                urlVehicleAcquisitionIds += '&vehicleAcquisitionIds[]=' + vehicleAcquisitionId;
            });
        }

        if (storageLocationIds) {
            storageLocationIds.tomselect.items.forEach(storageLocationId => {
                urlStorageLocationIds += '&storageLocationIds[]=' + storageLocationId;
            });
        }

        if (deliveryMethodIds) {
            deliveryMethodIds.tomselect.items.forEach(deliveryMethodId => {
                urlDeliveryMethodIds += '&deliveryMethodIds[]=' + deliveryMethodId;
            });
        }

        if (modificationLocationIds) {
            modificationLocationIds.tomselect.items.forEach(modificationLocationId => {
                urlModificationLocationIds += '&modificationLocationIds[]=' + modificationLocationId;
            });
        }

        postRequest(vehicleConfig.urls.form
            + '?name=' + encodeURIComponent(name.value)
            + '&vehicleManufacturerId=' + vehicleManufacturerId.value
            + '&owned=' + (owned.checked ? 1 : 0)
            + '&propertyId=' + propertyId.value
            + urlVehicleOneIds
            + urlVehicleClassIds
            + '&vehicleDrivetrainId=' + vehicleDrivetrainId.value
            + '&titleUpdateId=' + titleUpdateId.value
            + '&wantedPropertyId=' + wantedPropertyId.value
            + '&price=' + price.value
            + '&discountedPrice=' + discountedPrice.value
            + '&seats=' + seats.value
            + '&discountedPercentage=' + discountedPercentage.value
            + '&weight=' + weight.value
            + '&gears=' + gears.value
            + '&topSpeedKilometers=' + topSpeedKilometers.value
            + '&topSpeedKilometersMaximum=' + topSpeedKilometersMaximum.value
            + '&speed=' + speed.value
            + '&acceleration=' + acceleration.value
            + '&braking=' + braking.value
            + '&handling=' + handling.value
            + '&url=' + (url ? encodeURIComponent(url.value) : '')
            + '&realLifeVehicle=' + encodeURIComponent(realLifeVehicle.value)
            + urlVehicleAcquisitionIds
            + urlStorageLocationIds
            + urlDeliveryMethodIds
            + urlModificationLocationIds
            + '&optimized=' + (optimized.checked ? 1 : 0)
            + '&comment=' + encodeURIComponent(comment.value)
            + '&unlockVehicle=' + encodeURIComponent(unlockVehicle.value)
            + '&evolution=' + (evolution.checked ? 1 : 0)
            + '&vehicleId=' + vehicleId.value
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#vehicleModal'));
                refreshList(data);
                checkFilter();
                checkVehicles(data.vehicles);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, vehicleConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function checkVehicle(vehicleId) {
    let owned      = document.getElementById('vehicleOwned_' + vehicleId);
    let propertyId = document.getElementById('vehiclePropertyId_' + vehicleId);

    let propertyTd = propertyId.parentElement;

    if (owned.checked) {
        propertyId.tomselect.enable();

        if (propertyTd?._tippy) {
            propertyTd._tippy.destroy();
        }
    } else {
        propertyId.tomselect.disable();

        tippy(propertyTd, {content: vehicleConfig.labels.cannotSelectProperty});
    }
}

function checkVehicleModal() {
    let vehicleClassIds    = document.querySelector('#vehicleModal').querySelector('#vehicleClassIds');
    let bicycleClassIds    = JSON.parse(vehicleClassIds.getAttribute('data-bicycle-class-ids') ?? '[]');
    let owned              = document.querySelector('#vehicleModal').querySelector('#owned');
    let propertyId         = document.querySelector('#vehicleModal').querySelector('#propertyId');
    let wantedPropertyId   = document.querySelector('#vehicleModal').querySelector('#wantedPropertyId');
    let storageLocationIds = document.querySelector('#vehicleModal').querySelector('#storageLocationIds');
    let propertyDiv        = propertyId.parentElement;
    let disabled;

    if (owned.checked) {
        propertyId.tomselect.enable();

        if (propertyDiv?._tippy) {
            propertyDiv._tippy.destroy();
        }

        if (propertyId.querySelectorAll('option').length > 0) {
            propertyId.querySelectorAll('option').forEach((option) => {
                if (option.getAttribute('selected') !== null) {
                    disabled = false;
                } else {
                    disabled = true;
                    const dataStorageLocationIds = JSON.parse(option.getAttribute("data-storage-location-ids"));
                    let dataNumberVehicles       = option.getAttribute("data-number-vehicles-not-bicycles") ?? 0;
                    let dataNumberMaxVehicles    = option.getAttribute("data-number-max-vehicles") ?? 0;

                    if (vehicleClassIds.tomselect.items.some(vehicleClassId => bicycleClassIds.includes(vehicleClassId))) {
                        dataNumberVehicles    = option.getAttribute("data-number-vehicles-bicycles") ?? 0;
                        dataNumberMaxVehicles = option.getAttribute("data-number-max-bicycles") ?? 0;
                    }

                    if (option.getAttribute("data-property-name")) {
                        option.textContent = option.getAttribute("data-property-name") + ' (' + dataNumberVehicles + '/' + dataNumberMaxVehicles + ')';
                    }

                    storageLocationIds.tomselect.items.forEach(storageLocationId => {
                        if (!option.getAttribute('value')
                            || (dataStorageLocationIds.length > 0 && dataStorageLocationIds.includes(parseInt(storageLocationId))
                                && (parseInt(dataNumberVehicles) < parseInt(dataNumberMaxVehicles))
                            )
                        ) {
                            disabled = false;
                        }
                    });
                }

                option.disabled = disabled;
                syncTomSelectOption(propertyId.tomselect, option);
            });

            propertyId.tomselect.refreshOptions(false);
        }
    } else {
        propertyId.tomselect.disable();

        tippy(propertyDiv, {content: vehicleConfig.labels.cannotSelectProperty});
    }

    if (wantedPropertyId.querySelectorAll('option').length > 0) {
        wantedPropertyId.querySelectorAll('option').forEach((option) => {
            if (option.getAttribute('selected') !== null) {
                disabled = false;
            } else {
                disabled                     = true;
                const dataStorageLocationIds = JSON.parse(option.getAttribute("data-storage-location-ids"));
                let dataNumberVehicles       = option.getAttribute("data-number-vehicles-not-bicycles") ?? 0;
                let dataNumberMaxVehicles    = option.getAttribute("data-number-max-vehicles") ?? 0;

                if (vehicleClassIds.tomselect.items.some(vehicleClassId => bicycleClassIds.includes(vehicleClassId))) {
                    dataNumberVehicles    = option.getAttribute("data-number-vehicles-bicycles") ?? 0;
                    dataNumberMaxVehicles = option.getAttribute("data-number-max-bicycles") ?? 0;
                }

                if (option.getAttribute("data-wanted-property-name")) {
                    option.textContent = option.getAttribute("data-wanted-property-name") + ' (' + dataNumberVehicles + '/' + dataNumberMaxVehicles + ')';
                }

                storageLocationIds.tomselect.items.forEach(storageLocationId => {
                    if (!option.getAttribute('value')
                        || (dataStorageLocationIds.length > 0 && dataStorageLocationIds.includes(parseInt(storageLocationId))
                            && (parseInt(dataNumberVehicles) < parseInt(dataNumberMaxVehicles))
                        )
                    ) {
                        disabled = false;
                    }
                });
            }

            option.disabled = disabled;
            syncTomSelectOption(wantedPropertyId.tomselect, option);
        });

        wantedPropertyId.tomselect.refreshOptions(false);
    }
}

function deleteVehicle() {
    showLoader();

    postRequest(vehicleConfig.urls.delete + '?vehicleId=' + document.querySelector('#vehicleModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#vehicleModal'));
            refreshList(data);
            checkFilter();
            checkVehicles(data.vehicles);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute("data-vehicle-id") ?? '';
    const copyId     = opener.getAttribute("data-vehicle-copy-id") ?? '';
    const modal      = document.querySelector(opener.getAttribute("data-modal-open"));
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#vehicleModalTitle').textContent = vehicleConfig.labels.delete + ' "' + opener.getAttribute("data-vehicle-name") + '"';
    } else if (id) {
        modal.querySelector('#vehicleModalTitle').textContent = vehicleConfig.labels.edit + ' "' + opener.getAttribute("data-vehicle-name") + '"';
    } else {
        modal.querySelector('#vehicleModalTitle').textContent = vehicleConfig.labels.add;
    }

    fetch(vehicleConfig.urls.get + '?vehicleId=' + id + '&vehicleCopyId=' + copyId + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        document.getElementById('owned').onchange = () => { checkVehicleModal(); };
        new TomSelect("#vehicleManufacturerId", { allowEmptyOption: true, maxOptions: null });
        new TomSelect("#propertyId", { allowEmptyOption: true, labelField: 'text', maxOptions: null, searchField: ['text', 'search'], valueField: 'value' });
        new TomSelect("#vehicleOneIds", { maxOptions: null, plugins: ['remove_button'] });
        new TomSelect("#vehicleClassIds", {
            onChange: function() { checkVehicleModal(); },
            maxOptions: null,
            plugins: ['remove_button']
        });
        new TomSelect("#vehicleDrivetrainId", { allowEmptyOption: true, maxOptions: null });
        new TomSelect("#titleUpdateId", { allowEmptyOption: true, maxOptions: null });
        new TomSelect("#wantedPropertyId", { allowEmptyOption: true, maxOptions: null });
        new TomSelect("#vehicleAcquisitionIds", { maxOptions: null, plugins: ['remove_button'] });
        new TomSelect("#storageLocationIds", {
            onChange: function() { checkVehicleModal(); },
            maxOptions: null,
            plugins: ['remove_button']
        });
        new TomSelect("#deliveryMethodIds", { maxOptions: null, plugins: ['remove_button'] });
        new TomSelect("#modificationLocationIds", { maxOptions: null, plugins: ['remove_button'] });
        checkVehicleModal();
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, vehicleConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
