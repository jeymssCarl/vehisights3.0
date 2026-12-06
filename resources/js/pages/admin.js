const htmlEl = document.documentElement;
const toggle = document.getElementById('themeToggle');

htmlEl.setAttribute('data-theme', localStorage.getItem('vehisights-theme') || 'light');
toggle?.addEventListener('click', () => {
  const theme = htmlEl.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
  htmlEl.setAttribute('data-theme', theme);
  localStorage.setItem('vehisights-theme', theme);
});

document.querySelectorAll('.tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.tab').forEach(item => item.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
    tab.classList.add('active');
    document.getElementById(`tab-${tab.dataset.tab}`)?.classList.add('active');
    const url = new URL(window.location.href);
    if (tab.dataset.tab === 'requests') url.searchParams.set('tab', 'requests');
    else url.searchParams.delete('tab');
    window.history.replaceState({}, '', url);
  });
});
