// Mobile nav toggle
document.addEventListener('DOMContentLoaded', function () {
  var toggle = document.getElementById('mobileToggle');
  var nav = document.getElementById('mainNav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      nav.classList.toggle('open');
    });
  }

  // Newsletter / notify-me form (footer)
  var subForm = document.getElementById('subscribeForm');
  if (subForm) {
    subForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var msg = document.getElementById('subscribeMsg');
      var formData = new FormData(subForm);
      fetch('/api/subscribe.php', { method: 'POST', body: formData })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (msg) {
            msg.textContent = data.message || '';
            msg.style.color = data.success ? '#cfead0' : '#f0b6b6';
          }
          if (data.success) subForm.reset();
        })
        .catch(function () {
          if (msg) {
            msg.textContent = 'Something went wrong. Please try again.';
            msg.style.color = '#f0b6b6';
          }
        });
    });
  }
});
