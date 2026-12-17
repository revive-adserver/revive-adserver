<?php

require_once '../../../../init.php';
require_once '../../config.php';
require_once MAX_PATH . '/plugins/bannerTypeHtml/vastInlineBannerTypeHtml/commonAdmin.php';

OA_Permission::enforceAccount(OA_ACCOUNT_MANAGER, OA_ACCOUNT_TRAFFICKER);

\RV\Admin\UI\Layout::showHeader('zone-invocation');

(new \RV\Admin\Template('@videoReport/zone-invocation.html.twig'))
    ->assign('help_url', VideoAdsHelper::getHelpLinkVideoPlayerConfig())
    ->display();

\RV\Admin\UI\Layout::showFooter();
