<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="robots" content="index, follow">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Kuomat Pelaa on rento suomalainen videopelipodcast. Harri ja Jere keskustelevat peleistä, joita he tykkäävät pelata. Kuuntele uusimmat jaksot täältä.">
    <meta name="keywords" content="Kuomat Pelaa, videopelipodcast, suomalainen podcast, pelipodcast, PlayStation, PC, Switch, Steam Deck">
    <meta name="author" content="Kuomat Pelaa Podcast">
    <meta property="og:title" content="Kuomat Pelaa - Suomalainen videopelipodcast">
    <meta property="og:description" content="Harri ja Jere keskustelevat peleistä, joita he tykkäävät pelata. Kuuntele uusimmat jaksot Kuomat Pelaa -podcastissa.">
    <meta property="og:image" content="https://www.kuomatpelaa.com/logo.jpg">
    <meta property="og:url" content="https://www.kuomatpelaa.com/">
    <meta property="og:site_name" content="Kuomat Pelaa Podcast">
    <meta property="og:locale" content="fi_FI">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Kuomat Pelaa - Podcast">
    <meta name="twitter:description" content="Suomalainen pelipodcast – Harri ja Jere pelaavat ja keskustelevat.">
    <meta name="twitter:image" content="https://www.kuomatpelaa.com/logo.jpg">
    <link rel="canonical" href="https://www.kuomatpelaa.com/">
    <link rel="alternate" type="application/rss+xml" title="Kuomat Pelaa Podcast RSS" href="https://anchor.fm/s/e698ed4c/podcast/rss">
    <title>Kuomat Pelaa - Podcast</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="stylesheet" href="styles.css?v=<?php echo filemtime('styles.css'); ?>">
    <script defer src="https://cloud.umami.is/script.js" data-website-id="9d33c68b-825b-4f14-835b-c53e631c5cd6"></script>
    <script type="application/ld+json">
    {
    "@context": "https://schema.org",
    "@type": "PodcastSeries",
    "name": "Kuomat Pelaa",
    "description": "Kuomat Pelaa on rento suomalainen videopelipodcast. Harri ja Jere keskustelevat peleistä, joita he tykkäävät pelata.",
    "url": "https://www.kuomatpelaa.com/",
    "image": "https://www.kuomatpelaa.com/logo.jpg",
    "author": {
        "@type": "Person",
        "name": ["Harri Lappalainen", "Jere Karppinen"]
    },
    "sameAs": [
        "https://www.instagram.com/kuomatpelaa/",
        "https://open.spotify.com/show/yourSpotifyShowID",
        "https://podcasts.apple.com/fi/podcast/kuomat-pelaa/idYOURAPPLEID"
        ]
    }
    </script>
