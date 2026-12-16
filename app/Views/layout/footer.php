            </main>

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

            </div>
            </div>

            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

            <!-- Sidebar Toggle -->
            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    const toggleBtn = document.getElementById("menuToggle");
                    const sidebar = document.getElementById("sidebar");
                    const mainWrapper = document.getElementById("mainWrapper");
                    if (!toggleBtn || !sidebar || !mainWrapper) return;

                    toggleBtn.addEventListener("click", function() {
                        const isMobile = window.innerWidth <= 768;
                        if (isMobile) {
                            sidebar.classList.toggle("open");
                            sidebar.classList.remove("closed");
                        } else {
                            sidebar.classList.toggle("closed");
                            sidebar.classList.remove("open");
                            mainWrapper.classList.toggle("expanded");
                        }
                    });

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

            <!-- Theme Toggle -->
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
                            }).catch(e => console.error("Theme save error:", e));
                        }
                    });
                });
            </script>
            </body>

            </html>