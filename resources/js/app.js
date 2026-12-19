import './bootstrap';
import { initEfiosMotion } from './motion';

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initEfiosMotion);
} else {
    initEfiosMotion();
}
