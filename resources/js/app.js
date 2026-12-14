import './bootstrap';
import * as Turbo from '@hotwired/turbo';
import Alpine from 'alpinejs';
import './unsaved-changes';

window.Turbo = Turbo;
window.Alpine = Alpine;

Turbo.config.drive.progressBarDelay = 120;
Turbo.start();
Alpine.start();

