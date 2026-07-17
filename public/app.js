// ========================================
// API Configuration
// ========================================
const API_BASE = 'http://127.0.0.1:9090/api';

// ========================================
// Navigation
// ========================================
const nav = document.getElementById('nav');
const navToggle = document.getElementById('navToggle');
const navLinks = document.querySelector('.nav__links');

// Scroll effect
window.addEventListener('scroll', () => {
    nav.classList.toggle('scrolled', window.scrollY > 50);
});

// Mobile toggle
navToggle.addEventListener('click', () => {
    navLinks.classList.toggle('active');
});

// Close menu on link click
document.querySelectorAll('.nav__link').forEach(link => {
    link.addEventListener('click', () => {
        navLinks.classList.remove('active');
    });
});

// Active link highlight
const sections = document.querySelectorAll('section[id]');
window.addEventListener('scroll', () => {
    const scrollY = window.scrollY + 100;
    
    sections.forEach(section => {
        const sectionTop = section.offsetTop;
        const sectionHeight = section.offsetHeight;
        const sectionId = section.getAttribute('id');
        
        if (scrollY >= sectionTop && scrollY < sectionTop + sectionHeight) {
            document.querySelectorAll('.nav__link').forEach(link => {
                link.classList.remove('active');
                if (link.getAttribute('href') === `#${sectionId}`) {
                    link.classList.add('active');
                }
            });
        }
    });
});

// ========================================
// Terminal Typing Effect
// ========================================
const typedText = document.getElementById('typedText');
const texts = [
    'echo "Hello, World!"',
    'curl -X POST /api/contact',
    'python -m fastapi run',
    'docker-compose up -d',
    'php artisan migrate',
    'git push origin main'
];

let textIndex = 0;
let charIndex = 0;
let isDeleting = false;
let typingSpeed = 100;

function typeEffect() {
    const currentText = texts[textIndex];
    
    if (isDeleting) {
        typedText.textContent = currentText.substring(0, charIndex - 1);
        charIndex--;
        typingSpeed = 50;
    } else {
        typedText.textContent = currentText.substring(0, charIndex + 1);
        charIndex++;
        typingSpeed = 100;
    }
    
    if (!isDeleting && charIndex === currentText.length) {
        isDeleting = true;
        typingSpeed = 2000; // Pause at end
    } else if (isDeleting && charIndex === 0) {
        isDeleting = false;
        textIndex = (textIndex + 1) % texts.length;
        typingSpeed = 500; // Pause before next word
    }
    
    setTimeout(typeEffect, typingSpeed);
}

// Start typing effect
setTimeout(typeEffect, 1000);

// ========================================
// Counter Animation
// ========================================
const counters = document.querySelectorAll('.stat__number[data-count]');

const animateCounter = (counter) => {
    const target = parseInt(counter.getAttribute('data-count'));
    const duration = 2000;
    const increment = target / (duration / 16);
    let current = 0;
    
    const updateCounter = () => {
        current += increment;
        if (current < target) {
            counter.textContent = Math.floor(current);
            requestAnimationFrame(updateCounter);
        } else {
            counter.textContent = target;
        }
    };
    
    updateCounter();
};

// Intersection Observer for counters
const counterObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            animateCounter(entry.target);
            counterObserver.unobserve(entry.target);
        }
    });
}, { threshold: 0.5 });

counters.forEach(counter => counterObserver.observe(counter));

// ========================================
// Scroll Reveal Animation
// ========================================
const revealElements = document.querySelectorAll('.skill-card, .project-card');

const revealObserver = new IntersectionObserver((entries) => {
    entries.forEach((entry, index) => {
        if (entry.isIntersecting) {
            setTimeout(() => {
                entry.target.classList.add('visible');
            }, index * 100);
            revealObserver.unobserve(entry.target);
        }
    });
}, { threshold: 0.1 });

revealElements.forEach(el => revealObserver.observe(el));

// ========================================
// Contact Form
// ========================================
const contactForm = document.getElementById('contactForm');
const submitBtn = document.getElementById('submitBtn');
const btnText = submitBtn.querySelector('.btn__text');
const btnLoader = submitBtn.querySelector('.btn__loader');
const formStatus = document.getElementById('formStatus');

// Validation
const validators = {
    name: (value) => {
        if (!value.trim()) return 'Имя обязательно';
        if (value.trim().length < 2) return 'Имя должно быть минимум 2 символа';
        return '';
    },
    phone: (value) => {
        if (!value.trim()) return 'Телефон обязателен';
        if (!/^[\d\s\-\+\(\)]{7,20}$/.test(value)) return 'Неверный формат телефона';
        return '';
    },
    email: (value) => {
        if (!value.trim()) return 'Email обязателен';
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) return 'Неверный формат email';
        return '';
    }
};

// Real-time validation
Object.keys(validators).forEach(field => {
    const input = document.getElementById(field);
    const error = document.getElementById(`${field}Error`);
    
    input.addEventListener('blur', () => {
        const errorMsg = validators[field](input.value);
        error.textContent = errorMsg;
        input.classList.toggle('error', !!errorMsg);
    });
    
    input.addEventListener('input', () => {
        if (error.textContent) {
            const errorMsg = validators[field](input.value);
            error.textContent = errorMsg;
            input.classList.toggle('error', !!errorMsg);
        }
    });
});

// Form submission
contactForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    // Validate all fields
    let hasErrors = false;
    Object.keys(validators).forEach(field => {
        const input = document.getElementById(field);
        const error = document.getElementById(`${field}Error`);
        const errorMsg = validators[field](input.value);
        error.textContent = errorMsg;
        input.classList.toggle('error', !!errorMsg);
        if (errorMsg) hasErrors = true;
    });
    
    if (hasErrors) return;
    
    // Prepare data
    const formData = {
        name: document.getElementById('name').value.trim(),
        phone: document.getElementById('phone').value.trim(),
        email: document.getElementById('email').value.trim(),
        comment: document.getElementById('comment').value.trim()
    };
    
    // Show loading state
    submitBtn.disabled = true;
    btnText.hidden = true;
    btnLoader.hidden = false;
    formStatus.hidden = true;
    
    try {
        const response = await fetch(`${API_BASE}/contact`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formData)
        });
        
        const data = await response.json();
        
        if (data.success) {
            formStatus.textContent = 'Сообщение успешно отправлено! Мы свяжемся с вами в ближайшее время.';
            formStatus.className = 'contact-form__status success';
            formStatus.hidden = false;
            contactForm.reset();
        } else {
            formStatus.textContent = data.error?.message || 'Произошла ошибка. Попробуйте снова.';
            formStatus.className = 'contact-form__status error';
            formStatus.hidden = false;
        }
    } catch (error) {
        console.error('Error:', error);
        formStatus.textContent = 'Ошибка сети. Проверьте подключение и попробуйте снова.';
        formStatus.className = 'contact-form__status error';
        formStatus.hidden = false;
    } finally {
        submitBtn.disabled = false;
        btnText.hidden = false;
        btnLoader.hidden = true;
    }
});

// ========================================
// Health Check (for demo)
// ========================================
async function checkHealth() {
    try {
        const response = await fetch(`${API_BASE}/health`);
        const data = await response.json();
        console.log('API Health:', data);
    } catch (error) {
        console.warn('API not available:', error.message);
    }
}

// Check health on load
checkHealth();
