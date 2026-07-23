  </main>
</div><!-- end admin-main -->

<script>
function toggleSidebar(e) {
  if (e) e.stopPropagation();
  document.getElementById('adminSidebar').classList.toggle('open');
}
// Close sidebar on overlay click (mobile)
document.addEventListener('click', function(e) {
  const sidebar = document.getElementById('adminSidebar');
  if (window.innerWidth < 768 && sidebar.classList.contains('open') && !sidebar.contains(e.target)) {
    sidebar.classList.remove('open');
  }
});

function triggerCronJob(btn) {
  if (btn.disabled) return;
  btn.disabled = true;
  btn.style.opacity = '0.6';
  btn.querySelector('span').textContent = 'Processing...';
  
  const svg = btn.querySelector('svg');
  if (svg) svg.classList.add('animate-spin');

  fetch('<?= SITE_URL ?>/bitportal/run-cron.php')
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        alert("Profit processing output:\n\n" + data.output);
      } else {
        alert("Error executing profit processing.");
      }
    })
    .catch(err => {
      console.error(err);
      alert("Failed to connect to the server.");
    })
    .finally(() => {
      btn.disabled = false;
      btn.style.opacity = '';
      btn.querySelector('span').textContent = 'Process Earnings';
      if (svg) svg.classList.remove('animate-spin');
    });
}
</script>
</body>
</html>
