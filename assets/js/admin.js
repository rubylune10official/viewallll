document.addEventListener('DOMContentLoaded', () => {
  // Mobile sidebar drawer
  const menuBtn = document.getElementById('mobileMenuBtn');
  const sidebar = document.getElementById('adminSidebar');
  const overlay = document.getElementById('sidebarOverlay');

  const closeSidebar = () => {
    sidebar?.classList.remove('open');
    overlay?.classList.remove('open');
  };

  menuBtn?.addEventListener('click', () => {
    sidebar?.classList.toggle('open');
    overlay?.classList.toggle('open');
  });

  overlay?.addEventListener('click', closeSidebar);

  // Live image preview on file inputs
  document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
    input.addEventListener('change', (e) => {
      const targetId = input.getAttribute('data-preview');
      const img = document.getElementById(targetId);
      const file = e.target.files?.[0];
      if (!img || !file) return;

      const reader = new FileReader();
      reader.onload = (ev) => {
        img.src = ev.target.result;
        img.classList.remove('hidden');
      };
      reader.readAsDataURL(file);
    });
  });

  // Live image preview when pasting a Thumbnail URL
  document.querySelectorAll('input[data-url-preview]').forEach((input) => {
    input.addEventListener('input', () => {
      const targetId = input.getAttribute('data-url-preview');
      const img = document.getElementById(targetId);
      const val = input.value.trim();
      if (!img) return;
      if (/^https?:\/\/.+/i.test(val)) {
        img.src = val;
        img.classList.remove('hidden');
      }
    });
  });

  // Delete confirmation handler
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      const message = form.getAttribute('data-confirm') || 'Are you sure?';
      if (!window.confirm(message)) {
        e.preventDefault();
      }
    });
  });
});
