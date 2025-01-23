import axios from 'axios';
import {createMingle} from '@mingle/mingleVue'
import CashApp from './CashApp.vue'

import PrimeVue from 'primevue/config';
import ToastService from 'primevue/toastservice';
import Aura from '@primevue/themes/aura';
import 'primeicons/primeicons.css'

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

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
            preset: Aura,
            options: {
                darkModeSelector: '.dark'
            }
        }
    })
    app.mount(el)
    return true
})


