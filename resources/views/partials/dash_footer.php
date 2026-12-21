<script>feather.replace();</script>
<script src="<?= asset('js/script.js') ?>"></script>
<?php foreach (($extraJs ?? []) as $js): ?>
    <script src="<?= asset($js) ?>"></script>
<?php endforeach; ?>
<script>
  var b = document.getElementById('burger');
  if (b) b.onclick = function () { document.getElementById('admNav').classList.toggle('buka'); };
</script>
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