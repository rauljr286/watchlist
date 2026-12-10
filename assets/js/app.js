(function () {
  'use strict';

  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  var CSRF = csrfMeta ? csrfMeta.getAttribute('content') : '';
  var toastEl = document.getElementById('toast');
  var toastTimer = null;

  function showToast(message) {
    if (!toastEl) {
      return;
    }
    toastEl.textContent = message;
    toastEl.hidden = false;
    window.clearTimeout(toastTimer);
    window.requestAnimationFrame(function () {
      toastEl.classList.add('show');
    });
    toastTimer = window.setTimeout(function () {
      toastEl.classList.remove('show');
      window.setTimeout(function () {
        toastEl.hidden = true;
      }, 220);
    }, 2600);
  }

  function updateBadges(count) {
    if (count === null || count === undefined) {
      return;
    }
    document.querySelectorAll('[data-watchlist-badge]').forEach(function (badge) {
      badge.textContent = String(count);
    });
  }

  function syncButtons(titleId, saved) {
    var selector = '[data-add][data-title-id="' + titleId + '"]';
    document.querySelectorAll(selector).forEach(function (button) {
      button.dataset.saved = saved ? '1' : '0';
      button.classList.toggle('is-saved', saved);
      button.setAttribute('aria-pressed', saved ? 'true' : 'false');
      button.setAttribute('aria-label', saved ? 'Added to list' : 'Add to list');
      var text = button.querySelector('[data-add-text]');
      if (text) {
        text.textContent = saved ? 'Added' : 'Add to List';
      }
    });
  }

  function syncReminderButtons(titleId, reminded) {
    var selector = '[data-remind][data-title-id="' + titleId + '"]';
    document.querySelectorAll(selector).forEach(function (button) {
      button.dataset.reminded = reminded ? '1' : '0';
      button.classList.toggle('is-saved', reminded);
      button.setAttribute('aria-pressed', reminded ? 'true' : 'false');
      button.setAttribute('aria-label', reminded ? 'Reminder set' : 'Remind me');
      var text = button.querySelector('[data-remind-text]');
      if (text) {
        text.textContent = reminded ? 'Reminder Set' : 'Remind Me';
      }
    });
  }

  /* ---------- Watchlist add / remove (delegated for live search) ---------- */
  document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-add]');
    if (!button) {
      return;
    }
    if (button.dataset.loading === '1') {
      return;
    }
    button.dataset.loading = '1';

    var body = new URLSearchParams();
    body.set('action', 'toggle');
    body.set('title_id', button.dataset.titleId || '');
    body.set('csrf_token', CSRF);

    fetch('api/watchlist.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString()
    })
      .then(function (response) {
        if (response.status === 401) {
          window.location.href = 'login.php';
          throw new Error('auth');
        }
        return response.json();
      })
      .then(function (data) {
        if (!data.ok) {
          throw new Error(data.error || 'Could not update your list.');
        }
        syncButtons(button.dataset.titleId, !!data.saved);
        if (data.counts) {
          updateBadges(data.counts.all);
        }
        var name = button.dataset.titleName || 'Title';
        showToast(data.saved ? name + ' added to your list' : name + ' removed from your list');
      })
      .catch(function (error) {
        if (error.message !== 'auth') {
          showToast(error.message || 'Something went wrong.');
        }
      })
      .then(function () {
        button.dataset.loading = '0';
      });
  });

  /* ---------- Reminders (delegated for live search) ---------- */
  document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-remind]');
    if (!button) {
      return;
    }
    if (button.dataset.loading === '1') {
      return;
    }
    button.dataset.loading = '1';

    var body = new URLSearchParams();
    body.set('action', 'remind');
    body.set('title_id', button.dataset.titleId || '');
    body.set('csrf_token', CSRF);

    fetch('api/watchlist.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString()
    })
      .then(function (response) {
        if (response.status === 401) {
          window.location.href = 'login.php';
          throw new Error('auth');
        }
        return response.json();
      })
      .then(function (data) {
        if (!data.ok) {
          throw new Error(data.error || 'Could not update your reminder.');
        }
        syncReminderButtons(button.dataset.titleId, !!data.reminded);
        var name = button.dataset.titleName || 'Title';
        showToast(data.reminded ? name + ' reminder set' : name + ' reminder removed');
      })
      .catch(function (error) {
        if (error.message !== 'auth') {
          showToast(error.message || 'Something went wrong.');
        }
      })
      .then(function () {
        button.dataset.loading = '0';
      });
  });

  /* ---------- Carousels ---------- */
  document.querySelectorAll('[data-carousel]').forEach(function (carousel) {
    var track = carousel.querySelector('.carousel-track');
    var counter = carousel.querySelector('[data-counter]');
    var prev = carousel.querySelector('[data-carousel-prev]');
    var next = carousel.querySelector('[data-carousel-next]');

    if (!track) {
      return;
    }

    var cards = Array.prototype.slice.call(track.children);
    var total = cards.length;
    if (!total) {
      return;
    }

    function pad(value) {
      return String(value).padStart(2, '0');
    }

    function currentIndex() {
      var trackLeft = track.getBoundingClientRect().left;
      var best = 0;
      var bestDistance = Infinity;
      cards.forEach(function (card, index) {
        var distance = Math.abs(card.getBoundingClientRect().left - trackLeft);
        if (distance < bestDistance) {
          bestDistance = distance;
          best = index;
        }
      });
      return best;
    }

    function renderCounter() {
      if (counter) {
        counter.innerHTML = '<span class="current">' + pad(currentIndex() + 1) + '</span> / ' + pad(total);
      }
      var maxScroll = track.scrollWidth - track.clientWidth - 2;
      if (prev) {
        prev.disabled = track.scrollLeft <= 2;
      }
      if (next) {
        next.disabled = track.scrollLeft >= maxScroll;
      }
    }

    function scrollToIndex(index) {
      index = Math.max(0, Math.min(total - 1, index));
      var card = cards[index];
      var left = card.getBoundingClientRect().left - track.getBoundingClientRect().left + track.scrollLeft;
      track.scrollTo({ left: left, behavior: 'smooth' });
    }

    if (prev) {
      prev.addEventListener('click', function () {
        scrollToIndex(currentIndex() - 1);
      });
    }
    if (next) {
      next.addEventListener('click', function () {
        scrollToIndex(currentIndex() + 1);
      });
    }

    var ticking = false;
    track.addEventListener('scroll', function () {
      if (ticking) {
        return;
      }
      ticking = true;
      window.requestAnimationFrame(function () {
        renderCounter();
        ticking = false;
      });
    });

    window.addEventListener('resize', renderCounter);
    renderCounter();
  });

  /* ---------- Search ---------- */
  var searchForm = document.querySelector('[data-live-search]');
  var searchInput = document.getElementById('topSearch');
  var searchClear = document.getElementById('searchClear');

  function toggleClear() {
    if (searchClear && searchInput) {
      searchClear.hidden = searchInput.value.length === 0;
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', toggleClear);
    toggleClear();
  }

  if (searchForm && searchInput) {
    var resultsEl = document.querySelector('[data-search-results]');
    var countEl = document.querySelector('[data-result-count]');
    var emptyEl = document.querySelector('[data-search-empty]');
    var emptyTitle = document.querySelector('[data-empty-title]');
    var emptyText = document.querySelector('[data-empty-text]');
    var controller = null;
    var timer = null;

    var runSearch = function (query) {
      if (controller) {
        controller.abort();
      }
      controller = new AbortController();

      fetch('api/search.php?q=' + encodeURIComponent(query), {
        credentials: 'same-origin',
        signal: controller.signal
      })
        .then(function (response) {
          if (response.status === 401) {
            window.location.href = 'login.php';
            throw new Error('auth');
          }
          return response.json();
        })
        .then(function (data) {
          if (!data.ok) {
            return;
          }
          if (resultsEl) {
            resultsEl.innerHTML = data.html || '';
          }
          if (countEl) {
            countEl.innerHTML = data.countHtml || '';
          }
          if (emptyEl) {
            if (emptyTitle && data.emptyTitle) {
              emptyTitle.textContent = data.emptyTitle;
            }
            if (emptyText && data.emptyText) {
              emptyText.textContent = data.emptyText;
            }
            emptyEl.hidden = data.count > 0;
          }
          if (history.replaceState) {
            var next = query.trim() === '' ? window.location.pathname : window.location.pathname + '?q=' + encodeURIComponent(query);
            history.replaceState(null, '', next);
          }
        })
        .catch(function (error) {
          if (error.name !== 'AbortError' && error.message !== 'auth') {
            showToast('Search is unavailable right now.');
          }
        });
    };

    searchInput.addEventListener('input', function () {
      window.clearTimeout(timer);
      var query = searchInput.value;
      timer = window.setTimeout(function () {
        runSearch(query);
      }, 220);
    });

    searchForm.addEventListener('submit', function (event) {
      event.preventDefault();
      window.clearTimeout(timer);
      runSearch(searchInput.value);
    });

    if (searchClear) {
      searchClear.addEventListener('click', function () {
        searchInput.value = '';
        toggleClear();
        searchInput.focus();
        window.clearTimeout(timer);
        runSearch('');
      });
    }
  } else if (searchClear && searchInput) {
    searchClear.addEventListener('click', function () {
      searchInput.value = '';
      toggleClear();
      searchInput.focus();
    });
  }

  /* ---------- Overlays ---------- */
  function openOverlay(el) {
    if (!el) {
      return;
    }
    el.hidden = false;
    document.body.style.overflow = 'hidden';
    if (el.id === 'deactivateModal') {
      var input = document.getElementById('deactivateConfirm');
      var submit = document.getElementById('deactivateSubmit');
      if (input) {
        input.value = '';
        window.setTimeout(function () {
          input.focus();
        }, 80);
      }
      if (submit) {
        submit.disabled = true;
      }
    }
  }

  function closeOverlay(el) {
    if (!el) {
      return;
    }
    el.hidden = true;
    if (!document.querySelector('.overlay:not([hidden])')) {
      document.body.style.overflow = '';
    }
  }

  document.querySelectorAll('[data-open]').forEach(function (trigger) {
    trigger.addEventListener('click', function () {
      openOverlay(document.getElementById(trigger.dataset.open));
    });
  });

  document.querySelectorAll('[data-close]').forEach(function (trigger) {
    trigger.addEventListener('click', function () {
      closeOverlay(trigger.closest('.overlay'));
    });
  });

  document.querySelectorAll('.overlay').forEach(function (overlay) {
    overlay.addEventListener('click', function (event) {
      if (event.target === overlay) {
        closeOverlay(overlay);
      }
    });
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      document.querySelectorAll('.overlay:not([hidden])').forEach(function (overlay) {
        closeOverlay(overlay);
      });
    }
  });

  /* ---------- Deactivate confirmation ---------- */
  var deactivateInput = document.getElementById('deactivateConfirm');
  var deactivateSubmit = document.getElementById('deactivateSubmit');
  if (deactivateInput && deactivateSubmit) {
    deactivateInput.addEventListener('input', function () {
      deactivateSubmit.disabled = deactivateInput.value !== 'DEACTIVATE';
    });
  }

  /* ---------- Share ---------- */
  function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise(function (resolve) {
      var area = document.createElement('textarea');
      area.value = text;
      area.setAttribute('readonly', '');
      area.style.position = 'fixed';
      area.style.opacity = '0';
      document.body.appendChild(area);
      area.select();
      try {
        document.execCommand('copy');
      } catch (error) {
        /* ignore */
      }
      document.body.removeChild(area);
      resolve();
    });
  }

  document.querySelectorAll('[data-share]').forEach(function (button) {
    button.addEventListener('click', function () {
      var type = button.dataset.share;
      var holder = button.closest('[data-share-url]');
      var url = holder ? holder.dataset.shareUrl : window.location.href;
      var text = 'Join me on Watch List 2.0';

      if (type === 'facebook') {
        window.open('https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url), '_blank', 'noopener');
      } else if (type === 'whatsapp') {
        window.open('https://wa.me/?text=' + encodeURIComponent(text + ' ' + url), '_blank', 'noopener');
      } else {
        var label = type === 'instagram' ? 'Instagram' : 'Messenger';
        copyText(text + ' ' + url).then(function () {
          showToast('Link copied. Paste it into ' + label + '.');
          closeOverlay(button.closest('.overlay'));
        });
      }
    });
  });

  /* ---------- Form confirmations ---------- */
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    });
  });

  /* ---------- Theme ---------- */
  function getTheme() {
    return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
  }

  function applyTheme(theme, persist) {
    document.documentElement.setAttribute('data-theme', theme);
    if (persist) {
      try {
        localStorage.setItem('watchlist-theme', theme);
      } catch (error) {
        /* ignore */
      }
    }
    var dark = theme === 'dark';
    document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
      button.setAttribute('aria-pressed', dark ? 'true' : 'false');
      button.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
      button.setAttribute('title', dark ? 'Switch to light mode' : 'Switch to dark mode');
    });
  }

  document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
    button.addEventListener('click', function () {
      applyTheme(getTheme() === 'dark' ? 'light' : 'dark', true);
    });
  });

  applyTheme(getTheme(), false);

  if (window.matchMedia) {
    var themeQuery = window.matchMedia('(prefers-color-scheme: dark)');
    var onSystemTheme = function (event) {
      var stored = null;
      try {
        stored = localStorage.getItem('watchlist-theme');
      } catch (error) {
        /* ignore */
      }
      if (stored !== 'light' && stored !== 'dark') {
        applyTheme(event.matches ? 'dark' : 'light', false);
      }
    };
    if (themeQuery.addEventListener) {
      themeQuery.addEventListener('change', onSystemTheme);
    } else if (themeQuery.addListener) {
      themeQuery.addListener(onSystemTheme);
    }
  }

  window.showToast = showToast;
})();
