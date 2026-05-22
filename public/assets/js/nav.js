/**
 * nav.js
 *
 * Builds and injects the site navigation bar based on the current
 * authentication status. Fetches `session_status.php` and adapts
 * displayed links for `owner`, `admin`, `officer`, or anonymous users.
 */

document.addEventListener('DOMContentLoaded', () => {
  const inBackend = window.location.pathname.includes('/backend/');
  const statusUrl = inBackend ? 'session_status.php' : '../backend/session_status.php';
  const currentPage = window.location.pathname.split('/').pop().toLowerCase();
  const navContainer = document.getElementById('navbar-container');

  if (!navContainer) {
    return;
  }

  const nav = document.createElement('nav');
  nav.className = 'navbar';

  const logo = document.createElement('div');
  logo.className = 'logo';
  logo.textContent = 'Bike Registry';
  nav.appendChild(logo);

  const button = document.createElement('button');
  button.id = 'menubar';
  button.className = 'menu-toggle';
  button.innerHTML = '&#9776;';
  nav.appendChild(button);

  const linkset = document.createElement('div');
  linkset.id = 'linkset';
  linkset.className = 'links';
  nav.appendChild(linkset);
  navContainer.appendChild(nav);

  function setLinks(links) {
    linkset.innerHTML = '';
    links.forEach((link) => {
      const anchor = document.createElement('a');
      anchor.href = link.href;
      anchor.textContent = link.label;
      const targetPage = link.href.split('/').pop().toLowerCase();
      if (targetPage === currentPage) {
        anchor.className = 'active';
      }
      linkset.appendChild(anchor);
    });
  }

  function showDefaultLinks() {
    setLinks([
      { label: 'Home', href: inBackend ? '../frontend/index.html' : 'index.html' },
      { label: 'Register', href: inBackend ? '../frontend/register.html' : 'register.html' },
      { label: 'Login', href: inBackend ? '../frontend/login.html' : 'login.html' },
    ]);
  }

  function showOwnerLinks() {
    setLinks([
      { label: 'Home', href: inBackend ? '../frontend/index.html' : 'index.html' },
      { label: 'My Bikes', href: inBackend ? 'owner_bikes.php' : '../backend/owner_bikes.php' },
      { label: 'Logout', href: inBackend ? 'logout.php' : '../backend/logout.php' },
    ]);
  }

  function showAdminLinks() {
    setLinks([
      { label: 'Home', href: inBackend ? '../frontend/index.html' : 'index.html' },
      { label: 'Admin Panel', href: inBackend ? '../frontend/admin.html' : 'admin.html' },
      { label: 'Logout', href: inBackend ? 'logout.php' : '../backend/logout.php' },
    ]);
  }

  function showOfficerLinks() {
    setLinks([
      { label: 'Home', href: inBackend ? '../frontend/index.html' : 'index.html' },
      { label: 'Officer Dashboard', href: inBackend ? 'officer.php' : '../backend/officer.php' },
      { label: 'Logout', href: inBackend ? 'logout.php' : '../backend/logout.php' },
    ]);
  }

  fetch(statusUrl, { method: 'GET', credentials: 'same-origin' })
    .then((response) => response.json())
    .then((data) => {
      if (!data.logged_in) {
        showDefaultLinks();
        return;
      }

      // show links depending on user type
      switch (data.user_type) {
        case 'owner':
          showOwnerLinks();
          break;
        case 'admin':
          showAdminLinks();
          break;
        case 'officer':
          showOfficerLinks();
          break;
        default:
          showDefaultLinks();
      }

      // append profile icon for logged-in users
      const profileIcon = document.createElement('div');
      profileIcon.className = 'profile-icon';
      profileIcon.textContent = '👤';
      profileIcon.title = 'Profile';
      profileIcon.style.marginLeft = '0.75rem';

      if (data.user_type === 'owner') {
        profileIcon.onclick = () => {
          window.location.href = inBackend ? 'owner_profile.php' : '../frontend/owner_profile.html';
        };
      } else if (data.user_type === 'admin') {
        profileIcon.onclick = () => {
          window.location.href = inBackend ? 'admin.php' : '../frontend/admin.html';
        };
      } else if (data.user_type === 'officer') {
        profileIcon.onclick = () => {
          window.location.href = inBackend ? 'officer.php' : '../backend/officer.php';
        };
      } else {
        profileIcon.onclick = () => {
          /* fallback to home */ window.location.href = inBackend
            ? '../frontend/index.html'
            : 'index.html';
        };
      }

      nav.appendChild(profileIcon);
    })
    .catch(() => {
      showDefaultLinks();
    });
});
