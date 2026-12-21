/* Yandex Metrica; lead attribution is handled by lead-source.js and leads.js. */
(function () {
    'use strict';
    var counter = 115252909;
    window.ym = window.ym || function () { (window.ym.a = window.ym.a || []).push(arguments); };
    window.ym.l = Date.now();
    var tag = document.createElement('script');
    tag.async = true;
    tag.src = 'https://mc.yandex.ru/metrika/tag.js?id=' + counter;
    document.head.appendChild(tag);
    window.ym(counter, 'init', { accurateTrackBounce: true, trackLinks: true, referrer: document.referrer, url: location.href });

    var hint = document.getElementById('lead-form-hint');
    if (hint) {
        var lastMessage = '';
        new MutationObserver(function () {
            var message = hint.textContent || '';
            if (message !== lastMessage && message.indexOf('Спасибо! Заявка №') === 0) {
                window.ym(counter, 'reachGoal', 'lead_submitted');
            }
            lastMessage = message;
        }).observe(hint, { childList: true, subtree: true, characterData: true });
    }
})();
