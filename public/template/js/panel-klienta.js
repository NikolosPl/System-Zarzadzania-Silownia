(() => {
  const sidebarLinks = Array.from(
    document.querySelectorAll('.sidebar-item[data-section]'),
  );
  const topNavLinks = Array.from(
    document.querySelectorAll('.top-nav-link[data-section]'),
  );
  const mainEl = document.querySelector('main');

  const setActiveSidebarLink = (sectionId) => {
    sidebarLinks.forEach((link) => {
      const isActive = link.dataset.section === sectionId;
      link.classList.toggle('active', isActive);
    });

    topNavLinks.forEach((link) => {
      const isActive = link.dataset.section === sectionId;
      link.classList.toggle('active', isActive);
    });
  };

  const handleAnchorClick = (link, event) => {
    const href = link.getAttribute('href') || '';
    if (!href.startsWith('#')) {
      return;
    }

    const target = document.querySelector(href);
    if (!target) {
      return;
    }

    event.preventDefault();
    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    history.replaceState(null, '', href);
    setActiveSidebarLink(link.dataset.section || 'pulpit');
  };

  sidebarLinks.forEach((link) => {
    link.addEventListener('click', (event) => handleAnchorClick(link, event));
  });

  topNavLinks.forEach((link) => {
    link.addEventListener('click', (event) => handleAnchorClick(link, event));
  });

  const observedSections = Array.from(
    document.querySelectorAll('.anchor-section'),
  );
  if (
    mainEl &&
    'IntersectionObserver' in window &&
    observedSections.length > 0
  ) {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            setActiveSidebarLink(entry.target.id);
          }
        });
      },
      {
        root: mainEl,
        threshold: 0.35,
      },
    );

    observedSections.forEach((section) => observer.observe(section));
  }

  const initialHash = (window.location.hash || '').replace('#', '');
  if (initialHash) {
    setActiveSidebarLink(initialHash);
  }
})();
