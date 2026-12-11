<?php
// footer.php
?>
    </div> <!-- content -->
  </main>
</div> <!-- app-wrap -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // close sidebar on small screens when clicking outside
  document.addEventListener('click', function(e){
    const side = document.querySelector('.sidebar');
    if (!side) return;
    if (window.innerWidth <= 880 && !side.contains(e.target)) {
      side.style.width = '72px';
    }
  });
</script>
</body>
</html>
