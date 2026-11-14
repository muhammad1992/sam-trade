<?php

use Symfony\Component\Process\Process;

it('keeps the element part of dark mode selectors in scoped Vue styles', function () {
    $script = <<<'JS'
import {readFileSync, readdirSync, statSync} from 'node:fs'
import {join} from 'node:path'
import {compileStyle, parse} from '@vue/compiler-sfc'

const vueFiles = directory => readdirSync(directory).flatMap(name => {
    const path = join(directory, name)

    return statSync(path).isDirectory() ? vueFiles(path) : path.endsWith('.vue') ? [path] : []
})

const broken = []
for (const directory of readdirSync('Modules').map(module => join('Modules', module, 'resources/js'))) {
    let files = []
    try {
        files = vueFiles(directory)
    } catch {
        continue
    }

    for (const filename of files) {
        const {descriptor} = parse(readFileSync(filename, 'utf8'), {filename})
        for (const style of descriptor.styles.filter(style => style.scoped)) {
            const {code} = compileStyle({source: style.content, filename, id: 'data-v-test', scoped: true})
            // `:global(.dark) .x` compiles to a bare `.dark { … }` rule that styles <html> instead of `.x`.
            if (/(^|[},])\s*\.dark\s*\{/.test(code)) {
                broken.push(filename)
            }
        }
    }
}

if (broken.length) {
    console.error('Scoped styles with a bare .dark rule:', broken.join(', '))
    process.exit(1)
}
JS;

    $process = new Process(['node', '--input-type=module', '-e', $script], dirname(__DIR__, 2));
    $process->setTimeout(60);
    $process->run();

    expect($process->isSuccessful())->toBeTrue($process->getErrorOutput().$process->getOutput());
});
