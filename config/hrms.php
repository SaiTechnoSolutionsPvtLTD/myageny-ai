<?php

return [
    /*
    |--------------------------------------------------------------------------
    | HRMS Attendance Geofence Range (in meters)
    |--------------------------------------------------------------------------
    |
    | Defines the default radius in meters around the office/branch within which
    | an employee is considered "Inside Office". Beyond this distance, attendance
    | is treated as "Outside Office" and requires an outside-office request.
    |
    */
    'attendance_radius_meters' => (float) env('HRMS_ATTENDANCE_RADIUS_METERS', 50.0),

    /*
    |--------------------------------------------------------------------------
    | HRMS Attendance GPS Tolerance Buffer (in meters)
    |--------------------------------------------------------------------------
    |
    | Accommodates normal civilian indoor GPS drift and satellite variance
    | (typically 5m–15m). An employee within (radius + tolerance) is accepted
    | as inside the office without falsely requiring outside-office approval.
    |
    */
    'attendance_gps_tolerance_meters' => (float) env('HRMS_ATTENDANCE_GPS_TOLERANCE_METERS', 15.0),

    /*
    |--------------------------------------------------------------------------
    | HRMS Checkout Activity Restriction Enabled
    |--------------------------------------------------------------------------
    |
    | When enabled (true), non-exempt employees must submit their required daily
    | activity (Sales Day Closing, CST Day Closing, or Timesheet) before they
    | can check out. When disabled (false), all employees can check out without
    | activity submission restrictions. Exempt roles can check out unconditionally.
    |
    */
    'checkout_activity_restriction_enabled' => (bool) env('HRMS_CHECKOUT_ACTIVITY_RESTRICTION_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | HR Notification Email
    |--------------------------------------------------------------------------
    |
    | Recipient email address for HR notifications (e.g., leave requests,
    | early checkout alerts, etc.).
    |
    */
    'hr_notification_email' => env('HRMS_NOTIFICATION_EMAIL', 'hr@saitechnosolutions.net'),

    /*
    |--------------------------------------------------------------------------
    | Standard Evening Checkout Time
    |--------------------------------------------------------------------------
    |
    | Standard evening checkout threshold (18:30:00 = 6:30 PM). Checkouts
    | before this time will trigger an early checkout alert to HR.
    |
    */
    'standard_checkout_time' => env('HRMS_STANDARD_CHECKOUT_TIME', '18:30:00'),

    /*
    |--------------------------------------------------------------------------
    | HRMS Daily Local Reminder Flags & Times (Mobile App)
    |--------------------------------------------------------------------------
    |
    | Controls whether the mobile app schedules local check-in, check-out, and
    | timesheet reminder notifications, along with their trigger times (HH:mm).
    |
    */
    'checkin_reminder_enabled' => (bool) env('HRMS_CHECKIN_REMINDER_ENABLED', true),
    'checkout_reminder_enabled' => (bool) env('HRMS_CHECKOUT_REMINDER_ENABLED', true),
    'timesheet_reminder_enabled' => (bool) env('HRMS_TIMESHEET_REMINDER_ENABLED', true),
    'checkin_reminder_time' => env('HRMS_CHECKIN_REMINDER_TIME', '09:30'),
    'checkout_reminder_time' => env('HRMS_CHECKOUT_REMINDER_TIME', '18:30'),
    'timesheet_reminder_time' => env('HRMS_TIMESHEET_REMINDER_TIME', '10:30'),
];
