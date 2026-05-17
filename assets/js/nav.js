document.addEventListener('DOMContentLoaded', () => {
    const links = [
        { label: 'Home', href: 'index.html' },
        { label: 'Beginners', href: 'Beginners.html' },
        { label: 'Experts', href: 'Experts.html' },
        { label: 'Shops', href: 'Shops.html' },
        { label: 'Login', href: 'login.html' },
        { label: 'Register', href: 'register.html' },
    ];

    const currentPage = window.location.pathname.split('/').pop().toLowerCase();
    const navContainer = document.getElementById('navbar-container');
    if (!navContainer) {
        return;
    }

    const nav = document.createElement('nav');
    nav.className = 'navbar';

    const logo = document.createElement('div');
    logo.className = 'logo';
    logo.textContent = "Kate's Aquatics";
    nav.appendChild(logo);

    const button = document.createElement('button');
    button.id = 'menubar';
    button.className = 'menu-toggle';
    button.innerHTML = '&#9776;';
    nav.appendChild(button);

    const linkset = document.createElement('div');
    linkset.id = 'linkset';
    linkset.className = 'links';

    links.forEach((link) => {
        const anchor = document.createElement('a');
        anchor.href = link.href;
        anchor.textContent = link.label;
        const normalizedHref = link.href.toLowerCase();
        if (
            normalizedHref === currentPage ||
            (normalizedHref === 'shops.html' && currentPage.includes('shops'))
        ) {
            anchor.className = 'active';
        }
        linkset.appendChild(anchor);
    });

    if (currentPage === 'dashboard_jwt.html') {
        const logoutAnchor = document.createElement('a');
        logoutAnchor.href = '#';
        logoutAnchor.id = 'logoutLink';
        logoutAnchor.textContent = 'Logout';
        linkset.appendChild(logoutAnchor);
    }

    nav.appendChild(linkset);
    navContainer.appendChild(nav);
});
