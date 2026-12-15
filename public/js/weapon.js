const weaponConfig = JSON.parse(document.getElementById('weapon-config').textContent);

tippy(document.getElementById('returnMenu'), {content: weaponConfig.labels.returnMenu});
if (weaponConfig.backgroundJob) {
    initBackgroundJob('Weapon', weaponConfig.backgroundJob, weaponConfig.labels.error);
}
tippy(document.getElementById('addWeapon'), {content: weaponConfig.labels.add});
tippy(document.getElementById('removeAllFilters'), {content: weaponConfig.labels.removeAllFilters});

let filterWeaponManufacturerId;
let filterTitleUpdateId;
let filterOwned;
let filterWeaponTwo;
let filterEvolution;
let filterWeaponClassIds;
let filterWeaponAcquisitionIds;
let filterSearch;
let filterNotWeaponClassIds;
let filterNotWeaponAcquisitionIds;
let filterNotStorageLocationIds;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(weaponConfig.urls.filter
        + '?weaponManufacturerId=0'
        + '&titleUpdateId=0'
        + '&owned=null'
        + '&weaponTwo=0'
        + '&evolution=0'
        + '&search='
        + '&page=' + weaponConfig.page
    )
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkWeapons(data.weapons);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, weaponConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlWeaponClassIds          = '';
    let urlWeaponAcquisitionIds    = '';
    let urlNotWeaponClassIds       = '';
    let urlNotWeaponAcquisitionIds = '';
    let urlPage                    = (page !== null) ? '&page=' + page : '&page=' + weaponConfig.page;

    if (filterWeaponClassIds) {
        filterWeaponClassIds.tomselect.items.forEach(weaponClassId => {
            urlWeaponClassIds += '&weaponClassIds[]=' + weaponClassId;
        });
    }

    if (filterWeaponAcquisitionIds) {
        filterWeaponAcquisitionIds.tomselect.items.forEach(weaponAcquisitionId => {
            urlWeaponAcquisitionIds += '&weaponAcquisitionIds[]=' + weaponAcquisitionId;
        });
    }

    if (filterNotWeaponClassIds) {
        filterNotWeaponClassIds.tomselect.items.forEach(notWeaponClassId => {
            urlNotWeaponClassIds += '&notWeaponClassIds[]=' + notWeaponClassId;
        });
    }

    if (filterNotWeaponAcquisitionIds) {
        filterNotWeaponAcquisitionIds.tomselect.items.forEach(notWeaponAcquisitionId => {
            urlNotWeaponAcquisitionIds += '&notWeaponAcquisitionIds[]=' + notWeaponAcquisitionId;
        });
    }

    fetch(weaponConfig.urls.filter
        + '?weaponManufacturerId=' + filterWeaponManufacturerId.value
        + '&titleUpdateId=' + filterTitleUpdateId.value
        + '&owned=' + filterOwned.value
        + '&weaponTwo=' + filterWeaponTwo.value
        + '&evolution=' + filterEvolution.value
        + urlWeaponClassIds
        + urlWeaponAcquisitionIds
        + '&search=' + filterSearch.value
        + urlNotWeaponClassIds
        + urlNotWeaponAcquisitionIds
        + urlPage
        + urlOrder
    )
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkWeapons(data.weapons);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, weaponConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkWeapons(weaponConfig.weapons);

function checkFilter() {
    filterWeaponManufacturerId    = document.getElementById('filterWeaponManufacturerId');
    filterTitleUpdateId           = document.getElementById('filterTitleUpdateId');
    filterOwned                   = document.getElementById('filterOwned');
    filterWeaponTwo               = document.getElementById('filterWeaponTwo');
    filterEvolution               = document.getElementById('filterEvolution');
    filterWeaponClassIds          = document.getElementById('filterWeaponClassIds');
    filterWeaponAcquisitionIds    = document.getElementById('filterWeaponAcquisitionIds');
    filterSearch                  = document.getElementById('filterSearch');
    filterNotWeaponClassIds       = document.getElementById('filterNotWeaponClassIds');
    filterNotWeaponAcquisitionIds = document.getElementById('filterNotWeaponAcquisitionIds');

    new TomSelect("#filterWeaponManufacturerId", { maxOptions: null });
    new TomSelect("#filterTitleUpdateId", { maxOptions: null });
    if (weaponConfig.canOwn) {
        new TomSelect("#filterOwned", { maxOptions: null });
    }
    new TomSelect("#filterWeaponTwo", { maxOptions: null });
    new TomSelect("#filterEvolution", { maxOptions: null });
    new TomSelect("#filterWeaponClassIds", { maxOptions: null, plugins: ['remove_button'] });
    new TomSelect("#filterWeaponAcquisitionIds", { maxOptions: null, plugins: ['remove_button'] });
    new TomSelect("#filterNotWeaponClassIds", { maxOptions: null, plugins: ['remove_button'] });
    new TomSelect("#filterNotWeaponAcquisitionIds", { maxOptions: null, plugins: ['remove_button'] });

    filterWeaponManufacturerId.addEventListener('change', () => {
        reloadFilter();
    });
    filterTitleUpdateId.addEventListener('change', () => {
        reloadFilter();
    });
    if (weaponConfig.canOwn) {
        filterOwned.addEventListener('change', () => {
            reloadFilter();
        });
    }
    filterWeaponTwo.addEventListener('change', () => {
        reloadFilter();
    });
    filterEvolution.addEventListener('change', () => {
        reloadFilter();
    });
    filterWeaponClassIds.addEventListener('change', () => {
        reloadFilter();
    });
    filterWeaponAcquisitionIds.addEventListener('change', () => {
        reloadFilter();
    });
    filterSearch.addEventListener("input", () => {
        clearTimeout(reloadTimerId);
        reloadTimerId = setTimeout(() => {
            reloadFilter();
        }, 500);
    });
    filterNotWeaponClassIds.addEventListener('change', () => {
        reloadFilter();
    });
    filterNotWeaponAcquisitionIds.addEventListener('change', () => {
        reloadFilter();
    });
}

