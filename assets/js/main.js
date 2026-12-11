document.addEventListener('DOMContentLoaded', () => {
    // Theme Management
    const themeToggle = document.getElementById('theme-toggle');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    let currentTheme = localStorage.getItem('theme') || (prefersDark ? 'dark' : 'light');
    
    const applyTheme = (theme) => {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('theme', theme);
        if(themeToggle) themeToggle.checked = theme === 'dark';
    };
    applyTheme(currentTheme);

    if (themeToggle) {
        themeToggle.addEventListener('change', (e) => {
            applyTheme(e.target.checked ? 'dark' : 'light');
        });
    }

    // Sidebar Toggle
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });
    }

    // Language Switcher
    const langSwitchers = document.querySelectorAll('.lang-switch');
    let currentLang = localStorage.getItem('lang') || 'en';
    
    const applyLanguage = (lang) => {
        document.documentElement.lang = lang;
        localStorage.setItem('lang', lang);
        // Here we would typically trigger a reload or fetch translations
        // window.location.search = `?lang=${lang}`;
    };

    langSwitchers.forEach(btn => {
        if(btn.dataset.lang === currentLang) btn.classList.add('active');
        btn.addEventListener('click', (e) => {
            langSwitchers.forEach(b => b.classList.remove('active'));
            e.target.classList.add('active');
            applyLanguage(e.target.dataset.lang);
        });
    });

    // Animated Numbers
    const countUpElements = document.querySelectorAll('.count-up');
    const observerOptions = { threshold: 0.5 };
    
    const countObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const target = entry.target;
                const endVal = parseFloat(target.dataset.value);
                const duration = 2000; // ms
                let startTimestamp = null;
                
                const step = (timestamp) => {
                    if (!startTimestamp) startTimestamp = timestamp;
                    const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                    target.innerHTML = (progress * endVal).toFixed(endVal % 1 === 0 ? 0 : 2);
                    if (progress < 1) {
                        window.requestAnimationFrame(step);
                    }
                };
                window.requestAnimationFrame(step);
                countObserver.unobserve(target);
            }
        });
    }, observerOptions);
    
    countUpElements.forEach(el => countObserver.observe(el));

    // Toast Notification System
    window.showToast = function(message, type = 'info') {
        const toastContainer = document.getElementById('toast-container') || createToastContainer();
        const toast = document.createElement('div');
        toast.className = `toast toast-${type} toast-enter`;
        toast.innerHTML = `
            <div class="toast-icon"></div>
            <div class="toast-message">${message}</div>
            <button class="toast-close">&times;</button>
        `;
        
        toastContainer.appendChild(toast);
        
        // Setup close button
        toast.querySelector('.toast-close').addEventListener('click', () => removeToast(toast));
        
        // Auto dismiss
        setTimeout(() => removeToast(toast), 5000);
    };

    function createToastContainer() {
        const container = document.createElement('div');
        container.id = 'toast-container';
        container.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:10px;';
        document.body.appendChild(container);
        return container;
    }

    function removeToast(toast) {
        toast.classList.add('toast-exit');
        toast.addEventListener('animationend', () => toast.remove());
    }

    // CSRF wrapper for fetch
    window.apiFetch = async function(url, options = {}) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        options.headers = {
            ...options.headers,
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json'
        };
        
        try {
            const response = await fetch(url, options);
            if (!response.ok) throw new Error('API Error');
            return await response.json();
        } catch (error) {
            console.error(error);
            showToast('Something went wrong. Please try again.', 'error');
            throw error;
        }
    };
});
