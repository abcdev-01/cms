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

            <!-- Sidebar Toggle — works on both mobile and desktop -->
            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    const toggleBtn = document.getElementById("menuToggle");
                    const sidebar = document.getElementById("sidebar");
                    const mainWrapper = document.getElementById("mainWrapper");

                    if (!toggleBtn || !sidebar || !mainWrapper) return;

                    toggleBtn.addEventListener("click", function() {
                        const isMobile = window.innerWidth <= 768;

                        if (isMobile) {
                            // Mobile CSS uses .open to show the sidebar (default hidden)
                            sidebar.classList.toggle("open");
                            sidebar.classList.remove("closed");
                        } else {
                            // Desktop CSS uses .closed to hide the sidebar (default visible)
                            sidebar.classList.toggle("closed");
                            sidebar.classList.remove("open");
                            mainWrapper.classList.toggle("expanded");
                        }
                    });

                    // Reset classes when crossing the 768px breakpoint so nothing gets stuck
                    let wasMobile = window.innerWidth <= 768;
                    window.addEventListener("resize", function() {
                        const isMobile = window.innerWidth <= 768;
                        if (isMobile !== wasMobile) {
                            sidebar.classList.remove("closed", "open");
                            mainWrapper.classList.remove("expanded");
                            wasMobile = isMobile;
                        }
                    });
                });
            </script>

            <!-- Theme Toggle — saves to DB (survives navigation) -->
            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    const themeToggle = document.getElementById("themeToggle");
                    if (!themeToggle) return;

                    themeToggle.addEventListener("click", function() {
                        const html = document.documentElement;
                        const current = html.getAttribute("data-theme") || "light";
                        const next = current === "dark" ? "light" : "dark";

                        html.setAttribute("data-theme", next);

                        if (window.TASKFLOW && window.TASKFLOW.loggedIn) {
                            const payload = new URLSearchParams({
                                theme: next,
                                csrf_token: window.TASKFLOW.csrfToken
                            });

                            fetch(window.TASKFLOW.baseUrl + "profile/theme", {
                                    method: "POST",
                                    headers: {
                                        "Content-Type": "application/x-www-form-urlencoded"
                                    },
                                    body: payload.toString(),
                                    keepalive: true
                                })
                                .then(r => {
                                    if (!r.ok) console.error("Theme save failed:", r.status);
                                    else console.log("✅ Theme saved:", next);
                                })
                                .catch(e => console.error("Theme save error:", e));
                        }
                    });
                });
            </script>

            <!-- Live Search -->
            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    const searchInput = document.getElementById("tableSearch");
                    if (searchInput) {
                        searchInput.addEventListener("input", function() {
                            const filter = searchInput.value.toLowerCase().trim();
                            const tableBodies = document.querySelectorAll("table tbody");
                            tableBodies.forEach(tbody => {
                                const rows = tbody.querySelectorAll("tr");
                                rows.forEach(row => {
                                    if (row.classList.contains("empty-state-row")) return;
                                    const text = row.textContent.toLowerCase();
                                    row.style.display = text.includes(filter) ? "" : "none";
                                });
                            });
                        });
                    }
                });
            </script>
            </body>

            </html>