            </div>
        </div>
    </div>
    <!-- /.container-fluid -->

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5>Civil Vital Registration System</h5>
                    <p>A comprehensive system for managing birth, death, marriage, and divorce registrations.</p>
                </div>
                <div class="col-md-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="about_system.php">About</a></li>
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="privacy_policy.php">Privacy Policy</a></li>
                        <li><a href="terms_of_service.php">Terms of Service</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Contact Information</h5>
                    <address>
                        <strong>Civil Vital Registration Office</strong><br>
                        123 Main Street<br>
                        Addis Ababa, Ethiopia<br>
                        <abbr title="Phone">P:</abbr> (123) 456-7890<br>
                        <abbr title="Email">E:</abbr> info@cvrs.gov.et
                    </address>
                </div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-6">
                    <p>&copy; <?php echo date('Y'); ?> <?php echo SYSTEM_NAME; ?>. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-right">
                    <p>Version <?php echo SYSTEM_VERSION; ?></p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Custom Dropdown Fix Script -->
    <script src="js/dropdown-fix.js"></script>

    <!-- Modal Fix Script -->
    <script src="js/modal-fix.js"></script>

    <!-- Main Application JavaScript -->
    <script src="js/app.js"></script>

    <!-- Form Helper JavaScript -->
    <script src="js/form-helpers.js"></script>
    
    <!-- Notification System JavaScript -->
    <script src="js/notifications.js"></script>
    
    <!-- WebSocket Client JavaScript -->
    <script src="js/websocket-client.js"></script>
    
    <!-- Responsive Enhancements JavaScript -->
    <script src="js/responsive-enhancements.js"></script>

    <?php if (isset($additional_js)): ?>
        <?php foreach ($additional_js as $js): ?>
            <script src="<?php echo htmlspecialchars($js); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (isset($additional_scripts)): ?>
        <?php echo $additional_scripts; ?>
    <?php endif; ?>

    <?php if (isset($additional_footer)): ?>
        <?php echo $additional_footer; ?>
    <?php endif; ?>

    <script>
        // Set session timeout value for the timeout warning
        var sessionTimeout = <?php echo defined('SESSION_LIFETIME') ? SESSION_LIFETIME : 1800; ?>;

        // Auto-hide alerts after 5 seconds
        $(document).ready(function() {
            setTimeout(function() {
                $('.alert-success, .alert-info').fadeOut('slow');
            }, 5000);
        });
    </script>
</body>
</html>
