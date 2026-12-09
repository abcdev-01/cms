            </main> <!-- Close page-content -->

            <!-- Professional Footer -->
            <footer class="footer">
              <div class="footer-content">
                <p>&copy; <?= date('Y') ?> TaskFlow. All rights reserved.</p>
                <div class="footer-links">
                  <a href="privacy.php">Privacy Policy</a>
                  <span class="divider">•</span>
                  <a href="terms.php">Terms of Service</a>
                  <span class="divider">•</span>
                  <a href="support.php">Support</a>
                </div>
              </div>
            </footer>

            </div> <!-- Close main-wrapper -->
            </div> <!-- Close app-wrapper -->

            <!-- Bootstrap JS (Required for Dropdowns and Offcanvas) -->
            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

            <!-- Sidebar Toggle Script -->
            <script>
              document.addEventListener("DOMContentLoaded", function() {
                const toggleBtn = document.getElementById("menuToggle");
                const sidebar = document.getElementById("sidebar");
                const mainWrapper = document.getElementById("mainWrapper");

                if (toggleBtn && sidebar && mainWrapper) {
                  toggleBtn.addEventListener("click", function() {
                    sidebar.classList.toggle("closed");
                    mainWrapper.classList.toggle("expanded");
                  });
                }
              });
            </script>

            <!-- LIVE SEARCH FILTER SCRIPT -->
            <script>
              document.addEventListener("DOMContentLoaded", function() {
                const searchInput = document.getElementById("tableSearch");

                if (searchInput) {
                  // Using 'input' instead of 'keyup' so it filters instantly
                  searchInput.addEventListener("input", function() {
                    const filter = searchInput.value.toLowerCase().trim();
                    const tableBodies = document.querySelectorAll("table tbody");

                    tableBodies.forEach(tbody => {
                      const rows = tbody.querySelectorAll("tr");
                      let visibleCount = 0;

                      rows.forEach(row => {
                        // Skip the "Empty State" row
                        if (row.classList.contains("empty-state-row")) return;

                        const text = row.textContent.toLowerCase();

                        if (text.includes(filter)) {
                          row.style.display = ""; // Show
                          visibleCount++;
                        } else {
                          row.style.display = "none"; // Hide
                        }
                      });

                      // Handle the "No results found" message
                      const emptyRow = tbody.querySelector(".empty-state-row");
                      if (visibleCount === 0 && filter !== "") {
                        if (!emptyRow) {
                          const tr = document.createElement("tr");
                          tr.className = "empty-state-row";
                          tr.innerHTML = '<td colspan="10" class="text-center py-4 text-muted">No matching results found.</td>';
                          tbody.appendChild(tr);
                        } else {
                          emptyRow.style.display = "";
                        }
                      } else if (emptyRow) {
                        emptyRow.style.display = "none";
                      }
                    });
                  });
                }
              });
            </script>
            </body>

            </html>