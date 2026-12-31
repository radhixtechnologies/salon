/**
 * Lumière Luxe Salon — Core Frontend Interactions
 */
document.addEventListener('DOMContentLoaded', () => {
  // Sticky navbar shadow on scroll
  const nav = document.querySelector('.salon-navbar');
  if (nav) {
    window.addEventListener('scroll', () => {
      nav.classList.toggle('scrolled', window.scrollY > 20);
    });
  }

  // Smooth scroll reveal observer
  const revealEls = document.querySelectorAll('[data-reveal]');
  if ('IntersectionObserver' in window && revealEls.length) {
    const obs = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('revealed');
          obs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    revealEls.forEach(el => obs.observe(el));
  } else {
    revealEls.forEach(el => el.classList.add('revealed'));
  }

  // Before / After Comparison Slider
  document.querySelectorAll('.ba-container').forEach(container => {
    const afterImg = container.querySelector('.ba-after');
    const handle = container.querySelector('.ba-handle');
    if (!afterImg || !handle) return;

    let dragging = false;
    const setPos = (clientX) => {
      const rect = container.getBoundingClientRect();
      let pct = ((clientX - rect.left) / rect.width) * 100;
      pct = Math.max(5, Math.min(95, pct));
      afterImg.style.clipPath = `inset(0 0 0 ${pct}%)`;
      handle.style.left = `${pct}%`;
    };

    handle.addEventListener('mousedown', () => dragging = true);
    window.addEventListener('mouseup', () => dragging = false);
    window.addEventListener('mousemove', (e) => { if (dragging) setPos(e.clientX); });

    handle.addEventListener('touchstart', () => dragging = true, { passive: true });
    window.addEventListener('touchend', () => dragging = false);
    window.addEventListener('touchmove', (e) => {
      if (dragging && e.touches[0]) setPos(e.touches[0].clientX);
    }, { passive: true });

    container.addEventListener('click', (e) => setPos(e.clientX));
  });

  // Gallery Category Filters
  const filterBtns = document.querySelectorAll('[data-gallery-filter]');
  const galleryItems = document.querySelectorAll('[data-gallery-cat]');
  filterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      const target = btn.getAttribute('data-gallery-filter');
      filterBtns.forEach(b => b.classList.remove('active', 'btn-luxury'));
      btn.classList.add('active', 'btn-luxury');
      galleryItems.forEach(item => {
        const cat = item.getAttribute('data-gallery-cat');
        item.style.display = (target === 'all' || cat === target) ? '' : 'none';
      });
    });
  });

  // Gallery Lightbox
  const lightboxModalEl = document.getElementById('galleryLightboxModal');
  if (lightboxModalEl && window.bootstrap) {
    const lbModal = new bootstrap.Modal(lightboxModalEl);
    const lbImg = lightboxModalEl.querySelector('#lightboxImg');
    const lbTitle = lightboxModalEl.querySelector('#lightboxTitle');
    document.querySelectorAll('[data-lightbox-src]').forEach(el => {
      el.addEventListener('click', (e) => {
        e.preventDefault();
        lbImg.src = el.getAttribute('data-lightbox-src');
        lbTitle.textContent = el.getAttribute('data-lightbox-title') || '';
        lbModal.show();
      });
    });
  }

  // Pop-up Offer Modal (controlled by admin show_once_per_session)
  const offerModalEl = document.getElementById('popupOfferModal');
  if (offerModalEl && window.bootstrap) {
    const oncePerSession = offerModalEl.getAttribute('data-once') === '1';
    const offerId = offerModalEl.getAttribute('data-offer-id');
    const seenKey = 'lumiere_offer_seen_' + offerId;
    if (!oncePerSession || !sessionStorage.getItem(seenKey)) {
      setTimeout(() => {
        new bootstrap.Modal(offerModalEl).show();
        if (oncePerSession) sessionStorage.setItem(seenKey, '1');
      }, 1800);
    }
  }
});

// Add to Cart AJAX helper
async function addToCart(productId, qty = 1) {
  const formData = new FormData();
  formData.append('action', 'add');
  formData.append('product_id', productId);
  formData.append('qty', qty);
  try {
    const res = await fetch((window.SALON_BASE_URL || '') + '/api/cart.php', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();
    if (data.ok) {
      document.querySelectorAll('.cart-badge-count').forEach(el => {
        el.textContent = data.cart_count;
        el.classList.toggle('d-none', data.cart_count <= 0);
      });
      showToast(data.message || 'Added to cart');
    } else {
      showToast(data.message || 'Could not add item', true);
    }
  } catch (err) {
    showToast('Network error', true);
  }
}

async function toggleWishlist(productId, btn) {
  const formData = new FormData();
  formData.append('action', 'wishlist');
  formData.append('product_id', productId);
  const res = await fetch((window.SALON_BASE_URL || '') + '/api/cart.php', {
    method: 'POST',
    body: formData
  });
  const data = await res.json();
  if (data.redirect) {
    window.location.href = data.redirect;
    return;
  }
  if (data.ok && btn) {
    btn.classList.toggle('text-danger', data.wishlisted);
    showToast(data.message);
  }
}

function showToast(msg, isError = false) {
  let container = document.getElementById('salonToastBox');
  if (!container) {
    container = document.createElement('div');
    container.id = 'salonToastBox';
    container.style.cssText = 'position:fixed;top:85px;right:20px;z-index:2000;';
    document.body.appendChild(container);
  }
  const el = document.createElement('div');
  el.className = `alert ${isError ? 'alert-danger' : 'alert-dark'} shadow-sm rounded-pill px-4 py-2 mb-2`;
  el.textContent = msg;
  container.appendChild(el);
  setTimeout(() => el.remove(), 3000);
}
