const bountyTargetConfig = JSON.parse(document.getElementById('bounty-target-config').textContent);

tippy(document.getElementById('returnMenu'), {content: bountyTargetConfig.labels.returnMenu});
tippy(document.getElementById('addBountyTarget'), {content: bountyTargetConfig.labels.addABountyTarget});
tippy(document.getElementById('removeAllFilters'), {content: bountyTargetConfig.labels.removeAllFilters});

let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(bountyTargetConfig.urls.filter + '?search=&page=' + bountyTargetConfig.page)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkBountyTargets(data.bountyTargets);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, bountyTargetConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPage = (page !== null) ? '&page=' + page : '&page=' + bountyTargetConfig.page;

    fetch(bountyTargetConfig.urls.filter + '?search=' + encodeURIComponent(filterSearch.value) + urlPage + urlOrder)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
        checkBountyTargets(data.bountyTargets);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, bountyTargetConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();
checkBountyTargets(bountyTargetConfig.bountyTargets);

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

function checkBountyTargets(bountyTargets) {
    bountyTargets.forEach(bountyTarget => {
        tippy(document.getElementById('formBountyTarget_' + bountyTarget.id), {content: bountyTargetConfig.labels.editTheBountyTarget + ' "' + bountyTarget.name + '"'});
        if (bountyTargetConfig.canDelete) {
            tippy(document.getElementById('deleteBountyTarget_' + bountyTarget.id), {content: bountyTargetConfig.labels.deleteTheBountyTarget + ' "' + bountyTarget.name + '"'});
        }
    });
}

function editBountyTarget(bountyTargetId) {
    showLoader();

    let done = document.getElementById('bountyTargetDone_' + bountyTargetId);

    postRequest(bountyTargetConfig.urls.update + '?bountyTargetId=' + bountyTargetId + '&done=' + (done.checked ? 1 : 0))
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            refreshList(data);
            checkFilter();
            checkBountyTargets(data.bountyTargets);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, bountyTargetConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function formBountyTarget() {
    showLoader();

    let name            = document.querySelector('#bountyTargetModal').querySelector('input[name="name"]');
    let bountyMissionId = document.querySelector('#bountyTargetModal').querySelector('select[name="bountyMissionId"]');
    let mostWanted      = document.querySelector('#bountyTargetModal').querySelector('input[name="mostWanted"]');
    let done            = document.querySelector('#bountyTargetModal').querySelector('input[name="done"]');
    let bountyTargetId  = document.querySelector('#bountyTargetModal').querySelector('input[name="id"]');

    document.querySelector('#bountyTargetModal').querySelector('#error_name').classList.remove('show');

    if (!name.value) {
        document.querySelector('#bountyTargetModal').querySelector('#error_name').classList.add('show');

        hideLoader();
    } else {
        postRequest(bountyTargetConfig.urls.form
            + '?name=' + encodeURIComponent(name.value)
            + '&bountyMissionId=' + bountyMissionId.value
            + '&mostWanted=' + (mostWanted.checked ? 1 : 0)
            + '&done=' + (done && done.checked ? 1 : 0)
            + '&bountyTargetId=' + bountyTargetId.value
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#bountyTargetModal'));
                refreshList(data);
                checkFilter();
                checkBountyTargets(data.bountyTargets);
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, bountyTargetConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
    }
}

function deleteBountyTarget() {
    showLoader();

    postRequest(bountyTargetConfig.urls.delete + '?bountyTargetId=' + document.querySelector('#bountyTargetModal').querySelector('input[name="id"]').value)
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            closeModal(document.querySelector('#bountyTargetModal'));
            refreshList(data);
            checkFilter();
            checkBountyTargets(data.bountyTargets);
        }
        showAlert(data.success, data.message);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, bountyTargetConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

document.addEventListener("click", (event) => {
    const opener = event.target.closest("[data-modal-open]");

    if (!opener) return;

    showLoader();

    const id         = opener.getAttribute("data-bounty-target-id") ?? '';
    const modal      = document.querySelector(opener.getAttribute("data-modal-open"));
    const deleteMode = opener.hasAttribute("data-delete");

    openModal(modal);

    if (deleteMode) {
        modal.querySelector('#bountyTargetModalTitle').textContent = bountyTargetConfig.labels.deleteTheBountyTarget + ' "' + opener.getAttribute("data-bounty-target-name") + '"';
    } else if (id) {
        modal.querySelector('#bountyTargetModalTitle').textContent = bountyTargetConfig.labels.editTheBountyTarget + ' "' + opener.getAttribute("data-bounty-target-name") + '"';
    } else {
        modal.querySelector('#bountyTargetModalTitle').textContent = bountyTargetConfig.labels.addABountyTarget;
    }

    fetch(bountyTargetConfig.urls.get + '?bountyTargetId=' + id + (deleteMode ? '&delete=1' : ''))
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        new TomSelect("#bountyMissionId", { allowEmptyOption: true, maxOptions: null });
        setDeleteMode(modal, deleteMode, data.deletable);
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, bountyTargetConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});
