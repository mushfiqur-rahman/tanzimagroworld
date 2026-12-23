import { setUpAreas } from './lib/areas';
import { setUpConfirms, setUpDialogs } from './lib/dialogs';
import { setUpPasswordButtons } from './lib/passwords';
import { setUpCart } from './store/cart';
import { setUpCheckout } from './store/checkout';
import { setUpFilters } from './store/filters';
import { setUpLoadMore } from './store/load-more';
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
setUpLoadMore();

document.querySelectorAll('[data-auto-submit]').forEach((field) => field.addEventListener('change', () => field.form.requestSubmit()));
document.querySelector('[data-print]')?.addEventListener('click', () => window.print());
