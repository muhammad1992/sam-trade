import {createMingle} from '@mingle/mingleVue'
import CashboxTransfersApp from './CashboxTransfersApp.vue'

import PrimeVue from 'primevue/config';
import ToastService from 'primevue/toastservice';
import ConfirmationService from 'primevue/confirmationservice';
import Aura from '@primeuix/themes/aura';
import 'primeicons/primeicons.css';
import {definePreset} from "@primeuix/themes";

const FilamentPreset = definePreset(Aura, {
    semantic: {
        primary: {
            50: '{blue.50}',
            100: '{blue.100}',
            200: '{blue.200}',
            300: '{blue.300}',
            400: '{blue.400}',
            500: '{blue.500}',
            600: '{blue.600}',
            700: '{blue.700}',
            800: '{blue.800}',
            900: '{blue.900}',
            950: '{blue.950}'
        },
    }
});

createMingle('Modules/Cash/resources/js/CashboxTransfersApp/index.js', ({createApp, props, el}) => {
    const app = createApp(CashboxTransfersApp, props)

    app.use(ToastService);
    app.use(ConfirmationService);
    app.use(PrimeVue, {
        theme: {
            preset: FilamentPreset,
            options: {
                darkModeSelector: '.dark',
                cssLayer: {
                    name: 'primevue',
                    order: 'theme, base, primevue'
                }
            }
        }
    })

    app.mount(el)
    return true
})
