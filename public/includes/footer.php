<script src="assets/js/mobile-base.js"></script>
<script>
    // Universal logout function
    function secureLogout() {
        if (confirm('Are you sure you want to logout?')) {
            fetch('logout.php', {
                    method: 'POST',
                    cache: 'no-store'
                })
                .then(() => {
                    history.replaceState(null, null, '../web/login.php');
                    window.location.replace('../web/login.php');
                });
        }
    }

    // Session validation
    function validateSession() {
        fetch('validate-session.php', {
                method: 'POST',
                cache: 'no-store'
            })
            .then(response => response.json())
            .then(data => {
                if (!data.valid) window.location.replace('../web/login.php');
            })
            .catch(() => window.location.replace('../web/login.php'));
    }

    // Initialize on all pages
    document.addEventListener('DOMContentLoaded', function() {
        validateSession();

        // Add active state to current menu item
        const currentPage = '<?= basename($_SERVER['PHP_SELF'], '.php') ?>';
        const menuItems = document.querySelectorAll('.menu-item');
        menuItems.forEach(item => {
            if (item.href && item.href.includes(currentPage)) {
                item.classList.add('active');
            }
        });
    });
</script>