<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

/**
 * Tempora.
 *
 * @package   local_tempora
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['agenda'] = 'Tempora: notices, campaigns and effects';
$string['banner_label'] = 'Your upcoming exams and assignments';
$string['cachedef_banner'] = 'Upcoming dates shown to each person';
$string['closes_day'] = 'Ends on {$a->day} at {$a->time}';
$string['closes_today'] = 'Ends today at {$a->time}';
$string['closes_tomorrow'] = 'Ends tomorrow at {$a->time}';
$string['date_day'] = '{$a->weekday} {$a->day} {$a->month}';
$string['date_months'] = 'January,February,March,April,May,June,July,August,September,October,November,December';
$string['date_weekdays'] = 'Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday';
$string['due_day'] = 'Due on {$a->day} at {$a->time}';
$string['due_today'] = 'Due today at {$a->time}';
$string['due_tomorrow'] = 'Due tomorrow at {$a->time}';
$string['error_nodate_assign'] = 'Enable the due date, under Availability. That is the date students are reminded of.';
$string['error_nodate_quiz'] = 'Set when the quiz opens or closes, under Timing. That is the date students are reminded of.';
$string['error_nothing'] = 'Choose at least one reminder, or turn on the countdown.';
$string['form_banner'] = 'Countdown';
$string['form_banner_label_assign'] = 'Show it to students from the first reminder until the due date';
$string['form_banner_label_quiz'] = 'Show it to students from the first reminder until the exam starts';
$string['form_header_assign'] = 'Due date reminders';
$string['form_header_quiz'] = 'Exam reminders';
$string['form_on_assign'] = 'Remind students';
$string['form_on_assign_help'] = 'Tempora takes the due date from this assignment. If you change it, reminders follow. Students with an extension or their own date are reminded of theirs. Anyone who has already submitted gets nothing more; a draft does not count as submitted. In group assignments, one submission for the group is enough. If a reminder\'s time has already passed when you turn this on, only the latest one is sent, within a few minutes.';
$string['form_on_label_assign'] = 'Remind the students of this course who have not submitted yet';
$string['form_on_label_quiz'] = 'This quiz is an exam: remind the students of this course';
$string['form_on_quiz'] = 'Remind students';
$string['form_on_quiz_help'] = 'Tempora takes the date from this quiz: the opening date or, if there is none, the closing date. If you change it, reminders follow. Students with their own date are reminded of theirs. Anyone who has already started the exam gets nothing more. If a reminder\'s time has already passed when you turn this on, only the latest one is sent, within a few minutes.';
$string['form_reminders'] = 'Send a reminder';
$string['form_status'] = 'Saved reminders';
$string['hide'] = 'Hide';
$string['left'] = 'Time left';
$string['left_days'] = '{$a->d} d {$a->h} h';
$string['left_hours'] = '{$a->h} h {$a->m} min';
$string['left_minutes'] = '{$a->m} min';
$string['message_body_assign'] = 'You have not submitted "{$a->exam}", in {$a->course}, yet. {$a->whenfull}.';
$string['message_body_offline'] = 'Assignment "{$a->exam}", in {$a->course}. {$a->whenfull}.';
$string['message_body_quiz'] = 'Your exam "{$a->exam}", in {$a->course}, {$a->when}.';
$string['message_hello'] = 'Hi {$a->firstname},';
$string['message_subject'] = '{$a->exam}: {$a->when}';
$string['messageprovider:exam'] = 'Exam and assignment reminders';
$string['more_many'] = '{$a} more dates';
$string['more_one'] = '1 more date';
$string['open_now'] = 'Open now';
$string['opens_day'] = 'Starts on {$a->day} at {$a->time}';
$string['opens_today'] = 'Starts today at {$a->time}';
$string['opens_tomorrow'] = 'Starts tomorrow at {$a->time}';
$string['pluginname'] = 'Tempora SOLΞ';
$string['privacy:cmid'] = 'The exam or assignment';
$string['privacy:examtime'] = 'Its date';
$string['privacy:message'] = 'Reminders are sent as Moodle notifications.';
$string['privacy:reminder'] = 'Which reminder it was';
$string['privacy:sent'] = 'Reminders already sent, kept for 90 days after the date so nobody gets one twice.';
$string['privacy:timesent'] = 'When it was sent';
$string['privacy:userid'] = 'Who received it';
$string['reminder_14d'] = '14 days before';
$string['reminder_1d'] = '1 day before';
$string['reminder_1h'] = '1 hour before';
$string['reminder_2h'] = '2 hours before';
$string['reminder_3d'] = '3 days before';
$string['reminder_7d'] = '7 days before';
$string['see_assign'] = 'View assignment';
$string['see_quiz'] = 'View exam';
$string['settings_about'] = 'Nothing is sent until a teacher turns reminders on in a quiz ("Exam reminders") or an assignment ("Due date reminders"). Moodle also has its own notices: one about 48 hours before a quiz opens or an assignment is due, and another listing assignments due in the next 7 days. If you do not want students to get both, turn them off in Site administration > Messaging > Notification settings.';
$string['settings_colour'] = 'Countdown colour';
$string['settings_licence'] = 'Open source (GPL)';
$string['settings_where'] = 'Where the countdown is shown';
$string['settings_where_all'] = 'Across the whole site';
$string['settings_where_course'] = 'Only inside the course';
$string['settings_where_desc'] = 'It is never shown while a student is doing an exam.';
$string['settings_where_none'] = 'Nowhere';
$string['status_late'] = 'Not sent: its time had already passed';
$string['status_line'] = '{$a->day}, {$a->time}';
$string['status_now'] = 'Goes out in a few minutes';
$string['status_sent'] = 'Sent to {$a}';
$string['status_students_assign'] = 'Students who can submit this assignment: {$a}. Some may have their own date.';
$string['status_students_quiz'] = 'Students who can take this exam: {$a}. Some may have their own date.';
$string['status_waiting'] = 'Waiting';
$string['task'] = 'Send exam and assignment reminders';
