const referenceList = JSON.parse(document.getElementById('reference-list-config').textContent);
const referenceListName = referenceList.name.charAt(0).toUpperCase() + referenceList.name.slice(1);
const referenceListAttribute = 'data-' + referenceList.name.replace(/[A-Z]/g, (letter) => '-' + letter.toLowerCase());
const referenceListModal = document.getElementById(referenceList.name + 'Modal');

let filterSearch;
let reloadTimerId;

tippy(document.getElementById('returnMenu'), {content: referenceList.labels.returnMenu});
tippy(document.getElementById('add' + referenceListName), {content: referenceList.labels.add});
tippy(document.getElementById('removeAllFilters'), {content: referenceList.labels.removeAllFilters});

function referenceListRequest(request, closeOnSuccess = false) {
    showLoader();

    request
    .then(response => response.json())
    .then(data => {
        if (data.success === false && closeOnSuccess) {
            showAlert(false, data.message);

            return;
        }

        if (closeOnSuccess) {
            closeModal(referenceListModal);
        }

        refreshList(data);
        checkFilter();
        checkReferenceList(data[referenceList.listKey]);

        if (closeOnSuccess) {
            showAlert(true, data.message);
        }
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, referenceList.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function removeAllFilters() {
    referenceListRequest(fetch(referenceList.urls.filter + '?search=&page=' + referenceList.page));
}

function getMultiSelectFilters() {
    return document.querySelectorAll('.filters select[data-multi-select]');
}

function reloadFilter(urlOrder = '', page = null) {
    const parameters = new URLSearchParams({search: filterSearch.value});

    getMultiSelectFilters().forEach(select => {
        const name = select.id.replace(/^filter/, '');

        select.tomselect.items.forEach(value => parameters.append(name.charAt(0).toLowerCase() + name.slice(1) + '[]', value));
    });

    parameters.append('page', page !== null ? page : referenceList.page);

    referenceListRequest(fetch(referenceList.urls.filter + '?' + parameters.toString() + urlOrder));
}

function checkFilter() {
    filterSearch  = document.getElementById('filterSearch');
    reloadTimerId = null;

    getMultiSelectFilters().forEach(select => {
        new TomSelect(select, {maxOptions: null, plugins: ['remove_button']});
        select.addEventListener('change', () => {
            reloadFilter();
        });
    });

    filterSearch.addEventListener('input', () => {
        clearTimeout(reloadTimerId);
        reloadTimerId = setTimeout(() => {
            reloadFilter();
        }, 500);
    });
}

function checkReferenceList(rows) {
    rows.forEach(row => {
        tippy(document.getElementById('form' + referenceListName + '_' + row.id), {content: referenceList.labels.edit + ' "' + row.name + '"'});

        if (referenceList.canDelete) {
            tippy(document.getElementById('delete' + referenceListName + '_' + row.id), {content: referenceList.labels.delete + ' "' + row.name + '"'});
        }
    });
}

function submitReferenceForm() {
    const parameters = new URLSearchParams();
    let missing      = false;

    referenceListModal.querySelectorAll('.modal-body .error').forEach(error => error.classList.remove('show'));

    referenceListModal.querySelectorAll('.modal-body input[name], .modal-body select[name], .modal-body textarea[name]').forEach(field => {
        const error = referenceListModal.querySelector('#error_' + CSS.escape(field.name));

        if (error && !field.value) {
            error.classList.add('show');
            missing = true;
        }

        if (field.name === 'id') {
            parameters.append(referenceList.name + 'Id', field.value);
        } else if (field.multiple) {
            [...field.selectedOptions].forEach(option => parameters.append(field.name, option.value));
        } else if (field.type === 'checkbox' && field.name.endsWith('[]')) {
            if (field.checked) parameters.append(field.name, field.value);
        } else {
            parameters.append(field.name, field.type === 'checkbox' ? (field.checked ? '1' : '0') : field.value);
        }
    });

    if (missing) {
        return;
    }

    referenceListRequest(postRequest(referenceList.urls.form + '?' + parameters.toString()), true);
}

function deleteReference() {
    const id = referenceListModal.querySelector('input[name="id"]').value;

    referenceListRequest(postRequest(referenceList.urls.delete + '?' + referenceList.name + 'Id=' + encodeURIComponent(id)), true);
}

checkFilter();
checkReferenceList(referenceList.list);

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-reference-submit]')) {
        submitReferenceForm();
    } else if (event.target.closest('[data-reference-delete]')) {
        deleteReference();
    }
});

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-modal-open]');

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute(referenceListAttribute + '-id') ?? '';
    const name       = opener.getAttribute(referenceListAttribute + '-name');
    const deleteMode = opener.hasAttribute('data-delete');
    const modal      = document.querySelector(opener.getAttribute('data-modal-open'));

    openModal(modal);

    modal.querySelector('#' + referenceList.name + 'ModalTitle').textContent = deleteMode
        ? referenceList.labels.delete + ' "' + name + '"'
        : (id ? referenceList.labels.edit + ' "' + name + '"' : referenceList.labels.add);

    fetch(referenceList.urls.get + '?' + referenceList.name + 'Id=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        modal.querySelectorAll('.modal-body select[data-multi-select]').forEach(select => {
            new TomSelect(select, {maxOptions: null, plugins: ['remove_button']});
        });
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, referenceList.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
