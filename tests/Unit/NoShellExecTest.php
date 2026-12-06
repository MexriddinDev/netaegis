<?php

it('contains no shell execution functions in application code', function (): void {
    $directory = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path()));
    foreach ($directory as $file) {
        if (! $file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }
        $contents = file_get_contents($file->getPathname());
        expect(preg_match('/\b(exec|shell_exec|proc_open|passthru|system|popen)\s*\(/i', $contents))->toBe(0);
    }
});
