<?php
// Prevent direct access
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit("Direct access forbidden.");
}
?>
    </div> <!-- Close main-content -->

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Global Responsive Layout Script -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const toggleBtn = document.getElementById("toggle-sidebar-btn");
            const sidebar = document.getElementById("sidebar-wrapper");
            
            if (toggleBtn && sidebar) {
                toggleBtn.addEventListener("click", function(e) {
                    e.stopPropagation();
                    sidebar.classList.toggle("show");
                });
                
                // Close sidebar on click outside on mobile
                document.addEventListener("click", function(e) {
                    if (window.innerWidth <= 992 && sidebar.classList.contains("show")) {
                        if (!sidebar.contains(e.target) && e.target !== toggleBtn) {
                            sidebar.classList.remove("show");
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>
