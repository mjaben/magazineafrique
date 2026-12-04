/**
 * Magazine Afrique — PWA Installer, Push Alerts Engine & Splashscreen
 * - Uses exact site favicon for installation
 * - Push Notification Alert Banner (shows again after 7 days if dismissed)
 * - Floating Bell Button (active when unsubscribed)
 * - Interactive PWA Install Pop-up Guide Modal (iOS Safari & Android Chrome)
 * - High-speed Splashscreen / Preloader Dismissal
 * - Safe Area Mobile Nav & Zero-Overflow Layout
 *
 * @package MagazineAfrique
 */

(() => {
  'use strict';

  const currentVersion = (window.magazineafrique_vars && window.magazineafrique_vars.version) || '1.9.12';
  const pwaVars = window.magafrique_pwa_vars || {};
  const swBaseUrl = pwaVars.sw_url || '/sw.js';
  const vapidPublicKey = pwaVars.vapid_public_key || '';
  let deferredPrompt = null;
  let swRegistration = null;

  function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
      outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
  }

  function detectPushPlatform() {
    const ua = window.navigator.userAgent || '';
    const lower = ua.toLowerCase();
    let platform = 'desktop';
    if (/iphone|ipad|ipod/.test(lower) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)) {
      platform = 'ios';
    } else if (/android/.test(lower)) {
      platform = 'android';
    }

    let browser = 'Browser';
    if (/edg\//i.test(ua)) browser = 'Edge';
    else if (/samsungbrowser/i.test(ua)) browser = 'Samsung Internet';
    else if (/firefox|fxios/i.test(ua)) browser = 'Firefox';
    else if (/crios|chrome/i.test(ua)) browser = 'Chrome';
    else if (/safari/i.test(ua)) browser = 'Safari';

    return { platform, browser };
  }

  async function syncPushSubscriptionWithServer(reg) {
    if (!reg || !('pushManager' in reg) || !vapidPublicKey) {
      return false;
    }

    try {
      let subscription = await reg.pushManager.getSubscription();
      if (!subscription) {
        subscription = await reg.pushManager.subscribe({
          userVisibleOnly: true,
          applicationServerKey: urlBase64ToUint8Array(vapidPublicKey)
        });
      }

      if (!subscription) return false;

      const subJson = subscription.toJSON ? subscription.toJSON() : null;
      if (!subJson || !subJson.endpoint || !subJson.keys || !subJson.keys.p256dh || !subJson.keys.auth) {
        return false;
      }

      const info = detectPushPlatform();
      const ajaxUrl = pwaVars.ajax_url || (window.magazineafrique_vars && window.magazineafrique_vars.ajax_url) || '/wp-admin/admin-ajax.php';
      const fd = new FormData();
      fd.append('action', 'magafrique_push_subscribe');
      fd.append('nonce', pwaVars.nonce || '');
      fd.append('endpoint', subJson.endpoint);
      fd.append('p256dh', subJson.keys.p256dh);
      fd.append('auth', subJson.keys.auth);
      fd.append('platform', info.platform);
      fd.append('browser', info.browser);
      fd.append('is_pwa', isStandaloneApp() ? '1' : '0');

      const res = await fetch(ajaxUrl, { method: 'POST', body: fd });
      const data = await res.json();
      return !!(data && data.success);
    } catch (e) {
      return false;
    }
  }

  // =========================================================================
  // 1. Splashscreen / Preloader Dismissal
  // =========================================================================
  function dismissSplashscreen() {
    const splash = document.getElementById('magafrique-splashscreen');
    if (!splash) return;

    splash.classList.add('fade-out');
    setTimeout(() => {
      splash.style.display = 'none';
    }, 400);
  }

  // Dismiss on window load, with guaranteed 850ms fallback
  window.addEventListener('load', dismissSplashscreen);
  setTimeout(dismissSplashscreen, 850);

  // =========================================================================
  // 2. Service Worker Registration & Cache Handshake (Root Scope /)
  // =========================================================================
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register(swBaseUrl + '?v=' + encodeURIComponent(currentVersion), { scope: '/' })
        .then((reg) => {
          swRegistration = reg;

          // Silently sync PushManager subscription if permission is already granted
          if ('Notification' in window && Notification.permission === 'granted') {
            syncPushSubscriptionWithServer(reg);
          }

          if (reg.waiting && !sessionStorage.getItem('magafrique_update_toast_dismissed')) {
            showUpdateToast();
          }

          reg.addEventListener('updatefound', () => {
            const installing = reg.installing;
            if (!installing) return;
            installing.addEventListener('statechange', () => {
              if (installing.state === 'installed' && navigator.serviceWorker.controller) {
                if (!sessionStorage.getItem('magafrique_update_toast_dismissed')) {
                  showUpdateToast();
                }
              }
            });
          });

          reg.update().catch(() => {});
        })
        .catch(() => {});
    });
  }

  // =========================================================================
  // Global Cache Purge & Hard Reload Function
  // Accessible from footer links, mobile drawer, and update toast
  // =========================================================================
  window.magazineafriquePurgeCacheAndReload = async function () {
    if ('caches' in window) {
      try {
        const keys = await caches.keys();
        await Promise.all(keys.map(k => caches.delete(k)));
      } catch (e) {}
    }

    if ('serviceWorker' in navigator) {
      try {
        const regs = await navigator.serviceWorker.getRegistrations();
        for (const reg of regs) {
          if (reg.waiting) reg.waiting.postMessage({ action: 'skipWaiting' });
          if (reg.active) reg.active.postMessage({ action: 'clearCache' });
        }
      } catch (e) {}
    }

    sessionStorage.removeItem('magafrique_update_toast_dismissed');
    try {
      localStorage.removeItem('magafrique_welcome_dismissed_at');
    } catch (e) {}

    const targetUrl = new URL(window.location.href);
    targetUrl.searchParams.set('v_reload', Date.now());
    window.location.replace(targetUrl.toString());
  };

  // Update Toast Controls
  const updateToast = document.getElementById('magafrique-update-toast');
  const reloadBtn = document.getElementById('toast-reload-btn');
  const dismissToastBtn = document.getElementById('toast-dismiss-btn');

  function showUpdateToast() {
    if (updateToast) updateToast.classList.add('visible');
  }

  if (dismissToastBtn) {
    dismissToastBtn.addEventListener('click', () => {
      if (updateToast) updateToast.classList.remove('visible');
      sessionStorage.setItem('magafrique_update_toast_dismissed', 'true');
    });
  }

  if (reloadBtn) {
    reloadBtn.addEventListener('click', async () => {
      reloadBtn.disabled = true;
      reloadBtn.innerHTML = 'Updating...';
      await window.magazineafriquePurgeCacheAndReload();
    });
  }

  // =========================================================================
  // 3. Push Notification Engine (7-Day Dismissal Rule + Floating Bell)
  // =========================================================================
  const pushBanner = document.getElementById('magafrique-push-banner');
  const pushAllowBtn = document.getElementById('push-allow-btn');
  const pushDismissBtn = document.getElementById('push-dismiss-btn');
  const floatingBell = document.getElementById('magafrique-floating-bell');

  const SEVEN_DAYS_MS = 7 * 24 * 60 * 60 * 1000;

  function initPushNotificationAlert() {
    if (!('Notification' in window)) {
      return; // Browser doesn't support web notifications
    }

    // If already granted, hide both banner and floating bell
    if (Notification.permission === 'granted') {
      if (floatingBell) floatingBell.classList.add('hidden');
      if (pushBanner) pushBanner.classList.add('hidden');
      return;
    }

    // If permission is not granted, display the floating bell
    if (floatingBell) {
      floatingBell.classList.remove('hidden');
    }

    // Check 7-day dismissal window
    const lastDismissed = localStorage.getItem('magafrique_push_dismissed_time');
    const now = Date.now();

    if (lastDismissed && (now - parseInt(lastDismissed, 10)) < SEVEN_DAYS_MS) {
      // Still within 7-day silent period
      return;
    }

    // Display push alert banner ONLY after meaningful scroll engagement (or 16s post-load idle)
    // Never overlaps Welcome Modal or Cookie Consent banner and never hijacks initial LCP/Speed Index
    let pushBannerShown = false;
    function revealPushBanner() {
      if (pushBannerShown) return;
      const welcomeEl = document.getElementById('magafrique-welcome-modal');
      const cookieEl = document.getElementById('magazineafrique-cookie-banner');
      if (welcomeEl && !welcomeEl.classList.contains('hidden')) return;
      if (cookieEl && cookieEl.classList.contains('is-visible')) return;
      if (pushBanner && Notification.permission !== 'granted') {
        pushBannerShown = true;
        window.removeEventListener('scroll', onPushScroll);
        pushBanner.classList.remove('hidden');
      }
    }
    function onPushScroll() {
      if ((window.scrollY || window.pageYOffset || 0) >= 320) {
        setTimeout(revealPushBanner, 500);
      }
    }
    window.addEventListener('scroll', onPushScroll, { passive: true });
    window.addEventListener('load', () => {
      setTimeout(revealPushBanner, 16000);
    }, { once: true });
  }

  // Handle Push Permission Request & Register Real PushManager Endpoint (iOS & Android)
  async function requestPushPermission() {
    // On iOS Safari outside installed Home Screen PWA, Apple requires installing MGA first
    if (isIosDevice() && !isStandaloneApp() && !('Notification' in window)) {
      if (pushBanner) pushBanner.classList.add('hidden');
      if (typeof window.magazineafriqueOpenInstallGuide === 'function') {
        window.magazineafriqueOpenInstallGuide();
      }
      return;
    }

    if (!('Notification' in window)) {
      alert('This device/browser does not support web notifications. On iOS, add MGA to your Home Screen first.');
      return;
    }

    try {
      const permission = await Notification.requestPermission();
      if (permission === 'granted') {
        if (pushBanner) pushBanner.classList.add('hidden');
        if (floatingBell) floatingBell.classList.add('hidden');
        localStorage.removeItem('magafrique_push_dismissed_time');

        // Ensure Service Worker is ready and register PushManager subscription with WP server
        if ('serviceWorker' in navigator) {
          const reg = swRegistration || await navigator.serviceWorker.ready;
          if (reg) {
            await syncPushSubscriptionWithServer(reg);
          }
        }

        if (typeof showToast === 'function') {
          showToast('✓ MGA Breaking News alerts activated!');
        }
      } else {
        if (pushBanner) pushBanner.classList.add('hidden');
        localStorage.setItem('magafrique_push_dismissed_time', Date.now().toString());
      }
    } catch (e) {
      if (pushBanner) pushBanner.classList.add('hidden');
    }
  }

  if (pushAllowBtn) {
    pushAllowBtn.addEventListener('click', requestPushPermission);
  }

  if (pushDismissBtn) {
    pushDismissBtn.addEventListener('click', () => {
      if (pushBanner) pushBanner.classList.add('hidden');
      // Record dismissal timestamp for 7-day cooldown
      localStorage.setItem('magafrique_push_dismissed_time', Date.now().toString());
    });
  }

  if (floatingBell) {
    floatingBell.addEventListener('click', () => {
      // Clicking floating bell triggers permission request or opens banner
      if (pushBanner && pushBanner.classList.contains('hidden')) {
        pushBanner.classList.remove('hidden');
      } else {
        requestPushPermission();
      }
    });
  }

  // =========================================================================
  // 4. Interactive PWA Install Pop-up Guide Modal
  // =========================================================================
  const installModal = document.getElementById('magafrique-pwa-install-modal');
  const modalCloseBtn = document.getElementById('pwa-modal-close-btn');
  const nativeInstallBtn = document.getElementById('pwa-native-install-btn');
  const iosGuideSection = document.getElementById('pwa-guide-ios');
  const androidGuideSection = document.getElementById('pwa-guide-android');

  const isIosDevice = () => {
    const ua = window.navigator.userAgent.toLowerCase();
    return /iphone|ipad|ipod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  };

  const isStandaloneApp = () => {
    return (
      ('standalone' in window.navigator && window.navigator.standalone === true) ||
      window.matchMedia('(display-mode: standalone)').matches ||
      window.matchMedia('(display-mode: fullscreen)').matches ||
      window.matchMedia('(display-mode: minimal-ui)').matches ||
      (typeof document.referrer === 'string' && document.referrer.indexOf('android-app://') === 0)
    );
  };

  // Capture beforeinstallprompt (Android / Chrome / Edge)
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
  });

  // Track successful PWA installation
  window.addEventListener('appinstalled', () => {
    deferredPrompt = null;
    try {
      localStorage.setItem('magafrique_pwa_installed', '1');
    } catch (e) {}
    const welcomeInstallBtn = document.getElementById('welcome-install-pwa-btn');
    if (welcomeInstallBtn) {
      welcomeInstallBtn.textContent = '✓ Installed';
      welcomeInstallBtn.disabled = true;
      welcomeInstallBtn.classList.add('is-done');
    }
  });

  // =========================================================================
  // 5. First-Time Viewer Welcome Modal (Install PWA + Turn On Location)
  //    - Greets first-time viewers & after cache is cleared
  //    - Reappears after 7 days if dismissed
  //    - NEVER renders inside an installed PWA app
  // =========================================================================
  function initFirstTimeWelcomeModal() {
    const welcomeModal = document.getElementById('magafrique-welcome-modal');
    if (!welcomeModal) return;

    // Never show inside an installed PWA app
    if (isStandaloneApp()) {
      welcomeModal.classList.add('hidden');
      return;
    }

    const WELCOME_DISMISS_KEY = 'magafrique_welcome_dismissed_at';
    let lastDismissed = null;
    try {
      lastDismissed = localStorage.getItem(WELCOME_DISMISS_KEY);
    } catch (e) {}

    // Respect 7-day cooldown after dismissal
    if (lastDismissed && (Date.now() - parseInt(lastDismissed, 10)) < SEVEN_DAYS_MS) {
      return;
    }

    const closeBtn = document.getElementById('welcome-close-btn');
    const dismissBtn = document.getElementById('welcome-dismiss-btn');
    const installBtn = document.getElementById('welcome-install-pwa-btn');
    const pwaTip = document.getElementById('welcome-pwa-inline-tip');
    const locBtn = document.getElementById('welcome-enable-location-btn');
    const locStatus = document.getElementById('welcome-location-status');

    function dismissWelcomeModal() {
      welcomeModal.classList.add('hidden');
      document.body.classList.remove('magafrique-welcome-open');
      try {
        localStorage.setItem(WELCOME_DISMISS_KEY, Date.now().toString());
      } catch (e) {}
    }

    function markLocationDone(label) {
      if (locBtn) {
        locBtn.textContent = '✓ Active';
        locBtn.disabled = true;
        locBtn.classList.add('is-done');
      }
      if (locStatus && label) {
        locStatus.textContent = label;
        locStatus.classList.remove('hidden');
      }
    }

    // Check existing geolocation permission if browser supports Permissions API
    if (navigator.permissions && typeof navigator.permissions.query === 'function') {
      navigator.permissions.query({ name: 'geolocation' }).then((result) => {
        if (result.state === 'granted') {
          markLocationDone('Location is already active for your regional edition.');
        }
      }).catch(() => {});
    }

    // Show modal cleanly ONLY after first real user engagement (or 12s idle) so initial paint, FCP, LCP & Speed Index are never obstructed
    let welcomeShown = false;
    function revealWelcomeModal() {
      if (welcomeShown || isStandaloneApp()) return;
      welcomeShown = true;
      window.removeEventListener('scroll', onEngageScroll);
      window.removeEventListener('pointerdown', onEngageAction);
      window.removeEventListener('keydown', onEngageAction);
      welcomeModal.classList.remove('hidden');
      document.body.classList.add('magafrique-welcome-open');
    }
    function onEngageScroll() {
      if ((window.scrollY || window.pageYOffset || 0) >= 140) {
        setTimeout(revealWelcomeModal, 350);
      }
    }
    function onEngageAction() {
      setTimeout(revealWelcomeModal, 900);
    }
    window.addEventListener('scroll', onEngageScroll, { passive: true });
    window.addEventListener('pointerdown', onEngageAction, { passive: true, once: true });
    window.addEventListener('keydown', onEngageAction, { once: true });
    window.addEventListener('load', () => {
      setTimeout(revealWelcomeModal, 12000);
    }, { once: true });

    // Dismiss handlers (X, Continue button, Backdrop click, ESC key)
    if (closeBtn) closeBtn.addEventListener('click', dismissWelcomeModal);
    if (dismissBtn) dismissBtn.addEventListener('click', dismissWelcomeModal);
    welcomeModal.addEventListener('click', (e) => {
      if (e.target === welcomeModal) {
        dismissWelcomeModal();
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !welcomeModal.classList.contains('hidden')) {
        dismissWelcomeModal();
      }
    });

    // Action 1: Install PWA
    if (installBtn) {
      installBtn.addEventListener('click', async () => {
        if (deferredPrompt && !isIosDevice()) {
          try {
            deferredPrompt.prompt();
            const choice = await deferredPrompt.userChoice;
            deferredPrompt = null;
            if (choice && choice.outcome === 'accepted') {
              installBtn.textContent = '✓ Installed';
              installBtn.disabled = true;
              installBtn.classList.add('is-done');
              if (pwaTip) {
                pwaTip.textContent = 'Magazine Afrique has been added to your device.';
                pwaTip.classList.remove('hidden');
              }
            }
          } catch (e) {}
        } else if (isIosDevice()) {
          if (pwaTip) {
            pwaTip.textContent = 'On Safari: tap Share (↑) at the bottom bar, then choose "Add to Home Screen".';
            pwaTip.classList.remove('hidden');
          }
        } else {
          if (pwaTip) {
            pwaTip.textContent = 'Open your browser menu (⋮) and choose "Install Magazine Afrique" or "Add to Home Screen".';
            pwaTip.classList.remove('hidden');
          }
        }
      });
    }

    // Action 2: Turn On Location
    if (locBtn) {
      locBtn.addEventListener('click', () => {
        if (!('geolocation' in navigator)) {
          if (locStatus) {
            locStatus.textContent = 'Location services are not supported in this browser.';
            locStatus.classList.remove('hidden');
          }
          return;
        }

        locBtn.disabled = true;
        locBtn.textContent = 'Locating...';

        navigator.geolocation.getCurrentPosition(
          (pos) => {
            try {
              localStorage.setItem('magafrique_location_enabled', '1');
              localStorage.setItem('magafrique_location_coords', JSON.stringify({
                lat: Number(pos.coords.latitude.toFixed(2)),
                lng: Number(pos.coords.longitude.toFixed(2)),
                updatedAt: Date.now()
              }));
            } catch (e) {}
            markLocationDone('✓ Location enabled for local bourses and bureau alerts.');
          },
          (err) => {
            locBtn.disabled = false;
            locBtn.textContent = 'Enable';
            if (locStatus) {
              locStatus.textContent = (err && err.code === 1)
                ? 'Permission declined — you can allow location anytime in browser settings.'
                : 'Unable to detect location right now. Please try again.';
              locStatus.classList.remove('hidden');
            }
          },
          { enableHighAccuracy: false, timeout: 10000, maximumAge: 600000 }
        );
      });
    }
  }

  // Open Install Modal Function
  window.magazineafriqueOpenInstallGuide = () => {
    if (!installModal) return;

    if (isIosDevice()) {
      if (iosGuideSection) iosGuideSection.classList.remove('hidden');
      if (androidGuideSection) androidGuideSection.classList.add('hidden');
    } else {
      if (iosGuideSection) iosGuideSection.classList.add('hidden');
      if (androidGuideSection) androidGuideSection.classList.remove('hidden');
    }

    installModal.classList.remove('hidden');
  };

  // Close Install Modal
  if (modalCloseBtn) {
    modalCloseBtn.addEventListener('click', () => {
      if (installModal) installModal.classList.add('hidden');
    });
  }

  if (installModal) {
    installModal.addEventListener('click', (e) => {
      if (e.target === installModal) {
        installModal.classList.add('hidden');
      }
    });
  }

  // Native Install button inside Modal
  if (nativeInstallBtn) {
    nativeInstallBtn.addEventListener('click', async () => {
      if (deferredPrompt) {
        deferredPrompt.prompt();
        const choice = await deferredPrompt.userChoice;
        deferredPrompt = null;
        if (installModal) installModal.classList.add('hidden');
      } else {
        alert('To install, tap the three dots (⋮) in your browser menu and select "Install app" or "Add to Home Screen".');
      }
    });
  }

  // Bind any button with .btn-install-app or #pwa-install-btn to open guide modal
  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('.btn-install-app, #pwa-install-btn, .install-app-link');
    if (trigger) {
      e.preventDefault();
      if (deferredPrompt && !isIosDevice()) {
        deferredPrompt.prompt();
        deferredPrompt.userChoice.then(() => { deferredPrompt = null; });
      } else {
        window.magazineafriqueOpenInstallGuide();
      }
    }
  });

  // =========================================================================
  // DOM Ready
  // =========================================================================
  document.addEventListener('DOMContentLoaded', () => {
    initFirstTimeWelcomeModal();
    initPushNotificationAlert();
  });

})();
