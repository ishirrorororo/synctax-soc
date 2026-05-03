// Add smooth scroll behavior
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        const href = this.getAttribute('href');
        if (href !== '#' && document.querySelector(href)) {
            e.preventDefault();
            const target = document.querySelector(href);
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Set active nav link based on current page
document.querySelectorAll('.nav-link').forEach(link => {
    if (link.href === window.location.href) {
        link.classList.add('active');
        link.setAttribute('aria-current', 'page');
    }
});

// Close offcanvas when clicking outside
const offcanvasElement = document.getElementById('mobileMenu');
const bsOffcanvas = new bootstrap.Offcanvas(offcanvasElement);

// Close offcanvas when clicking outside — FIXED
document.addEventListener('click', (e) => {
    // Don't interfere if a modal is open
    if (document.querySelector('.modal.show')) return;

    if (!e.target.closest('.offcanvas') && !e.target.closest('.navbar-toggler')) {
        bsOffcanvas.hide();
    }
});

// Smooth scroll for internal links — FIXED
document.querySelectorAll("a").forEach(link => {
    link.addEventListener('click', () => {
        if (document.querySelector('.modal.show')) return;
        setTimeout(() => bsOffcanvas.hide(), 300);
    });
});

// ===== PAGE TRANSITION HANDLER =====
document.addEventListener('DOMContentLoaded', function() {
    // Initialize animations on page load
    initializeAnimations();
    
    // Handle navbar scroll effect
    handleNavbarScroll();
    
    // Handle smooth page transitions for internal links
    handlePageTransitions();
    
    // Observe content sections for scroll animations
    observeContentSections();
});

// Initialize animations
function initializeAnimations() {
    const contentSections = document.querySelectorAll('.content-section');
    contentSections.forEach((section, index) => {
        setTimeout(() => {
            section.classList.add('visible');
        }, index * 200);
    });
}

// Navbar scroll effect
function handleNavbarScroll() {
    const navbar = document.querySelector('.navbar');
    
    window.addEventListener('scroll', function() {
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
    });
}

// Smooth page transitions
function handlePageTransitions() {
    const links = document.querySelectorAll('a[href^="/"], a[href^="."]');
    
    links.forEach(link => {
        link.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            
            // Skip if it's an external link, hash link, or has data attributes
            if (href.startsWith('http') || href.startsWith('#') || this.hasAttribute('data-bs-toggle')) {
                return;
            }

            // Don't interfere if a modal is open
            if (document.querySelector('.modal.show')) return;
            
            e.preventDefault();
            
            const main = document.querySelector('main');
            if (main) {
                main.classList.add('page-exit');
                
                setTimeout(() => {
                    window.location.href = href;
                }, 400);
            } else {
                window.location.href = href;
            }
        });
    });
}

// Observe content sections for scroll-based animations
function observeContentSections() {
    const options = {
        threshold: 0.1,
        rootMargin: '0px 0px -100px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, options);
    
    const contentSections = document.querySelectorAll('.content-section');
    contentSections.forEach(section => {
        observer.observe(section);
    });
}

// Add ripple effect to buttons — FIXED (skips modal buttons)
function addRippleEffect() {
    const buttons = document.querySelectorAll('.btn-primary, .btn-ghost');
    
    buttons.forEach(button => {
        button.addEventListener('click', function(e) {
            // Don't apply ripple to buttons inside modals
            if (this.closest('.modal')) return;

            const ripple = document.createElement('span');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.classList.add('ripple');
            
            this.appendChild(ripple);
            
            setTimeout(() => ripple.remove(), 600);
        });
    });
}

// Initialize ripple effects when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', addRippleEffect);
} else {
    addRippleEffect();
}

// Smooth scroll behavior for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Export for use in other modules if needed
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        initializeAnimations,
        handleNavbarScroll,
        handlePageTransitions,
        observeContentSections,
        addRippleEffect
    };
}