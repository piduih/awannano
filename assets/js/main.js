// Navbar Scroll Effect
window.addEventListener('scroll', () => {
    const navbar = document.getElementById('navbar');
    if (window.scrollY > 50) {
        navbar.classList.add('scrolled');
    } else {
        navbar.classList.remove('scrolled');
    }
});

// Mobile Menu Toggle
const navToggle = document.getElementById('navToggle');
const navLinks = document.getElementById('navLinks');

navToggle.addEventListener('click', () => {
    navLinks.classList.toggle('open');
});

// Close mobile menu when link clicked
document.querySelectorAll('.nav-links a').forEach(link => {
    link.addEventListener('click', () => {
        navLinks.classList.remove('open');
    });
});

// Menu Filtering
const menuTabs = document.querySelectorAll('.menu-tab');
const menuCards = document.querySelectorAll('.menu-card');

menuTabs.forEach(tab => {
    tab.addEventListener('click', () => {
        // Remove active class from all tabs
        menuTabs.forEach(t => t.classList.remove('active'));
        // Add active class to clicked tab
        tab.classList.add('active');

        const target = tab.getAttribute('data-target');

        menuCards.forEach(card => {
            if (target === 'all') {
                card.style.display = 'block';
                setTimeout(() => { card.style.opacity = '1'; card.style.transform = 'scale(1)'; }, 50);
            } else {
                if (card.getAttribute('data-category').includes(target)) {
                    card.style.display = 'block';
                    setTimeout(() => { card.style.opacity = '1'; card.style.transform = 'scale(1)'; }, 50);
                } else {
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.8)';
                    setTimeout(() => { card.style.display = 'none'; }, 300);
                }
            }
        });
    });
});

// Scroll Reveal Animation
const revealElements = document.querySelectorAll('.reveal');

const revealCallback = (entries, observer) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            observer.unobserve(entry.target);
        }
    });
};

const revealOptions = {
    threshold: 0.15,
    rootMargin: "0px 0px -50px 0px"
};

const revealObserver = new IntersectionObserver(revealCallback, revealOptions);

revealElements.forEach(el => {
    revealObserver.observe(el);
});

// Form Submission Prevention (Demo)
const form = document.querySelector('.contact-form form');
if (form) {
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const btn = form.querySelector('.btn-submit');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Dihantar...';
        btn.style.background = '#25D366'; // WhatsApp Green
        
        setTimeout(() => {
            btn.innerHTML = '<i class="fa-solid fa-check"></i> Berjaya Dihantar!';
            form.reset();
            
            setTimeout(() => {
                btn.innerHTML = originalText;
                btn.style.background = '';
            }, 3000);
        }, 1500);
    });
}

// Event Planner Logic
const eventType = document.getElementById('eventType');
const paxCount = document.getElementById('paxCount');
const paxValue = document.getElementById('paxValue');
const addons = document.querySelectorAll('.addon');

const summaryBase = document.getElementById('summaryBase');
const summaryPax = document.getElementById('summaryPax');
const summaryFood = document.getElementById('summaryFood');
const summaryAddons = document.getElementById('summaryAddons');
const summaryTotal = document.getElementById('summaryTotal');
const btnWhatsappPlan = document.getElementById('btnWhatsappPlan');

function formatRM(amount) {
    return 'RM ' + amount.toLocaleString('en-MY');
}

function calculatePlanner() {
    if(!eventType) return;
    const selectedOption = eventType.options[eventType.selectedIndex];
    const pricePerPax = parseInt(selectedOption.value);
    const basePrice = parseInt(selectedOption.getAttribute('data-base'));
    const pax = parseInt(paxCount.value);
    
    let addonsTotal = 0;
    let activeAddons = [];
    addons.forEach(addon => {
        if(addon.checked) {
            addonsTotal += parseInt(addon.value);
            activeAddons.push(addon.getAttribute('data-name'));
        }
    });
    
    const foodTotal = pricePerPax * pax;
    const grandTotal = basePrice + foodTotal + addonsTotal;
    
    paxValue.textContent = pax;
    summaryBase.textContent = formatRM(basePrice);
    summaryPax.textContent = pax;
    summaryFood.textContent = formatRM(foodTotal);
    summaryAddons.textContent = formatRM(addonsTotal);
    summaryTotal.textContent = formatRM(grandTotal);
    
    return {
        eventName: selectedOption.text.split(' (')[0],
        pax: pax,
        basePrice: formatRM(basePrice),
        foodTotal: formatRM(foodTotal),
        addonsList: activeAddons.length > 0 ? activeAddons.join(', ') : 'Tiada',
        grandTotal: formatRM(grandTotal)
    };
}

if(eventType) {
    eventType.addEventListener('change', calculatePlanner);
    paxCount.addEventListener('input', calculatePlanner);
    addons.forEach(addon => addon.addEventListener('change', calculatePlanner));
    
    calculatePlanner(); // Initial calculation
    
    btnWhatsappPlan.addEventListener('click', () => {
        const data = calculatePlanner();
        const phone = "60103879827"; // Ruema Loka WhatsApp
        let message = `*Hi Ruema Loka!* Saya berminat untuk mengadakan majlis dan telah menggunakan Kalkulator Bajet di website.\n\n`;
        message += `*Jenis Majlis:* ${data.eventName}\n`;
        message += `*Jumlah Tetamu:* ${data.pax} pax\n`;
        message += `*Servis Tambahan:* ${data.addonsList}\n`;
        message += `*Anggaran Keseluruhan:* ${data.grandTotal}\n\n`;
        message += `Boleh saya dapatkan maklumat lanjut dan sebut harga rasmi?`;
        
        const waUrl = `https://wa.me/${phone}?text=${encodeURIComponent(message)}`;
        window.open(waUrl, '_blank');
    });
}

// ===================================
// MOBILE BOTTOM NAV - Active State
// ===================================
const mobNavItems = document.querySelectorAll('.mob-nav-item');
const sections = [
    { id: null, navId: 'mobNavHome' },       // top of page / hero
    { id: 'menu', navId: 'mobNavMenu' },
    { id: 'ruemaloka', navId: 'mobNavEvents' },
    { id: 'planner', navId: 'mobNavPlanner' },
    { id: 'contact', navId: 'mobNavContact' },
];

function updateMobNav() {
    const scrollY = window.scrollY + window.innerHeight * 0.4;

    let activeNavId = 'mobNavHome';

    sections.forEach(({ id, navId }) => {
        if (!id) return;
        const el = document.getElementById(id);
        if (el && scrollY >= el.offsetTop) {
            activeNavId = navId;
        }
    });

    mobNavItems.forEach(item => {
        item.classList.remove('active');
        if (item.id === activeNavId) {
            item.classList.add('active');
        }
    });
}

window.addEventListener('scroll', updateMobNav, { passive: true });
updateMobNav(); // run on load