function checkWeapons(weapons) {
    weapons.forEach(weapon => {
        let content = '';

        if (weapon.realLifeWeapon) {
            content += weaponConfig.labels.realName + ' ' + escapeHtml(weapon.realLifeWeapon);
        }

        if (weapon.webPath) {
            content += '<br/><img src="' + escapeHtml(weapon.webPath) + '" alt="' + escapeHtml(weapon.name) + '" class="img-fluid" style="height: 154px; margin-top: 10px; width: 274px;" />';
        }

        tippy(document.getElementById('weaponName_' + weapon.id), {content: content, allowHTML: true});
        tippy(document.getElementById('formWeapon_' + weapon.id), {content: weaponConfig.labels.edit + ' "' + weapon.name + '"'});
        if (weaponConfig.canDelete) {
            tippy(document.getElementById('deleteWeapon_' + weapon.id), {content: weaponConfig.labels.delete + ' "' + weapon.name + '"'});
        }

        if (weapon.comment || weapon.unlockWeapon) {
            let infoContent = '';

            if (weapon.comment) {
                infoContent += '<strong>' + weaponConfig.labels.comment + ' </strong><br/>' + escapeHtml(weapon.comment).replace(/\r?\n/g, '<br/>');
            }

            if (weapon.unlockWeapon) {
                if (weapon.comment) {
                    infoContent += '<br/><br/>';
                }

                infoContent += '<strong>' + weaponConfig.labels.unlock + ' </strong><br/>' + escapeHtml(weapon.unlockWeapon).replace(/\r?\n/g, '<br/>');
            }

            tippy(document.getElementById('svgInfo_' + weapon.id), {content: infoContent, allowHTML: true});
        }

        if (weapon.weaponOneNames) {
            let weaponOneNames = weapon.weaponOneNames ? weapon.weaponOneNames.split('+') : [];
            let parentContent   = '<strong>' + weaponConfig.labels.parents + ' </strong><br/>' + weaponOneNames.map(weaponOneName => escapeHtml(weaponOneName)).join('<br/>');

            tippy(document.getElementById('svgParent_' + weapon.id), {content: parentContent, allowHTML: true});
        }

        tippy(document.getElementById('svgEvolution_' + weapon.id), {content: weaponConfig.labels.evolution, allowHTML: true});
    });
}

