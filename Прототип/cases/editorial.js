const viewer = document.querySelector('.image-viewer');
if (viewer?.showModal) {
  const fullImage = viewer.querySelector('img');
  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-enlarge]');
    if (!link || event.defaultPrevented || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    event.preventDefault();
    fullImage.src = link.href;
    fullImage.alt = link.querySelector('img').alt;
    viewer.showModal();
  });

  viewer.addEventListener('click', (event) => {
    if (event.target === viewer) viewer.close();
  });
  viewer.addEventListener('close', () => fullImage.removeAttribute('src'));
}

const masthead = document.querySelector('.masthead-bar');
if (masthead) {
  const darkSections = [...document.querySelectorAll('.chapter--dark')];
  let pending = false;
  let mastheadHeight;

  function updateSurface() {
    pending = false;
    const height = masthead.getBoundingClientRect().height;
    if (mastheadHeight !== height) {
      mastheadHeight = height;
      document.documentElement.style.setProperty('--masthead-height', `${height}px`);
    }
    const midpoint = height / 2;
    const overDarkSection = darkSections.some((section) => {
      const { top, bottom } = section.getBoundingClientRect();
      return top <= midpoint && bottom > midpoint;
    });
    const surface = overDarkSection ? 'dark' : 'light';
    if (masthead.dataset.surface !== surface) masthead.dataset.surface = surface;
  }

  function scheduleSurfaceUpdate() {
    if (pending) return;
    pending = true;
    requestAnimationFrame(updateSurface);
  }

  updateSurface();
  new ResizeObserver(scheduleSurfaceUpdate).observe(masthead);
  window.addEventListener('scroll', scheduleSurfaceUpdate, { passive: true });
  window.addEventListener('resize', scheduleSurfaceUpdate);
  window.addEventListener('pageshow', scheduleSurfaceUpdate);
}
