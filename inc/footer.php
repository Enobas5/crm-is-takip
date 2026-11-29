</main>
<script>
// Çift tıklamayla formun ikinci kez gönderilmesini engelle (asıl koruma sunucuda)
document.addEventListener('submit', function (e) {
  var f = e.target;
  if (e.defaultPrevented || (f.method || '').toLowerCase() !== 'post') return;
  if (f.dataset.sent) { e.preventDefault(); return; }
  f.dataset.sent = '1';
  f.querySelectorAll('button[type=submit], button:not([type])').forEach(function (b) { b.style.opacity = '.6'; b.style.pointerEvents = 'none'; });
});
window.addEventListener('pageshow', function () {
  document.querySelectorAll('form[data-sent]').forEach(function (f) {
    delete f.dataset.sent;
    f.querySelectorAll('button').forEach(function (b) { b.style.opacity = ''; b.style.pointerEvents = ''; });
  });
});
</script>
</body>
</html>