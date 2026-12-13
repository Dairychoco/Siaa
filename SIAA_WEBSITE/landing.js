// Landing page slideshow: one picture fills the hero; click it (or wait) to slide to the next.
(function () {
  const box = document.getElementById('slideshow');
  const slides = Array.from(box.querySelectorAll('.slide'));
  const total = slides.length;
  let current = 1;          // index of the slide being shown (Glass)
  let timer;

  function show(i) {
    current = (i + total) % total;
    slides.forEach((s, idx) => {
      s.dataset.pos = (idx - current + total) % total;   // 0 showing, 1 next (right), 2 previous (left)
    });
  }

  function next() { show(current + 1); restart(); }

  slides.forEach(s => s.addEventListener('click', next));

  function start() {
    timer = setInterval(() => show(current + 1), 4000);
  }
  function restart() { clearInterval(timer); start(); }

  show(current);
  start();
})();