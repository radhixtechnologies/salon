/**
 * Step-by-step Booking Wizard & Real-Time Slot Engine
 */
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('bookingWizardForm');
  if (!form) return;

  let couponDiscount = 0;
  let giftCardBalance = 0;

  const updateSummary = () => {
    const checks = [...document.querySelectorAll('.service-check:checked')];
    let subtotal = 0, duration = 0, advance = 0;
    const listEl = document.getElementById('summaryServicesList');

    if (!checks.length) {
      listEl.innerHTML = '<span class="text-muted">No services selected yet.</span>';
    } else {
      listEl.innerHTML = checks.map(c => {
        const p = parseFloat(c.dataset.price || 0);
        const d = parseInt(c.dataset.duration || 0, 10);
        const a = parseFloat(c.dataset.advance || 0);
        subtotal += p;
        duration += d;
        advance += a;
        return `<div class="d-flex justify-content-between mb-1"><span>${c.dataset.name}</span><strong>₹${Math.round(p)}</strong></div>`;
      }).join('');
    }

    const totalDisc = Math.min(subtotal, couponDiscount + giftCardBalance);
    const total = Math.max(0, subtotal - totalDisc);
    const advPay = Math.min(total, Math.round(advance));

    document.getElementById('summaryDuration').textContent = duration + ' mins';
    document.getElementById('summarySubtotal').textContent = '₹' + Math.round(subtotal);
    document.getElementById('summaryDiscount').textContent = '-₹' + Math.round(totalDisc);
    document.getElementById('summaryTotal').textContent = '₹' + Math.round(total);
    document.getElementById('summaryAdvance').textContent = '₹' + advPay;
    const advLbl = document.getElementById('advAmountLabel');
    if (advLbl) advLbl.textContent = '₹' + advPay;

    return { subtotal, duration, total, advPay };
  };

  // Filter stylists by selected branch
  const filterStylists = () => {
    const branchId = document.querySelector('.branch-radio:checked')?.value;
    document.querySelectorAll('.stylist-item').forEach(el => {
      el.style.display = (el.dataset.branch === branchId) ? '' : 'none';
    });
  };

  // Load real-time slots
  const loadSlots = async () => {
    const branchId = document.querySelector('.branch-radio:checked')?.value;
    const stylistId = document.querySelector('.stylist-radio:checked')?.value || 0;
    const date = document.getElementById('bookingDateInput').value;
    const { duration } = updateSummary();
    const container = document.getElementById('slotsContainer');
    container.innerHTML = '<div class="text-muted small">Calculating available slots...</div>';
    document.getElementById('selectedTimeInput').value = '';

    const serviceIds = [...document.querySelectorAll('.service-check:checked')].map(c => c.value).join(',');
    const params = new URLSearchParams({
      branch_id: branchId,
      stylist_id: stylistId,
      date: date,
      duration: Math.max(30, duration),
      service_ids: serviceIds
    });

    try {
      const res = await fetch((window.SALON_BASE_URL || '') + '/api/slots.php?' + params.toString());
      const data = await res.json();
      if (!data.slots || !data.slots.length) {
        container.innerHTML = `<div class="alert alert-warning w-100 small mb-0">${data.reason || 'No slots available on this date.'}</div>`;
        return;
      }
      container.innerHTML = data.slots.map(s =>
        `<button type="button" class="slot-btn" data-time="${s.time}">${s.label}</button>`
      ).join('');
      container.querySelectorAll('.slot-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          container.querySelectorAll('.slot-btn').forEach(b => b.classList.remove('selected'));
          btn.classList.add('selected');
          document.getElementById('selectedTimeInput').value = btn.dataset.time;
          document.getElementById('summarySlot').textContent = date + ' @ ' + btn.textContent;
        });
      });
    } catch (e) {
      container.innerHTML = '<div class="text-danger small">Could not load slots.</div>';
    }
  };

  // Card selection visuals
  form.addEventListener('change', (e) => {
    if (e.target.matches('.branch-radio, .stylist-radio, input[name="payment_method"]')) {
      const groupName = e.target.name;
      form.querySelectorAll(`input[name="${groupName}"]`).forEach(inp => {
        inp.closest('.selectable-card')?.classList.toggle('selected', inp.checked);
      });
      if (e.target.matches('.branch-radio')) filterStylists();
    }
    if (e.target.matches('.service-check')) {
      e.target.closest('.selectable-card')?.classList.toggle('selected', e.target.checked);
      updateSummary();
    }
  });

  // Step navigation
  const goToStep = (stepNum) => {
    if (stepNum === 3 && !document.querySelectorAll('.service-check:checked').length) {
      showToast('Please select at least one service.', true);
      return;
    }
    if (stepNum === 5 && !document.getElementById('selectedTimeInput').value) {
      showToast('Please select an available time slot.', true);
      return;
    }
    if (stepNum === 6) {
      const cName = form.querySelector('[name="customer_name"]')?.value.trim();
      const cPhone = form.querySelector('[name="customer_phone"]')?.value.trim();
      if (!cName || !cPhone) {
        showToast('Please enter your Full Name and Mobile Number.', true);
        return;
      }
    }
    document.querySelectorAll('.wizard-pane').forEach(p => {
      p.classList.toggle('d-none', parseInt(p.dataset.step, 10) !== stepNum);
    });
    document.querySelectorAll('.wizard-step-pill').forEach(pill => {
      const pNum = parseInt(pill.dataset.pill, 10);
      pill.classList.toggle('active', pNum === stepNum);
      pill.classList.toggle('done', pNum < stepNum);
    });
    if (stepNum === 4) loadSlots();
  };

  document.querySelectorAll('.next-step').forEach(btn => {
    btn.addEventListener('click', () => goToStep(parseInt(btn.dataset.next, 10)));
  });
  document.querySelectorAll('.prev-step').forEach(btn => {
    btn.addEventListener('click', () => goToStep(parseInt(btn.dataset.prev, 10)));
  });
  document.getElementById('bookingDateInput').addEventListener('change', loadSlots);

  // Coupon & Gift Card validation
  document.getElementById('applyCouponBtn')?.addEventListener('click', async () => {
    const code = document.getElementById('couponInput').value.trim();
    const { subtotal } = updateSummary();
    const fd = new FormData();
    fd.append('action', 'validate_offer');
    fd.append('type', 'coupon');
    fd.append('code', code);
    fd.append('subtotal', subtotal);
    const res = await fetch((window.SALON_BASE_URL || '') + '/api/booking.php', { method: 'POST', body: fd });
    const data = await res.json();
    const fb = document.getElementById('couponFeedback');
    fb.textContent = data.message;
    fb.className = 'd-block mt-1 ' + (data.ok ? 'text-success' : 'text-danger');
    couponDiscount = data.ok ? parseFloat(data.discount || 0) : 0;
    updateSummary();
  });

  document.getElementById('applyGiftCardBtn')?.addEventListener('click', async () => {
    const code = document.getElementById('giftCardInput').value.trim();
    const fd = new FormData();
    fd.append('action', 'validate_offer');
    fd.append('type', 'gift_card');
    fd.append('code', code);
    const res = await fetch((window.SALON_BASE_URL || '') + '/api/booking.php', { method: 'POST', body: fd });
    const data = await res.json();
    const fb = document.getElementById('giftCardFeedback');
    fb.textContent = data.message;
    fb.className = 'd-block mt-1 ' + (data.ok ? 'text-success' : 'text-danger');
    giftCardBalance = data.ok ? parseFloat(data.balance || 0) : 0;
    updateSummary();
  });

  // Final Booking Submit + Razorpay Checkout
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = document.getElementById('submitBookingBtn');
    const errBox = document.getElementById('bookingErrorBox');
    errBox.classList.add('d-none');
    btn.disabled = true;

    const fd = new FormData(form);
    fd.append('action', 'create_booking');

    try {
      const res = await fetch((window.SALON_BASE_URL || '') + '/api/booking.php', { method: 'POST', body: fd });
      const data = await res.json();

      if (!data.ok) {
        errBox.textContent = data.message || 'Booking failed.';
        errBox.classList.remove('d-none');
        btn.disabled = false;
        return;
      }

      if (!data.requires_payment) {
        window.location.href = data.redirect;
        return;
      }

      // Demo mode when Razorpay keys are not configured yet
      if (data.demo || typeof Razorpay === 'undefined') {
        const vfd = new FormData();
        vfd.append('action', 'verify_razorpay');
        vfd.append('booking_id', data.booking_id);
        vfd.append('razorpay_order_id', data.razorpay_order_id);
        vfd.append('razorpay_payment_id', 'pay_demo_' + Date.now());
        vfd.append('razorpay_signature', 'demo');
        const vres = await fetch((window.SALON_BASE_URL || '') + '/api/booking.php', { method: 'POST', body: vfd });
        const vdata = await vres.json();
        window.location.href = vdata.redirect;
        return;
      }

      // Live Razorpay Checkout
      const rzp = new Razorpay({
        key: data.razorpay_key,
        amount: data.amount_paise,
        currency: 'INR',
        name: 'Lumière Luxe Salon & Spa',
        description: 'Appointment ' + data.booking_code,
        order_id: data.razorpay_order_id,
        handler: async function (response) {
          const vfd = new FormData();
          vfd.append('action', 'verify_razorpay');
          vfd.append('booking_id', data.booking_id);
          vfd.append('razorpay_order_id', response.razorpay_order_id);
          vfd.append('razorpay_payment_id', response.razorpay_payment_id);
          vfd.append('razorpay_signature', response.razorpay_signature);
          const vres = await fetch((window.SALON_BASE_URL || '') + '/api/booking.php', { method: 'POST', body: vfd });
          const vdata = await vres.json();
          if (vdata.ok) window.location.href = vdata.redirect;
        }
      });
      rzp.open();
      btn.disabled = false;
    } catch (err) {
      errBox.textContent = 'Network error. Please try again.';
      errBox.classList.remove('d-none');
      btn.disabled = false;
    }
  });

  filterStylists();
  updateSummary();
});
