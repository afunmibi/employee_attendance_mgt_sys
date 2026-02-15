<?php
/**
 * Footer Include
 * Common footer for all pages
 */
?>
        </div>
        <!-- Page Content Ends -->
        
        <!-- Footer -->
        <footer class="mt-5 py-4 text-center text-muted border-top">
            <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.</p>
        </footer>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.5/dist/sweetalert2.all.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.7/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    
    <!-- Custom JS -->
    <script>
        // Global configuration
        window.APP_URL = '<?php echo APP_URL; ?>';
        window.APP_NAME = '<?php echo APP_NAME; ?>';
    </script>
    <script src="<?php echo APP_URL; ?>/assets/js/main.js"></script>
    <script src="<?php echo APP_URL; ?>/assets/js/realtime.js"></script>
    
    <script>
        // Toggle sidebar on mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
        
        // Extend session
        function extendSession() {
            fetch('<?php echo APP_URL; ?>/ajax/extend_session.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('sessionWarning').style.display = 'none';
                        Swal.fire({
                            icon: 'success',
                            title: 'Session Extended',
                            text: 'Your session has been extended successfully.',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                });
        }
        
        // Session timeout warning
        const sessionLifetime = <?php echo SESSION_LIFETIME; ?>;
        let warningShown = false;
        
        setInterval(() => {
            if (!warningShown) {
                fetch('<?php echo APP_URL; ?>/ajax/check_session.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.remaining < 300) { // Less than 5 minutes
                            document.getElementById('sessionWarning').style.display = 'block';
                            document.getElementById('timeoutCounter').textContent = Math.ceil(data.remaining / 60);
                            warningShown = true;
                        }
                    });
            }
        }, 60000); // Check every minute
    </script>
</body>
</html>
