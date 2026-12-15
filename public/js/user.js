const userConfig = JSON.parse(document.getElementById('user-config').textContent);

tippy(document.getElementById('returnMenu'), {content: userConfig.labels.returnMenu});
tippy(document.getElementById('showUserStatistics'), {content: userConfig.labels.usersStatistics});
tippy(document.getElementById('removeUserStatisticFilter'), {content: userConfig.labels.removeAllFilters});
tippy(document.getElementById('addUser'), {content: userConfig.labels.add});
tippy(document.getElementById('removeAllFilters'), {content: userConfig.labels.removeAllFilters});

let filterGroupGtaId;
let filterActive;
let filterRole;
let filterSearch;
let reloadTimerId;

function removeAllFilters() {
    showLoader();

    fetch(userConfig.urls.filter
        + '?groupGtaId=0'
        + '&active=null'
        + '&role=0'
        + '&search='
        + '&page=' + userConfig.page
    )
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, userConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function reloadFilter(urlOrder = '', page = null) {
    showLoader();

    let urlPage = (page !== null) ? '&page=' + page : '&page=' + userConfig.page;

    fetch(userConfig.urls.filter
        + '?groupGtaId=' + filterGroupGtaId.value
        + '&active=' + filterActive.value
        + '&role=' + filterRole.value
        + '&search=' + filterSearch.value
        + urlPage
        + urlOrder
    )
    .then(response => response.json())
    .then(data => {
        refreshList(data);
        checkFilter();
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, userConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

checkFilter();

function checkFilter() {
    filterGroupGtaId = document.getElementById('filterGroupGtaId');
    filterActive     = document.getElementById('filterActive');
    filterRole       = document.getElementById('filterRole');
    filterSearch     = document.getElementById('filterSearch');

    new TomSelect("#filterGroupGtaId", { maxOptions: null });
    new TomSelect("#filterActive", { maxOptions: null });
    new TomSelect("#filterRole", { maxOptions: null });

    filterGroupGtaId.addEventListener('change', () => {
        reloadFilter();
    });
    filterActive.addEventListener('change', () => {
        reloadFilter();
    });
    filterRole.addEventListener('change', () => {
        reloadFilter();
    });
    filterSearch.addEventListener("input", () => {
        clearTimeout(reloadTimerId);
        reloadTimerId = setTimeout(() => {
            reloadFilter();
        }, 500);
    });
}

function editUser(userId) {
    showLoader();

    let active = document.getElementById('userActive_' + userId);

    postRequest(userConfig.urls.update
        + '?userId=' + userId
        + '&active=' + (active.checked ? 1 : 0)
    )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                refreshList(data);
                checkFilter();
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, userConfig.labels.error);
        })
        .finally(() => {
            hideLoader();
        });
}

function formUser() {
    showLoader();

    let lastname   = document.querySelector('#userModal').querySelector('input[name="lastname"]');
    let firstname  = document.querySelector('#userModal').querySelector('input[name="firstname"]');
    let mail       = document.querySelector('#userModal').querySelector('input[name="mail"]');
    let password   = document.querySelector('#userModal').querySelector('input[name="password"]');
    let username   = document.querySelector('#userModal').querySelector('input[name="username"]');
    let active     = document.querySelector('#userModal').querySelector('input[name="active"]');
    let groupGtaId = document.querySelector('#userModal').querySelector('select[name="groupGtaId"]');
    let role       = document.querySelector('#userModal').querySelector('select[name="role"]');
    let userId     = document.querySelector('#userModal').querySelector('input[name="id"]');

    document.querySelector('#userModal').querySelector('#error_lastname').classList.remove('show');
    document.querySelector('#userModal').querySelector('#error_firstname').classList.remove('show');
    document.querySelector('#userModal').querySelector('#error_mail').classList.remove('show');
    document.querySelector('#userModal').querySelector('#error_password').classList.remove('show');
    document.querySelector('#userModal').querySelector('#error_username').classList.remove('show');
    document.querySelector('#userModal').querySelector('#error_groupGtaId').classList.remove('show');
    document.querySelector('#userModal').querySelector('#error_role').classList.remove('show');

    const invalidPassword = (!userId.value && !password.value) || (password.value && !isValidPassword(password.value));

    if (!lastname.value || !firstname.value || !mail.value || invalidPassword || !username.value || !groupGtaId.value || !role.value) {
        if (!lastname.value) {
            document.querySelector('#userModal').querySelector('#error_lastname').classList.add('show');
        }

        if (!firstname.value) {
            document.querySelector('#userModal').querySelector('#error_firstname').classList.add('show');
        }

        if (!mail.value) {
            document.querySelector('#userModal').querySelector('#error_mail').classList.add('show');
        }

        if (invalidPassword) {
            document.querySelector('#userModal').querySelector('#error_password').classList.add('show');
        }

        if (!username.value) {
            document.querySelector('#userModal').querySelector('#error_username').classList.add('show');
        }

        if (!groupGtaId.value) {
            document.querySelector('#userModal').querySelector('#error_groupGtaId').classList.add('show');
        }

        if (!role.value) {
            document.querySelector('#userModal').querySelector('#error_role').classList.add('show');
        }

        hideLoader();
    } else {
        postRequest(userConfig.urls.form
            + '?lastname=' + encodeURIComponent(lastname.value)
            + '&firstname=' + encodeURIComponent(firstname.value)
            + '&mail=' + encodeURIComponent(mail.value)
            + '&password=' + encodeURIComponent(password.value)
            + '&username=' + encodeURIComponent(username.value)
            + '&active=' + (active.checked ? 1 : 0)
            + '&groupGtaId=' + groupGtaId.value
            + '&role=' + role.value
            + '&userId=' + userId.value
        )
        .then(response => response.json())
        .then(data => {
            if (data.success === true) {
                closeModal(document.querySelector('#userModal'));
                refreshList(data);
                checkFilter();
            }
            showAlert(data.success, data.message);
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, userConfig.labels.error);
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

    const id    = opener.getAttribute("data-user-id") ?? '';
    const modal = document.querySelector(opener.getAttribute("data-modal-open"));

    openModal(modal);

    if (id) {
        modal.querySelector('#userModalTitle').textContent = userConfig.labels.edit + ' "' + opener.getAttribute("data-user-name") + '"';
    } else {
        modal.querySelector('#userModalTitle').textContent = userConfig.labels.add;
    }

    fetch(userConfig.urls.get + '?userId=' + id)
    .then(response => response.json())
    .then(data => {
        modal.querySelector('.modal-body').innerHTML = data.template;
        new TomSelect("#groupGtaId", { maxOptions: null });
        new TomSelect("#role", { maxOptions: null });
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, userConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
});

let userStatisticChart;

const userStatisticPeriod = new TomSelect("#userStatisticPeriod", { maxOptions: null });
const userStatisticStart  = document.getElementById('userStatisticStart');
const userStatisticEnd    = document.getElementById('userStatisticEnd');

userStatisticPeriod.on('change', (period) => {
    const dates = getUserStatisticPeriods()[period];

    if (dates) {
        loadUserStatistics(dates[0], dates[1]);
    }
});
userStatisticStart.addEventListener('change', () => {
    loadUserStatistics(userStatisticStart.value, userStatisticEnd.value);
});
userStatisticEnd.addEventListener('change', () => {
    loadUserStatistics(userStatisticStart.value, userStatisticEnd.value);
});

function formatUserStatisticDate(date) {
    return date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
}

function getUserStatisticPeriods() {
    const today   = new Date();
    const year    = today.getFullYear();
    const month   = today.getMonth();
    const day     = today.getDate();
    const weekday = (today.getDay() + 6) % 7;
    const periods = {
        today       : [new Date(year, month, day), new Date(year, month, day)],
        yesterday   : [new Date(year, month, day - 1), new Date(year, month, day - 1)],
        currentWeek : [new Date(year, month, day - weekday), new Date(year, month, day - weekday + 6)],
        lastWeek    : [new Date(year, month, day - weekday - 7), new Date(year, month, day - weekday - 1)],
        currentMonth: [new Date(year, month, 1), new Date(year, month + 1, 0)],
        lastMonth   : [new Date(year, month - 1, 1), new Date(year, month, 0)],
        currentYear : [new Date(year, 0, 1), new Date(year, 11, 31)],
        lastYear    : [new Date(year - 1, 0, 1), new Date(year - 1, 11, 31)]
    };

    Object.keys(periods).forEach((period) => {
        periods[period] = periods[period].map(formatUserStatisticDate);
    });

    return periods;
}

function showUserStatistics() {
    openModal(document.getElementById('userStatisticModal'));
    loadUserStatistics();
}

function removeUserStatisticFilter() {
    const today = formatUserStatisticDate(new Date());

    loadUserStatistics(today, today);
}

function loadUserStatistics(start = null, end = null) {
    showLoader();

    fetch(userConfig.urls.statistics + (start && end ? '?start=' + start + '&end=' + end : ''))
    .then(response => response.json())
    .then(data => {
        if (data.success === true) {
            refreshUserStatistics(data);
        } else {
            showAlert(false, data.message);
        }
    })
    .catch((error) => {
        console.error(error);
        showAlert(false, userConfig.labels.error);
    })
    .finally(() => {
        hideLoader();
    });
}

function refreshUserStatistics(data) {
    const period = Object.entries(getUserStatisticPeriods()).find(([, dates]) => dates[0] === data.start && dates[1] === data.end);

    userStatisticStart.value = data.start;
    userStatisticEnd.value   = data.end;
    userStatisticPeriod.setValue(period ? period[0] : 'custom', true);

    document.getElementById('removeUserStatisticFilter').classList.toggle('is-visible', data.filter);

    if (userStatisticChart) {
        userStatisticChart.xAxis[0].setCategories(data.categories, false);
        userStatisticChart.series[0].setData(data.data, false);
        userStatisticChart.reflow();
        userStatisticChart.redraw();

        return;
    }

    const style     = getComputedStyle(document.documentElement);
    const textColor = style.getPropertyValue('--text-light').trim();
    const lineColor = style.getPropertyValue('--border-dark').trim();

    userStatisticChart = Highcharts.chart('userStatisticChart', {
        chart: {
            backgroundColor: 'transparent',
            style: {
                fontFamily: 'inherit'
            }
        },
        credits: {
            enabled: false
        },
        legend: {
            itemHoverStyle: {
                color: style.getPropertyValue('--green-light').trim()
            },
            itemStyle: {
                color: textColor
            }
        },
        title: {
            text: ''
        },
        xAxis: {
            categories: data.categories,
            labels: {
                style: {
                    color: textColor
                }
            },
            lineColor: lineColor,
            tickColor: lineColor
        },
        yAxis: {
            allowDecimals: false,
            gridLineColor: lineColor,
            labels: {
                style: {
                    color: textColor
                }
            },
            min: 0,
            title: {
                style: {
                    color: textColor
                },
                text: userConfig.labels.numberOfUsers
            }
        },
        tooltip: {
            backgroundColor: style.getPropertyValue('--table-bg-alt').trim(),
            borderColor: style.getPropertyValue('--green-light').trim(),
            headerFormat: '<span>{point.key}</span><br/>',
            pointFormat: '<span style="color:{point.color}">●</span> ' + userConfig.labels.numberOfUsersColon + ' <b>{point.y}</b>',
            style: {
                color: textColor
            }
        },
        series: [{
            color: style.getPropertyValue('--green-light').trim(),
            data: data.data,
            name: userConfig.labels.numberOfUsers,
            type: 'spline'
        }]
    });
}
