            </main> <!-- Close page-content -->

            <!-- Visual Footer -->
            <footer class="app-footer">
              <p>&copy; <?= date('Y') ?> TaskFlow. All rights reserved.</p>
            </footer>

            </div> <!-- Close main-wrapper -->
            </div> <!-- Close app-wrapper -->

            <!-- Bootstrap JS (Optional, for dropdowns/modals if you add them later) -->
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

            <!-- Sidebar Toggle Script -->
            <script>
              document.addEventListener("DOMContentLoaded", function() {
                const toggleBtn = document.getElementById("menuToggle");
                const sidebar = document.getElementById("mainSidebar");
                const mainWrapper = document.getElementById("mainWrapper");

                if (toggleBtn && sidebar && mainWrapper) {
                  toggleBtn.addEventListener("click", function() {
                    // Toggle the 'closed' class on the sidebar
                    sidebar.classList.toggle("closed");
                    // Toggle the 'expanded' class on the main wrapper
                    mainWrapper.classList.toggle("expanded");
                  });
                }
              });
            </script>
            </body>

            </html>