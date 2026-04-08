/**
 * HOLY SAVEUR - JavaScript Principal
 * Interactions, AJAX, animations, panier dynamique
 */

// =============================================
// BASE URL Configuration
// =============================================
const BASE_URL = document.querySelector('link[rel="stylesheet"][href*="style.css"]')?.href?.replace('/assets/css/style.css', '') || '';

// =============================================
// PAGE LOADER
// =============================================
window.addEventListener('load', () => {
    const loader = document.getElementById('pageLoader');
    if (loader) {
        setTimeout(() => loader.classList.add('hidden'), 500);
    }
});

// =============================================
// NAVBAR
// =============================================
const navbar = document.getElementById('navbar');
const mobileToggle = document.getElementById('mobileToggle');
const mobileSidebar = document.getElementById('mobileSidebar');
const sidebarClose = document.getElementById('sidebarClose');
const sidebarOverlay = document.getElementById('sidebarOverlay');
const searchToggle = document.getElementById('searchToggle');
const searchOverlay = document.getElementById('searchOverlay');
const searchClose = document.getElementById('searchClose');
const backToTop = document.getElementById('backToTop');

// Navbar scroll effect
window.addEventListener('scroll', () => {
    if (navbar) {
        navbar.classList.toggle('scrolled', window.scrollY > 50);
    }
    if (backToTop) {
        backToTop.classList.toggle('visible', window.scrollY > 400);
    }
});

// Back to top
if (backToTop) {
    backToTop.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

// Mobile sidebar
if (mobileToggle) {
    mobileToggle.addEventListener('click', () => {
        mobileSidebar?.classList.add('active');
        document.body.style.overflow = 'hidden';
    });
}

function closeSidebar() {
    mobileSidebar?.classList.remove('active');
    document.body.style.overflow = '';
}

sidebarClose?.addEventListener('click', closeSidebar);
sidebarOverlay?.addEventListener('click', closeSidebar);

// Search overlay
searchToggle?.addEventListener('click', () => {
    searchOverlay?.classList.add('active');
    document.getElementById('searchInput')?.focus();
});

searchClose?.addEventListener('click', () => {
    searchOverlay?.classList.remove('active');
});

// =============================================
// DROPDOWNS
// =============================================
document.querySelectorAll('.nav-dropdown').forEach(dropdown => {
    const toggle = dropdown.querySelector('[id$="Toggle"]');
    toggle?.addEventListener('click', (e) => {
        e.stopPropagation();
        // Close other dropdowns
        document.querySelectorAll('.nav-dropdown.open').forEach(d => {
            if (d !== dropdown) d.classList.remove('open');
        });
        dropdown.classList.toggle('open');
    });
});

// Close dropdowns on outside click
document.addEventListener('click', () => {
    document.querySelectorAll('.nav-dropdown.open').forEach(d => d.classList.remove('open'));
});

// =============================================
// TOAST NOTIFICATIONS
// =============================================
function showToast(message, type = 'info', duration = 4000) {
    const container = document.getElementById('toastContainer') || createToastContainer();
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-exclamation-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };

    const toast = document.createElement('div');
    toast.className = `toast-notification toast-${type}`;
    toast.innerHTML = `
        <div class="toast-icon"><i class="fas ${icons[type] || icons.info}"></i></div>
        <div class="toast-content"><p>${message}</p></div>
        <button class="toast-close" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;

    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        setTimeout(() => toast.remove(), 300);
    }, duration);
}

function createToastContainer() {
    const container = document.createElement('div');
    container.className = 'toast-container';
    container.id = 'toastContainer';
    document.body.appendChild(container);
    return container;
}

// Auto-remove flash toasts
document.querySelectorAll('.toast-notification').forEach(toast => {
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        setTimeout(() => toast.remove(), 300);
    }, 5000);
});

// =============================================
// CART FUNCTIONS (AJAX)
// =============================================
function addToCart(productId, quantity = 1) {
    fetch(BASE_URL + '/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=add&product_id=${productId}&quantity=${quantity}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success');
            updateCartBadge(data.cart_count);
            // Animate the cart icon
            const cartBadge = document.getElementById('cartBadge');
            if (cartBadge) {
                cartBadge.style.transform = 'scale(1.3)';
                setTimeout(() => cartBadge.style.transform = 'scale(1)', 300);
            }
        } else {
            if (data.redirect) {
                window.location.href = data.redirect;
            } else {
                showToast(data.message, 'error');
            }
        }
    })
    .catch(() => showToast('Erreur de connexion', 'error'));
}

function updateCartQuantity(itemId, change) {
    fetch(BASE_URL + '/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=update&item_id=${itemId}&change=${change}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(() => showToast('Erreur de connexion', 'error'));
}

function removeFromCart(itemId) {
    if (!confirm('Supprimer cet article du panier ?')) return;
    
    fetch(BASE_URL + '/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=remove&item_id=${itemId}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success');
            location.reload();
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(() => showToast('Erreur de connexion', 'error'));
}

function updateCartBadge(count) {
    const badge = document.getElementById('cartBadge');
    if (badge) {
        badge.textContent = count;
        badge.style.display = count > 0 ? 'flex' : 'none';
    }
}

// =============================================
// FAVORITES (AJAX)
// =============================================
function toggleFavorite(productId, btn) {
    fetch(BASE_URL + '/favorite.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `product_id=${productId}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            btn.classList.toggle('active', data.is_favorite);
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = data.is_favorite ? 'fas fa-heart' : 'far fa-heart';
            }
            showToast(data.message, 'success');
        } else {
            if (data.redirect) {
                window.location.href = data.redirect;
            } else {
                showToast(data.message, 'error');
            }
        }
    })
    .catch(() => showToast('Erreur de connexion', 'error'));
}

