for (const frames of document.querySelectorAll('.frames')) {
  const figures = [...frames.children];
  if (!figures.length || !figures.every(figure => figure.matches('figure'))) continue;
  const story = frames.closest('.story');


  const ratios = new Map(figures.map(figure => {
    const image = figure.querySelector('img');
    return [figure, Number(image?.getAttribute('width')) / Number(image?.getAttribute('height'))];
  }));
  if (![...ratios.values()].every(ratio => Number.isFinite(ratio) && ratio > 0)) continue;

  const columns = story?.matches('.story--quartet') ? 4 : story?.matches('.story--triptych') ? 3 : 2;
  const firstDetail = story?.matches('.story--bedroom') ? 1 : 0;
  const rows = firstDetail ? [figures.slice(0, firstDetail)] : [];
  for (let index = firstDetail; index < figures.length; index += columns) {
    rows.push(figures.slice(index, index + columns));
  }
  frames.classList.add('frames--rows');
  for (const figuresInRow of rows) {
    const row = document.createElement('div');
    row.className = 'frames--balanced';
    const proportions = figuresInRow.map(figure => ratios.get(figure));
    row.classList.toggle('portrait-pair', proportions.length === 2 && proportions.every(r => r < 1));
    figuresInRow.forEach((figure, i) => figure.style.setProperty('--ratio', proportions[i]));
    row.style.setProperty('--photo-tracks', proportions.map(ratio => `minmax(0, ${ratio}fr)`).join(' '));
    row.style.setProperty('--ratios-sum', String(proportions.reduce((sum, ratio) => sum + ratio, 0)));
    row.style.setProperty('--gap-count', String(figuresInRow.length - 1));
    row.append(...figuresInRow);
    frames.append(row);
  }
}

const viewer = document.querySelector('.image-viewer');
if (viewer?.showModal) {
  const fullImage = viewer.querySelector('img');
  const previous = viewer.querySelector('.viewer-prev');
  const next = viewer.querySelector('.viewer-next');
  const count = viewer.querySelector('.viewer-count');
  const links = [...document.querySelectorAll('a[data-enlarge]')];
  const asPhoto = link => ({ src: link.href, alt: link.querySelector('img').alt });
  const finished = links.filter(link => !link.closest('#process')).map(asPhoto);
  const process = links.filter(link => link.closest('#process')).map(asPhoto);
  const apartment = document.body.dataset.editorialApartment;
  const imageKey = (src) => {
    const name = new URL(src, location.href).pathname.split('/').pop();
    return name.replace(/^(IMG_\d+|\d+)(?:[-.].*)$/, '$1');
  };
  const existing = new Set(finished.map(photo => imageKey(photo.src)));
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
  finished.push(...extraPhotos.filter(uniquePhoto));
  // Keep the retouched version when a room also appears in the progress list.
  process.forEach(photo => existing.add(imageKey(photo.src)));
  process.push(...earlierPhotos.filter(uniquePhoto));
  let photos = finished;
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

    const gallery = link.closest('#process') ? process : finished;
    const position = link === coverLink ? coverIndex : gallery.findIndex(photo => photo.src === link.href);
    if (position < 0) return;
    event.preventDefault();
    photos = gallery;
    showPhoto(position);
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
    if (position < 0 || position >= finished.length) return;
    coverIndex = position;
    const photo = finished[position];
    coverImage.removeAttribute('srcset');
    coverImage.src = photo.src;
    if (position === 0 && originalSrcset) coverImage.setAttribute('srcset', originalSrcset);
    coverImage.alt = photo.alt;
    coverCaption.textContent = position === 0 ? originalCaption : photo.alt;
    coverLink.href = photo.src;
    coverLink.setAttribute('aria-label', `Увеличить фото. ${photo.alt}`);
    coverPrevious.disabled = position === 0;
    coverNext.disabled = position === finished.length - 1;
    coverCount.textContent = `${position + 1} / ${finished.length}`;
  }

  coverCount.textContent = `1 / ${finished.length}`;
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
