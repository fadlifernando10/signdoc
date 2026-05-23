  </div><!-- /.p-4 -->
</div><!-- /#main -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Close sidebar on outside click (mobile)
document.addEventListener('click', function(e) {
  const sidebar = document.getElementById('sidebar');
  if (sidebar && sidebar.classList.contains('show') && !sidebar.contains(e.target)) {
    sidebar.classList.remove('show');
  }
});

// Upload zone drag & drop
document.querySelectorAll('.upload-zone').forEach(zone => {
  const input = zone.querySelector('input[type=file]');
  zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag'); });
  zone.addEventListener('dragleave', () => zone.classList.remove('drag'));
  zone.addEventListener('drop', e => {
    e.preventDefault(); zone.classList.remove('drag');
    if (input && e.dataTransfer.files.length) {
      input.files = e.dataTransfer.files;
      input.dispatchEvent(new Event('change'));
    }
  });
  zone.addEventListener('click', () => input && input.click());
  if (input) {
    input.addEventListener('change', () => {
      const f = input.files[0];
      if (f) {
        zone.querySelector('.upload-text').textContent = '✅ ' + f.name + ' (' + (f.size/1024).toFixed(1) + ' KB)';
      }
    });
  }
});
</script>
<?php if (isset($extraScript)) echo $extraScript; ?>
</body>
</html>
