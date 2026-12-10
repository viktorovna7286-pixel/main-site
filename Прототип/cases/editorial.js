const viewer = document.querySelector('.image-viewer');
if (viewer?.showModal) {
  const fullImage = viewer.querySelector('img');
  const previous = viewer.querySelector('.viewer-prev');
  const next = viewer.querySelector('.viewer-next');
  const count = viewer.querySelector('.viewer-count');
  const links = [...document.querySelectorAll('a[data-enlarge]')];
  const photos = links.map(link => ({ src: link.href, alt: link.querySelector('img').alt }));
  const apartment = document.body.dataset.editorialApartment;
  const finishedIndex = links.findIndex(link =>
    link.closest('#process')
  );
  const imageKey = (src) => {
    const name = new URL(src, location.href).pathname.split('/').pop();
    return name.replace(/^(IMG_\d+|\d+)(?:[-.].*)$/, '$1');
  };
  const existing = new Set(photos.map(photo => imageKey(photo.src)));
  const extraPhotos = [];
  if (apartment === 'f' && typeof apartmentFRooms !== 'undefined') {
    for (const { room, ids } of apartmentFRooms) {
      for (const id of ids) {
        extraPhotos.push({ src: `../../assets/apartment-f/gallery/${id}.webp`, alt: room });
      }
    }
  }
  if (apartment === 'g' && typeof apartmentGPhotos !== 'undefined') {
    for (const photo of apartmentGPhotos.filter(({ phase }) => phase === 'С мебелью')) {
      extraPhotos.push({ src: `../../assets/apartment-g/${photo.id}.webp`, alt: photo.description });
    }
  }
  const additional = extraPhotos.filter(photo => {
    const key = imageKey(photo.src);
    if (existing.has(key)) return false;
    existing.add(key);
    return true;
  });
  photos.splice(finishedIndex < 0 ? photos.length : finishedIndex, 0, ...additional);
  let index = 0;
  let start;

  function showPhoto(position) {
    if (position < 0 || position >= photos.length) return;
    index = position;
    fullImage.src = photos[index].src;
    fullImage.alt = photos[index].alt;
    previous.disabled = index === 0;
    next.disabled = index === photos.length - 1;
    count.textContent = `${index + 1} / ${photos.length}`;
  }

  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-enlarge]');
    if (!link || event.defaultPrevented || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    event.preventDefault();
    showPhoto(photos.findIndex(photo => photo.src === link.href));
    viewer.showModal();
  });

  previous.addEventListener('click', () => showPhoto(index - 1));
  next.addEventListener('click', () => showPhoto(index + 1));
  viewer.addEventListener('keydown', (event) => {
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
    event.preventDefault();
    showPhoto(index + (event.key === 'ArrowLeft' ? -1 : 1));
  });
  fullImage.addEventListener('touchstart', event => {
    start = event.touches.length === 1 ? event.touches[0] : null;
  }, { passive: true });
  fullImage.addEventListener('touchend', event => {
    if (!start) return;
    const touch = event.changedTouches[0];
    const dx = touch.clientX - start.clientX;
    const dy = touch.clientY - start.clientY;
    start = null;
    if (Math.abs(dx) >= 45 && Math.abs(dx) > Math.abs(dy) * 1.5) showPhoto(index + (dx < 0 ? 1 : -1));
  }, { passive: true });
  fullImage.addEventListener('touchcancel', () => { start = null; });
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
