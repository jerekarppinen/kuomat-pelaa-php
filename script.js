function copyRssUrl(url, btn) {
    navigator.clipboard.writeText(url).then(() => {
        const toast = document.getElementById('rss-toast');
        toast.textContent = 'RSS-osoite kopioitu!';
        toast.classList.add('rss-toast--visible');
        setTimeout(() => toast.classList.remove('rss-toast--visible'), 2500);
    });
}

const searchInput = document.querySelector('.search-input');
const cards = document.querySelectorAll('.episode-card');
const searchCount = document.getElementById('search-count');

const activeGenres = new Set();

cards.forEach(card => {
    const titleEl = card.querySelector('.episode-title');
    titleEl.setAttribute('data-original', titleEl.textContent);
});

function escapeRegex(str) {
    return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function escapeHtml(str) {
    return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function highlightInHtml(html, term) {
    const temp = document.createElement('div');
    temp.innerHTML = html;
    highlightTextNodes(temp, term);
    return temp.innerHTML;
}

function highlightTextNodes(node, term) {
    if (node.nodeType === Node.TEXT_NODE) {
        const regex = new RegExp('(' + escapeRegex(term) + ')', 'gi');
        if (regex.test(node.textContent)) {
            const wrapper = document.createElement('span');
            wrapper.innerHTML = escapeHtml(node.textContent).replace(
                new RegExp('(' + escapeRegex(term) + ')', 'gi'),
                '<mark>$1</mark>'
            );
            node.parentNode.replaceChild(wrapper, node);
        }
    } else {
        [...node.childNodes].forEach(child => highlightTextNodes(child, term));
    }
}

function restoreCard(card) {
    const titleEl = card.querySelector('.episode-title');
    const descEl = card.querySelector('.episode-description');
    const expandBtn = card.querySelector('.expand-btn');

    titleEl.textContent = titleEl.getAttribute('data-original');

    const wasSearchExpanded = descEl.getAttribute('data-search-expanded') === 'true';
    const isExpanded = descEl.getAttribute('data-expanded') === 'true';

    if (wasSearchExpanded) {
        descEl.textContent = descEl.getAttribute('data-truncated');
        descEl.setAttribute('data-expanded', 'false');
        descEl.removeAttribute('data-search-expanded');
        if (expandBtn) expandBtn.classList.remove('expand-btn--open');
    } else if (isExpanded) {
        descEl.innerHTML = descEl.getAttribute('data-full');
    } else {
        descEl.textContent = descEl.getAttribute('data-truncated');
    }

    card.querySelector('.match-badges')?.remove();
}

function cardMatchesGenre(card) {
    if (activeGenres.size === 0) return true;
    const genres = (card.dataset.genres || '').split(',').map(g => g.trim()).filter(Boolean);
    return genres.some(g => activeGenres.has(g));
}

function updateVisibility() {
    const term = searchInput.value.trim();
    const termLower = term.toLowerCase();
    let matchCount = 0;

    cards.forEach(card => {
        restoreCard(card);

        const genreMatch = cardMatchesGenre(card);

        if (!term) {
            card.style.display = genreMatch ? '' : 'none';
            if (genreMatch) matchCount++;
            return;
        }

        const titleEl = card.querySelector('.episode-title');
        const descEl = card.querySelector('.episode-description');
        const expandBtn = card.querySelector('.expand-btn');

        const originalTitle = titleEl.getAttribute('data-original');
        const fullDescText = (descEl.getAttribute('data-full') || '').replace(/<[^>]+>/g, ' ');

        const titleMatch = originalTitle.toLowerCase().includes(termLower);
        const descMatch = fullDescText.toLowerCase().includes(termLower);

        if (!(titleMatch || descMatch) || !genreMatch) {
            card.style.display = 'none';
            return;
        }

        card.style.display = '';
        matchCount++;

        if (titleMatch) {
            titleEl.innerHTML = escapeHtml(originalTitle).replace(
                new RegExp('(' + escapeRegex(term) + ')', 'gi'),
                '<mark>$1</mark>'
            );
        }

        if (descMatch) {
            const highlighted = highlightInHtml(descEl.getAttribute('data-full') || '', term);
            if (descEl.getAttribute('data-expanded') !== 'true') {
                descEl.setAttribute('data-search-expanded', 'true');
                descEl.setAttribute('data-expanded', 'true');
                if (expandBtn) expandBtn.classList.add('expand-btn--open');
            }
            descEl.innerHTML = highlighted;
        } else {
            const truncated = descEl.getAttribute('data-truncated') || '';
            if (truncated.toLowerCase().includes(termLower)) {
                descEl.innerHTML = escapeHtml(truncated).replace(
                    new RegExp('(' + escapeRegex(term) + ')', 'gi'),
                    '<mark>$1</mark>'
                );
            }
        }

        const badgeContainer = document.createElement('div');
        badgeContainer.className = 'match-badges';
        if (titleMatch) {
            const b = document.createElement('span');
            b.className = 'match-badge match-badge--title';
            b.textContent = 'Osuma otsikossa';
            badgeContainer.appendChild(b);
        }
        if (descMatch) {
            const b = document.createElement('span');
            b.className = 'match-badge match-badge--desc';
            b.textContent = 'Osuma kuvauksessa';
            badgeContainer.appendChild(b);
        }
        titleEl.after(badgeContainer);
    });

    if (!term && activeGenres.size === 0) {
        searchCount.textContent = '';
    } else if (!term) {
        searchCount.textContent = matchCount === 1 ? '1 jakso' : matchCount + ' jaksoa';
    } else {
        searchCount.textContent = matchCount === 0
            ? 'Hakusanalla ei löydy yhtään jaksoa'
            : matchCount === 1
                ? 'Hakusanalla löytyy 1 jakso'
                : 'Hakusanalla löytyy ' + matchCount + ' jaksoa';
    }
}

searchInput.addEventListener('input', updateVisibility);

const allChip = document.querySelector('.genre-chip[data-genre=""]');

document.querySelectorAll('.genre-chip').forEach(chip => {
    chip.addEventListener('click', () => {
        const genre = chip.dataset.genre;

        if (genre === '') {
            activeGenres.clear();
            document.querySelectorAll('.genre-chip').forEach(c => c.classList.remove('genre-chip--active'));
            allChip.classList.add('genre-chip--active');
        } else {
            if (activeGenres.has(genre)) {
                activeGenres.delete(genre);
                chip.classList.remove('genre-chip--active');
            } else {
                activeGenres.add(genre);
                chip.classList.add('genre-chip--active');
                allChip.classList.remove('genre-chip--active');
            }
            if (activeGenres.size === 0) {
                allChip.classList.add('genre-chip--active');
            }
        }

        updateVisibility();
    });
});
