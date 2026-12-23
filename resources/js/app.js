import './bootstrap';
import '@fontsource/inter/latin-400.css';
import '@fontsource/inter/latin-500.css';
import '@fontsource/inter/latin-600.css';
import '@fontsource/inter/latin-700.css';

import Alpine from 'alpinejs';
import { financeGuide } from './finance';
import { processingDocument } from './processing';
import { purchasingDocument } from './purchasing';
import { catalogItem } from './catalog';
import { directPurchase } from './direct-purchase';
import { productionForm } from './production';
import { packingForm, packRecipe } from './packing';
import { partySearch } from './party-search';

import { salesForm } from './sales';
import { directSale } from './direct-sale';

window.Alpine = Alpine;
Alpine.data('financeGuide', financeGuide);
Alpine.data('salesForm',salesForm);
Alpine.data('directSale', directSale);
Alpine.data('processingDocument', processingDocument);
Alpine.data('purchasingDocument', purchasingDocument);
Alpine.data('catalogItem', catalogItem);
Alpine.data('directPurchase', directPurchase);
Alpine.data('productionForm', productionForm);
Alpine.data('packingForm',packingForm);
Alpine.data('packRecipe',packRecipe);
Alpine.data('partySearch', partySearch);
Alpine.start();
