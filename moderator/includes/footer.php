  </main>
</div>
<script>
function toggleModSidebar(e) {
  if (e) e.stopPropagation();
  document.getElementById('modSidebar').classList.toggle('open');
}
document.addEventListener('click', function(e) {
  const sb = document.getElementById('modSidebar');
  if (window.innerWidth < 768 && sb.classList.contains('open') && !sb.contains(e.target)) sb.classList.remove('open');
});
</script>
</body>
</html>
