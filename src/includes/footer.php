</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a href="index.php" class="logo logo-light"><img src="assets/img/logo.svg" alt="" width="32" height="32"><span>ReClaim</span></a>
            <p>Helping our campus community reunite people with the things they've lost.</p>
        </div>
        <div>
            <h4>Explore</h4>
            <a href="items.php?type=lost">Lost items</a>
            <a href="items.php?type=found">Found items</a>
            <a href="report.php">Report an item</a>
        </div>
        <div>
            <h4>ReClaim</h4>
            <a href="about.php">About us</a>
            <a href="contact.php">Contact</a>
            <a href="login.php">Login</a>
        </div>
    </div>
    <p class="copyright">© <?= date('Y') ?> ReClaim Lost &amp; Found · BSIT Platform Technologies · Running in Docker 🐳</p>
</footer>

<script>
// Close the user dropdown when clicking anywhere else
document.addEventListener('click', function (e) {
    document.querySelectorAll('.user-menu.open').forEach(function (m) {
        if (!m.contains(e.target)) m.classList.remove('open');
    });
});
</script>
</body>
</html>
