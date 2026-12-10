#!/usr/bin/env node
// PHP-WASM CLI runner for the Bot_aicms test suite.
//   node run2.mjs -l <file.php>            → php -l (syntax check)
//   node run2.mjs "<Class::method|substr>"  → php tests/run.php <filter>
//   node run2.mjs                           → whole suite
// cli() returns a StreamedPHPResponse: stdout/stderr must be drained and the
// real exit code awaited — the CLI's argv[0] must be the literal 'php'.
import { PHP } from '@php-wasm/universal';
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';

const REPO = process.env.BOT_ROOT || '/home/user/Bot_aicms';
const args = process.argv.slice(2);
const phpArgs = args[0] === '-l'
    ? ['php', '-l', args[1]]
    : args[0] === '--'
        ? ['php', ...args.slice(1)]
        : ['php', `${REPO}/tests/run.php`, ...args];

const php = new PHP(await loadNodeRuntime('8.3', { emscriptenOptions: { processId: 1 } }));
useHostFilesystem(php);
const resp = await php.cli(phpArgs, { cwd: process.cwd() });

const drain = async (stream, sink) => {
    const reader = stream.getReader();
    const dec = new TextDecoder();
    for (;;) {
        const { done, value } = await reader.read();
        if (done) { break; }
        sink(dec.decode(value, { stream: true }));
    }
};
await Promise.all([
    drain(resp.stdout, (s) => process.stdout.write(s)),
    drain(resp.stderr, (s) => process.stderr.write(s)),
]);
const code = await resp.exitCode;
process.exit(Number.isFinite(code) ? code : 0);
