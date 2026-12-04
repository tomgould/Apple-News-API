Files the generated reference serves itself, so a visit makes no request to Google, cdnjs, jsDelivr or unpkg.
Each is the file the template used to load from those hosts, at the same version. Licences are in licences/.

prism/            prismjs 1.23.0 (MIT): prism.min.js, the okaidia theme, the line-numbers, line-highlight and autoloader plugins, and
                  the four language components the code samples need (php and what it requires: markup-templating, markup, clike)
fuse/             fuse.js 3.4.6 (Apache-2.0), the file jsDelivr serves for fuse.js@3.4.6
ponyfill/         css-vars-ponyfill 2.4.9 (MIT), what jsDelivr serves for css-vars-ponyfill@2
panzoom/          panzoom 8.7.3 (MIT), used on graphs/classes.html
fa/               Font Awesome Free 5.12.0 from cdnjs: css/all.min.css (the same bytes as the page's integrity hash) and the woff2 and woff fonts
fonts/            Open Sans and Source Code Pro (SIL OFL 1.1), the woff2 files Google Fonts served for the same two css2 requests,
                  with fonts.css rewritten to point at them
