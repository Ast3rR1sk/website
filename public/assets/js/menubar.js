/**
 * menubar.js
 *
 * Simple mobile menubar toggle behavior: opens and closes the
 * navigation linkset and ensures it collapses after a selection.
 */

document.addEventListener('DOMContentLoaded', () => {
  const toggleButton = document.getElementById('menubar');
  const links = document.getElementById('linkset');

  if (!toggleButton || !links) {
    return;
  }

  toggleButton.addEventListener('click', () => {
    links.classList.toggle('show');
  });

  links.querySelectorAll('a').forEach((anchor) => {
    anchor.addEventListener('click', () => {
      links.classList.remove('show');
    });
  });
});
