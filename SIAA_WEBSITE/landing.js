// Landing page slideshow: the centered slide is large, the two sides are small.
(function () {
  const box = document.getElementById('slideshow');
  const slides = Array.from(box.querySelectorAll('.slide'));
  const dotsBox = box.querySelector('.dots');
  const total = slides.length;
  let current = 1;          // index of the slide in the center (Glass)
  let timer;

  const dots = slides.map((s, i) => {
    const d = document.createElement('button');
    d.setAttribute('aria-label', 'Show ' + s.querySelector('figcaption').textContent);
    d.onclick = () => { show(i); restart(); };
    dotsBox.appendChild(d);
    return d;
  });

  function show(i) {
    current = (i + total) % total;
    slides.forEach((s, idx) => {
      s.dataset.pos = (idx - current + total) % total;   // 0 center, 1 right, 2 left
    });
    dots.forEach((d, idx) => d.classList.toggle('on', idx === current));
  }

  slides.forEach((s, i) => s.addEventListener('click', () => { show(i); restart(); }));

  function start() {
    timer = setInterval(() => show(current + 1), 4000);
  }
  function restart() { clearInterval(timer); start(); }


  show(current);
  start();
})();