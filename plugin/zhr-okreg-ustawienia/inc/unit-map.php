<?php
/**
 * Map of the district: outline of the selected voivodeships and one marker per town with the number of its groups and troops.
 * Everything comes from the saved registry copy; displaying the map never queries the registry.
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

/** Narrowest map we lay markers out for (px): a 320 px phone. A wider map only adds space between them. */
const ZHR_OKREG_MAP_WIDTH = 278;
/** Smallest distance between marker centres on the narrowest map (px): a 44 px touch target and a little air. */
const ZHR_OKREG_MAP_SPACING = 46;

/**
 * Towns with units to join (parent units and „Inne” are not counted): name => number and mean position of its units.
 *
 * @param array $groups Units from zhr_okreg_district_units().
 * @return array<string, array{n: int, lat: float, lng: float}>
 */
function zhr_okreg_map_towns( array $groups ) {
	$towns = array();
	foreach ( array_diff_key( $groups, array_flip( array( 'hufce', 'inne' ) ) ) as $list ) {
		foreach ( $list as $j ) {
			if ( isset( $j['lat'], $j['lng'], $j['miasto'] ) && '' !== $j['miasto'] ) {
				$towns[ $j['miasto'] ][ $j['km'] ? 'around' : 'in' ][] = array( $j['lat'], $j['lng'] );
			}
		}
	}
	$collator = class_exists( 'Collator' ) ? new Collator( 'pl_PL' ) : null;
	uksort( $towns, static fn( $a, $b ) => $collator ? $collator->compare( (string) $a, (string) $b ) : strcasecmp( (string) $a, (string) $b ) );
	return array_map(
		static function ( $t ) {
			$points = $t['in'] ?? $t['around'];
			return array(
				'n'   => count( $t['in'] ?? array() ) + count( $t['around'] ?? array() ),
				'lat' => array_sum( array_column( $points, 0 ) ) / count( $points ),
				'lng' => array_sum( array_column( $points, 1 ) ) / count( $points ),
			);
		},
		$towns
	);
}

/** Town name as on a map: the usual abbreviations of long adjectives. */
function zhr_okreg_map_label( $town ) {
	return str_replace( array( 'Małopolski', 'Wielkopolski', 'Mazowiecki', 'Pomorski', 'Podlaski', 'Śląski' ), array( 'Młp.', 'Wlkp.', 'Maz.', 'Pom.', 'Podl.', 'Śl.' ), (string) $town );
}

/** Area shared by two boxes [x1, y1, x2, y2]. */
function zhr_okreg_map_overlap( array $a, array $b ) {
	return max( 0, min( $a[2], $b[2] ) - max( $a[0], $b[0] ) ) * max( 0, min( $a[3], $b[3] ) - max( $a[1], $b[1] ) );
}

/**
 * Label box next to a marker.
 *
 * @param array $p     Marker: x, y, side (r, l, t, b).
 * @param float $width Label width.
 * @return float[]
 */
function zhr_okreg_map_label_box( array $p, $width ) {
	list( $x, $y, $side ) = $p;
	return match ( $side ) {
		'r' => array( $x + 18, $y - 9, $x + 20 + $width, $y + 9 ),
		'l' => array( $x - 20 - $width, $y - 9, $x - 18, $y + 9 ),
		't' => array( $x - $width / 2, $y - 36, $x + $width / 2, $y - 17 ),
		default => array( $x - $width / 2, $y + 17, $x + $width / 2, $y + 36 ),
	};
}

/** Distance of a point from the segment a–b. */
function zhr_okreg_map_segment_distance( array $a, array $b, array $p ) {
	$dx = $b[0] - $a[0];
	$dy = $b[1] - $a[1];
	$l  = $dx * $dx + $dy * $dy;
	$u  = $l > 0 ? max( 0, min( 1, ( ( $p[0] - $a[0] ) * $dx + ( $p[1] - $a[1] ) * $dy ) / $l ) ) : 0;
	return hypot( $a[0] + $u * $dx - $p[0], $a[1] + $u * $dy - $p[1] );
}

