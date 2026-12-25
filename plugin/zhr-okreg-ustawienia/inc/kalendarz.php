<?php
/**
 * Upcoming events from the district's public Google calendar (iCal). WP-Cron reads the feed every hour; page views use only
 * the saved copy. Stored and shown: title, date, time, place. Never stored: descriptions, call links, attendees.
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

const ZHR_OKREG_CALENDAR_CRON         = 'zhr_okreg_calendar_sync';
const ZHR_OKREG_CALENDAR_COPY_MAX_AGE = 7 * DAY_IN_SECONDS;

add_action( ZHR_OKREG_CALENDAR_CRON, 'zhr_okreg_calendar_fetch' );
add_action(
	'init',
	static function () {
		if ( ! wp_next_scheduled( ZHR_OKREG_CALENDAR_CRON ) ) {
			wp_schedule_event( time(), 'hourly', ZHR_OKREG_CALENDAR_CRON );
		}
	}
);
add_action(
	'update_option_' . ZHR_OKREG_OPTION,
	static function ( $old_value, $new_value ) {
		if ( ( $old_value['kalendarz_url'] ?? '' ) !== ( $new_value['kalendarz_url'] ?? '' ) ) {
			delete_option( 'zhr_okreg_events' ); // Never the previous calendar's events under the new address.
			wp_schedule_single_event( time(), ZHR_OKREG_CALENDAR_CRON );
		}
	},
	10,
	2
);

/**
 * Properties of one iCal component: name => list of [value, parameters].
 *
 * @param string $text Component lines (already unfolded).
 * @return array<string, array<int, array{0: string, 1: array<string, string>}>>
 */
function zhr_okreg_ical_properties( $text ) {
	$result = array();
	foreach ( preg_split( '/\r?\n/', $text ) as $line ) {
		if ( ! preg_match( '/^([A-Z-]+)((?:;[A-Z-]+=(?:"[^"]*"|[^;:"]*))*):(.*)$/s', $line, $m ) ) {
			continue;
		}
		preg_match_all( '/;([A-Z-]+)=("?)([^;:"]*)\2/', $m[2], $params, PREG_SET_ORDER );
		$result[ $m[1] ][] = array( $m[3], array_column( $params, 3, 1 ) );
	}
	return $result;
}

/**
 * iCal date: „20270110”, „20270110T100000” in the given zone, or „…Z” (UTC). Result in the site zone.
 *
 * @param string $value Value.
 * @param string $zone  TZID or ''.
 * @return DateTimeImmutable|null
 */
function zhr_okreg_ical_date( $value, $zone = '' ) {
	if ( ! preg_match( '/^(\d{8})(?:T(\d{6})(Z?))?$/', trim( $value ), $m ) ) {
		return null;
	}
	try {
		$tz = new DateTimeZone( empty( $m[3] ) ? ( '' !== $zone ? $zone : wp_timezone_string() ) : 'UTC' );
	} catch ( Exception $e ) {
		$tz = wp_timezone();
	}
	$date = DateTimeImmutable::createFromFormat( '!YmdHis', $m[1] . ( empty( $m[2] ) ? '000000' : $m[2] ), $tz );
	return $date ? $date->setTimezone( wp_timezone() ) : null;
}

/** Plain text of a title or place: iCal escapes, no links (e.g. a video call), up to 200 characters. */
function zhr_okreg_ical_text( $value ) {
	$value = str_replace( array( '\\n', '\\N', '\\,', '\\;', '\\\\' ), array( ' ', ' ', ',', ';', '\\' ), $value );
	return mb_substr( trim( preg_replace( '#\s*\b(?:https?://|www\.|meet\.google\.com|(?:\w+\.)?zoom\.us)\S*#iu', '', sanitize_text_field( $value ) ) ), 0, 200 );
}

/**
 * Days of a month matching BYDAY („2TU”, „-1SU”, „FR”) or BYMONTHDAY („10”, „-1”).
 *
 * @param DateTimeImmutable $month  First day of the month.
 * @param string[]          $byday  BYDAY values.
 * @param int[]             $bydays BYMONTHDAY values.
 * @return int[] Day numbers.
 */
