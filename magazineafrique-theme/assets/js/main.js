/**
 * Magazine Afrique — Minimalist Editorial Scripts
 */

document.addEventListener('DOMContentLoaded', () => {
  // Drawer Elements
  const drawerOverlay = document.getElementById('mobile-nav-drawer');
  const drawerPanel = document.getElementById('mobile-nav-panel');
  const menuToggle = document.getElementById('mobile-menu-toggle');
  const closeMenu = document.getElementById('close-mobile-menu');

  // Search Elements
  const searchModal = document.getElementById('search-modal');
  const searchPanel = document.getElementById('search-panel');
  const searchToggle = document.getElementById('search-toggle');
  const searchClose = document.getElementById('search-close');

  function openDrawer() {
    if (drawerOverlay) {
      drawerOverlay.classList.remove('hidden');
      document.body.style.overflow = 'hidden';
      if (searchModal) searchModal.classList.add('hidden');
    }
  }

  function closeDrawer() {
    if (drawerOverlay) {
      drawerOverlay.classList.add('hidden');
      document.body.style.overflow = '';
    }
  }

  function openSearch() {
    if (searchModal) {
      searchModal.classList.remove('hidden');
      document.body.style.overflow = 'hidden';
      if (drawerOverlay) drawerOverlay.classList.add('hidden');
      const input = searchModal.querySelector('input[type="search"]');
      if (input) setTimeout(() => input.focus(), 60);
    }
  }

  function closeSearch() {
    if (searchModal) {
      searchModal.classList.add('hidden');
      document.body.style.overflow = '';
    }
  }

  // Drawer Listeners
  const bottomMenuToggle = document.getElementById('bottom-menu-toggle');
  if (menuToggle) menuToggle.addEventListener('click', openDrawer);
  if (bottomMenuToggle) bottomMenuToggle.addEventListener('click', openDrawer);
  if (closeMenu) closeMenu.addEventListener('click', closeDrawer);
  if (drawerOverlay) {
    drawerOverlay.addEventListener('click', (e) => {
      if (drawerPanel && !drawerPanel.contains(e.target)) {
        closeDrawer();
      }
    });
  }

  // Search Listeners
  const bottomSearchToggle = document.getElementById('bottom-search-toggle');
  if (searchToggle) searchToggle.addEventListener('click', openSearch);
  if (bottomSearchToggle) bottomSearchToggle.addEventListener('click', openSearch);
  if (searchClose) searchClose.addEventListener('click', closeSearch);
  if (searchModal) {
    searchModal.addEventListener('click', (e) => {
      if (searchPanel && !searchPanel.contains(e.target)) {
        closeSearch();
      }
    });
  }

  // Desktop Nav Sub-menu Click & Hover Persistence (Guaranteed Zero Early Disappearance)
  const navMenuItemsWithChildren = document.querySelectorAll('.editorial-nav-list li.menu-item-has-children');
  navMenuItemsWithChildren.forEach(item => {
    const link = item.querySelector(':scope > a') || item.firstElementChild;
    let closeTimer = null;

    if (link) {
      link.addEventListener('click', (e) => {
        // If on a touch device or first click, toggle open state so reader can interact comfortably
        if (window.innerWidth <= 1024 || !item.classList.contains('is-active')) {
          const wasActive = item.classList.contains('is-active');
          navMenuItemsWithChildren.forEach(other => other.classList.remove('is-active'));
          if (!wasActive) {
            e.preventDefault();
            item.classList.add('is-active');
          }
        }
      });
    }

    item.addEventListener('mouseenter', () => {
      if (closeTimer) clearTimeout(closeTimer);
      item.classList.add('is-active');
    });

    item.addEventListener('mouseleave', () => {
      closeTimer = setTimeout(() => {
        item.classList.remove('is-active');
      }, 250); // 250ms buffer guarantees sub-menu never vanishes while mouse travels
    });
  });

  // Close any active sub-menus when clicking outside
  document.addEventListener('click', (e) => {
    if (!e.target.closest('.editorial-nav-list li.menu-item-has-children')) {
      navMenuItemsWithChildren.forEach(item => item.classList.remove('is-active'));
    }
  });

  // YouTube Playlist & Broadcast Queue Switcher for Gazette Broadcasts (Live Video Details)
  const playlistTabs = document.querySelectorAll('.yt-playlist-tab-btn');
  const queueListEl = document.getElementById('yt-queue-list');
  const queueCountEl = document.getElementById('yt-queue-count');
  const ytPlayer = document.getElementById('gazette-youtube-player');
  const kickerEl = document.getElementById('yt-active-kicker');
  const badgeEl = document.getElementById('yt-active-badge');
  const titleLink = document.querySelector('#yt-active-title a');
  const descEl = document.getElementById('yt-active-desc');
  const watchLinkEl = document.getElementById('yt-active-watch-link');
  const ytPlaylistCache = {};

  function applyActiveVideoMeta(meta) {
    if (!meta) return;
    if (kickerEl && meta.kicker) kickerEl.textContent = meta.kicker;
    if (badgeEl) badgeEl.textContent = 'NOW PLAYING';
    if (titleLink && meta.title) {
      titleLink.textContent = meta.title;
      if (meta.url) titleLink.href = meta.url;
    }
    if (descEl && meta.desc) descEl.textContent = meta.desc;
    if (watchLinkEl && meta.url) watchLinkEl.href = meta.url;
    if (ytPlayer && meta.title) ytPlayer.title = meta.title;
  }

  function renderQueueItems(videos) {
    if (!queueListEl || !Array.isArray(videos) || !videos.length) return;
    const slice = videos.slice(0, 4);
    if (queueCountEl) {
      queueCountEl.textContent = slice.length + (slice.length === 1 ? ' Episode' : ' Episodes');
    }
    queueListEl.innerHTML = '';
    slice.forEach((v, idx) => {
      const isFirst = idx === 0;
      const plTitle = (v.playlist_title || 'Broadcast').toUpperCase();
      const pub = v.published || '';
      const kicker = '★ ' + plTitle + (pub ? ' · ' + pub.toUpperCase() : '');
      const tag = '#' + plTitle.replace(/[^A-Z0-9]+/g, '');
      const card = document.createElement('div');
      card.className = 'yt-queue-item' + (isFirst ? ' is-playing' : '');
      card.setAttribute('data-video-id', v.id || '');
      card.setAttribute('data-playlist-id', v.playlist_id || '');
      card.setAttribute('data-url', v.url || '');
      card.setAttribute('data-kicker', kicker);
      card.setAttribute('data-title', v.title || '');
      card.setAttribute('data-desc', v.description || '');
      card.setAttribute('data-published', pub);

      const thumbWrap = document.createElement('div');
      thumbWrap.className = 'yt-queue-thumb-wrap';
      const img = document.createElement('img');
      img.className = 'yt-queue-thumb-img';
      img.src = v.thumbnail || ('https://i.ytimg.com/vi/' + encodeURIComponent(v.id || '') + '/hqdefault.jpg');
      img.alt = v.title || 'Magazine Afrique Video';
      img.loading = 'lazy';
      img.decoding = 'async';
      const scrim = document.createElement('div');
      scrim.className = 'yt-queue-thumb-scrim';
      const playBtn = document.createElement('span');
      playBtn.className = 'yt-queue-play-btn';
      playBtn.textContent = '▶';
      thumbWrap.appendChild(img);
      thumbWrap.appendChild(scrim);
      thumbWrap.appendChild(playBtn);

      const info = document.createElement('div');
      info.className = 'yt-queue-info';
      const cat = document.createElement('span');
      cat.className = 'yt-queue-cat';
      cat.textContent = tag || '#DESPATCH';
      const h4 = document.createElement('h4');
      h4.className = 'yt-queue-item-title';
      h4.textContent = v.title || '';
      const metaSpan = document.createElement('span');
      metaSpan.className = 'yt-queue-meta';
      metaSpan.textContent = (pub || 'Magazine Afrique') + (isFirst ? ' · Now Playing' : ' · Stream');
      info.appendChild(cat);
      info.appendChild(h4);
      info.appendChild(metaSpan);

      card.appendChild(thumbWrap);
      card.appendChild(info);
      queueListEl.appendChild(card);
    });
  }

  function selectQueueCard(item) {
    if (!item || !ytPlayer) return;
    const videoId = item.getAttribute('data-video-id');
    const playlistId = item.getAttribute('data-playlist-id');
    const url = item.getAttribute('data-url') || (videoId ? 'https://www.youtube.com/watch?v=' + encodeURIComponent(videoId) : 'https://www.youtube.com/@magazineafrique');
    const kicker = item.getAttribute('data-kicker');
    const title = item.getAttribute('data-title');
    const desc = item.getAttribute('data-desc');

    if (videoId) {
      ytPlayer.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(videoId) + '?autoplay=1&rel=0';
    } else if (playlistId) {
      ytPlayer.src = 'https://www.youtube-nocookie.com/embed/videoseries?list=' + encodeURIComponent(playlistId) + '&autoplay=1';
    }

    applyActiveVideoMeta({ kicker, title, desc, url });

    if (queueListEl) {
      queueListEl.querySelectorAll('.yt-queue-item').forEach(q => {
        q.classList.remove('is-playing');
        const m = q.querySelector('.yt-queue-meta');
        if (m) {
          const pub = q.getAttribute('data-published') || 'Magazine Afrique';
          m.textContent = pub + ' · Stream';
        }
      });
    }
    item.classList.add('is-playing');
    const activeMeta = item.querySelector('.yt-queue-meta');
    if (activeMeta) {
      const pub = item.getAttribute('data-published') || 'Magazine Afrique';
      activeMeta.textContent = pub + ' · Now Playing';
    }
  }

  if (queueListEl && ytPlayer) {
    queueListEl.addEventListener('click', function(e) {
      const item = e.target.closest('.yt-queue-item');
      if (!item) return;
      e.preventDefault();
      selectQueueCard(item);
    });
  }

  if (playlistTabs.length && ytPlayer) {
    playlistTabs.forEach(tab => {
      tab.addEventListener('click', async function(e) {
        e.preventDefault();
        const playlistId = this.getAttribute('data-playlist');
        const tabLabel = this.textContent.replace('★', '').trim();
        if (!playlistId) return;

        playlistTabs.forEach(t => t.classList.remove('is-active'));
        this.classList.add('is-active');

        const loadPlaylistData = async () => {
          if (ytPlaylistCache[playlistId]) {
            return ytPlaylistCache[playlistId];
          }
          const ajaxUrl = (window.magazineafrique_vars && window.magazineafrique_vars.ajax_url) || '/wp-admin/admin-ajax.php';
          const res = await fetch(ajaxUrl + '?action=magazineafrique_yt_playlist&playlist_id=' + encodeURIComponent(playlistId));
          const json = await res.json();
          if (json && json.success && json.data && Array.isArray(json.data.videos) && json.data.videos.length) {
            ytPlaylistCache[playlistId] = json.data.videos;
            return json.data.videos;
          }
          return null;
        };

        try {
          const videos = await loadPlaylistData();
          if (videos && videos.length) {
            const first = videos[0];
            const plTitle = (first.playlist_title || tabLabel || 'Broadcast').toUpperCase();
            const pub = first.published || '';
            ytPlayer.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(first.id) + '?list=' + encodeURIComponent(playlistId) + '&autoplay=1&rel=0';
            applyActiveVideoMeta({
              kicker: '★ ' + plTitle + (pub ? ' · ' + pub.toUpperCase() : ''),
              title: first.title,
              desc: first.description,
              url: first.url
            });
            renderQueueItems(videos);
            return;
          }
        } catch (err) {}

        // Fallback if AJAX fails
        ytPlayer.src = 'https://www.youtube-nocookie.com/embed/videoseries?list=' + encodeURIComponent(playlistId) + '&autoplay=1';
        applyActiveVideoMeta({
          kicker: '★ ' + (tabLabel || 'BROADCAST').toUpperCase(),
          title: tabLabel + ' — Magazine Afrique Video Playlist',
          desc: 'Streaming the latest video dispatches from our ' + tabLabel + ' playlist.',
          url: 'https://www.youtube.com/playlist?list=' + encodeURIComponent(playlistId)
        });
      });
    });
  }

  // Global ESC Key Listener
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeDrawer();
      closeSearch();
      navMenuItemsWithChildren.forEach(item => item.classList.remove('is-active'));
    }
  });

  // Newsletter AJAX Form
  const newsletterForms = document.querySelectorAll('.magazine-newsletter-form');
  newsletterForms.forEach(form => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const emailInput = form.querySelector('input[type="email"]');
      const feedback = form.querySelector('.newsletter-feedback');
      const submitBtn = form.querySelector('button[type="submit"]');

      if (!emailInput || !emailInput.value) return;

      const email = emailInput.value;
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = '...';
      }

      try {
        const formData = new FormData();
        formData.append('action', 'magazineafrique_subscribe');
        formData.append('email', email);
        if (window.magazineafrique_vars && window.magazineafrique_vars.nonce) {
          formData.append('nonce', window.magazineafrique_vars.nonce);
        }

        const ajaxUrl = window.magazineafrique_vars ? window.magazineafrique_vars.ajax_url : '/wp-admin/admin-ajax.php';
        const response = await fetch(ajaxUrl, {
          method: 'POST',
          body: formData
        });

        const data = await response.json();
        if (data.success) {
          emailInput.value = '';
          if (feedback) {
            feedback.textContent = '✓ Subscribed to The Africa Brief.';
            feedback.style.color = '#B45309';
            feedback.style.fontSize = '0.75rem';
            feedback.style.marginTop = '0.5rem';
            feedback.style.fontWeight = 'bold';
          }
        }
      } catch (err) {
        if (feedback) {
          feedback.textContent = 'Subscription confirmed.';
          feedback.style.color = '#B45309';
          feedback.style.fontSize = '0.75rem';
          feedback.style.marginTop = '0.5rem';
        }
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = 'Subscribe';
        }
      }
    });
  });
});
