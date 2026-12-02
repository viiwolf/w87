<?php
/**
 * Background jobs on Action Scheduler when available, otherwise WP-Cron.
 *
 * @package W87Core
 */

namespace W87\Core;

defined( 'ABSPATH' ) || exit;

/**
 * A small queue for slow work such as image conversion or rebuilding the media
 * reference index. Jobs are stored in one option (not autoloaded) and processed
 * by one cron event within a time budget, so a page load is never slowed down.
 *
 * Handlers register on the w87_core_job_handlers filter as type => callable.
 * A handler receives the job args and the job, and returns true (done),
 * false (failed) or an array (new args: more work left, run again later).
 */
final class Jobs {

	const OPTION   = 'w87_core_jobs';
	const HOOK     = 'w87_core_run_jobs';
	const LOCK     = 'w87_core_jobs_lock';
	const GROUP    = 'w87-core';
	const BUDGET   = 20;
	const MAX_TRY  = 3;
	const MAX_KEEP = 50;

	const QUEUED  = 'queued';
	const RUNNING = 'running';
	const DONE    = 'done';
	const FAILED  = 'failed';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( self::HOOK, array( $this, 'run' ) );
	}

	/**
	 * Handlers by job type.
	 *
	 * @return array<string,callable>
	 */
	public static function handlers() {
		$handlers = array(
			'selftest' => array( __CLASS__, 'selftest' ),
		);
		/**
		 * Register background job handlers.
		 *
		 * @param array<string,callable> $handlers Type => callable.
		 */
		$handlers = apply_filters( 'w87_core_job_handlers', $handlers );
		return is_array( $handlers ) ? $handlers : array();
	}

	/**
	 * A job that does nothing, used to confirm the queue runs.
	 *
	 * @param array $args Args.
	 * @return bool|array
	 */
	public static function selftest( array $args ) {
		$steps = isset( $args['steps'] ) ? (int) $args['steps'] : 1;
		return $steps > 1 ? array( 'steps' => $steps - 1 ) : true;
	}

	/**
	 * All stored jobs.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function all() {
		$jobs = get_option( self::OPTION, array() );
		return is_array( $jobs ) ? $jobs : array();
	}

	/**
	 * Add a job and make sure the runner is scheduled.
	 *
	 * @param string $type Handler type.
	 * @param array  $args Arguments, stored as given. Never put secrets here.
	 * @return string Job id, or empty when the type is unknown.
	 */
	public function enqueue( $type, array $args = array() ) {
		$type = sanitize_key( $type );
		if ( ! isset( self::handlers()[ $type ] ) ) {
			return '';
		}
		$jobs        = $this->all();
		$id          = $type . '-' . wp_generate_password( 8, false, false );
		$jobs[ $id ] = self::make( $id, $type, $args, time() );
		$this->store( $jobs );
		$this->schedule();
		return $id;
	}

	/**
	 * Schedule the runner once.
	 *
	 * @return void
	 */
	public function schedule() {
		// Action Scheduler (shipped with WooCommerce) logs and retries runs, so use it when present.
		if ( function_exists( 'as_schedule_single_action' ) && function_exists( 'as_has_scheduled_action' ) ) {
			if ( ! as_has_scheduled_action( self::HOOK, array(), self::GROUP ) ) {
				as_schedule_single_action( time() + 5, self::HOOK, array(), self::GROUP );
			}
			return;
		}
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_single_event( time() + 5, self::HOOK );
		}
	}

	/**
	 * Which runner this site uses.
	 *
	 * @return string action-scheduler or wp-cron
	 */
	public static function runner() {
		return function_exists( 'as_schedule_single_action' ) ? 'action-scheduler' : 'wp-cron';
	}

	/**
	 * Cron callback. One runner at a time.
	 *
	 * @return void
	 */
	public function run() {
		if ( get_transient( self::LOCK ) ) {
			return;
		}
		set_transient( self::LOCK, 1, self::BUDGET * 3 );
		$start = microtime( true );
		$jobs  = self::process(
			$this->all(),
			self::handlers(),
			static function () use ( $start ) {
				return ( microtime( true ) - $start ) < self::BUDGET;
			},
			time()
		);
		$this->store( $jobs );
		delete_transient( self::LOCK );
		if ( self::pending( $jobs ) > 0 ) {
			$this->schedule();
		}
	}

	/**
	 * New job record. Pure.
	 *
	 * @param string $id   Id.
	 * @param string $type Type.
	 * @param array  $args Args.
	 * @param int    $now  Time.
	 * @return array<string,mixed>
	 */
	public static function make( $id, $type, array $args, $now ) {
		return array(
			'id'       => $id,
			'type'     => $type,
			'args'     => $args,
			'status'   => self::QUEUED,
			'attempts' => 0,
			'created'  => (int) $now,
			'updated'  => (int) $now,
			'error'    => '',
		);
	}

	/**
	 * Work through queued jobs while time is left. Pure apart from the handlers.
	 *
	 * @param array    $jobs     Jobs.
	 * @param array    $handlers Type => callable.
	 * @param callable $has_time Returns false when the budget is spent.
	 * @param int      $now      Time.
	 * @return array Updated jobs.
	 */
	public static function process( array $jobs, array $handlers, callable $has_time, $now ) {
		foreach ( $jobs as $id => $job ) {
			if ( ! call_user_func( $has_time ) ) {
				break;
			}
			if ( ! in_array( $job['status'], array( self::QUEUED, self::RUNNING ), true ) ) {
				continue;
			}
			$job['attempts'] = (int) $job['attempts'] + 1;
			$job['updated']  = (int) $now;
			if ( ! isset( $handlers[ $job['type'] ] ) || ! is_callable( $handlers[ $job['type'] ] ) ) {
				$job['status'] = self::FAILED;
				$job['error']  = 'No handler is registered for this job type.';
				$jobs[ $id ]   = $job;
				continue;
			}
			try {
				$result = call_user_func( $handlers[ $job['type'] ], (array) $job['args'], $job );
				if ( true === $result ) {
					$job['status'] = self::DONE;
					$job['error']  = '';
				} elseif ( is_array( $result ) ) {
					$job['status']   = self::RUNNING;
					$job['args']     = $result;
					$job['attempts'] = 0;
				} else {
					$job['status'] = $job['attempts'] >= self::MAX_TRY ? self::FAILED : self::QUEUED;
					$job['error']  = 'The handler reported a failure.';
				}
			} catch ( \Throwable $e ) {
				$job['status'] = $job['attempts'] >= self::MAX_TRY ? self::FAILED : self::QUEUED;
				$job['error']  = substr( $e->getMessage(), 0, 200 );
			}
			$jobs[ $id ] = $job;
		}
		return self::prune( $jobs );
	}

	/**
	 * Keep every open job and only the newest finished ones. Pure.
	 *
	 * @param array $jobs Jobs.
	 * @return array
	 */
	public static function prune( array $jobs ) {
		$finished = array_filter(
			$jobs,
			static function ( $job ) {
				return in_array( $job['status'], array( self::DONE, self::FAILED ), true );
			}
		);
		if ( count( $finished ) <= self::MAX_KEEP ) {
			return $jobs;
		}
		uasort(
			$finished,
			static function ( $a, $b ) {
				return (int) $a['updated'] - (int) $b['updated'];
			}
		);
		foreach ( array_slice( array_keys( $finished ), 0, count( $finished ) - self::MAX_KEEP ) as $old ) {
			unset( $jobs[ $old ] );
		}
		return $jobs;
	}

	/**
	 * Number of open jobs. Pure.
	 *
	 * @param array $jobs Jobs.
	 * @return int
	 */
	public static function pending( array $jobs ) {
		$n = 0;
		foreach ( $jobs as $job ) {
			if ( in_array( $job['status'], array( self::QUEUED, self::RUNNING ), true ) ) {
				++$n;
			}
		}
		return $n;
	}

	/**
	 * Counts by status, for diagnostics.
	 *
	 * @return array<string,int>
	 */
	public function summary() {
		$out = array_fill_keys( array( self::QUEUED, self::RUNNING, self::DONE, self::FAILED ), 0 );
		foreach ( $this->all() as $job ) {
			if ( isset( $out[ $job['status'] ] ) ) {
				++$out[ $job['status'] ];
			}
		}
		$out['next_run'] = (int) wp_next_scheduled( self::HOOK );
		$out['runner']   = self::runner();
		return $out;
	}

	/**
	 * Save jobs without autoloading them.
	 *
	 * @param array $jobs Jobs.
	 * @return void
	 */
	private function store( array $jobs ) {
		update_option( self::OPTION, $jobs, false );
	}
}