function zhr_okreg_ical_month_days( $month, array $byday, array $bydays ) {
	$last  = (int) $month->format( 't' );
	$names = array( 'MO', 'TU', 'WE', 'TH', 'FR', 'SA', 'SU' );
	$first = (int) $month->format( 'N' ) - 1;
	$days  = array_filter( array_map( static fn( $d ) => $d < 0 ? $last + 1 + $d : $d, $bydays ), static fn( $d ) => $d >= 1 && $d <= $last );
	if ( $byday ) {
		$matching = array();
		foreach ( $byday as $rule ) {
			$weekday = array_search( substr( $rule, -2 ), $names, true );
			$nth     = (int) substr( $rule, 0, -2 );
			$all     = range( 1 + ( $weekday - $first + 7 ) % 7, $last, 7 );
			if ( 0 === $nth ) {
				$matching = array_merge( $matching, $all );
			} elseif ( isset( $all[ $nth > 0 ? $nth - 1 : count( $all ) + $nth ] ) ) {
				$matching[] = $all[ $nth > 0 ? $nth - 1 : count( $all ) + $nth ];
			}
		}
		$days = $bydays ? array_intersect( $days, $matching ) : $matching;
	}
	$days = array_unique( $days );
	sort( $days );
	return $days;
}

/**
 * Start dates of a recurring event up to a date. Local time stays the same across daylight saving changes.
 *
 * @param DateTimeImmutable $start First occurrence.
 * @param string            $rule  RRULE value.
 * @param DateTimeImmutable $limit Last date of interest.
 * @return DateTimeImmutable[]|null Null = a rule we do not support.
 */
function zhr_okreg_ical_recurrence( $start, $rule, $limit ) {
	parse_str( str_replace( ';', '&', $rule ), $r );
	$byday    = isset( $r['BYDAY'] ) ? explode( ',', $r['BYDAY'] ) : array();
	$bydays   = isset( $r['BYMONTHDAY'] ) ? array_map( 'intval', explode( ',', $r['BYMONTHDAY'] ) ) : array();
	$bymonth  = isset( $r['BYMONTH'] ) ? array_map( 'intval', explode( ',', $r['BYMONTH'] ) ) : array();
	$freq     = $r['FREQ'] ?? '';
	$interval = max( 1, (int) ( $r['INTERVAL'] ?? 1 ) );
	$known    = array( 'FREQ', 'INTERVAL', 'COUNT', 'UNTIL', 'WKST', 'BYDAY', 'BYMONTHDAY', 'BYMONTH' );
	if ( array_diff( array_keys( $r ), $known ) || ! in_array( $freq, array( 'DAILY', 'WEEKLY', 'MONTHLY', 'YEARLY' ), true )
		|| array_filter( $byday, static fn( $d ) => ! preg_match( in_array( $freq, array( 'DAILY', 'WEEKLY' ), true ) ? '/^(MO|TU|WE|TH|FR|SA|SU)$/' : '/^(-?[1-5])?(MO|TU|WE|TH|FR|SA|SU)$/', $d ) )
		|| ( 'WEEKLY' === $freq && $bydays ) || ( 'YEARLY' === $freq && $byday && ! $bymonth ) ) {
		return null;
	}
	$until = isset( $r['UNTIL'] ) ? zhr_okreg_ical_date( $r['UNTIL'] . ( 8 === strlen( $r['UNTIL'] ) ? 'T235959' : '' ) ) : null;
	if ( isset( $r['UNTIL'] ) && ! $until ) {
		return null;
	}
	$limit    = $until && $until < $limit ? $until : $limit;
	$count    = isset( $r['COUNT'] ) ? (int) $r['COUNT'] : PHP_INT_MAX;
	$names    = array( 'MO', 'TU', 'WE', 'TH', 'FR', 'SA', 'SU' );
	$dates    = array();
	$week_day = (int) array_search( $r['WKST'] ?? 'MO', $names, true );
	$week     = $start->modify( '-' . ( ( (int) $start->format( 'N' ) - 1 - $week_day + 7 ) % 7 ) . ' days' );
	for ( $i = 0; $i < 5000; $i++ ) {
		$step = $i * $interval;
		if ( 'DAILY' === $freq ) {
			$day    = $start->modify( "+$step days" );
			$period = $day;
			$found  = ( ! $byday || in_array( $names[ (int) $day->format( 'N' ) - 1 ], $byday, true ) ) && ( ! $bymonth || in_array( (int) $day->format( 'n' ), $bymonth, true ) ) && ( ! $bydays || in_array( (int) $day->format( 'j' ), zhr_okreg_ical_month_days( $day->modify( 'first day of this month' ), array(), $bydays ), true ) ) ? array( $day ) : array();
		} elseif ( 'WEEKLY' === $freq ) {
			$period = $week->modify( '+' . ( 7 * $step ) . ' days' );
			$found  = array();
			for ( $d = 0; $d < 7; $d++ ) {
				$day = $period->modify( "+$d days" );
				if ( in_array( $names[ (int) $day->format( 'N' ) - 1 ], $byday ? $byday : array( $names[ (int) $start->format( 'N' ) - 1 ] ), true ) && ( ! $bymonth || in_array( (int) $day->format( 'n' ), $bymonth, true ) ) ) {
					$found[] = $day;
				}
			}
		} else {
			$first  = $start->modify( 'first day of this month' );
			$period = 'MONTHLY' === $freq ? $first->modify( "+$step months" ) : $first->modify( 'first day of january' )->modify( "+$step years" );
			$months = 'MONTHLY' === $freq ? array( (int) $period->format( 'n' ) ) : ( $bymonth ? $bymonth : array( (int) $start->format( 'n' ) ) );
			sort( $months );
			$found = array();
			foreach ( $months as $m ) {
				if ( 'MONTHLY' === $freq && $bymonth && ! in_array( $m, $bymonth, true ) ) {
					continue;
				}
				$month = $period->setDate( (int) $period->format( 'Y' ), $m, 1 );
				foreach ( zhr_okreg_ical_month_days( $month, $byday, $byday || $bydays ? $bydays : array( (int) $start->format( 'j' ) ) ) as $d ) {
					$found[] = $month->setDate( (int) $month->format( 'Y' ), $m, $d );
				}
			}
		}
		foreach ( $found as $day ) {
			if ( $day < $start ) {
				continue;
			}
			if ( $day > $limit || count( $dates ) >= $count ) {
				return $dates;
			}
			$dates[] = $day;
		}
		if ( $period > $limit ) {
			return $dates;
		}
	}
	return $dates;
}