/**
 * Places markers and labels: as close to the town as possible, at least ZHR_OKREG_MAP_SPACING apart, labels free of markers,
 * of other labels and of the map edge. Simulated annealing with a fixed seed: the same towns always give the same map.
 *
 * @param array $points Town => [x, y] on a map ZHR_OKREG_MAP_WIDTH wide.
 * @param float $height Map height.
 * @return array<string, array{0: float, 1: float, 2: string, 3: bool}> Town => x, y, label side, whether the label fits.
 */
function zhr_okreg_map_place( array $points, $height ) {
	$names  = array_keys( $points );
	$home   = array_values( $points );
	$n      = count( $names );
	$widths = array_map( static fn( $t ) => mb_strlen( zhr_okreg_map_label( $t ) ) * 7.4 + 2, $names );
	$pin    = static fn( $p ) => array( $p[0] - 18, $p[1] - 18, $p[0] + 18, $p[1] + 18 );
	$cost   = static function ( $i, array $p ) use ( $home, $widths, $n, $height, $pin ) {
		$me  = $p[ $i ];
		$box = zhr_okreg_map_label_box( $me, $widths[ $i ] );
		$e   = .02 * ( ( $me[0] - $home[ $i ][0] ) ** 2 + ( $me[1] - $home[ $i ][1] ) ** 2 );
		$e  += 60 * ( max( 0, -2 - $box[0] ) + max( 0, $box[2] - ZHR_OKREG_MAP_WIDTH - 2 ) + max( 0, 20 - $me[0] ) + max( 0, $me[0] - ZHR_OKREG_MAP_WIDTH + 20 ) + max( 0, 20 - $me[1] ) + max( 0, $me[1] - $height + 20 ) );
		for ( $o = 0; $o < $n; $o++ ) {
			if ( $o === $i ) {
				continue;
			}
			$other = $p[ $o ];
			$away  = hypot( $me[0] - $other[0], $me[1] - $other[1] );
			if ( $away > 2 * ZHR_OKREG_MAP_WIDTH / 3 ) {
				continue; // Too far to touch: nothing below can apply.
			}
			$other_box = zhr_okreg_map_label_box( $other, $widths[ $o ] );
			$e        += 30 * max( 0, ZHR_OKREG_MAP_SPACING - $away )
				+ zhr_okreg_map_overlap( $box, $pin( $other ) ) + zhr_okreg_map_overlap( $other_box, $pin( $me ) ) + 3 * zhr_okreg_map_overlap( $box, $other_box )
				+ 15 * max( 0, 22 - zhr_okreg_map_segment_distance( $home[ $i ], $me, $other ) ) + 15 * max( 0, 22 - zhr_okreg_map_segment_distance( $home[ $o ], $other, $me ) );
		}
		return $e;
	};

	$seed   = 1;
	$random = static function () use ( &$seed ) {
		$seed = ( $seed * 1103515245 + 12345 ) & 0x7fffffff;
		return $seed / 0x7fffffff;
	};
	$steps  = 1500 * $n;
	$best   = array( INF, array() );
	for ( $run = $n > 12 ? 2 : 0; $run < 3; $run++ ) { // One run for a big district (about 1 s), three for a small one.
		$p = array_map( static fn( $h ) => array( $h[0], $h[1], 'r' ), $home );
		for ( $s = 0; $s < $steps; $s++ ) {
			$left = 1 - $s / $steps;
			$i    = min( $n - 1, (int) ( $random() * $n ) );
			$next = $p;
			if ( $random() < .25 ) {
				$next[ $i ][2] = array( 'r', 'l', 't', 'b' )[ min( 3, (int) ( $random() * 4 ) ) ];
			} else {
				$reach          = 2 + 40 * $left;
				$next[ $i ][0] += ( $random() + $random() - 1 ) * $reach;
				$next[ $i ][1] += ( $random() + $random() - 1 ) * $reach;
			}
			$change = $cost( $i, $next ) - $cost( $i, $p );
			if ( $change < 0 || $random() < exp( -$change / ( 60 * $left ** 3 + .02 ) ) ) {
				$p = $next;
			}
		}
		$total = array_sum( array_map( static fn( $i ) => $cost( $i, $p ), array_keys( $p ) ) );
		if ( $total < $best[0] ) {
			$best = array( $total, $p );
		}
	}

	$p = $best[1];
	// The spacing is a rule, not a wish: push apart what a crowded map left too close.
	for ( $s = 0; $s < 500; $s++ ) {
		$moved = false;
		for ( $i = 0; $i < $n; $i++ ) {
			for ( $o = $i + 1; $o < $n; $o++ ) {
				$dx   = $p[ $o ][0] - $p[ $i ][0];
				$dy   = $p[ $o ][1] - $p[ $i ][1];
				$away = hypot( $dx, $dy );
				if ( $away < 45 ) {
					$push        = $away > 0 ? ( 45.5 - $away ) / $away / 2 : 0;
					$p[ $i ][0] -= $dx * $push;
					$p[ $i ][1] -= $dy * $push;
					$p[ $o ][0] += $dx * $push + ( $away > 0 ? 0 : 1 );
					$p[ $o ][1] += $dy * $push;
					$moved       = true;
				}
			}
			$p[ $i ][0] = max( 18, min( ZHR_OKREG_MAP_WIDTH - 18, $p[ $i ][0] ) );
			$p[ $i ][1] = max( 18, min( $height - 18, $p[ $i ][1] ) );
		}
		if ( ! $moved ) {
			break;
		}
	}
	$boxes = array();
	$out   = array();
	foreach ( $names as $i => $name ) {
		foreach ( array( $p[ $i ][2], 'r', 'l', 't' ) as $side ) { // Never past the map edge: even a hidden label would widen the page on a phone.
			$p[ $i ][2] = $side;
			$box        = zhr_okreg_map_label_box( $p[ $i ], $widths[ $i ] );
			if ( $box[0] >= -8 && $box[2] <= ZHR_OKREG_MAP_WIDTH + 8 ) {
				break;
			}
		}
		$fits = $box[0] >= -8 && $box[2] <= ZHR_OKREG_MAP_WIDTH + 8;
		foreach ( $p as $o => $other ) {
			$fits = $fits && ( $o === $i || zhr_okreg_map_overlap( $box, $pin( $other ) ) < 12 );
		}
		foreach ( $boxes as $other_box ) {
			$fits = $fits && zhr_okreg_map_overlap( $box, $other_box ) < 12;
		}
		if ( $fits ) {
			$boxes[] = $box;
		}
		$out[ $name ] = array( round( $p[ $i ][0], 1 ), round( $p[ $i ][1], 1 ), $p[ $i ][2], $fits );
	}
	return $out;
}

