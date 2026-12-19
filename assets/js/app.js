// Progressive enhancement only: the application works without JavaScript (all rules are enforced on the server).
document.addEventListener('submit', (e) => {
  const form = e.target;
  if (form.matches('[data-confirm]') && !window.confirm(form.dataset.confirm)) {
    e.preventDefault();
  }
});

document.addEventListener('click', (e) => {
  // Show / hide password (FR-A4)
  const toggle = e.target.closest('[data-toggle-password]');
  if (toggle) {
    const input = document.getElementById(toggle.dataset.togglePassword);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    toggle.textContent = show ? 'Hide' : 'Show';
  }
  // Print button on the transcript
  if (e.target.closest('[data-print]')) {
    window.print();
  }
  // Mobile menu
  if (e.target.closest('#menuToggle')) {
    document.getElementById('sidebar').classList.toggle('open');
  }
});

// Live total /100 while a teacher types marks (FR-T4)
document.addEventListener('input', (e) => {
  const row = e.target.closest('tr[data-marks]');
  if (!row) return;
  let total = 0;
  let complete = true;
  row.querySelectorAll('input[data-max]').forEach((input) => {
    const value = parseFloat(input.value);
    const max = parseFloat(input.dataset.max);
    const bad = input.value === '' || Number.isNaN(value) || value < 0 || value > max;
    input.classList.toggle('invalid', bad && input.value !== '');
    if (bad) complete = false; else total += value;
  });
  row.querySelector('[data-total]').textContent = complete ? total.toFixed(1) : '—';
});

// Success messages disappear by themselves (toast behaviour, NFR-U3)
const flash = document.querySelector('[data-flash].success');
if (flash) {
  setTimeout(() => { flash.style.transition = 'opacity .5s'; flash.style.opacity = '0'; setTimeout(() => flash.remove(), 600); }, 5000);
}
