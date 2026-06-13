(function () {
  var themeKey = 'theme';
  var lightTheme = 'light';
  var root = document.documentElement;

  function isLightTheme() {
    return localStorage.getItem(themeKey) === lightTheme;
  }

  function applyTheme() {
    if (isLightTheme()) {
      root.setAttribute('data-theme', lightTheme);
    } else {
      root.removeAttribute('data-theme');
    }
  }

  function updateToggleLabels() {
    var buttons = document.querySelectorAll('#themeToggle');
    var isLight = root.getAttribute('data-theme') === lightTheme;

    buttons.forEach(function (button) {
      button.textContent =
        button.textContent.indexOf('Motyw') !== -1
          ? isLight
            ? '☀️ Motyw'
            : '🌙 Motyw'
          : isLight
            ? '☀️'
            : '🌙';
    });
  }

  applyTheme();

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', updateToggleLabels);
  } else {
    updateToggleLabels();
  }

  window.addEventListener('storage', function (event) {
    if (event.key === themeKey) {
      applyTheme();
      updateToggleLabels();
    }
  });
})();
