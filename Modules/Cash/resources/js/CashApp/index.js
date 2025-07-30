import axios from 'axios';
import {createMingle} from '@mingle/mingleVue'
import CashApp from './CashApp.vue'

import PrimeVue from 'primevue/config';
import ToastService from 'primevue/toastservice';
import Aura from '@primeuix/themes/aura';
import 'primeicons/primeicons.css';
import {definePreset} from "@primeuix/themes";

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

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

// mingle('Modules/Cash/resources/js/CashApp/index.js', CashApp)
createMingle('Modules/Cash/resources/js/CashApp/index.js', ({createApp, props, el, wire, mingleId, wireId, mingleData}) => {

    const app = createApp(CashApp, props)

    console.log(mingleData, props)


// const app = createApp(App);
// app.use(PrimeVue);

    app.use(ToastService);
    // app.use(PrimeVue, {unstyled: false})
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


