// Confirm before any destructive action: <form data-confirm="Message">
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (ev) {
    if (!confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
  });
});
// Auto-hide alerts after 4 seconds
setTimeout(function () {
  document.querySelectorAll('.alert').forEach(function (a) { a.style.display = 'none'; });
}, 4000);

// Count-up animation for dashboard numbers: <div data-count="12">
document.querySelectorAll('[data-count]').forEach(function (el) {
  var target = parseInt(el.getAttribute('data-count'), 10) || 0;
  if (target === 0) return;
  var cur = 0, step = Math.max(1, Math.ceil(target / 25));
  var t = setInterval(function () {
    cur += step;
    if (cur >= target) { cur = target; clearInterval(t); }
    el.textContent = cur;
  }, 30);
});