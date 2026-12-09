<?php

namespace Ades4827\Sprintflow\Traits;

/**
 * @deprecated Use {@see PolymorphicUserstamps}: it eager loads creator/editor/destroyer of any guard
 *             and needs no `userstamp_guard`. It requires the `*_by_type` columns, see examples/Userstamps/README.md.
 */
trait MultiguardUserstamps
{
    use \Mattiverse\Userstamps\Traits\Userstamps;

    protected function getUserClass(): string
    {
        // put this var in your model to access in cron
        if (app()->runningInConsole()) {
            if($this->hasAttribute('userstamp_guard')) {
                if($this->userstamp_guard) {
                    foreach (config('auth.guards') as $guard_name => $guard) {
                        if ($guard_name === $this->userstamp_guard) {
                            return config('auth.providers.'.$guard['provider'].'.model', config('auth.providers.users.model'));
                        }
                    }
                }
            } else {
                throw new \RuntimeException('userstamp_guard is not set in model: '.class_basename($this));
            }
        }
        foreach (config('auth.guards') as $guard_name => $guard) {
            if (auth($guard_name)->check()) {
                return config('auth.providers.'.$guard['provider'].'.model', config('auth.providers.users.model'));
            }
        }
        return config('auth.providers.users.model');
    }
}
