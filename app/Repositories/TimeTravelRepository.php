<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Support\Carbon;

class TimeTravelRepository
{
    public function travel(string $location, Carbon $date, User $user): User
    {
        // user travels to the specified location and date
        $user->update(['location' => $location, 'traveled_to_date' => $date, 'traveled_at_date' => now()]);

        return $user;
    }

    public function return(User $user): User
    {
        // user returns to the present time
        $user->update(['location' => null, 'traveled_to_date' => now(), 'traveled_at_date' => now()]);

        return $user;
    }

     /**
     * Move one week into the agent's perspective future.
     */
    public function forward($user): User
    {
        // move one week into the agent's perspective future
        $this->ensureHasTravelTimestamps($user);

        // Agent-perspective "now" = traveled_to_date + (real time elapsed since traveled_at_date)
        $agentNow = $user->traveled_to_date->copy()
            ->addSeconds($user->traveled_at_date->diffInSeconds(now()));

        $user->update([
            'traveled_to_date' => $agentNow->copy()->addWeek(),
            'traveled_at_date' => now(),
        ]);
        return $user;
    }
    /**
     * Move one week into the agent's perspective past.
     */
    public function back(User $user): User
    {
        $this->ensureHasTravelTimestamps($user);

        $agentNow = $user->traveled_to_date->copy()
            ->addSeconds($user->traveled_at_date->diffInSeconds(now()));

        $user->update([
            'traveled_to_date' => $agentNow->copy()->subWeek(),
            'traveled_at_date' => now(),
        ]);

        return $user;
    }

    /**
     * Ensure timestamps exist before moving in time.
     * Prevents null dereferences if a brand new user calls forward/back.
     */
    private function ensureHasTravelTimestamps(User $user): void
    {
        if (is_null($user->traveled_to_date) || is_null($user->traveled_at_date)) {
            throw new \InvalidArgumentException('Cannot move forward/back before traveling; timestamps are not initialized.');
        }
    }

}
