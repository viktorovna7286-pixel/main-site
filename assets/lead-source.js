(function () {
    function clean(raw) {
        try { var u = new URL(raw, location.origin); return u.origin + u.pathname; } catch (_) { return ''; }
    }
    var q = new URLSearchParams(location.search);
    var ref = document.referrer ? clean(document.referrer) : '';
    try { if (ref && new URL(ref).origin === location.origin) ref = ''; } catch (_) { ref = ''; }
    var data = {landing: clean(location.href), referrer: ref};
    ['utm_source','utm_medium','utm_campaign','utm_content','utm_term'].forEach(function(k) { data[k] = (q.get(k) || '').slice(0,250); });
    try {
        if (!sessionStorage.getItem('lead_attribution') || data.utm_source)
            sessionStorage.setItem('lead_attribution', JSON.stringify(data));
    } catch (_) {}
})();