/**
 * Saved layout of the current towns; counted again only when the towns or their positions change.
 *
 * @param array $points See zhr_okreg_map_place().
 * @param float $height Map height.
 * @return array
 */
function zhr_okreg_map_layout( array $points, $height ) {
	$key   = md5( '2' . wp_json_encode( array( $points, $height ) ) ); // Change the number together with the placement rule.
	$saved = get_option( 'zhr_okreg_unit_map', array() );
	if ( ( $saved['key'] ?? '' ) !== $key ) {
		$saved = array(
			'key'    => $key,
			'layout' => zhr_okreg_map_place( $points, $height ),
		);
		update_option( 'zhr_okreg_unit_map', $saved, false );
	}
	return $saved['layout'];
}

/**
 * Map HTML: decorative outline and a list of towns. A town is a link to the unit directory or, inside the directory, a button.
 *
 * @param array    $groups Units from zhr_okreg_district_units().
 * @param string[] $codes  Voivodeship codes.
 * @param string   $url    Address of the directory; '' = buttons for the directory script.
 * @return string '' when no town has a unit to join.
 */
function zhr_okreg_map_html( array $groups, array $codes, $url = '' ) {
	$towns = zhr_okreg_map_towns( $groups );
	$areas = array_intersect_key( zhr_okreg_boundaries(), array_flip( $codes ) );
	if ( ! $towns || ! $areas ) {
		return '';
	}
	$boxes = array_column( $areas, 'bbox' );
	$west  = min( array_column( $boxes, 0 ) );
	$south = min( array_column( $boxes, 1 ) );
	$east  = max( array_column( $boxes, 2 ) );
	$north = max( array_column( $boxes, 3 ) );
	$scale = 1000 / ( $east - $west ); // Drawing 1000 units wide.
	$ratio = $scale / cos( deg2rad( ( $south + $north ) / 2 ) );
	$small = ZHR_OKREG_MAP_WIDTH / 1000;
	$tall  = (int) round( ( $north - $south ) * $ratio );
	$pad   = (int) ceil( max( 0, ( 8 * count( $towns ) - 10 ) / $small - $tall ) / 2 ); // A low map with many towns gets room above and below: the marker spacing needs about 8 px of height per town.
	$tall += 2 * $pad;
	$xy    = static fn( $lng, $lat ) => array( ( $lng - $west ) * $scale, ( $north - $lat ) * $ratio + $pad );

	$outline = '';
	foreach ( $areas as $area ) {
		foreach ( $area['pierscienie'] as $ring ) {
			$outline .= 'M' . implode( ' ', array_map( static fn( $p ) => implode( ',', array_map( 'round', $xy( $p[0], $p[1] ) ) ), $ring ) ) . 'Z';
		}
	}
	$points = array_map( static fn( $t ) => array_map( static fn( $v ) => round( $v * $small, 1 ), $xy( $t['lng'], $t['lat'] ) ), $towns );
	$layout = zhr_okreg_map_layout( $points, round( $tall * $small ) );

	$leads = '';
	$items = '';
	foreach ( $towns as $town => $t ) {
		$town                        = (string) $town;
		list( $x, $y, $side, $fits ) = $layout[ $town ];
		list( $hx, $hy )             = array_map( static fn( $v ) => round( $v / $small ), $points[ $town ] );
		$leads                      .= sprintf( '<path d="M%d %dL%d %d"/><circle cx="%1$d" cy="%2$d" r="8"/>', $hx, $hy, round( $x / $small ), round( $y / $small ) );
		$label                       = zhr_okreg_map_label( $town );
		$inside                      = '<b aria-hidden="true">' . (int) $t['n'] . '</b><span class="zo-map__town' . ( $fits ? '' : ' is-tight' ) . '">' . esc_html( $label ) . '</span><span class="screen-reader-text">' . esc_html( ( $label === $town ? '' : ' (' . $town . ')' ) . ': ' . $t['n'] . ' ' . zhr_okreg_plural( $t['n'], 'gromada albo drużyna', 'gromady i drużyny', 'gromad i drużyn' ) ) . '</span>';
		$items                      .= sprintf( '<li class="is-%s" style="left:%s%%;top:%s%%">', $side, round( $x / ZHR_OKREG_MAP_WIDTH * 100, 2 ), round( $y / ( $tall * $small ) * 100, 2 ) )
			. ( '' === $url ? '<button type="button" data-town="' . esc_attr( $town ) . '" aria-pressed="false">' . $inside . '</button>' : '<a href="' . esc_url( add_query_arg( 'miejscowosc', rawurlencode( $town ), $url ) ) . '">' . $inside . '</a>' ) . '</li>';
	}

	$relief = json_decode( (string) file_get_contents( plugin_dir_path( __DIR__ ) . 'dane/relief.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- plik lokalny wtyczki.
	$clip   = wp_unique_id( 'zo-map-' );
	return '<div class="zo-map"><svg viewBox="-4 -4 1008 ' . ( $tall + 8 ) . '" aria-hidden="true" focusable="false"><defs><clipPath id="' . $clip . '"><path d="' . $outline . '"/></clipPath></defs><path class="zo-map__land" d="' . $outline . '"/>'
		. '<g clip-path="url(#' . $clip . ')"><path class="zo-map__relief" transform="scale(' . round( 1000 / $relief['w'], 4 ) . ' ' . round( $tall / $relief['h'], 4 ) . ')" d="' . esc_attr( implode( '', $relief['paths'] ) ) . '"/></g>'
		. '<path class="zo-map__border" d="' . $outline . '"/><g class="zo-map__leads">' . $leads . '</g></svg><ul aria-label="Miejscowości z gromadami i drużynami">' . $items . '</ul></div>';
}
