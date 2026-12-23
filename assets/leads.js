/* Store a lead before acknowledging it; keep WhatsApp until Telegram is configured. */
(function () {
    var form = document.getElementById('lead-form');
    var hint = document.getElementById('lead-form-hint');
    if (!form) return;

    var phone = form.elements.phone;
    function normalizePhone() {
        var raw = phone.value;
        var caret = phone.selectionStart == null ? raw.length : phone.selectionStart;
        var before = raw.slice(0, caret).replace(/\D/g, '').length;
        var digits = raw.replace(/\D/g, '');
        var hasPrefix = /^\s*\+7/.test(raw) || (digits.length === 11 && /^[78]/.test(digits));
        if (hasPrefix) digits = digits.slice(1);
        digits = digits.slice(0, 10);
        phone.value = '+7' + digits;
        var pos = Math.min(phone.value.length, 2 + Math.max(0, before - (hasPrefix ? 1 : 0)));
        try { phone.setSelectionRange(pos, pos); } catch (_) {}
    }
    phone.addEventListener('focus', function () {
        if (!phone.value) { phone.value = '+7'; phone.setSelectionRange(2, 2); }
    });
    phone.addEventListener('input', normalizePhone);
    phone.addEventListener('blur', function () { if (phone.value === '+7') phone.value = ''; });
    var requestId = newRequestId();
    var sending = false;
    function newRequestId() { return window.crypto && crypto.randomUUID ? crypto.randomUUID() : Date.now().toString(36) + '-' + Math.random().toString(36).slice(2) + '-8848'; }
    var params = new URLSearchParams(location.search);
    var challenge = fetch('/leads-challenge.php', {cache: 'no-store', credentials: 'same-origin'}).then(function(r) { if (!r.ok) throw new Error('Обновите страницу.'); return r.json(); }).catch(function() { return null; });
    function cleanUrl(raw) {
        try { var u = new URL(raw, location.origin); return u.origin + u.pathname; } catch (_) { return ''; }
    }
    var attribution = {landing: cleanUrl(location.href), referrer: document.referrer ? cleanUrl(document.referrer) : ''};
    ['utm_source','utm_medium','utm_campaign','utm_content','utm_term'].forEach(function(k) { attribution[k] = (params.get(k) || '').slice(0,250); });
    try {
        var saved = sessionStorage.getItem('lead_attribution');
        if (saved) attribution = JSON.parse(saved);
        else sessionStorage.setItem('lead_attribution', JSON.stringify(attribution));
    } catch (_) {}
    ['product_id', 'btu'].forEach(function (key) {
        var input = form.querySelector('[name="' + key + '"]');
        if (input) input.value = params.get(key) || '';
    });
    var productLabel = params.get('product_label');
    var productSummary = document.getElementById('lead-product-summary');
    if (params.get('product_id') && productLabel && productSummary) {
        productSummary.textContent = 'Выбранный кондиционер: ' + productLabel.slice(0, 180);
        productSummary.hidden = false;
        var title = document.getElementById('lead-form-title');
        if (title) title.textContent = 'Заявка на кондиционер';
        if (location.hash === '#request') {
            var scrollToRequest = function () { document.getElementById('request').scrollIntoView({ behavior: 'instant', block: 'start' }); };
            requestAnimationFrame(scrollToRequest);
            if (document.readyState !== 'complete') window.addEventListener('load', scrollToRequest, { once: true });
        }
    }
    if (params.get('product_id')) form.elements.service.value = 'Подбор и продажа кондиционера';
    function show(text, success) {
        hint.textContent = text;
        hint.classList.remove('hidden');
        hint.style.color = success ? '#b8e0bd' : '#f1c3a5';
    }
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (sending || !form.reportValidity()) return;
        var data = Object.fromEntries(new FormData(form).entries());
        var button = form.querySelector('[type="submit"]');
        sending = true; button.disabled = true; button.textContent = 'Отправляем…';
        try {
            var proof = await challenge;
            if (!proof || !proof.token) throw new Error('Не удалось проверить форму. Обновите страницу.');
            data.form_token = proof.token;
            data.attribution = attribution;
            data.request_id = requestId;
            var controller = new AbortController();
            var timeout = setTimeout(function () { controller.abort(); }, 20000);
            var response;
            try {
                response = await fetch('/leads-api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data), signal: controller.signal });
            } finally { clearTimeout(timeout); }
            var result = await response.json();
            if (!response.ok || !result.ok) throw new Error(result.error || 'Не удалось сохранить заявку. Попробуйте ещё раз.');
            show('Спасибо! Заявка № ' + result.id + ' принята. Мы свяжемся с вами.', true);
            form.reset(); requestId = newRequestId();
            ['product_id', 'btu'].forEach(function (key) { form.elements[key].value = params.get(key) || ''; });
            if (params.get('product_id')) form.elements.service.value = 'Подбор и продажа кондиционера';
        } catch (error) {
            show(error.name === 'AbortError' ? 'Ответ задерживается. Повторите отправку — заявка не продублируется.' : error.message || 'Нет соединения. Повторите отправку или позвоните: +7 999 636-86-98.', false);
        } finally {
            sending = false; button.disabled = false; button.textContent = 'Отправить заявку';
        }
    });
})();

