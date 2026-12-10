#!/usr/bin/env node
// PHP-WASM CLI runner for the Bot_aicms tooling and test suite (when the system has no PHP).
//   node run2.mjs -l <file.php>            → php -l (syntax check)
//   node run2.mjs -r '<code>'              → php -r '<code>'
//   node run2.mjs -- <script.php> [args]   → php <script.php> [args]
//   node run2.mjs "<Filter>"               → php tests/run.php <filter>
//   node run2.mjs                           → the whole suite
// cli() returns a StreamedPHPResponse: stdout/stderr must be drained and the real exit code awaited.
// Output goes through fs.writeSync and the exit code is saved to $PHP_EXIT_CODE_FILE as soon as PHP
// delivers it: the @php-wasm host-FS bridge throws an async ErrnoError while PHP cleans up on exit,
// which can kill the process before the pipes close — the file and writeSync survive that.
// Needs npm i @php-wasm/node jsdom somewhere and BOT_ROOT pointing at the repository.
import fs from 'node:fs';
import { PHP } from '@php-wasm/universal';
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';

const REPO = process.env.BOT_ROOT || '/home/user/Bot_aicms';
const EXIT_FILE = process.env.PHP_EXIT_CODE_FILE || '';
const args = process.argv.slice(2);
const phpArgs = args[0] === '-l'
    ? ['php', '-l', args[1]]
    : args[0] === '-r'
        ? ['php', '-r', args[1], ...args.slice(2)]
        : args[0] === '--'
            ? ['php', ...args.slice(1)]
            : ['php', `${REPO}/tests/run.php`, ...args];

const php = new PHP(await loadNodeRuntime('8.3', { emscriptenOptions: { processId: 1 } }));
useHostFilesystem(php);
const resp = await php.cli(phpArgs, { cwd: process.cwd() });
if (EXIT_FILE) {
    resp.exitCode.then((code) => { fs.writeFileSync(EXIT_FILE, String(code)); }).catch(() => {});
}

const drain = async (stream, fd) => {
    const reader = stream.getReader();
    const dec = new TextDecoder();
    try {
        for (;;) {
            const { done, value } = await reader.read();
            if (done) { break; }
            fs.writeSync(fd, dec.decode(value, { stream: true }));
        }
    } catch {
        // The bridge tore the pipe down during PHP teardown; the output above is what PHP wrote.
    }
};
await Promise.all([drain(resp.stdout, 1), drain(resp.stderr, 2)]).catch(() => {});
const code = await resp.exitCode.catch(() => (EXIT_FILE ? 0 : 1));
process.exit(Number.isFinite(code) ? code : 0);
