const groupGtaConfig = JSON.parse(document.getElementById('group-gta-config').textContent);

tippy(document.getElementById('returnMenu'), {content: groupGtaConfig.labels.returnMenu});
tippy(document.getElementById('addGroupGta'), {content: groupGtaConfig.labels.addAGroup});
tippy(document.getElementById('removeAllFilters'), {content: groupGtaConfig.labels.removeAllFilters});

let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(groupGtaConfig.urls.filter
        + '?search='
        + '&page=' + groupGtaConfig.page
    )
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkGroups(data.groupGtas);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, groupGtaConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPage = (page !== null) ? '&page=' + page : '&page=' + groupGtaConfig.page;

    fetch(groupGtaConfig.urls.filter
        + '?search=' + filterSearch.value
        + urlPage
        + urlOrder
    )
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkGroups(data.groupGtas);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, groupGtaConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkGroups(groupGtaConfig.groupGtas);

function checkFilter() {
    filterSearch = document.getElementById('filterSearch');

    filterSearch.addEventListener("input", () => {
        clearTimeout(reloadTimerId);
        reloadTimerId = setTimeout(() => {
            reloadFilter();
        }, 500);
    });
}

function checkGroups(groups) {
    groups.forEach(group => {
        tippy(document.getElementById('formGroupGta_' + group.id), {content: groupGtaConfig.labels.editTheGroup + ' "' + group.name + '"'});
    });
}

function formGroupGta() {
    showLoader();

    let name        = document.querySelector('#groupGtaModal').querySelector('input[name="name"]');
    let description = document.querySelector('#groupGtaModal').querySelector('textarea[name="description"]');
    let isDefault   = document.querySelector('#groupGtaModal').querySelector('input[name="default"]');
    let groupGtaId  = document.querySelector('#groupGtaModal').querySelector('input[name="id"]');

    document.querySelector('#groupGtaModal').querySelector('#error_name').classList.remove('show');
    document.querySelector('#groupGtaModal').querySelector('#error_description').classList.remove('show');

    if (!name.value || !description.value) {
        if (!name.value) {
            document.querySelector('#groupGtaModal').querySelector('#error_name').classList.add('show');
        }

        if (!description.value) {
            document.querySelector('#groupGtaModal').querySelector('#error_description').classList.add('show');
        }

        hideLoader();
    } else {
        postRequest(groupGtaConfig.urls.form
            + '?name=' + encodeURIComponent(name.value)
            + '&description=' + encodeURIComponent(description.value)
            + '&default=' + (isDefault.checked ? 1 : 0)
            + '&groupGtaId=' + groupGtaId.value
            + '&permissionIds[]=' + [...document.querySelectorAll('#groupGtaModal input[name="permissionIds[]"]:checked')].map(input => '&permissionIds[]=' + input.value).join('')
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#groupGtaModal'));
                refreshList(data);
                checkFilter();
                checkGroups(data.groupGtas);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, groupGtaConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id    = opener.getAttribute("data-group-gta-id") ?? '';
    const modal = document.querySelector(opener.getAttribute("data-modal-open"));

    openModal(modal);

    if (id) {
        modal.querySelector('#groupGtaModalTitle').textContent = groupGtaConfig.labels.editTheGroup + ' "' + opener.getAttribute("data-group-gta-name") + '"';
    } else {
        modal.querySelector('#groupGtaModalTitle').textContent = groupGtaConfig.labels.addAGroup;
    }

    fetch(groupGtaConfig.urls.get + '?groupGtaId=' + id)
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, groupGtaConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
