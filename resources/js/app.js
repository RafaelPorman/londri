import './bootstrap';

const menuToggle = document.querySelector('.menu-toggle');
const navigation = document.querySelector('.nav-links');

if (menuToggle && navigation) {
    menuToggle.addEventListener('click', () => {
        const isExpanded = menuToggle.getAttribute('aria-expanded') === 'true';
        menuToggle.setAttribute('aria-expanded', String(!isExpanded));
        menuToggle.setAttribute('aria-label', isExpanded ? 'Buka menu' : 'Tutup menu');
        navigation.classList.toggle('is-open', !isExpanded);
    });

    navigation.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', 'Buka menu');
            navigation.classList.remove('is-open');
        });
    });
}

const reviews = [
    {
        quote: 'Baru nemu laundry yang hasilnya wangi tapi nggak berlebihan. Bajunya juga dilipat rapi banget, jadi pulang tinggal masuk lemari!',
        name: 'Nadia A.',
        initials: 'NA',
    },
    {
        quote: 'Prosesnya jelas dan hasil cuciannya bersih. Enak banget setelah hari sibuk, urusan cucian jadi nggak menumpuk.',
        name: 'Rizky P.',
        initials: 'RP',
    },
    {
        quote: 'Pakaian favoritku dirawat dengan baik dan kembali rapi. Sekarang kalau butuh laundry, langsung ingat Londry.',
        name: 'Dina S.',
        initials: 'DS',
    },
];

const quote = document.querySelector('.review-quote');
const reviewerName = document.querySelector('.review-name');
const reviewerAvatar = document.querySelector('.review-avatar');
const reviewCounter = document.querySelector('.review-counter');
let currentReview = 0;

function showReview(index) {
    currentReview = (index + reviews.length) % reviews.length;
    const review = reviews[currentReview];

    if (quote && reviewerName && reviewerAvatar && reviewCounter) {
        quote.textContent = review.quote;
        reviewerName.textContent = review.name;
        reviewerAvatar.textContent = review.initials;
        reviewCounter.innerHTML = `${String(currentReview + 1).padStart(2, '0')} <span>/ ${String(reviews.length).padStart(2, '0')}</span>`;
    }
}

document.querySelector('.review-prev')?.addEventListener('click', () => showReview(currentReview - 1));
document.querySelector('.review-next')?.addEventListener('click', () => showReview(currentReview + 1));
