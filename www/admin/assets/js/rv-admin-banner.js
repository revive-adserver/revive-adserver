/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Banner properties (banner-edit.php) in the Twig layout: the behaviour of the
legacy page script and inline handlers, with no dependencies.

- the banner type chooser reloads the page for the chosen type;
- choosing a file to upload selects its "upload a new file" radio;
- changing the size of a saved banner shows the size notice; the saved
  size comes from data-rv-banner-width and data-rv-banner-height of
  #rv-banner-config;
- the HTML banner type's "WYSIWYG editor" checkbox (data-rv-tinymce, see
  OX_Extension_bannerTypeHtml) turns TinyMCE on and off, replacing the
  {img_url_prefix} placeholder with the image URL while editing; images
  go to the data-rv-upload-url of #rv-banner-config.
*/
(function () {
    'use strict';

    var chooser = document.getElementById('banner-type');
    if (chooser) {
        chooser.addEventListener('change', function () {
            var f = chooser.form;
            f.action = f.action + '?clientid=' + encodeURIComponent(f.elements.clientid.value)
                + '&campaignid=' + encodeURIComponent(f.elements.campaignid.value);
            f.submit();
        });
    }

    var form = document.getElementById('bannerForm');
    if (!form) { return; }

    // A file chosen: select "upload a new file" next to it
    Array.prototype.forEach.call(form.querySelectorAll('input[type="file"]'), function (input) {
        input.addEventListener('change', function () {
            var group = input.parentElement;
            var radio = group && group.querySelector('input[type="radio"][value="t"]');
            if (radio) { radio.checked = true; }
        });
    });

    var config = document.getElementById('rv-banner-config');
    var saved = config && config.hasAttribute('data-rv-banner-width') ? config : null;
    var notice = document.getElementById('warning_change_banner_size');
    var width = form.elements.width;
    var height = form.elements.height;
    if (saved && notice && width && height && !(width instanceof RadioNodeList)) {
        var check = function () {
            notice.hidden = width.value === saved.getAttribute('data-rv-banner-width')
                && height.value === saved.getAttribute('data-rv-banner-height');
        };
        width.addEventListener('change', check);
        height.addEventListener('change', check);
    }

    var toggle = form.querySelector('[data-rv-tinymce]');
    if (toggle && window.tinymce) {
        var selector = toggle.getAttribute('data-rv-tinymce');
        var imgUrl = toggle.getAttribute('data-rv-img-url') || '';
        var textarea = document.querySelector(selector);
        var uploadUrl = config ? config.getAttribute('data-rv-upload-url') : '';
        var swap = function (from, to) {
            if (textarea && from) { textarea.value = textarea.value.split(from).join(to); }
        };
        var editor = function (enable) {
            if (enable) {
                swap('{img_url_prefix}', imgUrl);
                // The admin's theme for the editor's toolbar: data-theme, or the
                // system's without one. The banner itself stays on the default
                // light content, as on the publishers' pages
                var theme = document.documentElement.getAttribute('data-theme');
                var dark = theme ? theme === 'revive-dark'
                    : !!(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
                window.tinymce.init({
                    selector: selector,
                    license_key: 'gpl',
                    branding: false,
                    promotion: false,
                    deprecation_warnings: false,
                    skin: dark ? 'oxide-dark' : 'oxide',
                    plugins: 'code directionality image link lists media preview searchreplace table',
                    toolbar: 'undo redo | styles | bold italic | link image | forecolor backcolor | code',
                    menubar: false,
                    extended_valid_elements: 'script[language|type|src]',
                    // Keep the banner HTML as written, as far as TinyMCE 7 allows:
                    // inline content in a div (no longer none) rather than a
                    // paragraph, line breaks for Enter, no sandbox added to its
                    // iframes, and its objects and embeds left as they are
                    forced_root_block: 'div',
                    newline_behavior: 'linebreak',
                    sandbox_iframes: false,
                    convert_unsafe_embeds: false,
                    images_upload_url: uploadUrl,
                    images_upload_base_path: imgUrl,
                    images_upload_credentials: true,
                    relative_urls: false,
                    remove_script_host: false,
                    allow_unsafe_link_target: true,
                    content_style: 'body { margin: 0; padding: 0 }'
                });
            } else {
                window.tinymce.remove(selector);
                swap(imgUrl, '{img_url_prefix}');
            }
        };
        toggle.addEventListener('click', function () { editor(toggle.checked); });
        if (toggle.checked) { editor(true); }
    }
}());
