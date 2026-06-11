    <!-- Scroll to Top -->
    <button class="scroll-top-btn" id="scrollTopBtn">↑</button>

    <!-- Core JS -->
    <script src="assets/js/app.js"></script>
    <script src="assets/js/post.js"></script>
    <?php if (!empty($pageScripts)): ?>
        <?php foreach ($pageScripts as $script): ?>
            <script src="assets/js/<?= $script ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