/**
 * Feed → events from today for a year ahead, in date order.
 *
 * @param string $ical Feed text.
 * @param int    $now  Current time.
 * @return array{wydarzenia: array<int, array{tytul: string, start: int, koniec: int, dzien: bool, miejsce: string}>, pominiete: int}|null Null = not a calendar.
 */
function zhr_okreg_ical_events( $ical, $now ) {
	if ( ! str_starts_with( ltrim( $ical ), 'BEGIN:VCALENDAR' ) || ! str_contains( $ical, 'END:VCALENDAR' ) ) {
		return null;
	}
	preg_match_all( '/^BEGIN:VEVENT\r?\n(.*?)^END:VEVENT/ms', preg_replace( '/\r?\n[ \t]/', '', $ical ), $blocks );
	$limit   = ( new DateTimeImmutable( '@' . ( $now + YEAR_IN_SECONDS ) ) )->setTimezone( wp_timezone() );
	$moved   = array();
	$single  = array();
	$skipped = 0;
	$parsed  = array_map( 'zhr_okreg_ical_properties', $blocks[1] );
	foreach ( $parsed as $e ) { // Changed or cancelled occurrences replace the ones from the rule.
		if ( isset( $e['RECURRENCE-ID'] ) ) {
			$original = zhr_okreg_ical_date( $e['RECURRENCE-ID'][0][0], $e['RECURRENCE-ID'][0][1]['TZID'] ?? '' );
			if ( $original ) {
				$moved[ ( $e['UID'][0][0] ?? '' ) . '|' . $original->getTimestamp() ] = true;
			}
		}
	}
	foreach ( $parsed as $e ) {
		$title = zhr_okreg_ical_text( $e['SUMMARY'][0][0] ?? '' );
		if ( '' === $title || 'CANCELLED' === ( $e['STATUS'][0][0] ?? '' ) || in_array( $e['CLASS'][0][0] ?? '', array( 'PRIVATE', 'CONFIDENTIAL' ), true ) ) {
			continue;
		}
		list( $value, $params ) = $e['DTSTART'][0] ?? array( '', array() );
		$start                  = zhr_okreg_ical_date( $value, $params['TZID'] ?? '' );
		if ( ! $start ) {
			++$skipped;
			continue;
		}
		$all_day = 8 === strlen( trim( $value ) );
		$end     = isset( $e['DTEND'] ) ? zhr_okreg_ical_date( $e['DTEND'][0][0], $e['DTEND'][0][1]['TZID'] ?? '' ) : null;
		$end     = $end && $end >= $start ? $end : ( $all_day ? $start->modify( '+1 day' ) : $start );
		$length  = $start->diff( $end );
		$dates   = array( $start );
		if ( isset( $e['RRULE'] ) && ! isset( $e['RECURRENCE-ID'] ) ) {
			$dates = zhr_okreg_ical_recurrence( $start, $e['RRULE'][0][0], $limit );
			if ( null === $dates ) {
				++$skipped;
				continue;
			}
			$except = array();
			foreach ( $e['EXDATE'] ?? array() as list( $list, $p ) ) {
				foreach ( explode( ',', $list ) as $x ) {
					$x = zhr_okreg_ical_date( $x, $p['TZID'] ?? '' );
					if ( $x ) {
						$except[ $x->getTimestamp() ] = true;
					}
				}
			}
			$uid   = $e['UID'][0][0] ?? '';
			$dates = array_filter( $dates, static fn( $d ) => ! isset( $except[ $d->getTimestamp() ] ) && ! isset( $moved[ $uid . '|' . $d->getTimestamp() ] ) );
		}
		foreach ( $dates as $d ) {
			$to = $d->add( $length );
			if ( $to->getTimestamp() > $now && $d <= $limit ) {
				$single[] = array(
					'tytul'   => $title,
					'start'   => $d->getTimestamp(),
					'koniec'  => $to->getTimestamp(),
					'dzien'   => $all_day,
					'miejsce' => zhr_okreg_ical_text( $e['LOCATION'][0][0] ?? '' ),
				);
			}
		}
	}
	usort( $single, static fn( $a, $b ) => array( $a['start'], $a['tytul'] ) <=> array( $b['start'], $b['tytul'] ) );
	$per_title = array();
	$single    = array_filter( // A weekly meeting must not push out later camps; 10 dates last longer than the 7-day copy.
		$single,
		static function ( $w ) use ( &$per_title ) {
			$per_title[ $w['tytul'] ] = ( $per_title[ $w['tytul'] ] ?? 0 ) + 1;
			return $per_title[ $w['tytul'] ] <= 10;
		}
	);
	return array(
		'wydarzenia' => array_slice( $single, 0, 200 ),
		'pominiete'  => $skipped,
	);
}

