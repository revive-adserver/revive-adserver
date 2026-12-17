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

namespace RV\Admin\Install;

/**
 * The steps of a wizard (OX_Admin_UI_Wizard) as the installer shows them,
 * see lib/templates/twig/install/_step.html.twig.
 */
final class WizardSteps
{
    /**
     * @param array<string, string> $aSteps The step names by id
     *
     * @return list<array{id: string, name: string, current: bool, done: bool}>
     */
    public static function build(array $aSteps, ?string $currentStepId, bool $addStepNo = true): array
    {
        $aWizardSteps = [];
        $currentReached = false;
        $i = 0;
        foreach ($aSteps as $stepId => $stepName) {
            $current = $stepId == $currentStepId;
            $currentReached = $currentReached || $current;
            $aWizardSteps[] = [
                'id' => (string) $stepId,
                'name' => $addStepNo ? (++$i) . '. ' . $stepName : $stepName,
                'current' => $current,
                'done' => !$currentReached,
            ];
        }

        return $aWizardSteps;
    }
}
