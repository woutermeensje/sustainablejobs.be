import Quill from 'quill';
import 'quill/dist/quill.snow.css';
// Na quill.snow.css laden, zodat onze overrides (o.a. de Nederlandse kopjes-labels) winnen.
import '../css/quill.css';
import { exposeQuillHelpers, initQuillEditors } from './quill-editor';

window.Quill = Quill;
exposeQuillHelpers();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initQuillEditors());
} else {
    initQuillEditors();
}