/** Reads the feed and saves the events (WP-Cron). On an error the previous copy stays and the reason is recorded. */
function zhr_okreg_calendar_fetch() {
	$url = zhr_okreg_calendar_ical( (string) ( zhr_okreg_settings()['kalendarz_url'] ?? '' ) );
	if ( '' === $url ) {
		delete_option( 'zhr_okreg_events' );
		return;
	}
	$response = wp_safe_remote_get(
		$url,
		array(
			'timeout'             => 10,
			'limit_response_size' => 4 * MB_IN_BYTES,
		)
	);
	$code     = (int) wp_remote_retrieve_response_code( $response );
	$ical     = (string) wp_remote_retrieve_body( $response );
	$events   = 200 === $code ? zhr_okreg_ical_events( $ical, time() ) : null;
	$saved    = (array) get_option( 'zhr_okreg_events', array() );
	if ( $events ) {
		$saved = $events + array(
			'czas' => time(),
			'blad' => $events['pominiete'] ? sprintf( 'Kalendarz: pominięte wydarzenia z regułą powtarzania, której strona nie obsługuje: %d.', $events['pominiete'] ) : '',
		);
	} else {
		$no_calendar   = 200 === $code ? ! str_starts_with( ltrim( $ical ), 'BEGIN:VCALENDAR' ) : ( $code >= 400 && $code < 500 && 429 !== $code );
		$saved['blad'] = match ( true ) {
			404 === $code => 'Kalendarz Google nie jest publiczny. W Kalendarzu Google: Ustawienia kalendarza → Uprawnienia dostępu → „Udostępnij publicznie”.',
			$no_calendar => 'Pod adresem z Ustawień okręgu nie ma kalendarza Google. Sprawdź adres kalendarza i czy kalendarz jest udostępniony publicznie.',
			default => 'Kalendarz Google chwilowo nie odpowiada albo oddał tylko część danych. Lista wydarzeń pochodzi z ostatniej kopii.',
		};
	}
	update_option( 'zhr_okreg_events', $saved, false );
}

