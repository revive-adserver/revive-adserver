/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

The zxcvbn(password) function of the original zxcvbn, for
rv-admin-password.js and the legacy ox.ui.js, from zxcvbn-ts: its core and
its common dictionaries (zxcvbn-ts-core.js and zxcvbn-ts-common.js), loaded
before this file. Only the score is shown, so neither the language
dictionaries nor the feedback translations are loaded: the common passwords
already score as the original zxcvbn did, at a third less to download. The
estimator is built on the first check.
*/
(function () {
    'use strict';

    var ts = window.zxcvbnts;
    if (!ts || !ts.core) { return; }

    var estimator = null;
    window.zxcvbn = function (password, userInputs) {
        if (!estimator) {
            var common = ts['language-common'] || {};
            estimator = new ts.core.ZxcvbnFactory({
                graphs: common.adjacencyGraphs,
                dictionary: common.dictionary
            });
        }
        return estimator.check(password, userInputs);
    };
}());
