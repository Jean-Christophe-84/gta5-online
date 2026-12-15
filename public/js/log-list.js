const logList = JSON.parse(document.getElementById('log-list-config').textContent);

let filterSearch;
let reloadTimerId;

tippy(document.getElementById('returnMenu'), {content: logList.labels.returnMenu});

function removeAllFilters() {
    reloadFilter('', 1, '');
}

function reloadFilter(urlOrder = '', page = null, search = null) {
    showLoader();

    fetch(logList.urls.filter + '?search=' + encodeURIComponent(search ?? filterSearch.value) + '&page=' + (page ?? logList.page) + urlOrder)
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, logList.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function checkFilter() {
    filterSearch = document.getElementById('filterSearch');

    filterSearch.addEventListener('input', () => {
        clearTimeout(reloadTimerId);
        reloadTimerId = setTimeout(() => {
            reloadFilter('', 1);
        }, 500);
    });

    tippy(document.getElementById('removeAllFilters'), {content: logList.labels.removeAllFilters});
}

checkFilter();