/**
 * Next events from the saved copy (not older than 7 days), each title once; „nastepny” = start of its next date.
 * No copy → fetch scheduled in the background.
 *
 * @param int $limit How many.
 * @return array[]|null Null = no usable copy.
 */
function zhr_okreg_next_events( $limit ) {
	$saved = get_option( 'zhr_okreg_events' );
	if ( ! is_array( $saved ) ) {
		wp_schedule_single_event( time(), ZHR_OKREG_CALENDAR_CRON );
	}
	if ( ! isset( $saved['wydarzenia'], $saved['czas'] ) || $saved['czas'] + ZHR_OKREG_CALENDAR_COPY_MAX_AGE < time() ) {
		return null;
	}
	$result = array();
	foreach ( $saved['wydarzenia'] as $w ) {
		if ( $w['koniec'] <= time() ) {
			continue;
		}
		if ( isset( $result[ $w['tytul'] ] ) ) {
			$result[ $w['tytul'] ]['nastepny'] ??= $w['start'];
		} else {
			$result[ $w['tytul'] ] = $w;
		}
	}
	return array_slice( array_values( $result ), 0, $limit );
}

/**
 * Date in words: „10 stycznia 2027, 10:00–12:00”, all-day „10–12 stycznia 2027”.
 *
 * @param array $event Event.
 * @return string
 */
function zhr_okreg_event_date( array $event ) {
	$from = $event['start'];
	$to   = $event['dzien'] ? $event['koniec'] - HOUR_IN_SECONDS : $event['koniec']; // iCal: the end of an all-day event is the next midnight.
	$day  = static fn( $t ) => wp_date( 'j F Y', $t );
	$time = static fn( $t ) => wp_date( 'H:i', $t );
	if ( $day( $from ) === $day( $to ) ) {
		return wp_date( 'l, j F Y', $from ) . ( $event['dzien'] ? '' : ', ' . $time( $from ) . ( $to > $from ? '–' . $time( $to ) : '' ) );
	}
	if ( ! $event['dzien'] ) {
		return $day( $from ) . ', ' . $time( $from ) . ' – ' . $day( $to ) . ', ' . $time( $to );
	}
	if ( wp_date( 'Ym', $from ) === wp_date( 'Ym', $to ) ) {
		return wp_date( 'j', $from ) . '–' . $day( $to );
	}
	return wp_date( wp_date( 'Y', $from ) === wp_date( 'Y', $to ) ? 'j F' : 'j F Y', $from ) . ' – ' . $day( $to );
}

/**
 * List of the next events.
 *
 * @param int $limit How many.
 * @return string HTML; '' when there is no usable copy.
 */
function zhr_okreg_events_list( $limit ) {
	$events = zhr_okreg_next_events( $limit );
	if ( null === $events ) {
		return '';
	}
	if ( ! $events ) {
		return '<p class="zo-events__none">' . esc_html( 'W najbliższym roku nie ma jeszcze wydarzeń w kalendarzu.' ) . '</p>';
	}
	$html = '<ul class="zo-events">';
	foreach ( $events as $e ) {
		$html .= '<li class="zo-event"><span class="zo-event__badge" aria-hidden="true"><b>' . esc_html( wp_date( 'j', $e['start'] ) ) . '</b> ' . esc_html( mb_substr( wp_date( 'F', $e['start'] ), 0, 3 ) ) . '</span>'
			. '<div class="zo-event__text"><p class="zo-event__title">' . esc_html( $e['tytul'] ) . '</p><p class="zo-event__when"><time datetime="' . esc_attr( wp_date( $e['dzien'] ? 'Y-m-d' : 'c', $e['start'] ) ) . '">' . esc_html( zhr_okreg_event_date( $e ) ) . '</time></p>'
			. ( '' === $e['miejsce'] ? '' : '<p class="zo-event__place">' . esc_html( $e['miejsce'] ) . '</p>' )
			. ( isset( $e['nastepny'] ) ? '<p class="zo-event__next">' . esc_html( 'Następny termin: ' . wp_date( 'j F', $e['nastepny'] ) ) . '</p>' : '' ) . '</div></li>';
	}
	return $html . '</ul>';
}
