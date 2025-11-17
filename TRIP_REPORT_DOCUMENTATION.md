# Trip Status and Counting Report

## Overview
This document provides a comprehensive explanation of how trips are tracked, counted, and their status is determined in the system.

---

## 1. How Trips Are Counted

### Definition of a Trip
A **trip** is defined as a continuous period of vehicle movement, represented by a "drive" group in the system.

### Trip Counting Logic
- **Location**: `Tobuli/Reports/Reports/TripSummaryReport.php` (lines 94-160)
- **Method**: The system counts trips by iterating through position groups and identifying groups with the key `'drive'`

```php
foreach ($groups as $group) {
    if ($group->getKey() === 'drive') {
        $tripCount++;
        // Process trip data...
    }
}
```

### Key Points:
1. Each "drive" group represents **one trip**
2. The trip count (`no_of_trip`) is the total number of drive groups found for a device within the report period
3. Trips are counted sequentially as they occur
4. Only completed drive groups (with both start and end positions) are counted

---

## 2. Trip Start and End

### Trip Start
A trip **starts** when:
- The device begins moving (speed exceeds minimum moving speed threshold)
- A new "drive" group is created via `groupStart('drive', $position)`
- **Location**: `Tobuli/History/Actions/GroupDrive.php` (line 13)

**Start Position Data Captured:**
- Start time (`start_time`)
- Start location (`start_location`)
- Start odometer reading (`start_odometer`)
- Start coordinates (`start_coordinate`) - *Note: Coordinates are captured but not displayed in the report view; only locations are shown*

### Trip End
A trip **ends** when:
- The device stops moving (speed falls below minimum moving speed threshold)
- The "drive" group is closed via `groupEnd('drive', $position)`
- **Location**: `Tobuli/History/Actions/GroupDrive.php` (line 15)

**End Position Data Captured:**
- End time (`end_time`)
- End location (`end_location`)
- End odometer reading (`end_odometer`)
- End coordinates (`end_coordinate`) - *Note: Coordinates are captured but not displayed in the report view; only locations are shown*

### Movement Detection
- The system monitors the `moving` property of each position
- When `position->moving` changes from `false` to `true`, a trip starts
- When `position->moving` changes from `true` to `false`, a trip ends

**Code Reference:**
```php
// GroupDrive.php
if ($position->moving) {
    $this->history->groupStart('drive', $position);  // Trip starts
} else {
    $this->history->groupEnd('drive', $position);    // Trip ends
}
```

---

## 3. Trip Status

### Status Determination
Trip status is determined by analyzing the group statistics (stats) collected during the trip period. The status indicates the primary activity state of the vehicle during the trip.

**Location**: `Tobuli/Reports/Reports/TripSummaryReport.php` (lines 861-910)

### Status Types and Priority

The system evaluates trip status in the following priority order:

#### 1. **Moving (Green - #00FF00)**
- **Condition**: Trip has `drive_duration > 0`
- **Meaning**: Vehicle was actively moving during the trip
- **Priority**: Highest (checked first)
- **Visual Indicator**: Green background color

#### 2. **Idle (Yellow - #FFFF00)**
- **Condition**: Trip has `engine_idle > 0` OR `engine_work > 0` (but no drive_duration)
- **Meaning**: Engine was on but vehicle was not moving
- **Priority**: Second
- **Visual Indicator**: Yellow background color

#### 3. **Stop (Red - #FF0000)**
- **Condition**: Trip has `stop_duration > 0` (but no drive_duration or engine_idle)
- **Meaning**: Vehicle was stopped during the trip
- **Priority**: Third
- **Visual Indicator**: Red background color

#### 4. **Inactive (Blue - #0000FF)**
- **Condition**: Trip has no significant activity (no drive_duration, engine_idle, or stop_duration)
- **Meaning**: Device was inactive or had minimal activity
- **Priority**: Lowest (default)
- **Visual Indicator**: Blue background color

#### 5. **Never Connected (Gray - #808080)**
- **Condition**: Device is not active (`$device->active === false`)
- **Meaning**: Device never connected or is offline
- **Priority**: Special case
- **Visual Indicator**: Gray background color

### Status Calculation Code
```php
protected function getTripStatusColor($group, $device)
{
    $hasDriveDuration = $group->stats()->has('drive_duration') && 
                       $group->stats()->get('drive_duration')->get() > 0;
    $hasEngineIdle = $group->stats()->has('engine_idle') && 
                    $group->stats()->get('engine_idle')->get() > 0;
    $hasStopDuration = $group->stats()->has('stop_duration') && 
                      $group->stats()->get('stop_duration')->get() > 0;
    $hasEngineWork = $group->stats()->has('engine_work') && 
                    $group->stats()->get('engine_work')->get() > 0;

    // Priority: Moving > Idle > Stop > Inactive
    if ($hasDriveDuration) {
        return '#00FF00'; // Green - Moving
    } elseif ($hasEngineIdle || $hasEngineWork) {
        return '#FFFF00'; // Yellow - Idle
    } elseif ($hasStopDuration) {
        return '#FF0000'; // Red - Stop
    } else {
        if (!$device->active) {
            return '#808080'; // Gray - Never Connected
        }
        return '#0000FF'; // Blue - Inactive
    }
}
```

