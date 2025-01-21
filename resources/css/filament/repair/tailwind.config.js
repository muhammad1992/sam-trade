import preset from '../../../../vendor/filament/filament/tailwind.config.preset'

export default {
    presets: [preset],
    content: [
        './app/Filament/Clusters/Repair/**/*.php',
        './resources/views/filament/clusters/repair/**/*.blade.php',
        './vendor/filament/**/*.blade.php',
        './Modules/Cash/resources/js/**/*.vue',
    ],
}
