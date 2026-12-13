var profilePopup = document.getElementById('profilePopup');

function openProfilePopup(event) {
  if (event) event.preventDefault();
  if (!profilePopup) return false;
  profilePopup.hidden = false;
  profilePopup.setAttribute('aria-hidden', 'false');
  document.body.style.overflow = 'hidden';
  var closeButton = profilePopup.querySelector('.profile-popup-close');
  if (closeButton) closeButton.focus();
  return false;
}

function closeProfilePopup() {
  if (!profilePopup) return;
  profilePopup.hidden = true;
  profilePopup.setAttribute('aria-hidden', 'true');
  document.body.style.overflow = '';
}

document.querySelectorAll('.profile-link').forEach(function (profileLink) {
  profileLink.addEventListener('click', openProfilePopup);
});

if (profilePopup) {
  profilePopup.addEventListener('click', function (event) {
    if (event.target.dataset.profileClose === 'true') closeProfilePopup();
  });
}

document.addEventListener('keydown', function (event) {
  if (event.key === 'Escape' && profilePopup && !profilePopup.hidden) closeProfilePopup();
});
