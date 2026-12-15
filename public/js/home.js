const homeConfig = JSON.parse(document.getElementById('home-config').textContent);

function openPromotionModal() {
    openModal(document.getElementById('promotionModal'));
}

tippy(document.getElementById('careerProgress'), {content: homeConfig.labels.careerProgress});
document.querySelectorAll('.promotion-badge').forEach(badge => {
    tippy(badge, {allowHTML: true, arrow: false, content: badge.querySelector('template').innerHTML, maxWidth: 340, theme: 'tips promotion'});
});
document.querySelectorAll('.tips-badge').forEach(badge => {
    tippy(badge, {allowHTML: true, arrow: false, content: badge.querySelector('template').innerHTML, maxWidth: 340, theme: 'tips', trigger: 'click'});

    badge.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
    });
});
tippy(document.getElementById('interactiveMap'), {content: homeConfig.labels.interactiveMap});
tippy(document.getElementById('newsSite'), {content: homeConfig.labels.newsSite});
tippy(document.getElementById('weeklyBonuses'), {content: homeConfig.labels.weeklyBonuses});
tippy(document.getElementById('logout'), {content: homeConfig.labels.logout});

if (homeConfig.backgroundJob) {
    initBackgroundJob('Promotion', homeConfig.backgroundJob, homeConfig.labels.error);

    const launchCommandPromotion = window.launchCommandPromotion;

    window.launchCommandPromotion = () => {
        closeModal(document.getElementById('promotionModal'));
        launchCommandPromotion();
    };
}
