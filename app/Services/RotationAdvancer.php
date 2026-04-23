<?php

namespace App\Services;

use App\Models\Chore;
use App\Models\ChoreTemplate;
use App\Models\User;
use Carbon\CarbonInterface;

class RotationAdvancer
{
    public function next(ChoreTemplate $template, CarbonInterface $generationDate): ?User
    {
        $rotation = $template->assignment_config['rotation'] ?? [];
        if (empty($rotation)) {
            return null;
        }

        $lastChore = Chore::query()
            ->where('chore_template_id', $template->id)
            ->orderByDesc('due_at')
            ->first(['assigned_user_id']);

        $startIndex = 0;
        if ($lastChore !== null) {
            $lastIdx = array_search($lastChore->assigned_user_id, $rotation, true);
            if ($lastIdx !== false) {
                $startIndex = ($lastIdx + 1) % count($rotation);
            }
        }

        // Walk up to count($rotation) positions to find an existing user.
        $len = count($rotation);
        for ($step = 0; $step < $len; $step++) {
            $idx = ($startIndex + $step) % $len;
            $user = User::find($rotation[$idx]);
            if ($user !== null) {
                return $user;
            }
        }

        return null;
    }
}
