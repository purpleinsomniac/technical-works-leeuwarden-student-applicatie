(() => {
  const menu = document.getElementById('demoAccountSwitcher');
  if (!menu) return;

  // Een klik buiten het menu sluit de accountkeuze.
  document.addEventListener('click', (event) => {
    if (!menu.contains(event.target)) menu.open = false;
  });

  // Zet de focus terug op de menuknop als de gebruiker met Escape sluit.
  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || !menu.open) return;
    menu.open = false;
    menu.querySelector('summary').focus({ preventScroll: true });
  });
})();
