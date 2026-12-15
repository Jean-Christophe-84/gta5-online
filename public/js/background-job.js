function initBackgroundJob(name, job, errorLabel) {
    const launchButton = document.getElementById('launchCommand' + name);
    const loader       = document.getElementById('configuration-loader-' + name.toLowerCase());
    const loaderText   = document.getElementById('configuration-loader-' + name.toLowerCase() + '__text');
    const stopButton   = document.getElementById('stopCommand' + name);
    const table        = job.table ? document.querySelector(job.table) : null;

    tippy(launchButton, {content: job.labels.launch});
    tippy(stopButton, {content: job.labels.stop});

    function check() {
        fetch(job.urls.check)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                showAlert(false, data.message, data.error);
            } else if (Number(data.percentage) !== 0) {
                if (table) table.style.marginTop = '40px';
                launchButton.classList.remove('is-visible');
                loader.classList.add('is-visible');
                stopButton.classList.add('is-visible');
                loaderText.textContent = data.percentageFormatted;

                setTimeout(check, 5000);
            } else {
                if (table) table.style.marginTop = '15px';
                stopButton.classList.remove('is-visible');
                loader.classList.remove('is-visible');
                launchButton.classList.add('is-visible');
            }
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, errorLabel);
        });
    }

    function run(url) {
        showLoader();

        postRequest(url)
        .then(response => response.json())
        .then(data => {
            showAlert(data.success, data.message);
            check();
        })
        .catch((error) => {
            console.error(error);
            showAlert(false, errorLabel);
        })
        .finally(() => {
            hideLoader();
        });
    }

    window['launchCommand' + name] = () => run(job.urls.launch);
    window['stopCommand' + name]   = () => run(job.urls.stop);

    if (loader.classList.contains('is-visible')) {
        check();
    }
}
