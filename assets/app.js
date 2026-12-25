// Intern Insight — small progressive enhancements, no dependencies.
document.addEventListener('DOMContentLoaded', function () {
  var burger = document.getElementById('burger');
  var nav = document.getElementById('mainNav');
  if (burger && nav) burger.addEventListener('click', function () {
    nav.classList.toggle('open');
  });

  // auto-dismiss toast
  var toast = document.querySelector('.toast');
  if (toast) setTimeout(function () {
    toast.style.transition = 'opacity .4s'; toast.style.opacity = '0';
    setTimeout(function () { toast.remove(); }, 420);
  }, 4200);

  // confirm dangerous actions
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });

  // quiz countdown — auto-submit at zero
  var timer = document.getElementById('quizTimer');
  var form = document.getElementById('quizForm');
  if (timer && form) {
    var left = parseInt(timer.getAttribute('data-seconds'), 10);
    var tick = function () {
      var m = Math.floor(left / 60), s = left % 60;
      timer.textContent = '⏱ ' + m + ':' + (s < 10 ? '0' : '') + s;
      if (left <= 30) timer.style.background = '#881337';
      if (left <= 0) { form.submit(); return; }
      left--; setTimeout(tick, 1000);
    };
    tick();
  }

  // live search filter on listing pages (progressive; server filters still work)
  var search = document.getElementById('liveSearch');
  if (search) {
    search.addEventListener('input', function () {
      var q = search.value.toLowerCase();
      document.querySelectorAll('[data-searchable]').forEach(function (el) {
        el.style.display = el.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  }
});
