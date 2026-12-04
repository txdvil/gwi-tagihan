import Alpine from 'alpinejs';
import htmlAjaxComponent from './components/htmlAjax';
import ajaxMagic from './magics/ajax';

// Load Events
document.addEventListener('alpine:init', () => {
  Alpine.store('app', {
    ajax: '//' + window.location.host + '/wp-admin/admin-ajax.php',
    step: parseInt(location.hash.substring(1).split('?')[0]) || 0,
  });

  Alpine.data('htmlAjax', htmlAjaxComponent);
});

Alpine.plugin(ajaxMagic);
Alpine.start();
