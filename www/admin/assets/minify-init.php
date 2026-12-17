<?php

$commonJs = [
    'js/jquery-1.2.6-mod.js',
    'js/effects.core.js',
    'js/jquery.bgiframe.js',
    'js/jquery.dimensions.js',
    'js/jquery.metadata.js',
    'js/jquery.validate.js',
    'js/jquery.jqmodal.js',
    'js/jquery.typewatch.js',
    'js/jquery.autocomplete.js',
    'js/jquery.example.js',
    'js/jscalendar/calendar.js',
    'js/jscalendar/lang/calendar-en.js',
    'js/jscalendar/calendar-setup.js',
    'js/jquery.delegate-1.1.min.js',
    'js/jquery.tablesorter.js',
    'js/freeze-ui.js',
];


$oxpJs = [
    'js/js-gui.js',
    'js/boxrow.js',
    'js/ox.message.js',
    'js/ox.usernamecheck.js',
    'js/ox.accountswitch.js',
    'js/ox.ui.js',
    'js/ox.form.js',
    'js/ox.help.js',
    'js/ox.util.js', //1.3s
    'js/ox.multicheckbox.js',
    'js/ox.dropdown.js',
    'js/ox.navigator.js',
    'js/ox.table.js', //1,2s
    'js/ox.tablesorter.plugins.js',
    'js/formValidation.js',
    'js/ox.security.js',
    'js/ox.download.js',
    'js/ox.bannerpreview.js',
];

// The legacy layout's own stylesheets are gone: pages, ported or not, are
// styled by css/rv-admin.css. What is left styles the legacy widgets, for
// plugins that still use them
$commonCss = [
    'js/jscalendar/calendar-openads.css',
    'css/icons.css',
];

$oxpJsInstall = ['js/jquery.simplemodal.min.js', 'js/ox.install.js'];


//define groups used by minfier
$MINIFY_JS_GROUPS = [
    'oxp-js' => array_merge($commonJs, $oxpJs),
    'oxp-js-install' => array_merge($commonJs, $oxpJs, $oxpJsInstall),
];

$MINIFY_CSS_GROUPS = [
    'oxp-css-ltr' => $commonCss,
    'oxp-css-rtl' => $commonCss,
    'oxp-css-install-ltr' => $commonCss,
    'oxp-css-install-rtl' => $commonCss,
];
