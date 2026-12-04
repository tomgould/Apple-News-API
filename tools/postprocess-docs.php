<?php
// Post-process a freshly generated phpDocumentor folder:
//   php tools/postprocess-docs.php OUT
// - serves every font, stylesheet and script from OUT/assets (copied from
//   tools/docs-assets) instead of Google Fonts, cdnjs, jsDelivr and unpkg
// - adds tools/docs-fixes.css, accessible names for the two icon-only controls
//   and a short introduction on the home page
// Exits with an error if any page still names one of the outside hosts.

declare(strict_types=1);

$out = rtrim($argv[1] ?? '', '/');
if ($out === '' || !is_dir($out)) {
    fwrite(STDERR, "usage: php tools/postprocess-docs.php OUT\n");
    exit(1);
}
$tools = __DIR__;

function copyTree(string $from, string $to): void
{
    @mkdir($to, 0755, true);
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $item) {
        $target = $to . '/' . substr($item->getPathname(), strlen($from) + 1);
        $item->isDir() ? @mkdir($target, 0755, true) : copy($item->getPathname(), $target);
    }
}

copyTree($tools . '/docs-assets', $out . '/assets');
copy($tools . '/docs-fixes.css', $out . '/assets/docs-fixes.css');

$intro = '<p class="phpdocumentor-intro">Reference for <strong>tomgould/apple-news-api</strong>, a PHP library that builds Apple News Format articles from PHP objects and sends them to the Apple News Publisher API. Install it with <code>composer require tomgould/apple-news-api</code>. Start with the <a href="classes/TomGould-AppleNews-Client-AppleNewsClient.html">AppleNewsClient</a> class. The source and guides are on <a href="https://github.com/tomgould/apple-news-api">GitHub</a> and the package is on <a href="https://packagist.org/packages/tomgould/apple-news-api">Packagist</a>.</p>';

$bad = '#https?://(fonts\.googleapis\.com|fonts\.gstatic\.com|cdnjs\.cloudflare\.com|cdn\.jsdelivr\.net|unpkg\.com)#';
$failed = 0;
$count = 0;

foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($out, FilesystemIterator::SKIP_DOTS)) as $file) {
    if (substr($file->getFilename(), -5) !== '.html' || strpos($file->getPathname(), $out . '/assets/') === 0) {
        continue;
    }
    $html = file_get_contents($file->getPathname());
    if (!preg_match('#<base href="([^"]*)">#', $html, $m)) {
        fwrite(STDERR, "no <base href> in {$file->getPathname()}\n");
        exit(1);
    }
    $a = $m[1] . 'assets/';

    $html = preg_replace('#\s*<link rel="preconnect" href="https://fonts\.gstatic\.com">#', '', $html);
    $html = preg_replace('#\s*<link href="https://fonts\.googleapis\.com/css2\?family=Source\+Code\+Pro[^"]*" rel="stylesheet">#', '', $html);
    $html = preg_replace('#<link href="https://fonts\.googleapis\.com/css2\?family=Open\+Sans[^"]*" rel="stylesheet">#', '<link href="' . $a . 'fonts/fonts.css" rel="stylesheet">', $html);
    $html = preg_replace('#<link rel="stylesheet" href="https://cdnjs\.cloudflare\.com/ajax/libs/font-awesome/5\.12\.0/css/all\.min\.css"[^>]*>#', '<link rel="stylesheet" href="' . $a . 'fa/css/all.min.css">', $html);
    $html = str_replace(
        ['https://cdn.jsdelivr.net/npm/prismjs@1.23.0/', 'https://cdn.jsdelivr.net/npm/fuse.js@3.4.6', 'https://cdn.jsdelivr.net/npm/css-vars-ponyfill@2', 'https://unpkg.com/panzoom@8.7.3/dist/panzoom.min.js'],
        [$a . 'prism/', $a . 'fuse/fuse.min.js', $a . 'ponyfill/css-vars-ponyfill.min.js', $a . 'panzoom/panzoom.min.js'],
        $html
    );

    $html = str_replace('</head>', '<link rel="stylesheet" href="' . $a . 'docs-fixes.css">' . "\n</head>", $html);
    $html = str_replace('class="phpdocumentor-back-to-top">', 'class="phpdocumentor-back-to-top" aria-label="Back to top">', $html);
    $html = str_replace('<button class="phpdocumentor-search-results__close">', '<button class="phpdocumentor-search-results__close" aria-label="Close search results">', $html);
    if ($file->getPathname() === $out . '/index.html') {
        $html = str_replace("<h2>Documentation</h2>\n", "<h2>Documentation</h2>\n\n        " . $intro . "\n", $html);
        if (strpos($html, 'phpdocumentor-intro') === false) {
            fwrite(STDERR, "could not place the introduction on index.html\n");
            exit(1);
        }
    }

    if (preg_match($bad, $html)) {
        fwrite(STDERR, "outside host left in {$file->getPathname()}\n");
        $failed++;
    }
    file_put_contents($file->getPathname(), $html);
    $count++;
}
if ($failed > 0) {
    exit(1);
}
echo "$count pages use local assets\n";