function editWeapon(weaponId) {
    showLoader();

    let owned = document.getElementById('weaponOwned_' + weaponId);

    postRequest(weaponConfig.urls.update + '?weaponId=' + weaponId + '&owned=' + (owned.checked ? 1 : 0))
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            refreshList(data);
            checkFilter();
            checkWeapons(data.weapons);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, weaponConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function formWeapon() {
    showLoader();

    let name                 = document.querySelector('#weaponModal').querySelector('input[name="name"]');
    let weaponManufacturerId = document.querySelector('#weaponModal').querySelector('select[name="weaponManufacturerId"]');
    let owned                = document.querySelector('#weaponModal').querySelector('input[name="owned"]');
    let evolution            = document.querySelector('#weaponModal').querySelector('input[name="evolution"]');
    let weaponOneIds         = document.querySelector('#weaponModal').querySelector('select[name="weaponOneIds[]"]');
    let weaponClassIds       = document.querySelector('#weaponModal').querySelector('select[name="weaponClassIds[]"]');
    let titleUpdateId        = document.querySelector('#weaponModal').querySelector('select[name="titleUpdateId"]');
    let price                = document.querySelector('#weaponModal').querySelector('input[name="price"]');
    let discountedPrice      = document.querySelector('#weaponModal').querySelector('input[name="discountedPrice"]');
    let discountedPercentage = document.querySelector('#weaponModal').querySelector('input[name="discountedPercentage"]');
    let damage               = document.querySelector('#weaponModal').querySelector('input[name="damage"]');
    let fireRate             = document.querySelector('#weaponModal').querySelector('input[name="fireRate"]');
    let accuracy             = document.querySelector('#weaponModal').querySelector('input[name="accuracy"]');
    let rangeWeapon          = document.querySelector('#weaponModal').querySelector('input[name="rangeWeapon"]');
    let clipSize             = document.querySelector('#weaponModal').querySelector('input[name="clipSize"]');
    let realLifeWeapon       = document.querySelector('#weaponModal').querySelector('input[name="realLifeWeapon"]');
    let url                  = document.querySelector('#weaponModal').querySelector('input[name="url"]');
    let weaponAcquisitionIds = document.querySelector('#weaponModal').querySelector('select[name="weaponAcquisitionIds[]"]');
    let customizationIds     = document.querySelector('#weaponModal').querySelector('select[name="customizationIds[]"]');
    let unlockRank           = document.querySelector('#weaponModal').querySelector('input[name="unlockRank"]');
    let comment              = document.querySelector('#weaponModal').querySelector('textarea[name="comment"]');
    let unlockWeapon         = document.querySelector('#weaponModal').querySelector('textarea[name="unlockWeapon"]');
    let weaponId             = document.querySelector('#weaponModal').querySelector('input[name="id"]');

    document.querySelector('#weaponModal').querySelector('#error_name').classList.remove('show');

    if (!name.value) {
        document.querySelector('#weaponModal').querySelector('#error_name').classList.add('show');

        hideLoader();
    } else {
        let urlWeaponOneIds         = '';
        let urlWeaponClassIds       = '';
        let urlWeaponAcquisitionIds = '';
        let urlCustomizationIds     = '';

        if (weaponOneIds) {
            weaponOneIds.tomselect.items.forEach(weaponOneId => {
                urlWeaponOneIds += '&weaponOneIds[]=' + weaponOneId;
            });
        }

        if (weaponClassIds) {
            weaponClassIds.tomselect.items.forEach(weaponClassId => {
                urlWeaponClassIds += '&weaponClassIds[]=' + weaponClassId;
            });
        }

        if (weaponAcquisitionIds) {
            weaponAcquisitionIds.tomselect.items.forEach(weaponAcquisitionId => {
                urlWeaponAcquisitionIds += '&weaponAcquisitionIds[]=' + weaponAcquisitionId;
            });
        }

        if (customizationIds) {
            customizationIds.tomselect.items.forEach(customizationId => {
                urlCustomizationIds += '&customizationIds[]=' + customizationId;
            });
        }

        postRequest(weaponConfig.urls.form
            + '?name=' + encodeURIComponent(name.value)
            + '&weaponManufacturerId=' + weaponManufacturerId.value
            + '&owned=' + (owned.checked ? 1 : 0)
            + '&evolution=' + (evolution.checked ? 1 : 0)
            + urlWeaponOneIds
            + urlWeaponClassIds
            + '&titleUpdateId=' + titleUpdateId.value
            + '&price=' + price.value
            + '&discountedPrice=' + discountedPrice.value
            + '&discountedPercentage=' + discountedPercentage.value
            + '&damage=' + damage.value
            + '&fireRate=' + fireRate.value
            + '&accuracy=' + accuracy.value
            + '&rangeWeapon=' + rangeWeapon.value
            + '&clipSize=' + clipSize.value
            + '&realLifeWeapon=' + realLifeWeapon.value
            + '&url=' + (url ? url.value : '')
            + urlWeaponAcquisitionIds
            + urlCustomizationIds
            + '&unlockRank=' + unlockRank.value
            + '&comment=' + encodeURIComponent(comment.value)
            + '&unlockWeapon=' + encodeURIComponent(unlockWeapon.value)
            + '&weaponId=' + weaponId.value
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#weaponModal'));
                refreshList(data);
                checkFilter();
                checkWeapons(data.weapons);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, weaponConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function deleteWeapon() {
    showLoader();

    postRequest(weaponConfig.urls.delete + '?weaponId=' + document.querySelector('#weaponModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#weaponModal'));
            refreshList(data);
            checkFilter();
            checkWeapons(data.weapons);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, weaponConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute("data-weapon-id") ?? '';
    const modal      = document.querySelector(opener.getAttribute("data-modal-open"));
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#weaponModalTitle').textContent = weaponConfig.labels.delete + ' "' + opener.getAttribute("data-weapon-name") + '"';
    } else if (id) {
        modal.querySelector('#weaponModalTitle').textContent = weaponConfig.labels.edit + ' "' + opener.getAttribute("data-weapon-name") + '"';
    } else {
        modal.querySelector('#weaponModalTitle').textContent = weaponConfig.labels.add;
    }

    fetch(weaponConfig.urls.get + '?weaponId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        new TomSelect("#weaponManufacturerId", { allowEmptyOption: true, maxOptions: null });
        new TomSelect("#weaponOneIds", { maxOptions: null, plugins: ['remove_button'] });
        new TomSelect("#weaponClassIds", { maxOptions: null, plugins: ['remove_button'] });
        new TomSelect("#titleUpdateId", { allowEmptyOption: true, maxOptions: null });
        new TomSelect("#weaponAcquisitionIds", { maxOptions: null, plugins: ['remove_button'] });
        new TomSelect("#customizationIds", { maxOptions: null, plugins: ['remove_button'] });
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, weaponConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
