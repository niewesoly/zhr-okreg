<?php
/**
 * Calendar test (wp eval-file): iCal recurrence, exceptions, moved events, daylight saving, privacy, saved copy. Fictional data.
 * Result: „OK n” or an exception.
 *
 * @package zhr-okreg-ustawienia
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit;
}
$n  = 0;
$ok = static function ( $condition, $description ) use ( &$n ) {
	if ( ! $condition ) {
		throw new RuntimeException( 'FAIL: ' . $description ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- test w WP-CLI.
	}
	++$n;
};

$previous        = get_option( ZHR_OKREG_OPTION, null );
$previous_events = get_option( 'zhr_okreg_events', null );
$previous_zone   = get_option( 'timezone_string' );
$queries         = 0;
$response        = null;
$http_filter     = static function ( $pre, $args, $url ) use ( &$queries, &$response ) {
	if ( ! str_contains( (string) $url, 'calendar.google.com' ) ) {
		return $pre;
	}
	++$queries;
	return $response;
};
add_filter( 'pre_http_request', $http_filter, 10, 3 );
try {
	update_option( 'timezone_string', 'Europe/Warsaw' );
	$date  = static fn( $t ) => new DateTimeImmutable( $t, new DateTimeZone( 'Europe/Warsaw' ) );
	$dates = static function ( $start, $rule, $limit = '2027-12-31' ) use ( $date ) {
		$r = zhr_okreg_ical_recurrence( $date( $start ), $rule, $date( $limit ) );
		return null === $r ? null : array_map( static fn( $d ) => $d->format( 'Y-m-d H:i' ), $r );
	};

	// Recurrence.
	$ok( array( '2027-01-05 18:00', '2027-01-19 18:00', '2027-02-02 18:00' ) === $dates( '2027-01-05 18:00', 'FREQ=WEEKLY;WKST=MO;INTERVAL=2;BYDAY=TU;UNTIL=20270202T170000Z' ), 'every second Tuesday, UNTIL in UTC inclusive' );
	$ok( array( '2027-01-07 10:00', '2027-01-08 10:00', '2027-01-14 10:00', '2027-01-15 10:00' ) === $dates( '2027-01-07 10:00', 'FREQ=WEEKLY;BYDAY=TH,FR;COUNT=4' ), 'weekly on two days, COUNT' );
	$ok( array( '2027-01-12 10:00', '2027-02-09 10:00', '2027-03-09 10:00' ) === $dates( '2027-01-12 10:00', 'FREQ=MONTHLY;COUNT=3;BYDAY=2TU' ), 'second Tuesday of the month' );
	$ok( array( '2027-01-31 10:00', '2027-02-28 10:00' ) === $dates( '2027-01-31 10:00', 'FREQ=MONTHLY;BYDAY=-1SU;COUNT=2' ), 'last Sunday of the month' );
	$ok( array( '2027-01-31 10:00', '2027-03-31 10:00' ) === $dates( '2027-01-31 10:00', 'FREQ=MONTHLY;COUNT=2' ), 'the 31st: months without it are left out' );
	$ok( array( '2027-01-10 00:00', '2027-04-10 00:00', '2027-07-10 00:00', '2027-10-10 00:00' ) === $dates( '2027-01-10', 'FREQ=YEARLY;BYMONTHDAY=10;BYMONTH=1,4,7,10' ), 'yearly in four months' );
	$ok( array( '2024-02-29 00:00', '2028-02-29 00:00' ) === $dates( '2024-02-29', 'FREQ=YEARLY', '2030-01-01' ), '29 February only in leap years' );
	$ok( array( '2027-01-01 08:00', '2027-01-04 08:00' ) === $dates( '2027-01-01 08:00', 'FREQ=DAILY;INTERVAL=3;COUNT=2' ), 'every third day' );
	$dst = zhr_okreg_ical_recurrence( $date( '2027-03-27 18:00' ), 'FREQ=DAILY;COUNT=2', $date( '2027-12-31' ) );
	$ok( '18:00' === $dst[1]->format( 'H:i' ) && 23 * HOUR_IN_SECONDS === $dst[1]->getTimestamp() - $dst[0]->getTimestamp(), 'daylight saving: the same local time' );
	$ok( null === $dates( '2027-01-01', 'FREQ=MONTHLY;BYDAY=MO,TU;BYSETPOS=-1' ) && null === $dates( '2027-01-01', 'FREQ=HOURLY' ) && null === $dates( '2027-01-01', 'FREQ=WEEKLY;BYDAY=XX' ), 'unsupported rules → null, never a wrong date' );

	// Feed: exceptions, moved occurrence, cancelled, private, call links, folded lines, all-day.
	$event = static fn( ...$lines ) => "BEGIN:VEVENT\r\n" . implode( "\r\n", $lines ) . "\r\nEND:VEVENT\r\n";
	$ical  = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\n"
		. $event( 'UID:a', 'SUMMARY:Zbiórka przykładowa', 'DTSTART;TZID=Europe/Warsaw:20270104T180000', 'DTEND;TZID=Europe/Warsaw:20270104T200000', 'RRULE:FREQ=WEEKLY;COUNT=4', 'EXDATE;TZID=Europe/Warsaw:20270111T180000', 'DESCRIPTION:TAJNY OPIS https://meet.example.invalid/x', 'X-GOOGLE-CONFERENCE:https://meet.google.com/abc', 'LOCATION:https://meet.google.com/abc-defg' )
		. $event( 'UID:a', 'RECURRENCE-ID;TZID=Europe/Warsaw:20270118T180000', 'SUMMARY:Zbiórka przeniesiona', 'DTSTART;TZID=Europe/Warsaw:20270119T170000', 'DTEND;TZID=Europe/Warsaw:20270119T190000', 'LOCATION:Przykładowo\\, ul. Leśna 1' )
		. $event( 'UID:b', 'SUMMARY:Biwak <b>zimowy</b> w b', ' ardzo długim wierszu', 'DTSTART;VALUE=DATE:20270115', 'DTEND;VALUE=DATE:20270118' )
		. $event( 'UID:c', 'SUMMARY:Odwołane', 'STATUS:CANCELLED', 'DTSTART:20270120T100000Z', 'DTEND:20270120T110000Z' )
		. $event( 'UID:d', 'SUMMARY:Prywatne', 'CLASS:PRIVATE', 'DTSTART:20270120T100000Z' )
		. $event( 'UID:e', 'SUMMARY:Dawne', 'DTSTART:20200120T100000Z', 'DTEND:20200120T110000Z' )
		. $event( 'UID:f', 'SUMMARY:Nieobsługiwane', 'DTSTART:20270120T100000Z', 'RRULE:FREQ=MONTHLY;BYDAY=MO;BYSETPOS=1' )
		. "END:VCALENDAR\r\n";
	$now   = $date( '2027-01-01' )->getTimestamp();
	$r     = zhr_okreg_ical_events( $ical, $now );
	$ok( array( 'Zbiórka przykładowa', 'Biwak zimowy w bardzo długim wierszu', 'Zbiórka przeniesiona', 'Zbiórka przykładowa' ) === array_column( $r['wydarzenia'], 'tytul' ) && 1 === $r['pominiete'], 'exception out, moved occurrence once, cancelled/private/past out, unsupported counted' );
	$ok( '' === $r['wydarzenia'][0]['miejsce'] && 'Przykładowo, ul. Leśna 1' === $r['wydarzenia'][2]['miejsce'] && ! preg_match( '/TAJNY|meet|http/', wp_json_encode( $r ) ), 'no descriptions or call links in stored data' );
	$ok( array( 'tytul', 'start', 'koniec', 'dzien', 'miejsce' ) === array_keys( $r['wydarzenia'][0] ), 'only five fields stored' );
	$ok( '15–17 stycznia 2027' === zhr_okreg_event_date( $r['wydarzenia'][1] ) || ! str_starts_with( get_locale(), 'pl' ), 'all-day event: last day inclusive' );
	$ok( str_contains( zhr_okreg_event_date( $r['wydarzenia'][0] ), ', 18:00–20:00' ), 'event with hours' );
	$ok( null === zhr_okreg_ical_events( '<html>login</html>', $now ) && null === zhr_okreg_ical_events( 'BEGIN:VCALENDAR', $now ), 'not a calendar / cut off → null' );

	// Saved copy: views never fetch, an error keeps the copy, a copy older than 7 days is not shown.
	$soon     = wp_date( 'Ymd', time() + 3 * DAY_IN_SECONDS );
	$reply    = static fn( $body, $code = 200 ) => array(
		'response' => array( 'code' => $code ),
		'headers'  => array(),
		'body'     => $body,
	);
	$render   = static fn( $attrs = '' ) => do_blocks( "<!-- wp:zhr-okreg/kalendarz $attrs/-->" );
	$response = $reply( "BEGIN:VCALENDAR\r\n" . $event( 'UID:x', 'SUMMARY:Kurs <script>alert(1)</script> & zabawa', "DTSTART;VALUE=DATE:$soon" ) . $event( 'UID:y', 'SUMMARY:Drugie', "DTSTART;VALUE=DATE:$soon" ) . 'END:VCALENDAR' );
	delete_option( 'zhr_okreg_events' );
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array( 'kalendarz_url' => 'https://calendar.google.com/calendar/embed?src=test%40group.calendar.google.com' ) ) );
	wp_set_current_user( 0 );
	$ok( ! str_contains( $render(), 'zo-events' ) && str_contains( $render(), 'Pokaż kalendarz z Google' ) && '' === trim( $render( '{"tylkoLista":true} ' ) ) && 0 === $queries, 'no copy yet: Google calendar after a click as before, no request' );
	do_action( ZHR_OKREG_CALENDAR_CRON );
	$h = $render();
	$ok( 1 === $queries && 2 === substr_count( $h, '<li class="zo-event">' ) && str_contains( $h, '&amp; zabawa' ) && ! str_contains( $h, '<script>alert' ), 'WP-Cron fetches, view shows escaped events' );
	$ok( 1 === substr_count( $render( '{"ile":1,"tylkoLista":true} ' ), '<li class="zo-event">' ) && ! str_contains( $render( '{"ile":1,"tylkoLista":true} ' ), '<button' ) && 1 === $queries, 'list only, number of events, no request' );
	$weekly        = $event( 'UID:w', 'SUMMARY:Zbiórka co tydzień', "DTSTART:{$soon}T160000Z", 'RRULE:FREQ=WEEKLY' );
	$later         = $event( 'UID:z', 'SUMMARY:Obóz letni', 'DTSTART;VALUE=DATE:' . wp_date( 'Ymd', time() + 300 * DAY_IN_SECONDS ) );
	$previous_copy = get_option( 'zhr_okreg_events' );
	update_option( 'zhr_okreg_events', zhr_okreg_ical_events( "BEGIN:VCALENDAR\r\n" . $weekly . $later . 'END:VCALENDAR', time() ) + array( 'czas' => time() ), false );
	$h = $render();
	$ok( 2 === substr_count( $h, '<li class="zo-event">' ) && str_contains( $h, 'Obóz letni' ) && 1 === substr_count( $h, 'Następny termin: ' ), 'weekly event shown once with its next date, a later camp still visible' );
	update_option( 'zhr_okreg_events', $previous_copy, false );
	$response = $reply( '', 503 );
	do_action( ZHR_OKREG_CALENDAR_CRON );
	$ok( str_contains( $render(), 'Drugie' ) && ! str_contains( $render(), 'zhr-okreg-brak' ), 'error: previous copy, visitor sees no hint' );
	$ok( str_contains( get_option( 'zhr_okreg_events' )['blad'], 'nie odpowiada' ), 'error recorded for the administrator' );
	$bad_answers = array(
		'nie odpowiada'                  => $reply( '', 429 ),
		'nie jest publiczny'             => $reply( '', 404 ),
		'nie ma kalendarza Google'       => $reply( '<!DOCTYPE html><html>Zaloguj się</html>' ),
		'nie ma kalendarza Google '      => $reply( '', 400 ),
		'nie odpowiada albo oddał tylko' => $reply( "BEGIN:VCALENDAR\r\n" . $weekly ),
	);
	foreach ( $bad_answers as $reason => $response ) {
		do_action( ZHR_OKREG_CALENDAR_CRON );
		$ok( str_contains( get_option( 'zhr_okreg_events' )['blad'], trim( $reason ) ) && str_contains( $render(), 'Drugie' ), "error reason: $reason, previous copy stays" );
	}
	update_option( 'zhr_okreg_events', array_merge( get_option( 'zhr_okreg_events' ), array( 'czas' => time() - 8 * DAY_IN_SECONDS ) ), false );
	$ok( ! str_contains( $render(), 'zo-events' ), 'copy older than 7 days is not shown' );
	update_option( ZHR_OKREG_OPTION, zhr_okreg_sanitize( array() ) );
	$ok( false === get_option( 'zhr_okreg_events' ), 'calendar address changed → old events deleted' );
} finally {
	remove_filter( 'pre_http_request', $http_filter, 10 );
	update_option( 'timezone_string', $previous_zone );
	delete_option( 'zhr_okreg_events' );
	if ( null !== $previous_events ) {
		update_option( 'zhr_okreg_events', $previous_events, false );
	}
	if ( null === $previous ) {
		delete_option( ZHR_OKREG_OPTION );
	} else {
		update_option( ZHR_OKREG_OPTION, $previous );
	}
	wp_unschedule_hook( ZHR_OKREG_CALENDAR_CRON );
}
WP_CLI::success( "OK $n" );
