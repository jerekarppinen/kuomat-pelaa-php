function copyRssUrl(url, btn) {
    navigator.clipboard.writeText(url).then(() => {
        const toast = document.getElementById('rss-toast');
        toast.textContent = 'RSS-osoite kopioitu!';
        toast.classList.add('rss-toast--visible');
        setTimeout(() => toast.classList.remove('rss-toast--visible'), 2500);
    });
}

const searchInput = document.querySelector('.search-input');
const cards       = document.querySelectorAll('.episode-card');

searchInput.addEventListener('input', () => {
    const term = searchInput.value.trim().toLowerCase();

    cards.forEach(card => {
        const title = card.querySelector('.episode-title').textContent.toLowerCase();
        card.style.display = title.includes(term) ? '' : 'none';
    });
});