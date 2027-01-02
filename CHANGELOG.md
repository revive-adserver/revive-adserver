# Changelog

All notable changes to Revive Adserver will be documented in this file.

## [7.0.0]

### Added

- A new administration interface, built with Twig templates and Tailwind CSS: a responsive layout with a sidebar, a user menu and a search box, light and dark themes, and a Home page with the main figures
- Statistics with charts, and date pickers that show dates in the user's language
- Plugins can render their admin pages with Twig templates and set the sidebar icons of their menu entries
- Plugins can add their own zone types, with `zoneTypes` components. Zones whose plugin is not installed or enabled keep their settings, statistics and linked banners, and can be deleted or changed to another type. A type can have a fixed size or its own list of sizes ([#1878](https://github.com/revive-adserver/revive-adserver/issues/1878))
- API v2 can read and set the types added by plugins, with the new `extZoneType` field of zones and `extBannerType` field of banners ([#1878](https://github.com/revive-adserver/revive-adserver/issues/1878))
- Plugins can tell API v2 which fields their zone and banner types need, with `RV\Extension\Api\ApiFieldsInterface` and a class whose properties have the constraints of `symfony/validator`. They are read and set with the new `extFields` field, and `ox.getZoneTypes` and `ox.getBannerTypes` list them. Video ads (inline, overlay and network) and HTML5 banners can now be created through the API. Types that don't implement the interface can't be set ([#1878](https://github.com/revive-adserver/revive-adserver/issues/1878), [#899](https://github.com/revive-adserver/revive-adserver/issues/899))
- Support for -alphaN, -betaN and -rcN pre-release versions
- An experimental `convert-charset` console command, to convert existing MySQL and MariaDB databases to utf8mb4. Banners are delivered during the conversion, and the original tables are kept as a backup. The `--repair` option can also fix text that was stored using different charsets, on PostgreSQL too ([#1888](https://github.com/revive-adserver/revive-adserver/issues/1888))
- Upgrades warn if the existing names are not displayed properly. When a different `clientCharset` is enough to fix them, it is set automatically ([#1888](https://github.com/revive-adserver/revive-adserver/issues/1888))

### Changed

- Every admin page, the installer and the upgrade wizard now use the new interface; plugin pages that are not ported are drawn inside it
- Configuration, preferences and the user log moved to the user menu
- Forms say when their session token has expired, and keep what was entered
- TinyMCE is upgraded to version 7, and the password strength meter now uses zxcvbn-ts
- File permission errors are shown to administrators only, once logged in
- The lists, statistics and logs shown a page at a time now all have the same pager ([#1874](https://github.com/revive-adserver/revive-adserver/issues/1874))
- Plugins are installed and exported with PHP's `ZipArchive` instead of PclZip. Packages with files outside of the plugin folders are refused, and files that can't be replaced are now reported as errors ([#1874](https://github.com/revive-adserver/revive-adserver/issues/1874))
- The inline and overlay video zone types moved to the IAB VAST plugin ([#1878](https://github.com/revive-adserver/revive-adserver/issues/1878))
- `fc.php` no longer runs the scripts of disabled plugins, so the video tags stop working when their plugin is disabled ([#1879](https://github.com/revive-adserver/revive-adserver/issues/1879))
- The script that logs the video events is now `deliveryLog:oxLogVast:vastEvent` instead of `videoAds:vastEvent`. The old name still works, for the video tags already loaded or cached ([#1879](https://github.com/revive-adserver/revive-adserver/issues/1879))
- The tests moved from SimpleTest to PHPUnit, and run in parallel in CI. SimpleTest stays until 7.1 for the tests of third-party plugins ([#1851](https://github.com/revive-adserver/revive-adserver/issues/1851))
- The contact, email and URL of a website are now optional ([#776](https://github.com/revive-adserver/revive-adserver/issues/776), [#777](https://github.com/revive-adserver/revive-adserver/issues/777))
- New installations always use utf8mb4 on MySQL and MariaDB, whatever the default charset of the database is, and require a UTF8 database on PostgreSQL ([#1888](https://github.com/revive-adserver/revive-adserver/issues/1888))
- The Encoding maintenance page no longer converts data: it now checks if the existing names are displayed properly and, if not, suggests the encoding to use ([#1888](https://github.com/revive-adserver/revive-adserver/issues/1888))

### Deprecated

- Anonymous campaigns: it is no longer possible to create new ones or to make existing campaigns anonymous. The ones that already are continue to work as expected, until the functionality is removed in a future version ([#1705](https://github.com/revive-adserver/revive-adserver/issues/1705))

The following bundled libraries will be removed in 7.1. Third-party plugins should stop using them ([#1874](https://github.com/revive-adserver/revive-adserver/issues/1874)):

- Smarty (`lib/smarty`), with the `OA_Admin_Template` and `OA_Plugin_Template` classes: use Twig templates and `RV\Admin\Template` instead. The admin interface no longer renders any page with Smarty
- jQuery 1.2, its plugins and the JSCalendar date picker, which are now only loaded on plugin pages that are not ported to the new interface
- PEAR Pager (`lib/pear/Pager`) and the `OX_buildPager()` function, no longer used: use `RV\Admin\UI\Pager` instead
- PclZip (`lib/pclzip`), no longer used: use PHP's `ZipArchive` instead, as the `zip` extension is already required
- Services_JSON (`lib/JSON`), no longer used: use `json_encode()` and `json_decode()` instead
- The PEAR packages that Revive Adserver no longer uses: HTML_Template_Flexy, HTTP_Request, Image_Canvas, Image_Color, Image_Graph, Net_Socket and Net_URL

### Removed

- Pop-ups and interstitials, deprecated in 6.0: their invocation tags, zone types and `popup`, `layer` and `content` delivery files (`apu.php`, `al.php` and `ac.php`). The tags still on websites get an empty script and no longer display anything, and the existing zones are shown as no longer supported: they keep their settings, statistics and linked banners, and can be deleted or changed to another type. The API no longer accepts the zone types 1 and 2, or the `popup` and `adlayer` tags ([#1558](https://github.com/revive-adserver/revive-adserver/issues/1558))
- Uploading Shockwave, RealMedia and QuickTime files as banners ([#1680](https://github.com/revive-adserver/revive-adserver/issues/1680))
- The leftovers of Flash support (`lib/max/Delivery/flash.php`), of the XML-RPC tag, of local mode and of third-party click tracking
- The `displayNameLength` configuration directive: long names are now shortened to fit the page
- The keyboard shortcuts, which no longer worked ([#540](https://github.com/revive-adserver/revive-adserver/issues/540))
- The legacy stylesheets, images, scripts, Smarty templates and helper functions no longer used, and the old dashboard widgets
- Direct upgrades from versions earlier than Revive Adserver 3.0: phpAdsNew/phpPgAds, Max Media Manager and Openads/OpenX installations must first upgrade to Revive Adserver 6.1.x ([#1815](https://github.com/revive-adserver/revive-adserver/issues/1815))
- The warning shown in statistics and reports for data logged before the upgrade to UTC timezone support, and the installer option to hide it
- The PEAR installer from `lib/pear/PEAR` and the unused PEAR packages: Archive_Tar, Date_Human, HTML_Template_IT, HTML_TreeMenu, Net_IPv4, Numbers_Roman, Numbers_Words, Services_ExchangeRates, Structures_Graph, Text_Password, XML_RSS and XML_Tree ([#1874](https://github.com/revive-adserver/revive-adserver/issues/1874))
- The xajax library from `lib/xajax`, which the admin interface no longer uses; the Developer Toolbox's Schema Editor bundles its own copy
- The leftovers of an old arrivals plugin: the "arrival" conversion type in statistics and reports, and the updates of its `data_summary_ad_arrival_hourly` table ([#1871](https://github.com/revive-adserver/revive-adserver/issues/1871))

### Fixes

- Maintenance no longer runs a query for each operation interval back to the oldest priority data when calculating the past priority of ad/zone pairs it already knows about ([#1696](https://github.com/revive-adserver/revive-adserver/issues/1696))
- Uninstalling a plugin now deletes its translations, which kept it from being installed again when they were newer than the ones in its package
- Upgrading a plugin now also deletes the folders left empty by the files the new version doesn't have, and no longer fails when it adds the first settings of a plugin ([#1880](https://github.com/revive-adserver/revive-adserver/issues/1880))
- Fixed the PHP deprecations and notices the tests reported on PHP 8.2 to 8.6
- Zipping files, e.g. when exporting a plugin, no longer triggers float to int deprecations on PHP 8.7 ([#1854](https://github.com/revive-adserver/revive-adserver/issues/1854))
- Changing the status of a conversion no longer recalculates the revenue of every banner with statistics in the same hour. For campaigns paid per conversion, an approved conversion adds the current price to its own banner, and a rejected one takes off the average recorded in that hour ([#1863](https://github.com/revive-adserver/revive-adserver/issues/1863))
- Editing an HTML or text banner through the API no longer resets its type to the generic one, when it was added by another plugin ([#1878](https://github.com/revive-adserver/revive-adserver/issues/1878))
- Changing the size or type of zones and banners through the API now updates their links, as the user interface does ([#926](https://github.com/revive-adserver/revive-adserver/issues/926))
- The charset of the database connection is now found by looking at the tables and saved when upgrading, instead of depending on the defaults of the server: moving an old latin1 installation to MySQL 8 no longer garbles its text. Existing data is not converted ([#1888](https://github.com/revive-adserver/revive-adserver/issues/1888))
- Tables added by upgrades and plugins use the same charset and collation as the existing ones ([#1888](https://github.com/revive-adserver/revive-adserver/issues/1888))
- The delivery engine now applies the configured charset on PostgreSQL ([#1888](https://github.com/revive-adserver/revive-adserver/issues/1888))
- Recovering a failed upgrade now works on MySQL 8, and the upgrade history no longer shows the successful ones as failed there. What is already in the history is not corrected ([#1893](https://github.com/revive-adserver/revive-adserver/issues/1893))
- DataObjects now quote the column names on MySQL too, as they already did on PostgreSQL: names that are reserved words on MySQL 8, like `window` and `rank`, no longer cause errors ([#1893](https://github.com/revive-adserver/revive-adserver/issues/1893))

## [6.2.0]

### Added

- Users and IP addresses with too many failed logins are temporarily blocked. The limits and the trusted reverse proxies can be set in the Security Settings, and the blocks can be seen and removed from the Maintenance pages. **If the admin interface is behind a reverse proxy, set `trustedProxies`**: otherwise its users are not limited by IP address or, if the proxy has a public one, they all share its limit, so the failed logins of anyone might block all of them ([#1890](https://github.com/revive-adserver/revive-adserver/issues/1890))

### Changed

- The log file for bad logins (`badLoginLogPath`) no longer has the IP address found in the headers of the request, which anyone can forge, unless they come from one of the `trustedProxies`. **If you use it with e.g. fail2ban behind a reverse proxy, set them before upgrading**, or the proxy might be blocked. Until they are set, the headers are still used if the request comes from a private IP address ([#1890](https://github.com/revive-adserver/revive-adserver/issues/1890))

## [6.1.2]

### Fixes

- Zone names are now escaped in VAST responses when named zones are used ([#1843](https://github.com/revive-adserver/revive-adserver/issues/1843))
- The Video Report menu items only look up the advertisers, campaigns, banners, websites and zones the user has access to ([#1850](https://github.com/revive-adserver/revive-adserver/issues/1850))
- Line breaks written as HTML entities in banner and campaign details no longer add lines to notification emails ([#1852](https://github.com/revive-adserver/revive-adserver/issues/1852))
- Websites and advertisers can no longer be added through the API without an agency, and the users of existing ones without an agency are no longer shown other agencies' entities ([#1853](https://github.com/revive-adserver/revive-adserver/issues/1853))
- Fixed the priority calculation failing with invalid time zones, half-hour time zones and campaigns ending in the distant future ([#1867](https://github.com/revive-adserver/revive-adserver/issues/1867))
- Delivery rules without a valid operator are now refused, and a banner with invalid rules no longer stops the delivery of the other banners in the zone ([#1868](https://github.com/revive-adserver/revive-adserver/issues/1868))
- Pop-ups no longer display inactive banners, or banners of inactive campaigns ([#1864](https://github.com/revive-adserver/revive-adserver/issues/1864))
- The delete action for trackers is now shown to all managers, as trackers aren't covered by the "delete items" permission ([#1844](https://github.com/revive-adserver/revive-adserver/issues/1844))
- Advertiser users are no longer offered the banner Duplicate and Move to actions, which only managers can use ([#1856](https://github.com/revive-adserver/revive-adserver/issues/1856))
- Banner keywords are no longer cleared when an advertiser user saves a banner ([#1857](https://github.com/revive-adserver/revive-adserver/issues/1857))
- The zone advanced settings can now only be saved by managers, the only users who can open the page ([#1870](https://github.com/revive-adserver/revive-adserver/issues/1870))
- The installer now checks at every step whether an existing installation is present, and ignores a final dot in the host name ([#1862](https://github.com/revive-adserver/revive-adserver/issues/1862))
- Fixed the click redirects for URLs without a host and for some host names, long regular expressions in delivery rules always matching, and empty click cookies when the source isn't valid UTF-8 ([#1872](https://github.com/revive-adserver/revive-adserver/issues/1872))
- Banners of suspended and inactive accounts are no longer delivered through direct selection or in pop-ups: the message set for these accounts is displayed instead, as in zones ([#1859](https://github.com/revive-adserver/revive-adserver/issues/1859))
- Deleting a banner, or moving the images out of the database, no longer deletes a database image that another banner is using ([#1861](https://github.com/revive-adserver/revive-adserver/issues/1861))
- Conversions are no longer counted more than once when their status is changed by concurrent requests ([#1767](https://github.com/revive-adserver/revive-adserver/issues/1767))
- The website filter is no longer lost after changing the status of conversions ([#1882](https://github.com/revive-adserver/revive-adserver/issues/1882))
- Fixed a crash in automatic maintenance when triggered by delivery, which also prevented the check for updates from running ([#1885](https://github.com/revive-adserver/revive-adserver/issues/1885))
- The delivery engine now reuses its MySQL connection, instead of opening a new one for each logged event ([#1883](https://github.com/revive-adserver/revive-adserver/issues/1883))
- IPv6 addresses are now properly anonymised, by zeroing their last 80 bits ([#1884](https://github.com/revive-adserver/revive-adserver/issues/1884))
- Fixed the priority calculation being very slow on MyISAM with many linked banners, and temporarily resetting the priorities of active contract campaigns ([#1889](https://github.com/revive-adserver/revive-adserver/issues/1889))

## [6.1.1] - 2026-12-16

### [Security fixes](https://www.revive-adserver.com/security/revive-sa-2026-006/)

- [CVE-2026-138272](https://www.cve.org/CVERecord?id=CVE-2026-138272): Cross-agency tracker access and takeover through tracker-edit.php
- [CVE-2026-93702](https://www.cve.org/CVERecord?id=CVE-2026-93702): Reflected XSS in adlayer invocation colour settings
- [CVE-2026-138271](https://www.cve.org/CVERecord?id=CVE-2026-138271): XML injection in VAST delivery of Inline Network Video Ad banners
- [CVE-2026-93704](https://www.cve.org/CVERecord?id=CVE-2026-93704): Report scope field lists all agencies' websites to advertiser users
- [CVE-2026-93705](https://www.cve.org/CVERecord?id=CVE-2026-93705): Zone deletion and banner activation permissions not enforced in the API
- [CVE-2026-93706](https://www.cve.org/CVERecord?id=CVE-2026-93706): Cross-agency entity moves through automatic account switching
- [CVE-2026-93703](https://www.cve.org/CVERecord?id=CVE-2026-93703): Cross-agency channels can be used in banner delivery rules

### Fixes

- Fixed maintenance failing on huge conversion values ([#1818](https://github.com/revive-adserver/revive-adserver/issues/1818))
- Images stored in the database are now served with the content type matching their file extension ([#1820](https://github.com/revive-adserver/revive-adserver/issues/1820))
- HTML5 banner files with script extensions in their names are now rejected, and scripts in the images folder are not executed ([#1821](https://github.com/revive-adserver/revive-adserver/issues/1821), [#1840](https://github.com/revive-adserver/revive-adserver/issues/1840))
- Text banners now escape their target attribute like the other banner types ([#1822](https://github.com/revive-adserver/revive-adserver/issues/1822))
- Line breaks in banner and campaign details no longer add lines to notification emails ([#1823](https://github.com/revive-adserver/revive-adserver/issues/1823))
- The session cookie is now marked as secure on HTTPS requests ([#1824](https://github.com/revive-adserver/revive-adserver/issues/1824))
- Admin pages can no longer be embedded by other sites ([#1825](https://github.com/revive-adserver/revive-adserver/issues/1825))
- Upgrading from versions older than 5.1.0 now rebuilds the banner cache, so HTML banners passing the click URL to a clickTag parameter work again in previews and for inactive campaigns ([#1556](https://github.com/revive-adserver/revive-adserver/issues/1556))
- Campaign delivery reports are sent again when impression logging is disabled ([#646](https://github.com/revive-adserver/revive-adserver/issues/646))
- The API can now remove a campaign's start or end date by sending a zero date (00000000T00:00:00) ([#432](https://github.com/revive-adserver/revive-adserver/issues/432))
- The API generateTags method no longer ignores the optional invocation code parameters, such as source ([#1264](https://github.com/revive-adserver/revive-adserver/issues/1264))
- An error is now shown and logged when an uploaded banner file cannot be stored, instead of saving the banner without it ([#413](https://github.com/revive-adserver/revive-adserver/issues/413))
- Debug log files no longer HTML-encode quotes and other special characters ([#197](https://github.com/revive-adserver/revive-adserver/issues/197))
- Zone names are now safely encoded in the single page call JavaScript output ([#1831](https://github.com/revive-adserver/revive-adserver/issues/1831))
- The admin tab now reads "Maintenance" when the interface is disabled ([#1832](https://github.com/revive-adserver/revive-adserver/issues/1832))
- Editing an HTML5 banner now keeps the uploaded ZIP name and size when the file is unchanged ([#1835](https://github.com/revive-adserver/revive-adserver/issues/1835))
- HTML5 banner uploads now require a width and height when the ZIP does not specify the banner dimensions ([#1836](https://github.com/revive-adserver/revive-adserver/issues/1836))
- The command line installer now connects through the database socket when one is configured, and reports why an installation step failed instead of an empty error ([#1837](https://github.com/revive-adserver/revive-adserver/issues/1837))
- Website users allowed to link banners can link campaigns to their zones again ([#1841](https://github.com/revive-adserver/revive-adserver/issues/1841))

### Changed

- Removed the "Color of the active tab" user interface setting, which had no effect ([#124](https://github.com/revive-adserver/revive-adserver/issues/124))
- Uploading an Adobe Animate HTML5 banner now detects its width and height from the stage canvas ([#1834](https://github.com/revive-adserver/revive-adserver/issues/1834))

## [6.1.0] - 2026-11-25

### [Security fixes](https://www.revive-adserver.com/security/revive-sa-2026-005/)

- [CVE-2026-133210](https://www.cve.org/CVERecord?id=CVE-2026-133210): SQL injection in zone banner linking
- [CVE-2026-133208](https://www.cve.org/CVERecord?id=CVE-2026-133208): Reflected XSS through delivery macro re-injection
- [CVE-2026-133202](https://www.cve.org/CVERecord?id=CVE-2026-133202): Cross-advertiser tracker association metadata disclosure
- [CVE-2026-133203](https://www.cve.org/CVERecord?id=CVE-2026-133203): Cross-tracker conversion-variable injection suppressing conversions
- [CVE-2026-133211](https://www.cve.org/CVERecord?id=CVE-2026-133211): Reflected XSS through the ct0 delivery parameter
- [CVE-2026-133204](https://www.cve.org/CVERecord?id=CVE-2026-133204): Cross-agency campaign and banner name disclosure in zone linking
- [CVE-2026-133205](https://www.cve.org/CVERecord?id=CVE-2026-133205): Cross-agency advertiser and website name disclosure in XLS reports
- [CVE-2026-133206](https://www.cve.org/CVERecord?id=CVE-2026-133206): XML injection in VAST delivery responses
- [CVE-2026-133207](https://www.cve.org/CVERecord?id=CVE-2026-133207): Formula injection via entity names in XLS reports
- [CVE-2026-133209](https://www.cve.org/CVERecord?id=CVE-2026-133209): Deleted entity accounts remain active after incomplete cleanup

### Fixes

- Fixed extra space below banners served by asynchronous tags ([#973](https://github.com/revive-adserver/revive-adserver/pull/973))
- Avoided full banner table scans when auditing duplicated SQL images ([#1788](https://github.com/revive-adserver/revive-adserver/pull/1788))
- Users with only trafficker permissions could see a JavaScript alert error when linking or unlinking campaigns or banners to a zone ([#1698](https://github.com/revive-adserver/revive-adserver/issues/1698))
- New `script/console` commands were not verifying the accuracy of the hostname, when provided through the `-H` option ([#1695](https://github.com/revive-adserver/revive-adserver/issues/1695))
- Added missing escaping in conversion comments when displayed in conversion statistics ([#1708](https://github.com/revive-adserver/revive-adserver/issues/1708))
- Added proper validation to tracker variable names ([#1707](https://github.com/revive-adserver/revive-adserver/issues/1707))
- The *Account Preferences* section was not accessible from the UI due to a permissions error ([#1711](https://github.com/revive-adserver/revive-adserver/issues/1711))
- Added validation to the language field in user preferences and optimized language loading ([#1710](https://github.com/revive-adserver/revive-adserver/issues/1710))
- Delivery capping / blocking values were correctly saved for banners, but not displayed back on the UI ([#1709](https://github.com/revive-adserver/revive-adserver/issues/1709))
- Added missing HTML escaping in the error message when trying to link a wrong type of banner to a zone ([#1703](https://github.com/revive-adserver/revive-adserver/issues/1703))
- Fixed PHP fatal error when opening the tracker append code page ([#1719](https://github.com/revive-adserver/revive-adserver/issues/1719))
- Fixed a PHP fatal error when reporting database errors during an upgrade ([#1721](https://github.com/revive-adserver/revive-adserver/issues/1721))
- Added missing HTML escaping to the campaign name in email-zone date-conflict errors ([#1763](https://github.com/revive-adserver/revive-adserver/issues/1763))
- Existing users with legacy usernames containing spaces could not be linked to accounts or have their permissions updated ([#1764](https://github.com/revive-adserver/revive-adserver/issues/1764))
- Added missing HTML escaping to campaign names in the zone linked-banners view ([#1769](https://github.com/revive-adserver/revive-adserver/issues/1769))
- Improved ownership validation to prevent bypassing the restriction on moving trackers to a client belonging to a different manager ([#1773](https://github.com/revive-adserver/revive-adserver/issues/1773))
- Disabled banner storage types could still be selected through modified form submissions ([#1777](https://github.com/revive-adserver/revive-adserver/issues/1777))
- The dashboard statistics graph could scan the whole `data_summary_ad_hourly` table for managers with a large number of banners ([#1775](https://github.com/revive-adserver/revive-adserver/issues/1775))
- Fixed calendar language fallback when using legacy language names or no user language preference ([#1758](https://github.com/revive-adserver/revive-adserver/pull/1758))
- Added missing installer state and authentication checks before finalising an up-to-date installation ([#1761](https://github.com/revive-adserver/revive-adserver/issues/1761))
- Fixed date delivery limitations blocking delivery when no date was selected ([#1755](https://github.com/revive-adserver/revive-adserver/pull/1755))
- Fixed SMTP authentication with usernames or passwords containing reserved URI characters ([#1779](https://github.com/revive-adserver/revive-adserver/issues/1779))
- Fixed the file delivery cache reporting success when writing or replacing a cache file failed ([#1753](https://github.com/revive-adserver/revive-adserver/pull/1753))
- Fixed a division-by-zero error in the Campaign Delivery Report when no impressions were delivered during yesterday's comparison hours ([#1749](https://github.com/revive-adserver/revive-adserver/pull/1749))
- Fixed incorrect conversion success rates in entity statistics and totals ([#1747](https://github.com/revive-adserver/revive-adserver/pull/1747))
- Fixed plugin installation only validating menu definitions for the first account type ([#1746](https://github.com/revive-adserver/revive-adserver/pull/1746))
- Fixed a PHP warning when opening an unknown or expired password recovery link ([#1744](https://github.com/revive-adserver/revive-adserver/pull/1744))
- Fixed plugin upgrades repeatedly applying preference batches and ignoring registration or removal failures ([#1743](https://github.com/revive-adserver/revive-adserver/pull/1743))
- Fixed PHP warnings and schema paths being cleared during plugin upgrade integrity checks ([#1742](https://github.com/revive-adserver/revive-adserver/pull/1742))
- Fixed successful plugin component uninstalls being recorded as failed installations in the upgrade audit ([#1741](https://github.com/revive-adserver/revive-adserver/pull/1741))
- Fixed package upgrades potentially uninstalling retained components when component groups were reordered or an earlier group was removed ([#1739](https://github.com/revive-adserver/revive-adserver/pull/1739))
- Fixed database upgrades continuing after a field or index migration hook reported failure ([#1738](https://github.com/revive-adserver/revive-adserver/pull/1738))
- Fixed campaign impression distribution using another manager's timezone when managers have different timezone preferences ([#1737](https://github.com/revive-adserver/revive-adserver/pull/1737))
- Fixed the remnant eCPM algorithm using default zone forecasts after processing the first agency ([#1736](https://github.com/revive-adserver/revive-adserver/pull/1736))
- Fixed local hourly statistics showing mismatched dates and hours and splitting totals during the end of daylight saving time ([#1735](https://github.com/revive-adserver/revive-adserver/pull/1735))
- Fixed installer task exceptions not being reported by the final installation step ([#1734](https://github.com/revive-adserver/revive-adserver/pull/1734))
- Fixed Zone API validation reporting errors for accepted types and failing to report invalid types ([#1732](https://github.com/revive-adserver/revive-adserver/pull/1732))
- Fixed chained ads applying incorrect view and click tracking flags ([#1731](https://github.com/revive-adserver/revive-adserver/pull/1731))
- Fixed `_enc` site-variable macros being HTML-escaped instead of URL-encoded ([#1730](https://github.com/revive-adserver/revive-adserver/pull/1730))
- Fixed the orphan-image cleanup command deleting alternate images still referenced by banners ([#1729](https://github.com/revive-adserver/revive-adserver/pull/1729))
- Fixed PostgreSQL monthly statistics condensation skipping daily aggregates ([#1727](https://github.com/revive-adserver/revive-adserver/pull/1727))
- Fixed delivery log code generation when a plugin depends on another plugin that has its own dependencies ([#1724](https://github.com/revive-adserver/revive-adserver/pull/1724))
- Fixed User Log zone and date filters returning incorrect results, and sorting and page-size preferences not being saved ([#1723](https://github.com/revive-adserver/revive-adserver/pull/1723))
- Added missing translations to advertiser, campaign and banner lists ([#122](https://github.com/revive-adserver/revive-adserver/issues/122))
- Fixed companion ad selection not recognizing a previously delivered companion campaign ([#1728](https://github.com/revive-adserver/revive-adserver/pull/1728))
- The Advertisers list with "Hide inactive" loaded every banner of the account, which was slow and could exceed the memory limit with a large number of banners ([#1785](https://github.com/revive-adserver/revive-adserver/issues/1785))
- Exposed signed impression logging URL validity in Banner Delivery Settings ([#1793](https://github.com/revive-adserver/revive-adserver/issues/1793))
- Restored generated parameters for advanced statistics reports ([#1796](https://github.com/revive-adserver/revive-adserver/issues/1796))
- Fixed ambiguous grouping in PostgreSQL zone and banner statistics queries, and error handling left suppressed by email-zone validation failures ([#1797](https://github.com/revive-adserver/revive-adserver/issues/1797))
- Fixed admin interface layout for right-to-left languages ([#1798](https://github.com/revive-adserver/revive-adserver/issues/1798))
- Standard Reports are no longer available when working as an administrator, as they could download an error page instead of the spreadsheet ([#1801](https://github.com/revive-adserver/revive-adserver/issues/1801))
- Cleared the admin loading overlay when restoring a page from the browser back/forward cache ([#1800](https://github.com/revive-adserver/revive-adserver/issues/1800))
- Restricted zone chaining to targets available to the current account ([#1706](https://github.com/revive-adserver/revive-adserver/issues/1706))
- Cleared cached update information after a successful upgrade so the version check uses the upgraded version ([#1808](https://github.com/revive-adserver/revive-adserver/issues/1808))
- Fixed PAN/Openads 2.0 upgrades skipping plugin installation and post-upgrade tasks, and failing to migrate the administrator's password hash when configuration is skipped ([#1814](https://github.com/revive-adserver/revive-adserver/issues/1814))

### Added

- Added XML-RPC methods to list banners linked to zones and zones linked to banners ([#339](https://github.com/revive-adserver/revive-adserver/pull/339)).
- Added the disabled-by-default `security.allowLinkingExistingUsers` configuration option to allow managers to link existing users to other accounts and search all users in autocomplete. Enabling it is not recommended on shared instances ([#1765](https://github.com/revive-adserver/revive-adserver/issues/1765))
- Added signed impression logging URLs with optional expiration through the `delivery.logUrlValidity` configuration setting ([#1687](https://github.com/revive-adserver/revive-adserver/issues/1687))

### Improvements

- Added a minimum release stability setting for update checks ([#1794](https://github.com/revive-adserver/revive-adserver/issues/1794))
- Limited HTML5 ZIP import size and entry count ([#1795](https://github.com/revive-adserver/revive-adserver/issues/1795))
- Rejected malformed hostnames in requests ([#1812](https://github.com/revive-adserver/revive-adserver/issues/1812))

### Changed

- **Backward compatibility:** Banner previews run JavaScript inside sandboxed frames, isolated from the administration interface. Creatives that require access to the surrounding page, browser storage or forms may behave differently in previews ([#346](https://github.com/revive-adserver/revive-adserver/issues/346))
- **Backward compatibility:** The `ct0` parameter is ignored when it contains characters that are not safe in banner markup, such as quotes, spaces, `#`, `|` or braces. They need to be percent-encoded.
- When banner previews are disabled, the banner pages and the campaign banner list show a "Show banner" link opening the preview popup instead.
- Revive Adserver now requires at least PHP 8.2.35.
- The `ftp` PHP extension is now required to store banner files via FTP.
- Simplified character encoding conversion to use the required `intl` extension.
- Replaced the legacy XML-RPC update check with a JSON API ([#1694](https://github.com/revive-adserver/revive-adserver/issues/1694)).
- Removed unused ad categories and OpenX category metadata from affiliates and zones, completing the previously deferred database cleanup ([#1787](https://github.com/revive-adserver/revive-adserver/issues/1787)).

## [6.0.9] - 2026-11-11

### [Security fixes](https://www.revive-adserver.com/security/revive-sa-2026-004/)

- [CVE-2026-107662](https://www.cve.org/CVERecord?id=CVE-2026-107662): Blind SQL injection through inconsistent request precedence
- [CVE-2026-107247](https://www.cve.org/CVERecord?id=CVE-2026-107247): Authorization bypass through inconsistent request precedence
- [CVE-2026-108558](https://www.cve.org/CVERecord?id=CVE-2026-108558): Reflected XSS in conversion statistics
- [CVE-2026-108559](https://www.cve.org/CVERecord?id=CVE-2026-108559): Reflected XSS in iframe invocation dimensions
- [CVE-2026-108560](https://www.cve.org/CVERecord?id=CVE-2026-108560): Unauthenticated reflected XSS in update history
- [CVE-2026-108561](https://www.cve.org/CVERecord?id=CVE-2026-108561): Session-stored XSS in report date selection
- [CVE-2026-108562](https://www.cve.org/CVERecord?id=CVE-2026-108562): Stored XSS in tracker maintenance
- [CVE-2026-68486](https://www.cve.org/CVERecord?id=CVE-2026-68486): Campaign-zone linking without ownership validation
- [CVE-2026-108563](https://www.cve.org/CVERecord?id=CVE-2026-108563): Formula injection in conversion-report XLS exports
- [CVE-2026-108564](https://www.cve.org/CVERecord?id=CVE-2026-108564): Reflected XSS in direct-selection invocation options
- [CVE-2026-108565](https://www.cve.org/CVERecord?id=CVE-2026-108565): Reflected XSS in popup invocation options
- [CVE-2026-68485](https://www.cve.org/CVERecord?id=CVE-2026-68485): Cross-agency website-list disclosure
- [CVE-2026-82978](https://www.cve.org/CVERecord?id=CVE-2026-82978): Cross-agency delivery rule set creation
- [CVE-2026-77168](https://www.cve.org/CVERecord?id=CVE-2026-77168): Cross-site request forgery in tracker invocation

### Fixes

- Users with only trafficker permissions could link campaigns belonging to a different agency to their zones ([#1700](https://github.com/revive-adserver/revive-adserver/issues/1700))

### Changed

- Login passwords are no longer trimmed; leading and trailing whitespace is now significant. Usernames continue to be trimmed.

## [6.0.8] - 2026-06-25

### [Security fixes](https://www.revive-adserver.com/security/revive-sa-2026-003/)

- [CVE-2026-50739](https://www.cve.org/CVERecord?id=CVE-2026-50739): Missing ownership validation allows cross‑manager tracker–campaign linking
- [CVE-2026-50740](https://www.cve.org/CVERecord?id=CVE-2026-50740): Reflected XSS via unsanitised refresh parameter in zone invocation tag
- [CVE-2026-50741](https://www.cve.org/CVERecord?id=CVE-2026-50741): Code injection via unsafe plugin identifiers and XML‑RPC channel targeting
- [CVE-2026-50742](https://www.cve.org/CVERecord?id=CVE-2026-50742): Stored XSS in maintenance tools via unescaped entity names
- [CVE-2026-50743](https://www.cve.org/CVERecord?id=CVE-2026-50743): CSRF in zone‑include.php allows unauthorized banner and campaign linking
- [CVE-2026-50744](https://www.cve.org/CVERecord?id=CVE-2026-50744): XML‑RPC login leak exposes valid session ID enabling unauthorized API access
- [CVE-2026-50745](https://www.cve.org/CVERecord?id=CVE-2026-50745): Reflected XSS in stats‑video.php via improperly encoded URL parameters

### Fixes

- Removed an outdated link in a warning message related to data stored in non-UTC timezone ([#1689](https://github.com/revive-adserver/revive-adserver/issues/1689))
- Fixed one of the command line parameters for the Condense tool introduced in v6.0.7 ([#1688](https://github.com/revive-adserver/revive-adserver/issues/1688))
- The `left` and `top` GET parameters where not properly sanitised before being printed in `apu.php` ([#1685](https://github.com/revive-adserver/revive-adserver/issues/1685))
- The HTML5 banner filename was displayed in `banner-edit.php` without proper escaping ([#1686](https://github.com/revive-adserver/revive-adserver/issues/1686))
- Custom date range wasn't working in advanced reports when using non-english localisation ([#1697](https://github.com/revive-adserver/revive-adserver/issues/1697))

## [6.0.7] - 2026-06-03

### [Security fixes](https://www.revive-adserver.com/security/revive-sa-2026-002/)

- Fixed multiple vulnerabilites:
  - [CVE-2026-34912](https://www.cve.org/CVERecord?id=CVE-2026-34912): Missing access control when linking banners or campaigns to zones
  - [CVE-2026-34913](https://www.cve.org/CVERecord?id=CVE-2026-34913): Missing access control when linking trackers to campaigns
  - [CVE-2026-34914](https://www.cve.org/CVERecord?id=CVE-2026-34914): Blind SQL injection via clientid parameter in zone-include.php
  - [CVE-2026-34915](https://www.cve.org/CVERecord?id=CVE-2026-34915): Reflected XSS via clientid parameter in zone-include.php
  - [CVE-2026-34916](https://www.cve.org/CVERecord?id=CVE-2026-34916): PHP code injection via delivery limitation logical parameter
  - [CVE-2026-34917](https://www.cve.org/CVERecord?id=CVE-2026-34917): Session ID reuse allowing XML‑RPC API authentication bypass
  - [CVE-2026-44956](https://www.cve.org/CVERecord?id=CVE-2026-44956): Stored XSS via Full Name field in userlog email entries
  - [CVE-2026-44957](https://www.cve.org/CVERecord?id=CVE-2026-44957): Missing access control when modifying parent entities via XML‑RPC
  - [CVE-2026-44958](https://www.cve.org/CVERecord?id=CVE-2026-44958): Banner status override by advertiser‑level users
  - [CVE-2026-44959](https://www.cve.org/CVERecord?id=CVE-2026-44959): PHP code injection via unexpected delivery limitation parameter
  - [CVE-2026-44960](https://www.cve.org/CVERecord?id=CVE-2026-44960): Stored XSS via malicious usernames in audit log details
  - [CVE-2026-44961](https://www.cve.org/CVERecord?id=CVE-2026-44961): Username validation bypass in XML‑RPC addUser method

### Fixes

- The **Time - Date** delivery rule wasn't properly working when using languages other than English ([#1662](https://github.com/revive-adserver/revive-adserver/issues/1662))
- PHP Fatal error `Non-static method Console_Getopt::getopt2() cannot be called statically` ([#1664](https://github.com/revive-adserver/revive-adserver/pull/1664))
- Deprecation errors displayed on PHP 8.5 under some circumstances ([#1665](https://github.com/revive-adserver/revive-adserver/issues/1665))
- PHP Fatal error `Call to undefined function each()` when using the bundled XML-RPC API client libraries ([#1671](https://github.com/revive-adserver/revive-adserver/issues/1671))
- Potential PHP Fatal error during maintenance with custom plugins ([#1673](https://github.com/revive-adserver/revive-adserver/issues/1673))
- Moving trackers to another client was always resulting in a permissions error ([#1674](https://github.com/revive-adserver/revive-adserver/issues/1674))
- It was possible to move trackers to a client belonging to a different manager ([#1672](https://github.com/revive-adserver/revive-adserver/issues/1672))
- Moved the CSRF token check before validation in all settings and preferences pages ([#1670](https://github.com/revive-adserver/revive-adserver/issues/1670))  
- Added ownership check to the banner HTML preview ([#1679](https://github.com/revive-adserver/revive-adserver/issues/1679))
- PHP Fatal error when sending unexpected elements in the XML-RPC message to the API ([#1682](https://github.com/revive-adserver/revive-adserver/issues/1682))

### Added

- Experimental condense-stats command to aggregate older statistics and save on database space ([#1677](https://github.com/revive-adserver/revive-adserver/issues/1677))

### Changed
- Relax plugin ZIP filename check, in order to allow suffixes appended by browsers or for versioning ([#1667](https://github.com/revive-adserver/revive-adserver/issues/1667))

## [6.0.6] - 2026-03-18

### Fixes

- Added missing escaping when displaying alt text as HTML title in afr.php and ac.php ([#1636](https://github.com/revive-adserver/revive-adserver/issues/1636))
- Since 6.0.5 it was not possible to delete all the limitations for a banner or a delivery rule set ([#1640](https://github.com/revive-adserver/revive-adserver/issues/1640)) 
- Calendar wasn't properly working in some languages ([#1647](https://github.com/revive-adserver/revive-adserver/issues/1647))
- Fixed PHP fatal error when spcjs.php is called for a website with no zones ([#1621](https://github.com/revive-adserver/revive-adserver/issues/1621))
- Deleting the last manager was displaying an alert with an error message ([#1650](https://github.com/revive-adserver/revive-adserver/issues/1650))
- PHP Fatal error on userlog-index.php when no audit records were present ([#1649](https://github.com/revive-adserver/revive-adserver/issues/1649))
- Proper header was missing from the newly added account statistics screens ([#1648](https://github.com/revive-adserver/revive-adserver/issues/1648))
- Custom database charset configuration was wiped out during upgrades ([#1646](https://github.com/revive-adserver/revive-adserver/issues/1646))
- Empty or invalid email addresses were causing fatal PHP errors when sending emails ([#1654](https://github.com/revive-adserver/revive-adserver/issues/1654))
- Some setting were lost when upgrading from versions < 2.6, making it impossible to log in after the upgrade ([#1655](https://github.com/revive-adserver/revive-adserver/issues/1655))
- Ripple loading animation could appear when installing or upgrading over the existing progress indicators ([#1656](https://github.com/revive-adserver/revive-adserver/issues/1656))
- E-mail addresses with a "+" were improperly rejected when adding accounts ([#1659](https://github.com/revive-adserver/revive-adserver/issues/1659))

### Added
- Allow configuration of HTTPS access to the admin UI during installation ([#1622](https://github.com/revive-adserver/revive-adserver/issues/1622))
- Added soft and hard limits to settings length in order to avoid extra resource consumption when parsing the configuration file ([#1637](https://github.com/revive-adserver/revive-adserver/issues/1637))

### Changed
- Improved compatibility with the development version of PHP (8.6.x) ([5a67649](https://github.com/revive-adserver/revive-adserver/commit/5a67649))

## [6.0.5] - 2026-01-14

### [Security fixes](https://www.revive-adserver.com/security/revive-sa-2026-001/)

- Fixed multiple vulnerabilities:
    - [CVE-2026-21640](https://www.cve.org/CVERecord?id=CVE-2026-21640)
    - [CVE-2026-21641](https://www.cve.org/CVERecord?id=CVE-2026-21641)
    - [CVE-2026-21642](https://www.cve.org/CVERecord?id=CVE-2026-21642)
    - [CVE-2026-21663](https://www.cve.org/CVERecord?id=CVE-2026-21663)
    - [CVE-2026-21664](https://www.cve.org/CVERecord?id=CVE-2026-21664)

### Fixes

- Loading animation was stuck when downloading advanced reports ([#1620](https://github.com/revive-adserver/revive-adserver/issues/1620))
- Campaign start/end dates were not saved when conversion tracking was disabled and using non-english localisation ([#1628](https://github.com/revive-adserver/revive-adserver/issues/1628)) 
- Allow bannerType plugins to specify if file upload is required when using `addUploadGroup()` ([#1631](https://github.com/revive-adserver/revive-adserver/issues/1631))
- Added missing escaping when displaying information in plugin screens ([#1632](https://github.com/revive-adserver/revive-adserver/issues/1632))

### Added
- Added support for AVIF image banners ([#1625](https://github.com/revive-adserver/revive-adserver/issues/1625))

### Changed
- Massively optimized the SQL query used in manager-level global statistics ([#1630](https://github.com/revive-adserver/revive-adserver/issues/1630))


## [6.0.4] - 2025-11-26

### [Security fixes](https://www.revive-adserver.com/security/revive-sa-2025-005/)

- Incomplete List of Disallowed Inputs [CVE-2025-55129](https://www.cve.org/CVERecord?id=CVE-2025-55129)

### Fixes

- Fixed SQL errors when mangling execution order in the POST of banner / channel delivery limitations ([#1606](https://github.com/revive-adserver/revive-adserver/issues/1606))
- When changing language, the notification message is now translated using the new language ([#1607](https://github.com/revive-adserver/revive-adserver/issues/1607))
- Added missing validation when changing the user's own email address via the User Preferences ([#1609](https://github.com/revive-adserver/revive-adserver/issues/1609))
- VAST properties were not properly saved into the `banner_vast_element` table for newly created banners ([#1616](https://github.com/revive-adserver/revive-adserver/issues/1616))


## [6.0.3] - 2025-11-19

### [Security fixes](https://www.revive-adserver.com/security/revive-sa-2025-004/)

- Fixed multiple vulnerabilities:
    - [CVE-2025-55126](https://www.cve.org/CVERecord?id=CVE-2025-55126)
    - [CVE-2025-55127](https://www.cve.org/CVERecord?id=CVE-2025-55127)
    - [CVE-2025-55128](https://www.cve.org/CVERecord?id=CVE-2025-55128)

### Fixes

- Removed local and XML-RPC invocation file names from banner delivery settings, which were still present and marked as required, but not populated ([#1599](https://github.com/revive-adserver/revive-adserver/issues/1599))
- Editing existing image banners wrongly required always uploading an image file ([#1598](https://github.com/revive-adserver/revive-adserver/issues/1598))
- The localised date picker was not working with non-latin alphabets ([#1597](https://github.com/revive-adserver/revive-adserver/issues/1597))

### Changed

- Hidden PEAR/SQL errors from non-admin users ([#1604](https://github.com/revive-adserver/revive-adserver/issues/1604))


## [6.0.2] - 2025-11-05

### [Security fixes](https://www.revive-adserver.com/security/revive-sa-2025-003/)

- Fixed multiple vulnerabilities:
  - [CVE-2025-48986](https://www.cve.org/CVERecord?id=CVE-2025-48986)
  - [CVE-2025-48987](https://www.cve.org/CVERecord?id=CVE-2025-48987)
  - [CVE-2025-52666](https://www.cve.org/CVERecord?id=CVE-2025-52666)
  - [CVE-2025-52667](https://www.cve.org/CVERecord?id=CVE-2025-52667)
  - [CVE-2025-52668](https://www.cve.org/CVERecord?id=CVE-2025-52668)
  - [CVE-2025-52669](https://www.cve.org/CVERecord?id=CVE-2025-52669)
  - [CVE-2025-52670](https://www.cve.org/CVERecord?id=CVE-2025-52670)
  - [CVE-2025-52671](https://www.cve.org/CVERecord?id=CVE-2025-52671)
  - [CVE-2025-55123](https://www.cve.org/CVERecord?id=CVE-2025-55123)
  - [CVE-2025-55124](https://www.cve.org/CVERecord?id=CVE-2025-55124)

### Fixes

- Fixed typo preventing Excel exports from working ([#1590](https://github.com/revive-adserver/revive-adserver/issues/1590))
- Fixed UI bug in the *Hostname List* and *Registerable Domain List* delivery rules ([#1589](https://github.com/revive-adserver/revive-adserver/issues/1589))
- Fixed issue with campaign start/end date when editing campaigns using non-english language ([#1588](https://github.com/revive-adserver/revive-adserver/issues/1588)) 
- Removed link from campaign names when logged in as advertiser as they can't edit campaigns ([#1593](https://github.com/revive-adserver/revive-adserver/issues/1593))
- Fixed issue with animation being stuck when exporting statistics to Excel ([#1591](https://github.com/revive-adserver/revive-adserver/issues/1591))
- Fixed PHP fatal error in the *Email Settings* screen when no Mailer plugin is installed ([#1595](https://github.com/revive-adserver/revive-adserver/issues/1595))


## [6.0.1] - 2025-10-24

### [Security fixes](https://www.revive-adserver.com/security/revive-sa-2025-002/)

- Fixed SQL injection ([CVE-2025-52664](https://www.cve.org/CVERecord?id=CVE-2025-52664))

### Fixes

- Fixed issue with the search window checkboxes being reset when submitting a new keyword ([#1587](https://github.com/revive-adserver/revive-adserver/issues/1587))


## [6.0.0] - 2025-10-22

### [Security fixes](https://www.revive-adserver.com/security/revive-sa-2025-001/)

- Fixed Reflected XSS vulnerability ([CVE-2025-27208](https://www.cve.org/CVERecord?id=CVE-2025-27208))

### Added

- Added new `addMagicMacros` delivery plugin hook.
- New `displayNameLength` configuration directive to increase the length of campaign and banner names displayed in the zone linking screens.
- Added loading animation when the next screen is taking some time to load and a new UI setting to disable or customise how long to wait before displaying the loader (defaults to 250ms).
- Added new command to delete orphaned images or HTML5 banner folders. The command can be executed using the new script/console entry point, based on Symfony Console Command component.
- Added support for writing to a `fail2ban` compatible log file on unsuccessful login attempts.
- Added new setting to send a `Link` header during delivery when using HTTPS and images are hosted on a different hostname then delivery (e.g. CDN), in order to speed up ad rendering on a page. Based on the setting, browsers will either attempt to pre-connect to the images server, or just perform a DNS lookup.
- Added new _Disable delivery cookies_ setting. For more information see: https://documentation.revive-adserver.com/display/DOCS/Third+party+cookies
- Added `[cookie] adminDomain` advanced setting to allow custom configuration in case the admin console runs behind a reverse proxy and login isn't working.
- Added a warning message in the banner edit screen when non-HTTPS assets are used and banner won't be selected for delivery on HTTPS pages.
- Added missing localization for the date pickers.
- Added optional banner file size limit to the banners storage settings.
- Added zone filtering to the _Linked Zones_ tab for banners.
- Added new Mailer plugin, allowing to use SMTP or a selection of 3rd party providers to send emails. By default, no plugin is configured or selected in the e-mail settings, so the legacy code is in use, granting backwards compatibility.
- Added `Cross-Origin-Resource-Policy` header to the delivery `asyncjs.php` script.

### Changed

- Revive Adserver now requires at least PHP 8.1
- Updated the MaxMind GeoIP2 plugin to support the upcoming changes in the procedures required to download database updates from MaxMind. In order for the automatic updates to continue working, the MaxMind account ID needs to be added in the plugin configuration screen.
- Improved pruning of the `data_summary_ad_zone_assoc` table.
- Optimised some queries used in the statistics screen, leading to faster response times on very large instances.
- Replaced advertiser and website statistics with a new account statistics screen for administrator users.
- The `intl` PHP extension is now required in order to run Revive Adserver.

### Deprecated

- Deprecated `[rawDatabase]` section in the config file is no longer supported.
- Deprecated SQL stored banners: the default setting for new installations is to disallow SQL stored banners.
- Deprecated popups and interstitials: it is no longer possible to create new popup or interstitial zones. Existing tags will continue to work as expected, until the functionality will be fully removed in a future version.

### Removed

- Removed obsolete P3P headers and settings.
- Removed local mode tags, previously deprecated in v5.3.0.
- Removed XML-RPC tags, previously deprecated in v5.3.0.
- Removed option to generate pop-unders, which are not allowed by modern browsers.
- Removed the possibility to configure the Operation Interval setting from the user interface, effectively deprecating non-standard usages. In fact using anything different from 60 minutes is complex, confusing, and fraught with danger.
- Removed the legacy _Client- Browser (Deprecated)_ and _Client- Operating System (Deprecated)_ delivery rules.

### Fixed

- `HEAD` requests to delivery scripts were previously executed and counted as proper requests, even though the ad payload would have been discarded.
- Fixed issue with the search functionality being case-sensitive when using a Postgres database.
- Changed the `OAGEO` cookie from session cookie to permanent, with a 30m expiration time. This should allow refreshing geo information for mobile users on the move.
- Fixed the definition of the `acls` and `acls_channel` tables so that they have a proper primary key.
- Fixed the definition of the `banners_vast_element` table in the IAB VAST Plugin to use a primary key and avoid the creation of an additional "banners_vast_element_seq" table on MySQL without any prefix.
- Fixed an issue preventing contract campaigns from working properly with hour of day limitation in non-UTC timezones or with campaigns having daily targets.
- Fixed improper handling of write errors when downloading GeoLiteCity database files.
- Fixed issue with search settings being reset when typing a new search keyword. Compact view is also the new default in order to keep resource usage low.
- Fixed an issue preventing webp banners from being displayed on Newsletter zones and when using Image Invocation Code.
- Fixed sorting by campaign type in the advertisers campaign screen.
- Improved command line installer by including the field name in form error messages and removing the unused -H option.
- Fixed command line installer not picking up the custom image store path and not setting permissions on .htaccess files.
- Fixed global settings help link.
- Fixed non-working sorting in the websites list inventory screen.
- Fixed avw.php logging an ad impression when requesting a non-existing zone.
- Fixed PHP 8.1+ compatibility issues in the republish maintenance script.