// =============================================
// QUANTITY CONTROLS
// =============================================
document.querySelectorAll('.quantity-control').forEach(control => {
    const minusBtn = control.querySelector('.qty-minus');
    const plusBtn = control.querySelector('.qty-plus');
    const input = control.querySelector('.qty-value');

    minusBtn?.addEventListener('click', () => {
        let val = parseInt(input.value) || 1;
        if (val > 1) input.value = val - 1;
    });

    plusBtn?.addEventListener('click', () => {
        let val = parseInt(input.value) || 1;
        if (val < 99) input.value = val + 1;
    });
});

// =============================================
// DASHBOARD TABS
// =============================================
function switchTab(tabName) {
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.tab === tabName);
    });
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.toggle('active', content.id === 'tab-' + tabName);
    });
    // Update URL
    const url = new URL(window.location);
    url.searchParams.set('tab', tabName);
    history.pushState({}, '', url);
}

// Initialize tabs from URL
const urlParams = new URLSearchParams(window.location.search);
const activeTab = urlParams.get('tab');
if (activeTab) {
    switchTab(activeTab);
}

// =============================================
// PASSWORD TOGGLE
// =============================================
document.querySelectorAll('.toggle-password').forEach(toggle => {
    toggle.addEventListener('click', () => {
        const input = toggle.closest('.input-icon-wrapper').querySelector('input');
        const icon = toggle.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'fas fa-eye-slash';
        } else {
            input.type = 'password';
            icon.className = 'fas fa-eye';
        }
    });
});

// =============================================
// FORM VALIDATION
// =============================================
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return true;

    let isValid = true;
    form.querySelectorAll('[required]').forEach(field => {
        const error = field.parentElement.querySelector('.form-error');
        if (!field.value.trim()) {
            field.style.borderColor = 'var(--danger)';
            if (error) error.textContent = 'Ce champ est requis';
            isValid = false;
        } else {
            field.style.borderColor = '';
            if (error) error.textContent = '';
        }
    });

    // Email validation
    const emailField = form.querySelector('[type="email"]');
    if (emailField && emailField.value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(emailField.value)) {
            emailField.style.borderColor = 'var(--danger)';
            isValid = false;
        }
    }

    return isValid;
}

