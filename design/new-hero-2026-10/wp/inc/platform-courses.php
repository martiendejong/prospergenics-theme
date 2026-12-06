<?php
/**
 * Prospergenics Platform: courses track (JengoWork board "Prospergenics Platform").
 * Loader for this track's modules in inc/courses/. See docs/PLATFORM-BUILD.md.
 *
 * Cards #6355-#6364: course data model, /courses/ listing, course pages, lesson viewer,
 * enrolment, progress, PDF certificates with a public verification page, instructor pages,
 * the course wizard and the instructor dashboard. privacy.php: export/erase of enrolments and
 * certificates (audit ARC-12). notify.php: enrolment and certificate emails, the next course (ARC-20).
 * discussion.php: questions and replies under lessons (card #6464).
 * quiz.php: lesson quizzes (#6461). assignment.php: project assignments with mentor review (#6463). lite.php and notes.php: lessons on slow and costly
 * connections, video facades and the notes PDF (#6469).
 * listings.php: the courses in the jengo-listings system (Martien's courses) on /courses/ again.
 * language.php: a course in English and Dutch shows once, in the visitor's language (English when theirs is missing).
 * reminders.php: weekly learning reminders for inactive learners, with an opt-out (ARC-20, #6512).
 */

defined( 'ABSPATH' ) || exit;

foreach ( array( 'helpers', 'pdf', 'data-model', 'enrolment', 'certificate', 'routing', 'render', 'rest', 'instructor', 'privacy', 'notify', 'discussion', 'quiz', 'assignment', 'lite', 'notes', 'listings', 'language', 'reminders' ) as $prospergenics_courses_module ) {
	require __DIR__ . '/courses/' . $prospergenics_courses_module . '.php';
}
unset( $prospergenics_courses_module );
