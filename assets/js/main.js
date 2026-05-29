// === THEME TOGGLE ===
(function(){
  const toggleBtns = document.querySelectorAll('[data-theme-toggle]');
  const htmlRoot = document.documentElement;
  
  if (toggleBtns.length === 0) return;

  // Initialize theme from system preference or local storage
  let currentTheme = localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme:dark)').matches ? 'dark' : 'light');
  htmlRoot.setAttribute('data-theme', currentTheme);
  toggleBtns.forEach(btn => updateThemeIcon(btn, currentTheme));

  toggleBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      currentTheme = currentTheme === 'dark' ? 'light' : 'dark';
      htmlRoot.setAttribute('data-theme', currentTheme);
      localStorage.setItem('theme', currentTheme);
      toggleBtns.forEach(b => updateThemeIcon(b, currentTheme));
    });
  });
})();

function updateThemeIcon(btn, theme) {
  btn.innerHTML = theme === 'dark'
    ? `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>`
    : `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>`;
}

// === MODALS ===
window.openModal = function(id) {
  const modal = document.getElementById('modal-' + id);
  if (modal) {
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
  }
};

window.closeModal = function(id) {
  const modal = document.getElementById('modal-' + id);
  if (modal) {
    modal.classList.remove('open');
    document.body.style.overflow = '';
  }
};

// Close modal on overlay click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', e => {
    if (e.target === overlay) {
      overlay.classList.remove('open');
      document.body.style.overflow = '';
    }
  });
});

// Close modal on Escape key
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.open').forEach(m => {
      m.classList.remove('open');
      document.body.style.overflow = '';
    });
  }
});

// === TOAST ===
window.showToast = function(msg, type = '') {
  const container = document.getElementById('toast-container');
  if (!container) return;
  
  const toast = document.createElement('div');
  toast.className = 'toast ' + type;
  toast.textContent = msg;
  container.appendChild(toast);
  
  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transition = 'opacity 0.3s';
    setTimeout(() => toast.remove(), 300);
  }, 3000);
};

// === FAVORITES ===
window.toggleFavorite = function(roomId, element) {
  if (!window.isLoggedIn) {
    window.showToast('Please sign in to favorite rooms', 'info');
    window.location.href = window.baseUrl + 'auth/login.php';
    return;
  }

  fetch(`${window.baseUrl}save-toggle.php?id=${roomId}`)
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        element.classList.toggle('saved');
        const icon = element.querySelector('svg');
        if (data.action === 'saved') {
          window.showToast('Added to your favorites!', 'success');
          icon.setAttribute('fill', 'currentColor');
        } else {
          window.showToast('Removed from favorites', 'info');
          icon.setAttribute('fill', 'none');
        }
      }
    })
    .catch(err => {
      console.error('Favorite toggle failed:', err);
      window.showToast('Something went wrong...', 'error');
    });
};

window.openMessageModal = function(roomId, landlordId, roomTitle) {
  if (!window.isLoggedIn) {
    window.showToast('Please sign in to contact the landlord', 'info');
    setTimeout(() => {
      window.location.href = window.baseUrl + 'auth/login.php';
    }, 1500);
    return;
  }
  
  const modal = document.getElementById('modal-message');
  if (modal) {
    modal.querySelector('input[name="room_id"]').value = roomId;
    modal.querySelector('input[name="receiver_id"]').value = landlordId;
    modal.querySelector('.inquiry-room-title').textContent = 'Inquiry for: ' + roomTitle;
    
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
  }
};

window.openMap = function(locationString) {
  const modal = document.getElementById('modal-map');
  if (modal) {
    const iframe = document.getElementById('map-iframe');
    const title = modal.querySelector('.map-modal-title');
    
    if (title) title.textContent = 'Map: ' + locationString;
    
    const encodedLocation = encodeURIComponent(locationString);
    iframe.src = `https://maps.google.com/maps?q=${encodedLocation}&t=&z=14&ie=UTF8&iwloc=&output=embed`;
    
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
  }
};

// === MESSAGING ===
document.addEventListener('submit', function(e) {
  if (e.target.id === 'message-form') {
    e.preventDefault();
    const form = e.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = 'Sending...';

    const formData = new FormData(form);
    fetch(`${window.baseUrl}process-message.php`, {
      method: 'POST',
      body: formData
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        window.showToast(data.message, 'success');
        window.closeModal('message');
        form.reset();
      } else {
        window.showToast(data.message, 'error');
      }
    })
    .catch(err => {
      console.error('Messaging failed:', err);
      window.showToast('Failed to send message. Please try again.', 'error');
    })
    .finally(() => {
      submitBtn.disabled = false;
      submitBtn.innerHTML = originalText;
    });
  }
});

// Initialize toast from URL parameters
window.addEventListener('DOMContentLoaded', () => {
  const urlParams = new URLSearchParams(window.location.search);
  let hasMsg = false;
  
  if (urlParams.has('success')) {
    window.showToast(urlParams.get('success'), 'success');
    hasMsg = true;
  }
  if (urlParams.has('error')) {
    window.showToast(urlParams.get('error'), 'error');
    hasMsg = true;
  }

  // Clear URL parameters so they don't show again on refresh
  if (hasMsg) {
    const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
    window.history.replaceState({path: cleanUrl}, '', cleanUrl);
  }
});

// Initialize Lucide icons if available
if (window.lucide) {
  window.lucide.createIcons();
}
