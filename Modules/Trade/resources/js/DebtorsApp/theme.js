import Aura from '@primeuix/themes/aura'
import {definePreset} from '@primeuix/themes'

export default definePreset(Aura, {
    semantic: {
        primary: {
            50: 'var(--primary-50)',
            100: 'var(--primary-100)',
            200: 'var(--primary-200)',
            300: 'var(--primary-300)',
            400: 'var(--primary-400)',
            500: 'var(--primary-500)',
            600: 'var(--primary-600)',
            700: 'var(--primary-700)',
            800: 'var(--primary-800)',
            900: 'var(--primary-900)',
            950: 'var(--primary-950)'
        },
        colorScheme: {
            light: {
                primary: {
                    color: '{primary.600}',
                    contrastColor: '#ffffff',
                    hoverColor: '{primary.500}',
                    activeColor: '{primary.700}'
                }
            },
            dark: {
                primary: {
                    color: '{primary.600}',
                    contrastColor: '#ffffff',
                    hoverColor: '{primary.500}',
                    activeColor: '{primary.700}'
                }
            }
        },
    },
    components: {
        button: {
            colorScheme: {
                light: {
                    root: {
                        success: {
                            background: 'var(--success-400)',
                            hoverBackground: 'var(--success-300)',
                            activeBackground: 'var(--success-300)',
                            borderColor: 'var(--success-400)',
                            hoverBorderColor: 'var(--success-300)',
                            activeBorderColor: 'var(--success-300)',
                            color: 'var(--success-900)',
                            hoverColor: 'var(--success-800)',
                            activeColor: 'var(--success-800)',
                            focusRing: {color: 'var(--success-500)'}
                        },
                        secondary: {
                            background: '#ffffff',
                            hoverBackground: '{surface.50}',
                            activeBackground: '{surface.100}',
                            borderColor: '{surface.200}',
                            hoverBorderColor: '{surface.300}',
                            activeBorderColor: '{surface.400}',
                            color: '{surface.700}',
                            hoverColor: '{surface.800}',
                            activeColor: '{surface.900}'
                        }
                    }
                },
                dark: {
                    root: {
                        success: {
                            background: 'var(--success-600)',
                            hoverBackground: 'var(--success-500)',
                            activeBackground: 'var(--success-500)',
                            borderColor: 'var(--success-600)',
                            hoverBorderColor: 'var(--success-500)',
                            activeBorderColor: 'var(--success-500)',
                            color: 'var(--success-950)',
                            hoverColor: 'var(--success-950)',
                            activeColor: 'var(--success-950)',
                            focusRing: {color: 'var(--success-400)'}
                        }
                    }
                }
            }
        }
    }
});
