import { setUpAreas } from './lib/areas';
import { setUpConfirms, setUpDialogs } from './lib/dialogs';
import { setUpPasswordButtons } from './lib/passwords';
import { setUpCart } from './store/cart';
import { setUpCheckout } from './store/checkout';
import { setUpFilters } from './store/filters';
import { setUpProduct } from './store/product';
import { setUpSliders } from './store/slider';

setUpDialogs();
setUpConfirms();
setUpAreas();
setUpPasswordButtons();
setUpCart();
setUpProduct();
setUpCheckout();
setUpSliders();
setUpFilters();

document.querySelectorAll('[data-auto-submit]').forEach((field) => field.addEventListener('change', () => field.form.requestSubmit()));
document.querySelector('[data-print]')?.addEventListener('click', () => window.print());
