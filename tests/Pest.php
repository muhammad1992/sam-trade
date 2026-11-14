<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in(
        'Feature',
        __DIR__.'/../Modules/Inventory/tests/Feature',
        __DIR__.'/../Modules/Mobile/tests/Feature',
        __DIR__.'/../Modules/Trade/tests/Feature',
    );

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Runs `$body` in Node with a Vite SSR server; `mount(path, props)` renders a Vue SFC and returns its HTML and setup state.
 */
function runListPageFrontendScript(string $body): Process
{
    $script = <<<JS
import assert from 'node:assert/strict'
import {resolve} from 'node:path'
import {createServer} from 'vite'
import vue from '@vitejs/plugin-vue'
import {createSSRApp, effectScope, nextTick} from 'vue'
import {renderToString} from 'vue/server-renderer'
import PrimeVue from 'primevue/config'
import ToastService from 'primevue/toastservice'
import Tooltip from 'primevue/tooltip'

const server = await createServer({
    configFile: false,
    plugins: [vue()],
    resolve: {alias: {'@': resolve('resources'), '@mingle': resolve('vendor/ijpatricio/mingle/resources/js')}},
    server: {middlewareMode: true},
    appType: 'custom',
    logLevel: 'error',
})
const mount = async (path, props) => {
    const {default: Component} = await server.ssrLoadModule(path)
    let state
    const setup = Component.setup
    Component.setup = (componentProps, context) => (state = setup(componentProps, context))
    const app = createSSRApp(Component, props)
    app.use(PrimeVue)
    app.use(ToastService)
    app.directive('tooltip', Tooltip)
    const html = await renderToString(app)
    Component.setup = setup
    return {html, state}
}
try {
{$body}
} finally {
    await server.close()
}
JS;

    $process = new Process(['node', '--input-type=module', '-e', $script], dirname(__DIR__));
    $process->setTimeout(90);
    $process->run();

    return $process;
}
