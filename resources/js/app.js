import Alpine from 'alpinejs';
import { initMotion } from './motion';
import { locationPicker } from './location-picker';
import { olympiadNav, olympiadPath, olympiadReport, olympiadTopics } from './olympiad';
import { themeSwitcher } from './theme';

window.Alpine = Alpine;

Alpine.data('locationPicker', locationPicker);
Alpine.data('olympiadNav', olympiadNav);
Alpine.data('olympiadTopics', olympiadTopics);
Alpine.data('olympiadPath', olympiadPath);
Alpine.data('olympiadReport', olympiadReport);
Alpine.data('themeSwitcher', themeSwitcher);

Alpine.start();

initMotion();
