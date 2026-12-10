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
  const earlierPhotos = [];
  if (apartment === 'f' && typeof apartmentFRooms !== 'undefined') {
    for (const { room, ids } of apartmentFRooms) {
      for (const id of ids) {
        extraPhotos.push({ src: `../../assets/apartment-f/gallery/${id}.webp`, alt: room });
      }
    }
  }
  if (apartment === 'g' && typeof apartmentGPhotos !== 'undefined') {
    for (const photo of apartmentGPhotos) {
      const group = photo.phase === 'С мебелью' ? extraPhotos : earlierPhotos;
      group.push({ src: `../../assets/apartment-g/${photo.id}.webp`, alt: photo.description });
    }
  }
  function uniquePhoto(photo) {
    const key = imageKey(photo.src);
    if (existing.has(key)) return false;
    existing.add(key);
    return true;
  }
  const additional = extraPhotos.filter(uniquePhoto);
  photos.splice(finishedIndex < 0 ? photos.length : finishedIndex, 0, ...additional);
  photos.push(...earlierPhotos.filter(uniquePhoto));
  let index = 0;

  function showPhoto(position) {
    if (position < 0 || position >= photos.length) return;
    index = position;
    fullImage.src = new URL(photos[index].src, location.href).href;
    fullImage.alt = photos[index].alt;
    previous.disabled = index === 0;
    next.disabled = index === photos.length - 1;
    count.textContent = `${index + 1} / ${photos.length}`;
  }

  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-enlarge]');
    if (!link || event.defaultPrevented || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    event.preventDefault();
    showPhoto(link === coverLink ? coverIndex : photos.findIndex(photo => photo.src === link.href));
    viewer.showModal();
  });

  previous.addEventListener('click', () => showPhoto(index - 1));
  next.addEventListener('click', () => showPhoto(index + 1));
  viewer.addEventListener('keydown', (event) => {
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
    event.preventDefault();
    showPhoto(index + (event.key === 'ArrowLeft' ? -1 : 1));
  });
  function bindSwipe(element, step) {
    let start;
    element.addEventListener('touchstart', event => {
      start = event.touches.length === 1 ? event.touches[0] : null;
    }, { passive: true });
    element.addEventListener('touchend', event => {
      if (!start) return;
      const touch = event.changedTouches[0];
      const dx = touch.clientX - start.clientX;
      const dy = touch.clientY - start.clientY;
      start = null;
      if (Math.abs(dx) >= 45 && Math.abs(dx) > Math.abs(dy) * 1.5) step(dx < 0 ? 1 : -1);
    }, { passive: true });
    element.addEventListener('touchcancel', () => { start = null; });
  }

  bindSwipe(fullImage, offset => showPhoto(index + offset));

  const coverLink = document.querySelector('#object a[data-enlarge]');
  const coverImage = coverLink.querySelector('img');
  const cover = coverLink.closest('figure');
  const coverPrevious = cover.querySelector('.cover-prev');
  const coverNext = cover.querySelector('.cover-next');
  const coverCount = cover.querySelector('.cover-count');
  const coverCaption = cover.querySelector('figcaption');
  const originalCaption = coverCaption.textContent;
  const originalSrcset = coverImage.getAttribute('srcset');
  let coverIndex = 0;

  function showCover(position) {
    if (position < 0 || position >= photos.length) return;
    coverIndex = position;
    const photo = photos[position];
    coverImage.removeAttribute('srcset');
    coverImage.src = photo.src;
    if (position === 0 && originalSrcset) coverImage.setAttribute('srcset', originalSrcset);
    coverImage.alt = photo.alt;
    coverCaption.textContent = position === 0 ? originalCaption : photo.alt;
    coverLink.href = photo.src;
    coverLink.setAttribute('aria-label', `Увеличить фото. ${photo.alt}`);
    coverPrevious.disabled = position === 0;
    coverNext.disabled = position === photos.length - 1;
    coverCount.textContent = `${position + 1} / ${photos.length}`;
  }

  coverCount.textContent = `1 / ${photos.length}`;
  coverPrevious.addEventListener('click', () => showCover(coverIndex - 1));
  coverNext.addEventListener('click', () => showCover(coverIndex + 1));
  bindSwipe(coverImage, offset => showCover(coverIndex + offset));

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
