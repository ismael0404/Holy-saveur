
            </div><!-- /admin-content -->
        </div><!-- /admin-main -->
    </div><!-- /admin-layout -->

    <script src="<?= BASE_URL ?>/assets/js/script.js"></script>
    <script>
        // Show sidebar toggle on mobile
        if (window.innerWidth <= 1024) {
            document.getElementById('adminSidebarToggle').style.display = 'flex';
        }
        window.addEventListener('resize', () => {
            const btn = document.getElementById('adminSidebarToggle');
            if (btn) btn.style.display = window.innerWidth <= 1024 ? 'flex' : 'none';
        });
    </script>
</body>
</html>
