// R88 Trading — realtime_time.js (Site-wide live relative timestamps: "Just now", "2 mins ago", "1 hr ago")
(function () {
  function formatRelativeTime(unixSec) {
    if (!unixSec || isNaN(unixSec)) return '—';
    const diff = Math.floor(Date.now() / 1000) - unixSec;
    if (diff < 0) return 'Just now';
    if (diff < 10) return 'Just now';
    if (diff < 60) return diff + 's ago';
    if (diff < 3600) {
      const m = Math.floor(diff / 60);
      return m === 1 ? '1 min ago' : m + ' mins ago';
    }
    if (diff < 86400) {
      const h = Math.floor(diff / 3600);
      return h === 1 ? '1 hr ago' : h + ' hrs ago';
    }
    if (diff < 604800) {
      const d = Math.floor(diff / 86400);
      return d === 1 ? '1 day ago' : d + ' days ago';
    }
    return new Date(unixSec * 1000).toLocaleDateString('en-US', {
      month: 'short',
      day: 'numeric',
      year: 'numeric',
    });
  }

  function refreshAllTimestamps() {
    document.querySelectorAll('[data-live-ts]').forEach((el) => {
      const ts = parseInt(el.getAttribute('data-live-ts') || '0', 10);
      if (ts > 0) {
        el.textContent = formatRelativeTime(ts);
      }
    });

    const clk = document.getElementById('admLiveClock');
    if (clk) {
      clk.textContent = new Date().toLocaleString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
      });
    }
  }

  window.r88FormatRelativeTime = formatRelativeTime;
  window.r88RefreshTimestamps = refreshAllTimestamps;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', refreshAllTimestamps);
  } else {
    refreshAllTimestamps();
  }
  setInterval(refreshAllTimestamps, 15000);
})();
