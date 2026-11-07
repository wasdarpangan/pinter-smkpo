/*
 * Landing page behaviour:
 * - Course covers whose file is missing fall back to the default image.
 * - Mobile menu: the toggle button shows/hides the navigation and keeps
 *   aria-expanded in sync for screen readers. Escape closes the menu, and
 *   choosing a link closes it so the target section is not hidden behind it.
 */
(function () {
    var coverImages = document.querySelectorAll('img[data-fallback-src]');

    function useFallbackImage(image) {
        var fallbackSrc = image.getAttribute('data-fallback-src');
        // Remove the marker first so a missing fallback cannot loop.
        image.removeAttribute('data-fallback-src');
        if (fallbackSrc && image.getAttribute('src') !== fallbackSrc) {
            image.setAttribute('src', fallbackSrc);
        }
    }

    Array.prototype.forEach.call(coverImages, function (image) {
        // The error may already have happened before this script ran.
        if (image.complete && image.naturalWidth === 0) {
            useFallbackImage(image);
            return;
        }
        image.addEventListener('error', function () {
            useFallbackImage(image);
        }, { once: true });
    });
})();

(function () {
    var menuToggle = document.querySelector('.landing-menu-toggle');
    var menu = document.getElementById('landing-menu');

    if (!menuToggle || !menu) {
        return;
    }

    var toggleLabel = menuToggle.querySelector('.landing-sr-only');

    function setMenuOpen(isOpen) {
        menu.classList.toggle('is-open', isOpen);
        menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        if (toggleLabel) {
            toggleLabel.textContent = isOpen ? 'Tutup menu' : 'Buka menu';
        }
    }

    menuToggle.addEventListener('click', function () {
        setMenuOpen(!menu.classList.contains('is-open'));
    });

    menu.addEventListener('click', function (event) {
        if (event.target.closest('a')) {
            setMenuOpen(false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && menu.classList.contains('is-open')) {
            setMenuOpen(false);
            menuToggle.focus();
        }
    });
})();