---

## 4. Trip Statistics Collected

For each trip, the following statistics are collected and displayed:

### Time-Based Metrics
- **Running**: Total time vehicle was moving (`drive_duration`)
- **Idle**: Total time engine was on but vehicle not moving (`engine_idle`)
- **Stop**: Total time vehicle was stopped (`stop_duration`)
- **Inactive**: Total time device was inactive (calculated)
- **Work**: Total time engine was working (`engine_work`)

### Distance Metrics
- **Distance**: Distance traveled during this specific trip
- **Total Distance**: Cumulative distance from first trip to current trip
- **Start Odometer**: Odometer reading at trip start
- **End Odometer**: Odometer reading at trip end

### Speed Metrics
- **Average Speed**: Average speed during the trip (`speed_avg`)
- **Maximum Speed**: Maximum speed during the trip (`speed_max`)
- **Over Speed Count**: Number of times speed limit was exceeded

### Other Metrics
- **Running vs Stop Ratio**: Percentage breakdown of moving vs stopped time
- **Alerts**: Number of alerts/events during the trip
- **Driver**: Driver assigned to the trip (if any)

---

## 5. Visual Indicators in Reports

### Color Coding
The report uses background colors to quickly identify trip status:

| Status | Color | Hex Code | Meaning |
|--------|-------|-----------|---------|
| Moving | Green | #00FF00 | Vehicle was moving |
| Idle | Yellow | #FFFF00 | Engine on, not moving |
| Stop | Red | #FF0000 | Vehicle stopped |
| Inactive | Blue | #0000FF | No significant activity |
| Never Connected | Gray | #808080 | Device offline/inactive |

### Column-Specific Colors
Individual columns (Running, Idle, Stop, Inactive) also use color coding:
- **Running column**: Green if `drive_duration > 0`
- **Idle column**: Yellow if `engine_idle > 0`
- **Stop column**: Red if `stop_duration > 0`
- **Inactive column**: Blue if inactive time > 0

---

## 6. Report Display

### Main Summary Table
The report displays:
- One row per device showing aggregate statistics
- Total number of trips (`no_of_trip` column)
- Expandable rows to view individual trip details

### Trip Details (Expandable)
When a device row is expanded, individual trips are displayed showing:
- Start/End times and locations (coordinates are not displayed, only location addresses)
- Distance and odometer readings
- Status breakdown (Running, Idle, Stop, Inactive)
- Speed statistics
- Alerts and other metrics

**Location**: `Tobuli/Views/Frontend/Reports/partials/type_101.blade.php`

---

## 7. Technical Implementation Details

### Group System
- Trips are represented as "groups" in the history system
- Groups are created and managed by action classes in `Tobuli/History/Actions/`
- The `GroupDrive` class handles drive group creation/termination
- Groups track statistics through a `StatContainer`

### Position Processing
- Positions are processed sequentially
- Each position is evaluated for movement state
- Movement state changes trigger group start/end events
- Statistics are accumulated during the group's lifetime

### Data Flow
1. **Position Data** → Received from tracking devices
2. **Movement Detection** → `GroupDrive` detects movement changes
3. **Group Creation** → Drive groups created when movement starts
4. **Statistics Collection** → Stats accumulated during trip
5. **Group Closure** → Drive groups closed when movement stops
6. **Report Generation** → `TripSummaryReport` processes groups into trip data
7. **Display** → Blade template renders trip information

---

## 8. Summary

### Trip Counting
- ✅ Each "drive" group = 1 trip
- ✅ Counted sequentially as they occur
- ✅ Displayed in `no_of_trip` column

### Trip Start/End
- ✅ **Start**: When device begins moving (`position->moving = true`)
- ✅ **End**: When device stops moving (`position->moving = false`)
- ✅ Start/end positions capture time, location, coordinates, and odometer
- ✅ Report view displays locations instead of coordinates for better readability

### Trip Status
- ✅ Determined by analyzing group statistics
- ✅ Priority: Moving > Idle > Stop > Inactive
- ✅ Visual indicators (colors) for quick identification
- ✅ Status reflects the primary activity during the trip

---

## 9. Related Files

### Core Implementation
- `Tobuli/Reports/Reports/TripSummaryReport.php` - Main report generation logic
- `Tobuli/History/Actions/GroupDrive.php` - Drive group creation/termination
- `Tobuli/History/Group.php` - Group class definition
- `Tobuli/Views/Frontend/Reports/partials/type_101.blade.php` - Report display template

### Supporting Files
- `Tobuli/History/Actions/GroupDriveBusinessPrivate.php` - Business/private trip classification
- `Tobuli/History/Actions/GroupDriver.php` - Driver assignment to trips
- `app/Console/PositionsWriter.php` - Position processing and trip detection

---

**Document Version**: 1.0  
**Last Updated**: Based on current codebase analysis  
**Author**: System Documentation

