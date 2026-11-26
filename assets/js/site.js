document.addEventListener('DOMContentLoaded', () => {
  const menuToggle = document.querySelector('.menu-toggle');
  const navigation = document.querySelector('.main-nav');
  if (menuToggle && navigation) {
    menuToggle.addEventListener('click', () => {
      const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
      menuToggle.setAttribute('aria-expanded', String(!isOpen));
      navigation.classList.toggle('is-open', !isOpen);
    });
  }

  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });

  document.querySelectorAll('[data-booking-form]').forEach((form) => {
    const checkIn = form.querySelector('[name="check_in"]');
    const checkOut = form.querySelector('[name="check_out"]');
    const total = form.querySelector('[data-total]');
    const nightCount = form.querySelector('[data-night-count]');
    const price = Number(form.dataset.price);
    const currency = new Intl.NumberFormat('en-LK', { maximumFractionDigits: 0 });
    const formatDate = (date) => {
      const year = date.getFullYear();
      const month = String(date.getMonth() + 1).padStart(2, '0');
      const day = String(date.getDate()).padStart(2, '0');
      return `${year}-${month}-${day}`;
    };

    const updateEstimate = () => {
      const start = new Date(`${checkIn.value}T00:00:00`);
      const end = new Date(`${checkOut.value}T00:00:00`);
      const nights = Math.round((end - start) / 86400000);
      if (!Number.isFinite(nights) || nights < 1) {
        total.textContent = 'LKR 0';
        nightCount.textContent = 'Choose your dates';
        return;
      }
      total.textContent = `LKR ${currency.format(nights * price)}`;
      nightCount.textContent = `${nights} night${nights === 1 ? '' : 's'}`;
    };

    checkIn.addEventListener('change', () => {
      if (checkIn.value) {
        const nextDay = new Date(`${checkIn.value}T00:00:00`);
        nextDay.setDate(nextDay.getDate() + 1);
        const minimum = formatDate(nextDay);
        checkOut.min = minimum;
        if (checkOut.value && checkOut.value < minimum) checkOut.value = '';
      }
      updateEstimate();
    });
    checkOut.addEventListener('change', updateEstimate);
    form.addEventListener('submit', (event) => {
      if (!checkIn.value || !checkOut.value || checkOut.value <= checkIn.value) {
        event.preventDefault();
        checkOut.setCustomValidity('Choose a check-out date after check-in.');
        checkOut.reportValidity();
      } else {
        checkOut.setCustomValidity('');
      }
    });
    checkOut.addEventListener('input', () => checkOut.setCustomValidity(''));
    updateEstimate();
  });

  document.querySelectorAll('.search-form').forEach((form) => {
    const start = form.querySelector('[name="check_in"]');
    const end = form.querySelector('[name="check_out"]');
    start.addEventListener('change', () => {
      if (!start.value) return;
      const dayAfter = new Date(`${start.value}T00:00:00`);
      dayAfter.setDate(dayAfter.getDate() + 1);
      const minimum = formatDate(dayAfter);
      end.min = minimum;
      if (end.value && end.value < minimum) end.value = '';
    });
    form.addEventListener('submit', (event) => {
      if (start.value && end.value && end.value <= start.value) {
        event.preventDefault();
        end.setCustomValidity('Choose a check-out date after check-in.');
        end.reportValidity();
      }
    });
    end.addEventListener('input', () => end.setCustomValidity(''));
  });
});
