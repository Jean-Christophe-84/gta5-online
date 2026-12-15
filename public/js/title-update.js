const titleUpdateConfig = JSON.parse(document.getElementById('title-update-config').textContent);

tippy(document.getElementById('returnMenu'), {content: titleUpdateConfig.labels.returnMenu});
tippy(document.getElementById('addTitleUpdate'), {content: titleUpdateConfig.labels.addATitleUpdate});
tippy(document.getElementById('removeAllFilters'), {content: titleUpdateConfig.labels.removeAllFilters});

let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(titleUpdateConfig.urls.filter + '?search=&page=' + titleUpdateConfig.page)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkTitleUpdates(data.titleUpdates);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, titleUpdateConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPage = (page !== null) ? '&page=' + page : '&page=' + titleUpdateConfig.page;

    fetch(titleUpdateConfig.urls.filter + '?search=' + encodeURIComponent(filterSearch.value) + urlPage + urlOrder)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkTitleUpdates(data.titleUpdates);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, titleUpdateConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkTitleUpdates(titleUpdateConfig.titleUpdates);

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

function checkTitleUpdates(titleUpdates) {
    titleUpdates.forEach(titleUpdate => {
        tippy(document.getElementById('formTitleUpdate_' + titleUpdate.id), {content: titleUpdateConfig.labels.editTheTitleUpdate + ' "' + titleUpdate.name + '"'});
        if (titleUpdateConfig.canDelete) {
            tippy(document.getElementById('deleteTitleUpdate_' + titleUpdate.id), {content: titleUpdateConfig.labels.deleteTheTitleUpdate + ' "' + titleUpdate.name + '"'});
        }
    });
}

function formTitleUpdate() {
    showLoader();

    let name          = document.querySelector('#titleUpdateModal').querySelector('input[name="name"]');
    let releaseDate   = document.querySelector('#titleUpdateModal').querySelector('input[name="releaseDate"]');
    let titleUpdateId = document.querySelector('#titleUpdateModal').querySelector('input[name="id"]');

    document.querySelector('#titleUpdateModal').querySelector('#error_name').classList.remove('show');
    document.querySelector('#titleUpdateModal').querySelector('#error_releaseDate').classList.remove('show');

    if (!name.value || !releaseDate.value) {
        if (!name.value) {
            document.querySelector('#titleUpdateModal').querySelector('#error_name').classList.add('show');
        }

        if (!releaseDate.value) {
            document.querySelector('#titleUpdateModal').querySelector('#error_releaseDate').classList.add('show');
        }

        hideLoader();
    } else {
        postRequest(titleUpdateConfig.urls.form
            + '?name=' + encodeURIComponent(name.value)
            + '&releaseDate=' + releaseDate.value
            + '&titleUpdateId=' + titleUpdateId.value
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#titleUpdateModal'));
                refreshList(data);
                checkFilter();
                checkTitleUpdates(data.titleUpdates);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, titleUpdateConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function deleteTitleUpdate() {
    showLoader();

    postRequest(titleUpdateConfig.urls.delete + '?titleUpdateId=' + document.querySelector('#titleUpdateModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#titleUpdateModal'));
            refreshList(data);
            checkFilter();
            checkTitleUpdates(data.titleUpdates);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, titleUpdateConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute("data-title-update-id") ?? '';
    const modal      = document.querySelector(opener.getAttribute("data-modal-open"));
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#titleUpdateModalTitle').textContent = titleUpdateConfig.labels.deleteTheTitleUpdate + ' "' + opener.getAttribute("data-title-update-name") + '"';
    } else if (id) {
        modal.querySelector('#titleUpdateModalTitle').textContent = titleUpdateConfig.labels.editTheTitleUpdate + ' "' + opener.getAttribute("data-title-update-name") + '"';
    } else {
        modal.querySelector('#titleUpdateModalTitle').textContent = titleUpdateConfig.labels.addATitleUpdate;
    }

    fetch(titleUpdateConfig.urls.get + '?titleUpdateId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, titleUpdateConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
