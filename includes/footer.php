
    </main>

    <footer class="app-footer">
        © <?= date('Y') ?> SI-Pengaduan.
        Sistem Pengaduan Layanan Sekolah.
    </footer>

</div>

<script>
const menuButton = document.getElementById('mobileMenu');
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('sidebarOverlay');

menuButton?.addEventListener('click', () => {
    sidebar.classList.toggle('show');
    overlay.classList.toggle('show');
});

overlay?.addEventListener('click', () => {
    sidebar.classList.remove('show');
    overlay.classList.remove('show');
});
</script>

</body>
</html>
