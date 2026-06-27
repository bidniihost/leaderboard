(function () {
    const root = document.getElementById('cookieConsent');
    if (!root) return;

    const cookieName = 'awesome_cookie_consent';
    const settingsBox = document.getElementById('cookieSettings');
    const analytics = document.getElementById('cookieAnalytics');
    const marketing = document.getElementById('cookieMarketing');

    function getCookie(name) {
        return document.cookie.split('; ').find(row => row.startsWith(name + '='))?.split('=')[1] || '';
    }

    function setConsent(value, options) {
        const payload = encodeURIComponent(JSON.stringify({
            value,
            analytics: !!options.analytics,
            marketing: !!options.marketing,
            savedAt: new Date().toISOString()
        }));
        document.cookie = `${cookieName}=${payload}; Max-Age=31536000; Path=/; SameSite=Lax`;
        localStorage.setItem(cookieName, payload);
        root.hidden = true;
        window.dispatchEvent(new CustomEvent('awesome:cookies', { detail: { value, ...options } }));
    }

    if (!getCookie(cookieName) && !localStorage.getItem(cookieName)) {
        root.hidden = false;
    }

    root.querySelector('[data-cookie-settings]')?.addEventListener('click', function () {
        settingsBox.hidden = !settingsBox.hidden;
    });

    root.querySelector('[data-cookie-necessary]')?.addEventListener('click', function () {
        setConsent('necessary', { analytics: false, marketing: false });
    });

    root.querySelector('[data-cookie-accept]')?.addEventListener('click', function () {
        setConsent('accepted', { analytics: analytics?.checked || false, marketing: marketing?.checked || false });
    });
})();
