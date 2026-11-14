import {createMingle} from '@mingle/mingleVue'
import PrimeVue from 'primevue/config'
import ToastService from 'primevue/toastservice'
import Tooltip from 'primevue/tooltip'
import 'primeicons/primeicons.css'
import FilamentPreset from './theme.js'
import './inventory.css'

export default function createInventoryMingle(name, component) {
    createMingle(name, ({createApp, props, el}) => {
        const app = createApp(component, props)

        app.use(ToastService)
        app.directive('tooltip', Tooltip)
        app.use(PrimeVue, {
            theme: {
                preset: FilamentPreset,
                options: {
                    darkModeSelector: '.dark',
                    cssLayer: {
                        name: 'primevue',
                        order: 'theme, base, primevue',
                    },
                },
            },
        })

        app.mount(el)
        return true
    })
}
