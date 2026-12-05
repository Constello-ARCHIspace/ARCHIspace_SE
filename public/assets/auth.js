document.querySelectorAll('[data-toggle]').forEach(button => {
  const original = button.textContent;
  button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.toggle);
    const shown = input.type === 'password';
    input.type = shown ? 'text' : 'password';
    button.textContent = shown ? (original.includes('password') ? 'Hide password' : 'Hide') : original;
    button.setAttribute('aria-label', `${shown ? 'Hide' : 'Show'} ${input.id === 'confirmation' ? 'confirmation ' : ''}password`);
    button.setAttribute('aria-pressed', String(shown));
  });
});
document.querySelector('form')?.addEventListener('submit', event => {
  const button = event.currentTarget.querySelector('[type="submit"]');
  button.disabled = true; button.replaceChildren(Object.assign(document.createElement('span'), { className: 'spin', ariaHidden: 'true' }), 'Please wait…');
});
const help = document.getElementById('helpDialog');
document.getElementById('accountHelp')?.addEventListener('click', () => help.showModal());
document.getElementById('closeHelp')?.addEventListener('click', () => help.close());

// Registration and reset: "passwords match" indicator.
(() => {
  const pw = document.getElementById('password'), confirmation = document.getElementById('confirmation');
  const match = document.getElementById('password-match');
  if (!pw || !confirmation || !match) return;
  const update = () => {
    if (!confirmation.value) { match.textContent = ''; match.className = 'hint pw-status'; return; }
    const same = pw.value === confirmation.value;
    match.textContent = same ? 'Passwords match ✓' : 'Passwords do not match yet';
    match.className = 'hint pw-status ' + (same ? 'ok' : 'bad');
  };
  pw.addEventListener('input', update); confirmation.addEventListener('input', update); update();
})();
