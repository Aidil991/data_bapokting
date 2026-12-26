<script>feather.replace();</script>
<?php foreach (($extraJs ?? []) as $js): ?>
    <script src="<?= asset($js) ?>"></script>
<?php endforeach; ?>
<script>
  (function () {
    var b = document.getElementById('burger');
    var n = document.getElementById('admNav');
    if (!b || !n) return;
    b.setAttribute('aria-expanded', 'false');
    b.onclick = function () {
      var buka = n.classList.toggle('buka');
      b.classList.toggle('aktif', buka);
      b.setAttribute('aria-expanded', buka ? 'true' : 'false');
    };
    window.addEventListener('resize', function () {
      if (window.innerWidth > 800) {
        n.classList.remove('buka');
        b.classList.remove('aktif');
        b.setAttribute('aria-expanded', 'false');
      }
    });
  })();
</script>
</body>
</html>