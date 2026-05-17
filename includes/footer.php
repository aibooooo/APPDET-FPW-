<footer class="footer">
    <div class="footer-inner">
        <div class="footer-col">
            <h4 class="footer-heading">FPW</h4>
            <p class="footer-text">Filipino Pro-Wrestling &mdash; The heartbeat of Philippine wrestling entertainment.</p>
        </div>
        <div class="footer-col">
            <h4 class="footer-heading">QUICK LINKS</h4>
            <a href="index.php" class="footer-link">Home</a>
            <a href="rosters.php" class="footer-link">Rosters</a>
            <a href="merch.php" class="footer-link">Merch</a>
            <a href="tickets.php" class="footer-link">Tickets</a>
        </div>
        <div class="footer-col">
            <h4 class="footer-heading">FOLLOW US</h4>
            <a href="#" class="footer-link">Facebook</a>
            <a href="#" class="footer-link">Instagram</a>
            <a href="#" class="footer-link">Twitter / X</a>
            <a href="#" class="footer-link">YouTube</a>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> Filipino Pro-Wrestling. All rights reserved.</p>
    </div>
</footer>
<script src="js/main.js"></script>
<script>
function toggleNotifDropdown() {
    var dd = document.getElementById('notif-dropdown');
    if (dd) dd.classList.toggle('show');
}
document.addEventListener('click', function(e) {
    var wrap = document.querySelector('.nav-notif-wrap');
    var dd = document.getElementById('notif-dropdown');
    if (wrap && dd && !wrap.contains(e.target)) {
        dd.classList.remove('show');
    }
});
</script>
</body>
</html>
