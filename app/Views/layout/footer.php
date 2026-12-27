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

            <!-- FULLSCREEN TOGGLE -->
            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    const btn = document.getElementById("fullscreenToggle");
                    const icon = document.getElementById("fullscreenIcon");
                    if (!btn || !icon) return;

                    // Hide button if browser doesn't support fullscreen
                    if (!document.documentElement.requestFullscreen) {
                        btn.style.display = "none";
                        return;
                    }

                    function updateIcon() {
                        if (document.fullscreenElement) {
                            icon.className = "bi bi-fullscreen-exit";
                            btn.title = "Exit Fullscreen";
                        } else {
                            icon.className = "bi bi-fullscreen";
                            btn.title = "Enter Fullscreen";
                        }
                    }

                    btn.addEventListener("click", function() {
                        if (document.fullscreenElement) {
                            document.exitFullscreen().catch(err => {
                                console.warn("Exit fullscreen failed:", err.message);
                            });
                        } else {
                            document.documentElement.requestFullscreen().catch(err => {
                                console.warn("Fullscreen failed:", err.message);
                            });
                        }
                    });

                    document.addEventListener("fullscreenchange", updateIcon);
                    updateIcon(); // Set initial state
                });
            </script>

            <!-- Auto-submit search (live) -->
            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    const searchForm = document.querySelector(".search-box");
                    if (!searchForm) return;
                    const searchInput = searchForm.querySelector('input[name="q"]');
                    if (!searchInput) return;

                    let timer;
                    searchInput.addEventListener("input", function() {
                        clearTimeout(timer);
                        timer = setTimeout(function() {
                            searchForm.submit();
                        }, 400);
                    });

                    searchForm.addEventListener("submit", function() {
                        clearTimeout(timer);
                    });

                    if (searchInput.value && searchInput.value.length > 0) {
                        searchInput.focus();
                        const len = searchInput.value.length;
                        searchInput.setSelectionRange(len, len);
                    }
                });
            </script>

            <script src="<?= BASE_URL ?>js/bulk-actions.js"></script>
            </body>

            </html>