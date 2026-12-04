</main>
<?php if ($user !== null): ?>
</div>
</div>
<?php endif; ?>
<footer class="site-footer">
    <p>Brygo Barangay Portal</p>
</footer>
<script>
    (() => {
        const themeToggle = document.getElementById('theme-toggle');
        const root = document.documentElement;
        const isDark = root.dataset.theme === 'dark';
        const label = themeToggle.querySelector('.theme-toggle-label');

        const updateToggle = (darkModeEnabled) => {
            const targetMode = darkModeEnabled ? 'light' : 'dark';
            label.textContent = darkModeEnabled ? 'Light mode' : 'Dark mode';
            themeToggle.setAttribute('aria-label', `Switch to ${targetMode} mode`);
            themeToggle.setAttribute('aria-pressed', String(darkModeEnabled));
        };

        updateToggle(isDark);
        themeToggle.addEventListener('click', () => {
            const enableDarkMode = root.dataset.theme !== 'dark';
            root.dataset.theme = enableDarkMode ? 'dark' : 'light';
            updateToggle(enableDarkMode);

            try {
                localStorage.setItem('brygo-theme', enableDarkMode ? 'dark' : 'light');
            } catch (error) {
                console.error('Unable to save the theme preference. The change will last until this page is reloaded.', error);
            }
        });
    })();
</script>
</body>
</html>