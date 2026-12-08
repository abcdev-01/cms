</main>

<nav class="bottom-nav">
  <a href="dashboard.php" class="<?= $active_page === 'dashboard' ? 'active' : '' ?>"><i
      class="bi bi-speedometer2"></i><span>Home</span></a>
  <a href="projects.php" class="<?= $active_page === 'projects' ? 'active' : '' ?>"><i
      class="bi bi-folder"></i><span>Projects</span></a>
  <a href="tasks.php" class="<?= $active_page === 'tasks' ? 'active' : '' ?>"><i
      class="bi bi-list-ul"></i><span>Tasks</span></a>
  <a href="categories.php" class="<?= $active_page === 'categories' ? 'active' : '' ?>"><i
      class="bi bi-tags"></i><span>Categories</span></a>
  <a href="task_progress.php" class="<?= $active_page === 'task_progress' ? 'active' : '' ?>"><i
      class="bi bi-arrow-repeat"></i><span>Progress</span></a>
</nav>

</div><!-- /.main-wrap -->

<script>
  function openSidebar() {
    document.getElementById('sidebar').classList.add('open');
    document.getElementById('sidebarOverlay').classList.add('show');
    document.body.style.overflow = 'hidden';
  }
  function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('show');
    document.body.style.overflow = '';
  }
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeSidebar(); });
</script>
</body>

</html>