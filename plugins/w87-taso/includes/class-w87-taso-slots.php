<?php
/**
 * Free times for a service on one day. Pure: no WordPress calls, so it is
 * unit tested on its own. Times are minutes since local midnight.
 *
 * @package W87Taso
 */

defined( 'ABSPATH' ) || exit;

/**
 * Availability.
 */
final class W87_Taso_Slots {

	/**
	 * "HH:MM" to minutes, or -1.
	 *
	 * @param string $t Time.
	 * @return int
	 */
	public static function minutes( $t ) {
		if ( ! preg_match( '/^(\d{1,2}):(\d{2})$/', trim( (string) $t ), $m ) || (int) $m[1] > 24 || (int) $m[2] > 59 ) {
			return -1;
		}
		return min( 1440, (int) $m[1] * 60 + (int) $m[2] );
	}

	/**
	 * Minutes to "HH:MM".
	 *
	 * @param int $m Minutes.
	 * @return string
	 */
	public static function hhmm( $m ) {
		return sprintf( '%02d:%02d', intdiv( (int) $m, 60 ), (int) $m % 60 );
	}

	/**
	 * Opening ranges for a weekday, cleaned: [[open, close], ...] in minutes.
	 *
	 * @param array $hours   Weekday (0 = Sunday) => [["09:00","17:00"], ...].
	 * @param int   $weekday 0-6.
	 * @return array<int,array{0:int,1:int}>
	 */
	public static function ranges( array $hours, $weekday ) {
		$out = array();
		foreach ( isset( $hours[ $weekday ] ) && is_array( $hours[ $weekday ] ) ? $hours[ $weekday ] : array() as $r ) {
			if ( ! is_array( $r ) || count( $r ) < 2 ) {
				continue;
			}
			$a = self::minutes( $r[0] );
			$b = self::minutes( $r[1] );
			if ( $a >= 0 && $b > $a ) {
				$out[] = array( $a, $b );
			}
		}
		usort(
			$out,
			static function ( $x, $y ) {
				return $x[0] - $y[0];
			}
		);
		return $out;
	}

	/**
	 * Start times that fit.
	 *
	 * A start fits when the appointment itself lies inside an opening range,
	 * it is at least $earliest, and the appointment with its buffers before
	 * and after does not overlap any taken block.
	 *
	 * @param array $ranges   Opening ranges from ranges().
	 * @param int   $duration Appointment length.
	 * @param int   $before   Buffer before.
	 * @param int   $after    Buffer after.
	 * @param int   $step     Minutes between offered starts.
	 * @param array $taken    Blocks already taken [[start, end], ...] (buffers included).
	 * @param int   $earliest Earliest start (minutes; -1 = none today, e.g. day in the past).
	 * @return string[] "HH:MM".
	 */
	public static function free( array $ranges, $duration, $before, $after, $step, array $taken, $earliest = 0 ) {
		$duration = max( 5, (int) $duration );
		$before   = max( 0, (int) $before );
		$after    = max( 0, (int) $after );
		$step     = max( 5, (int) $step );
		$out      = array();
		if ( $earliest < 0 || $earliest > 1440 ) {
			return $out;
		}
		foreach ( $ranges as $r ) {
			for ( $s = $r[0]; $s + $duration <= $r[1]; $s += $step ) {
				if ( $s < $earliest ) {
					continue;
				}
				$a  = $s - $before;
				$b  = $s + $duration + $after;
				$ok = true;
				foreach ( $taken as $t ) {
					if ( $a < $t[1] && $t[0] < $b ) {
						$ok = false;
						break;
					}
				}
				if ( $ok ) {
					$out[] = self::hhmm( $s );
				}
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Where two sets of opening ranges overlap. Pure.
	 *
	 * @param array $a Ranges [[open, close], ...].
	 * @param array $b Ranges.
	 * @return array
	 */
	public static function intersect( array $a, array $b ) {
		$out = array();
		foreach ( $a as $x ) {
			foreach ( $b as $y ) {
				$o = max( $x[0], $y[0] );
				$c = min( $x[1], $y[1] );
				if ( $o < $c ) {
					$out[] = array( $o, $c );
				}
			}
		}
		usort(
			$out,
			static function ( $p, $q ) {
				return $p[0] - $q[0];
			}
		);
		return $out;
	}
}