</head>
<body>
    <?php
    // RSS reader functions
    $rss_url = "https://anchor.fm/s/e698ed4c/podcast/rss";

    function get_episodes($rss_url) {
        $xml = simplexml_load_file($rss_url);
        
        if ($xml === false) {
            return [];
        }
        
        $items = $xml->channel->item;
        $total_episodes = count($items);
        $episodes = [];
        
        $i = 0;
        foreach ($items as $item) {
            $episode_number = $total_episodes - $i;
            $episode = Episode::from_rss_item($item, $episode_number);
            $episodes[] = $episode;
            $i++;
        }
        
        return $episodes;
    }

    class Episode {
        public $episode_number;
        public $title;
        public $description;
        public $pub_date;
        public $link;
        public $guid;
        
        public static function from_rss_item($item, $episode_number) {
            $episode = new self();
            $episode->episode_number = $episode_number;
            $episode->title = (string)$item->title;
            $episode->description = (string)$item->description;
            $episode->pub_date = (string)$item->pubDate;
            $episode->link = (string)$item->link;
            $episode->guid = (string)$item->guid;

            // iTunes-namespace kesto
            $itunes = $item->children('http://www.itunes.com/dtds/podcast-1.0.dtd');
            $episode->duration = isset($itunes->duration) ? (string)$itunes->duration : null;

            return $episode;
        }
    }

    function formatDate($dateString) {
        return date('j.n.Y', strtotime($dateString));
    }

    function getTruncatedDescription($description, $limit = 150) {
        // Strip HTML tags to get plain text
        $textContent = strip_tags($description);
        
        return strlen($textContent) > $limit 
            ? substr($textContent, 0, $limit) . '...'
            : $textContent;
    }

    function formatDuration($duration) {
        if (!$duration) return null;
        // Kesto voi olla "HH:MM:SS", "MM:SS" tai pelkkä sekuntimäärä
        if (is_numeric($duration)) {
            $h = floor($duration / 3600);
            $m = floor(($duration % 3600) / 60);
            return $h > 0 ? "{$h}t {$m}min" : "{$m}min";
        }
        $parts = explode(':', $duration);
        if (count($parts) === 3) {
            $h = (int)$parts[0];
            $m = (int)$parts[1];
            return $h > 0 ? "{$h}t {$m}min" : "{$m}min";
        }
        if (count($parts) === 2) {
            return ((int)$parts[0]) . "min";
        }
        return $duration;
    }

    $apple_podcast_id = "1896840479";
    $apple_show_url = "https://podcasts.apple.com/fi/podcast/kuomat-pelaa/id{$apple_podcast_id}";

    function get_apple_episode_links($apple_podcast_id) {
        $url = "https://itunes.apple.com/lookup?id={$apple_podcast_id}&entity=podcastEpisode&limit=300&country=us";
        $context = stream_context_create(['http' => ['timeout' => 5]]);
        $json = @file_get_contents($url, false, $context);
        if ($json === false) return [];
        $data = json_decode($json, true);
        if (!$data || !isset($data['results'])) return [];
        $links = [];
        foreach ($data['results'] as $result) {
            if (isset($result['wrapperType']) && $result['wrapperType'] === 'podcastEpisode') {
                $links[strtolower(trim($result['trackName']))] = $result['trackViewUrl'];
            }
        }
        return $links;
    }

    // Fetch episodes
    $episodes = get_episodes($rss_url);
    $apple_links = get_apple_episode_links($apple_podcast_id);
    $loading = false;

    // Load game/genre data
    $episodes_data = [];
    $episodes_data_file = __DIR__ . '/episodes_data.json';
    if (file_exists($episodes_data_file)) {
        $episodes_data = json_decode(file_get_contents($episodes_data_file), true) ?? [];
    }
    $all_genres = [];
    foreach ($episodes_data as $ep) {
        foreach ($ep['games'] as $game) {
            foreach ($game['genres'] as $genre) {
                $all_genres[$genre] = true;
            }
        }
    }
    ksort($all_genres);
    $all_genres = array_keys($all_genres);
    ?>

    <script>
        function toggleDescription(guid) {
            const description = document.getElementById('desc-' + guid);
            const button = document.getElementById('btn-' + guid);
            const isExpanded = description.getAttribute('data-expanded') === 'true';

            if (isExpanded) {
                description.textContent = description.getAttribute('data-truncated');
                description.setAttribute('data-expanded', 'false');
                button.classList.remove('expand-btn--open');
                button.setAttribute('aria-label', 'Näytä loput');
            } else {
                description.innerHTML = description.getAttribute('data-full');
                description.setAttribute('data-expanded', 'true');
                button.classList.add('expand-btn--open');
                button.setAttribute('aria-label', 'Näytä vähemmän');
            }
        }
    </script>

    <div>
        <header>
            <div class="container">
                <div class="header-content">
                    <div class="logo">
                        <img src="logo.jpg" alt="Logo" />
                    </div>
                    <p class="slogan">Rento pelipodcast, jossa Kuomat juttelevat peleistä, joita he tykkäävät pelata</p>
                </div>
            </div>
        </header>

        <section class="hosts-section">
            <div class="container">
                <h2 class="section-title">Kuomat</h2>
                <div class="hosts-container">
                    <div class="host-card">
                        <img src="harri.jpeg" alt="Host 1" class="host-image" />
                        <h3 class="host-name">Harri Lappalainen</h3>
                        <p class="host-bio">Harri on lupsakka savolainen, joka nautiskelee erityisesti vuoropohjaisista roolipeleistä, taistelupeleistä ja roguelikeistä. Kaikenlainen retro toimii myös, ja Harrilta löytyykin useampi vanhempi pelikonsoli joiden antia hän saattaa välillä esitellä. Hän pelaa Nintendo Switchillä, PS5:lla ja nuhapumppu PC:llä.</p>
                    </div>
                    <div class="host-card">
                        <img src="jere.jpeg" alt="Host 2" class="host-image" />
                        <h3 class="host-name">Jere Karppinen</h3>
                        <p class="host-bio">Jere on vitsiä murjova pohjoiskarjalainen, joka aloitti seikkailupelien koluamisen jo hyvin nuorella iällä ja on edelleen sillä tiellä. Hän on valmis kuitenkin kokeilemaan monenlaisia pelejä ja saattaa joskus yllättää sillä, mitä jaksoon tuo! Jere käyttää pelaamiseen PC:tä, PS5 ja Steam Deckiä.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="socials-section">
            <div class="container">
                <h2 class="section-title">Somet</h2>
                <div class="socials-container">
                    <a href="https://www.instagram.com/kuomatpelaa/"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="social-link social-link--instagram">
                        <svg class="social-icon" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                        </svg>
                        <span>Instagram</span>
                    </a>
                    <a href="https://www.threads.com/@kuomatpelaa"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="social-link social-link--threads">
                        <svg class="social-icon" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12.186 24h-.007c-3.581-.024-6.334-1.205-8.184-3.509C2.35 18.44 1.5 15.586 1.472 12.01v-.017c.03-3.579.879-6.43 2.525-8.482C5.845 1.205 8.6.024 12.18 0h.014c2.746.02 5.043.725 6.826 2.098 1.677 1.29 2.858 3.13 3.509 5.467l-2.04.569c-1.104-3.96-3.898-5.984-8.304-6.015-2.91.022-5.11.936-6.54 2.717C4.307 6.504 3.616 8.914 3.589 12c.027 3.086.718 5.496 2.057 7.164 1.43 1.783 3.631 2.698 6.54 2.717 2.623-.02 4.358-.631 5.689-2.046 1.473-1.564 1.lusoire-3.468 1.822-5.835.096-.75.144-1.555.144-2.417 0-.32-.01-.631-.027-.937h-7.687v-2.05h9.703c.056.527.084 1.08.084 1.66v.001c0 1.002-.063 1.97-.185 2.898-.454 3.378-1.761 5.953-3.872 7.648-1.733 1.415-3.96 2.134-6.638 2.155l-.013.002zm4.665-12.485c-.31-2.04-1.163-3.632-2.537-4.73-1.207-.96-2.74-1.449-4.563-1.449-.17 0-.341.004-.513.013-1.816.1-3.298.78-4.407 2.02-1.09 1.218-1.663 2.878-1.703 4.936.04 2.059.613 3.719 1.703 4.937 1.109 1.239 2.59 1.919 4.407 2.02.172.009.343.013.513.013 1.823 0 3.356-.489 4.563-1.449 1.374-1.098 2.227-2.69 2.537-4.73v-.581z"/>
                        </svg>
                        <span>Threads</span>
                    </a>
                    <a href="https://www.youtube.com/@KuomatPelaa"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="social-link social-link--youtube">
                        <svg class="social-icon" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
                        </svg>
                        <span>YouTube</span>
                    </a>
                </div>
            </div>
        </section>

        <div class="search-container">
            <div class="container">
                <form class="search-form" action="#" method="get">
                    <input
                        type="text"
                        class="search-input"
                        placeholder="Hae jaksoja hakusanalla"
                        aria-label="Search podcasts"
                        name="q"
                    />
                </form>
                <p id="search-count" class="search-count" aria-live="polite"></p>
            </div>
        </div>

        <section class="episodes-section">
            <div class="container">
                <div class="section-title-row">
                    <h2 class="section-title">Jaksot</h2>
                    <button type="button" class="rss-link" onclick="copyRssUrl('<?php echo htmlspecialchars($rss_url); ?>', this)">
                        <svg viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg"><path d="M6.18 15.64a2.18 2.18 0 0 1 2.18 2.18C8.36 19.01 7.38 20 6.18 20C4.98 20 4 19.01 4 17.82a2.18 2.18 0 0 1 2.18-2.18M4 4.44A15.56 15.56 0 0 1 19.56 20h-2.83A12.73 12.73 0 0 0 4 7.27V4.44m0 5.66a9.9 9.9 0 0 1 9.9 9.9h-2.83A7.07 7.07 0 0 0 4 12.93V10.1z"/></svg>
                        RSS-syöte
                    </button>
                    <div id="rss-toast" class="rss-toast" aria-live="polite"></div>
                </div>
                <?php if (!empty($all_genres)): ?>
                <div class="genre-filters">
                    <button class="genre-chip genre-chip--active" data-genre="">Kaikki</button>
                    <?php foreach ($all_genres as $genre): ?>
                        <button class="genre-chip" data-genre="<?php echo htmlspecialchars($genre); ?>">
                            <?php echo htmlspecialchars($genre); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php if ($loading): ?>
                    <div class='loading-container'>
                        <div class="spinner"></div>
                    </div>
                <?php else: ?>
                    <div class="episodes-container">
                        <?php foreach ($episodes as $episode): ?>
                            <?php
                                $truncatedDesc = strip_tags($episode->description);
                                $needsToggle = strlen($truncatedDesc) > 150;
                                $ep_data = $episodes_data[$episode->guid] ?? null;
                                $ep_genres = [];
                                if ($ep_data) {
                                    foreach ($ep_data['games'] as $game) {
                                        foreach ($game['genres'] as $genre) {
                                            $ep_genres[] = $genre;
                                        }
                                    }
                                    $ep_genres = array_unique($ep_genres);
                                }
                            ?>
                            <div class="episode-card" data-genres="<?php echo htmlspecialchars(implode(',', $ep_genres)); ?>">
                                <div class="episode-header">
                                    <span class="episode-number"><?php echo htmlspecialchars($episode->episode_number); ?>.</span>
                                    <h3 class="episode-title"><?php echo htmlspecialchars($episode->title); ?></h3>
                                </div>
                                <div class="episode-meta">
                                    <div class="episode-meta-tags">
                                        <?php foreach ($ep_genres as $genre): ?>
                                            <span class="game-genre-tag"><?php echo htmlspecialchars($genre); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                    <span class="episode-meta-date"><?php echo formatDate($episode->pub_date); ?></span>
                                    <span class="episode-meta-duration"><?php echo $episode->duration ? formatDuration($episode->duration) : ''; ?></span>
                                </div>
                                <div 
                                    class="episode-description" 
                                    id="desc-<?php echo htmlspecialchars($episode->guid); ?>"
                                    data-expanded="false"
                                    data-truncated="<?php echo htmlspecialchars($truncatedDesc); ?>"
                                    data-full="<?php echo htmlspecialchars($episode->description); ?>"
                                >
                                    <?php echo htmlspecialchars($truncatedDesc); ?>
                                </div>
                                <?php if ($needsToggle): ?>
                                    <button
                                        class="expand-btn"
                                        id="btn-<?php echo htmlspecialchars($episode->guid); ?>"
                                        onclick="toggleDescription('<?php echo htmlspecialchars($episode->guid); ?>')"
                                        aria-label="Näytä loput"
                                    >
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                                    </button>
                                <?php endif; ?>
                                <div class="episode-actions">
                                    <a
                                        href="<?php echo htmlspecialchars($episode->link); ?>"
                                        class="episode-button episode-button--spotify"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <svg viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg"><path d="M12 0C5.4 0 0 5.4 0 12s5.4 12 12 12 12-5.4 12-12S18.66 0 12 0zm5.521 17.34c-.24.359-.66.48-1.021.24-2.82-1.74-6.36-2.101-10.561-1.141-.418.122-.779-.179-.899-.539-.12-.421.18-.78.54-.9 4.56-1.021 8.52-.6 11.64 1.32.42.18.479.659.301 1.02zm1.44-3.3c-.301.42-.841.6-1.262.3-3.239-1.98-8.159-2.58-11.939-1.38-.479.12-1.02-.12-1.14-.6-.12-.48.12-1.021.6-1.141C9.6 9.9 15 10.561 18.72 12.84c.361.181.54.78.241 1.2zm.12-3.36C15.24 8.4 8.82 8.16 5.16 9.301c-.6.179-1.2-.181-1.38-.721-.18-.601.18-1.2.72-1.381 4.26-1.26 11.28-1.02 15.721 1.621.539.3.719 1.02.419 1.56-.299.421-1.02.599-1.559.3z"/></svg>
                                        Spotify
                                    </a>
                                    <?php
                                        $apple_key = strtolower(trim($episode->title));
                                        $apple_url = isset($apple_links[$apple_key]) ? $apple_links[$apple_key] : $apple_show_url;
                                    ?>
                                    <a
                                        href="<?php echo htmlspecialchars($apple_url); ?>"
                                        class="episode-button episode-button--apple"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <svg viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg"><path d="M12.003 0C5.376 0 0 5.376 0 12.003 0 18.627 5.376 24 12.003 24 18.627 24 24 18.627 24 12.003 24 5.376 18.627 0 12.003 0zm-.001 4.153a7.849 7.849 0 110 15.698 7.849 7.849 0 010-15.698zm0 1.62a6.23 6.23 0 100 12.46 6.23 6.23 0 000-12.46zm.042 2.125c1.084 0 2.042.427 2.75 1.118a3.84 3.84 0 011.118 2.75c0 1.498-.846 2.8-2.087 3.47v1.463a.75.75 0 01-1.5 0v-1.463A3.854 3.854 0 018.238 11.766a3.84 3.84 0 011.118-2.75 3.84 3.84 0 012.688-1.118zm0 1.5a2.354 2.354 0 100 4.708 2.354 2.354 0 000-4.708z"/></svg>
                                        Apple Podcasts
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <footer>
            <div class="container">
                <div class="social-links">
                    kuomatpelaa at gmail dot com
                </div>
                <p>&copy; 2025 Kuomat Pelaa Podcast. All Rights Reserved.</p>
                <p><a href="/tietosuojaseloste.html">Tietosuojaseloste</a></p>
            </div>
        </footer>
    </div>
    <script src="script.js?v=<?php echo filemtime('script.js'); ?>"></script> 
</body>
</html>
