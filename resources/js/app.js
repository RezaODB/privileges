import './bootstrap';

// Links in the dossier texts open in a new tab, so the reader keeps their place.
// A link to an anchor on the same page stays in the tab: it just unfolds that chapter.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.prose a[href]').forEach((link) => {
        if (link.target || /^(mailto|tel):/i.test(link.getAttribute('href'))) {
            return;
        }

        const url = new URL(link.href, location.href);
        const samePage = url.origin === location.origin && url.pathname === location.pathname;

        if (samePage && url.hash) {
            return;
        }

        link.target = '_blank';
        link.rel = 'noopener noreferrer';
    });
});
