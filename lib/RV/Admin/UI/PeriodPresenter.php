<?php

/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+
*/

declare(strict_types=1);

namespace RV\Admin\UI;

/**
 * The period form of partials/period-form.html.twig (statistics, audit
 * trail): the presets with the dates each stands for, which rv-admin.js
 * fills in when one is picked, and the period shown.
 */
final class PeriodPresenter
{
    /**
     * @param array<string, string> $presets Preset value => label; the ones
     *                                       starting with "all_" and
     *                                       "specific" have no dates of
     *                                       their own
     * @param array<string, string> $hidden  Other parameters the form keeps
     *
     * @return array{action: string, preset: string, start: string, end: string, presets: list<array{value: string, label: string, start: string, end: string}>, hidden: array<string, string>, first_weekday: int}
     */
    public static function present(string $action, array $presets, string $preset, ?string $start, ?string $end, array $hidden = []): array
    {
        $aPresets = [];
        $oDaySpan = new \OA_Admin_DaySpan();
        foreach ($presets as $value => $label) {
            $dates = ['', ''];
            if (!self::isUndated($value)) {
                $oDaySpan->setSpanPresetValue($value);
                $dates = [$oDaySpan->getStartDate()->format('%Y-%m-%d'), $oDaySpan->getEndDate()->format('%Y-%m-%d')];
            }
            $aPresets[] = ['value' => $value, 'label' => $label, 'start' => $dates[0], 'end' => $dates[1]];
        }

        $all = str_starts_with($preset, 'all_');

        return [
            'action' => $action,
            'preset' => $preset,
            'start' => $all ? '' : (string) $start,
            'end' => $all ? '' : (string) $end,
            'presets' => $aPresets,
            'hidden' => $hidden,
            'first_weekday' => (int) \OA_Admin_DaySpan::getBeginOfWeek(),
        ];
    }

    private static function isUndated(string $preset): bool
    {
        return 'specific' === $preset || str_starts_with($preset, 'all_');
    }
}
