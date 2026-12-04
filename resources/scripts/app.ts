import Alpine from 'alpinejs';
import formComponent from './components/form';
import ajaxMagic from './magics/ajax';

// Load Events
document.addEventListener('alpine:init', () => {
  Alpine.store('app', {
    ajax: window['gwi_tagihan_ajax'].ajaxurl,
    step: parseInt(location.hash.substring(1).split('?')[0]) || 0,
  });

  Alpine.data('form', formComponent);
});

Alpine.plugin(ajaxMagic);
Alpine.start();
