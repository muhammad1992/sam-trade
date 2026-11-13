import {createMingle} from '@mingle/mingleVue'
import DebtorsApp from './DebtorsApp.vue'

import PrimeVue from 'primevue/config';
import ToastService from 'primevue/toastservice';
import FilamentPreset from './theme.js'
import 'primeicons/primeicons.css';

createMingle('Modules/Trade/resources/js/DebtorsApp/index.js', ({createApp, props, el}) => {
    const app = createApp(DebtorsApp, props)

    app.use(ToastService);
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