// =============================================
// PAYMENT OPTION SELECTION
// =============================================
document.querySelectorAll('.payment-option').forEach(option => {
    option.addEventListener('click', () => {
        document.querySelectorAll('.payment-option').forEach(o => o.classList.remove('selected'));
        option.classList.add('selected');
        const radio = option.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
    });
});

// =============================================
// ADMIN SIDEBAR TOGGLE (Mobile)
// =============================================
const adminSidebarToggle = document.getElementById('adminSidebarToggle');
const adminSidebar = document.getElementById('adminSidebar');

adminSidebarToggle?.addEventListener('click', () => {
    adminSidebar?.classList.toggle('open');
});

// =============================================
// MODAL
// =============================================
function openModal(modalId) {
    document.getElementById(modalId)?.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeModal(modalId) {
    document.getElementById(modalId)?.classList.remove('active');
    document.body.style.overflow = '';
}

// Close modal on overlay click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) {
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    });
});

// =============================================
// SEARCH FILTER (Menu page)
// =============================================
const searchInput = document.getElementById('menuSearch');
if (searchInput) {
    searchInput.addEventListener('input', (e) => {
        const query = e.target.value.toLowerCase();
        document.querySelectorAll('.product-card').forEach(card => {
            const name = card.querySelector('.product-name')?.textContent.toLowerCase() || '';
            const desc = card.querySelector('.product-desc')?.textContent.toLowerCase() || '';
            card.style.display = (name.includes(query) || desc.includes(query)) ? '' : 'none';
        });
    });
}

// =============================================
// CATEGORY FILTER
// =============================================
document.querySelectorAll('.category-card[data-category]').forEach(card => {
    card.addEventListener('click', () => {
        const categoryId = card.dataset.category;
        // Update active state
        document.querySelectorAll('.category-card').forEach(c => c.classList.remove('active'));
        card.classList.add('active');
        
        // Filter products
        document.querySelectorAll('.product-card').forEach(product => {
            if (categoryId === 'all' || product.dataset.category === categoryId) {
                product.style.display = '';
            } else {
                product.style.display = 'none';
            }
        });
    });
});

// =============================================
// ADMIN TABLE SEARCH
// =============================================
const adminSearch = document.getElementById('adminSearch');
if (adminSearch) {
    adminSearch.addEventListener('input', (e) => {
        const query = e.target.value.toLowerCase();
        document.querySelectorAll('.data-table tbody tr').forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(query) ? '' : 'none';
        });
    });
}

// =============================================
// IMAGE PREVIEW
// =============================================
function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    if (input.files && input.files[0] && preview) {
        const reader = new FileReader();
        reader.onload = (e) => {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// =============================================
// CONFIRM DELETE
// =============================================
function confirmDelete(message = 'Êtes-vous sûr de vouloir supprimer cet élément ?') {
    return confirm(message);
}

// =============================================
// SMOOTH SCROLL ANIMATIONS
// =============================================
const observerOptions = { threshold: 0.1, rootMargin: '0px 0px -50px 0px' };
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
            observer.unobserve(entry.target);
        }
    });
}, observerOptions);

document.querySelectorAll('.product-card, .category-card, .stat-card').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
    observer.observe(el);
});

// =============================================
// NOTIFICATION POLLING (Simulation)
// =============================================
function checkNewNotifications() {
    fetch(BASE_URL + '/notifications.php?action=check')
        .then(res => res.json())
        .then(data => {
            if (data.count > 0) {
                const badge = document.querySelector('#notifToggle .badge-count');
                if (badge) {
                    badge.textContent = data.count;
                    badge.style.display = 'flex';
                }
            }
        })
        .catch(() => {}); // Silently fail
}

// Poll for new notifications every 30 seconds
if (document.getElementById('notifToggle')) {
    setInterval(checkNewNotifications, 30000);
}

console.log('🍽️ Holy Saveur - Application chargée avec succès !');
