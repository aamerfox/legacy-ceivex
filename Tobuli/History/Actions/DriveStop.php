<?php

namespace Tobuli\History\Actions;


use Tobuli\History\Stats\Distance AS DistanceStat;
use Tobuli\History\Stats\Duration AS DurationStat;
use Tobuli\History\Stats\StatCount;

class DriveStop extends ActionStat
{
    /**
     * @var null|bool
     */
    protected $state;

    static public function required()
    {
        return [
            Duration::class,
            AppendDistance::class,
            AppendMoveState::class,
        ];
    }

    public function boot()
    {
        $this->registerStat('drive_distance', new DistanceStat());
        $this->registerStat('drive_duration', new DurationStat());
        $this->registerStat('drive_count', new StatCount());
        // Note: stop_duration is calculated as time between trips in TripSummaryReport, not here
        $this->registerStat('stop_count', new StatCount());
    }

    public function proccess($position)
    {
        if ($this->isChanged($position)) {
            switch ($position->moving) {
                case AppendMoveState::MOVING:
                    $this->history->applyStat("drive_count", 1);
                    break;
                case AppendMoveState::STOPED:
                    $this->history->applyStat("stop_count", 1);
                    break;
            }
        }

        $isMoving = $this->isStateCalcable($position, 'moving');

        switch ($isMoving) {
            case AppendMoveState::MOVING:
                // Running state: Only count when engine is ON AND device is moving
                if (isset($position->engine) && $position->engine === true) {
                    $this->history->applyStat("drive_duration", $position->duration);
                    $this->history->applyStat("drive_distance", $position->distance);
                }
                break;
            case AppendMoveState::STOPED:
                // Stop duration is now calculated as time between trips (engine_off to engine_on)
                // in TripSummaryReport, not during position processing
                // No need to apply stop_duration stat here
                break;
        }

        $this->state = $position->moving;
    }

    protected function isChanged($position)
    {
        return is_null($this->state) || $this->isStateChanged($position, 'moving');
    }

    protected function isResumeAfterOffline($position)
    {
        return 300 < $position->duration;
    }
}