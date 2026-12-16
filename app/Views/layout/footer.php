            </main> <!-- Close page-content -->

            <footer class="footer">
                <div class="footer-content">
                    <p>&copy; <?= date('Y') ?> TaskFlow. All rights reserved.</p>
                    <div class="footer-links">
                        <a href="<?= BASE_URL ?>page/privacy">Privacy Policy</a>
                        <span class="divider">•</span>
                        <a href="<?= BASE_URL ?>page/terms">Terms of Service</a>
                        <span class="divider">•</span>
                        <a href="<?= BASE_URL ?>page/support">Support</a>
                    </div>
                </div>
            </footer>

            </div> <!-- Close main-wrapper -->
            </div> <!-- Close app-wrapper -->

            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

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

            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    const themeToggle = document.getElementById("themeToggle");
                    if (themeToggle) {
                        themeToggle.addEventListener("click", async function() {
                            const html = document.documentElement;
                            const current = html.getAttribute("data-theme") || "light";
                            const next = current === "dark" ? "light" : "dark";
                            html.setAttribute("data-theme", next);

                            if (window.TASKFLOW && window.TASKFLOW.loggedIn) {
                                try {
                                    await fetch(window.TASKFLOW.baseUrl + "profile/theme", {
                                        method: "POST",
                                        headers: {
                                            "Content-Type": "application/x-www-form-urlencoded"
                                        },
                                        body: "theme=" + encodeURIComponent(next) +
                                            "&csrf_token=" + encodeURIComponent(window.TASKFLOW.csrfToken)
                                    });
                                } catch (e) {
                                    console.error("Theme save failed:", e);
                                }
                            }
                        });
                    }
                });
            </script>

            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    const searchInput = document.getElementById("tableSearch");
                    if (searchInput) {
                        searchInput.addEventListener("input", function() {
                            const filter = searchInput.value.toLowerCase().trim();
                            const tableBodies = document.querySelectorAll("table tbody");
                            tableBodies.forEach(tbody => {
                                const rows = tbody.querySelectorAll("tr");
                                let visibleCount = 0;
                                rows.forEach(row => {
                                    if (row.classList.contains("empty-state-row")) return;
                                    const text = row.textContent.toLowerCase();
                                    if (text.includes(filter)) {
                                        row.style.display = "";
                                        visibleCount++;
                                    } else {
                                        row.style.display = "none";
                                    }
                                });
                            });
                        });
                    }
                });
            </script>
            </body>

            </html>