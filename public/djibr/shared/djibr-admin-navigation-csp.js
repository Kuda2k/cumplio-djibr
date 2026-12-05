/* First-party handler replacing legacy inline onclick without weakening CSP. */
document.addEventListener('click', function (event) {
    const control = event.target.closest('[data-djibr-admin-url]');
    if (!control) return;
    const path = control.getAttribute('data-djibr-admin-url');
    if (!path) return;
    const url = new URL(path, window.location.origin);
    if (url.origin !== window.location.origin) return;
    window.location.assign(url.href);
});
