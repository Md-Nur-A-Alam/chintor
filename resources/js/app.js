import Alpine from 'alpinejs';
import { initMotion } from './motion';
import { locationPicker } from './location-picker';
import { themeSwitcher } from './theme';

window.Alpine = Alpine;

Alpine.data('locationPicker', locationPicker);
Alpine.data('themeSwitcher', themeSwitcher);

Alpine.start();

initMotion();
