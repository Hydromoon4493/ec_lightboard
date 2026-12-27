<?php
/*
 * Filename: includes/layout/theme.php
 *
 * Dark mode. Included by navbar.php, index.php, login.php, and signup.php.
 *
 * TO TURN DARK MODE OFF FOR THE WHOLE SITE: change true to false below.
 *
 * The visitor's choice (system, light, or dark) is kept in localStorage under
 * "theme". With nothing saved, the site follows the device setting.
 * All dark colors are in includes/css/dark.css.
 */

const DARK_MODE_ENABLED = true;

if (!DARK_MODE_ENABLED) {
    return;
}
?>
<link rel="stylesheet" href="/ec_lightboard/web/includes/css/dark.css?v=2">
<script>
    // Runs before the page is drawn so there is no flash of the wrong theme.
    (function () {
        const systemDark = window.matchMedia('(prefers-color-scheme: dark)');
        let choice = 'system';

        try {
            choice = localStorage.getItem('theme') || 'system';
        } catch (e) { /* storage blocked: follow the system */ }

        function apply() {
            const dark = choice === 'dark' || (choice !== 'light' && systemDark.matches);
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
        }

        apply();
        systemDark.addEventListener('change', apply);

        // Used by the sun/moon switch on profile.php.
        window.siteTheme = {
            get: () => choice,
            set(value) {
                choice = value;
                try {
                    localStorage.setItem('theme', value);
                } catch (e) { /* applies to this page only */ }
                apply();
            }
        };
    })();
</script>
