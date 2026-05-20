            </div> <!-- Closing .page-container -->
        </div> <!-- Closing .main-content -->
    </div> <!-- Closing .app-container -->

    <!-- Core App JS -->
    <script src="assets/js/app.js"></script>
    
    <!-- Dynamic page-specific scripts -->
    <?php if (isset($extraScripts) && is_array($extraScripts)): ?>
        <?php foreach ($extraScripts as $script): ?>
            <script src="<?php echo htmlspecialchars($script); ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
