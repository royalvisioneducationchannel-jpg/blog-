<?php
defined( 'ABSPATH' ) || exit;

/** wp-admin screens: applications, settings and Google Sheet setup. */
class AFEIC_MP_Admin {

	const PAGE = 'afeic-members';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		foreach ( array( 'decide', 'edit', 'delete', 'export', 'settings', 'newkey', 'testmail', 'resend', 'makepage', 'add' ) as $action ) {
			add_action( 'admin_post_afeic_' . $action, array( __CLASS__, 'do_' . $action ) );
		}
	}

	private static function cap() {
		return 'manage_options';
	}

	public static function menu() {
		$pending = AFEIC_MP_Members::counts()['pending'];
		$badge   = $pending ? ' <span class="awaiting-mod">' . $pending . '</span>' : '';
		add_menu_page( 'AFEIC Members', 'AFEIC Members' . $badge, self::cap(), self::PAGE, array( __CLASS__, 'page_members' ), 'dashicons-id-alt', 26 );
		add_submenu_page( self::PAGE, 'Applications', 'Applications', self::cap(), self::PAGE, array( __CLASS__, 'page_members' ) );
		add_submenu_page( self::PAGE, 'Add member', 'Add member', self::cap(), self::PAGE . '-add', array( __CLASS__, 'page_add' ) );
		add_submenu_page( self::PAGE, 'Google Sheet', 'Google Sheet', self::cap(), self::PAGE . '-sheet', array( __CLASS__, 'page_sheet' ) );
		add_submenu_page( self::PAGE, 'Portal Settings', 'Settings', self::cap(), self::PAGE . '-settings', array( __CLASS__, 'page_settings' ) );
	}

	public static function assets( $hook ) {
		if ( ! str_contains( $hook, self::PAGE ) ) {
			return;
		}
		AFEIC_MP_Frontend::register();
		wp_enqueue_script( 'afeic-card' );
		wp_enqueue_script( 'afeic-admin', AFEIC_MP_URL . 'assets/admin.js', array( 'afeic-card' ), AFEIC_MP_VERSION, true );
		wp_enqueue_style( 'afeic-admin', AFEIC_MP_URL . 'assets/admin.css', array(), AFEIC_MP_VERSION );
	}

	private static function url( $args = array(), $page = '' ) {
		return add_query_arg( array( 'page' => self::PAGE . $page ) + $args, admin_url( 'admin.php' ) );
	}

	private static function guard( $action ) {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( 'You are not allowed to do this.', 403 );
		}
		check_admin_referer( 'afeic_' . $action );
	}

	private static function back( $url, $message, $bad = false ) {
		set_transient( 'afeic_note_' . get_current_user_id(), array( $message, $bad ), 60 );
		wp_safe_redirect( $url );
		exit;
	}

	private static function notice() {
		$key  = 'afeic_note_' . get_current_user_id();
		$note = get_transient( $key );
		if ( $note ) {
			delete_transient( $key );
			printf( '<div class="notice notice-%s"><p>%s</p></div>', $note[1] ? 'error' : 'success', esc_html( $note[0] ) );
		}
		if ( ! trim( (string) AFEIC_MP_Settings::get( 'accounts' ) ) || ! trim( (string) AFEIC_MP_Settings::get( 'fee' ) ) ) {
			printf( '<div class="notice notice-warning"><p>The fee and account details are empty, so members who choose No cannot see where to pay. <a href="%s">Add them in Settings</a>.</p></div>', esc_url( self::url( array(), '-settings' ) ) );
		}
	}

	private static function form_open( $action, $class = '' ) {
		printf( '<form method="post" enctype="multipart/form-data" action="%s" class="%s"><input type="hidden" name="action" value="afeic_%s">', esc_url( admin_url( 'admin-post.php' ) ), esc_attr( $class ), esc_attr( $action ) );
		wp_nonce_field( 'afeic_' . $action );
	}

	private static function who() {
		return wp_get_current_user()->display_name;
	}

	private static function posted_row() {
		$row = AFEIC_MP_Members::get( absint( $_POST['id'] ?? 0 ) );
		if ( ! $row ) {
			self::back( self::url(), 'This application no longer exists.', true );
		}
		return $row;
	}

	/** Actions started in the list go back to the same list, the others to the full record. */
	private static function after( $row ) {
		$list = wp_get_referer();
		return 'list' === ( $_POST['from'] ?? '' ) && $list ? remove_query_arg( 'open', $list ) : self::url( array( 'id' => $row->id ) );
	}

	/** Saves the images that were chosen. Returns their new names, or the first error. */
	private static function uploads( array $want ) {
		$out = array();
		foreach ( $want as $kind => $label ) {
			$name = AFEIC_MP_Files::store( $_FILES[ $kind ] ?? array(), $kind, $label );
			if ( is_wp_error( $name ) ) {
				array_map( array( 'AFEIC_MP_Files', 'delete' ), $out );
				return $name;
			}
			$out[ $kind ] = $name;
		}
		return $out;
	}

	/* ---------- Actions ---------- */

	/** The office adds a member. With the fee received, the member is approved at once. */
	public static function do_add() {
		self::guard( 'add' );
		$in   = wp_unslash( $_POST );
		$back = self::url( array(), '-add' );
		// Kept so that a mistake in one field does not empty the form.
		set_transient( 'afeic_add_' . get_current_user_id(), array_map( 'sanitize_text_field', array_intersect_key( array_filter( $in, 'is_string' ), array_flip( array( 'full_name', 'company', 'city', 'mobile', 'email', 'fee', 'note' ) ) ) ), 10 * MINUTE_IN_SECONDS );
		$r = new WP_REST_Request( 'POST' );
		$r->set_body_params( $in );
		$data = AFEIC_MP_Rest::details( $r, false );
		if ( is_wp_error( $data ) ) {
			self::back( $back, $data->get_error_message(), true );
		}
		$fee = $in['fee'] ?? '';
		if ( ! in_array( $fee, array( 'yes', 'no' ), true ) ) {
			self::back( $back, 'Choose if the fee has been received.', true );
		}
		$files = self::uploads( array( 'photo' => 'member photo', 'logo' => 'company logo' ) );
		if ( is_wp_error( $files ) ) {
			self::back( $back, $files->get_error_message(), true );
		}
		$note = trim( mb_substr( sanitize_text_field( $in['note'] ?? '' ), 0, 120 ) );
		$row  = AFEIC_MP_Members::create(
			$data + $files + array(
				'fee_status' => 'yes' === $fee ? 'office' : 'due',
				'statement'  => ( 'yes' === $fee ? 'Fee received by the office.' : 'Fee not received yet.' ) . ( $note ? ' ' . $note : '' ),
			),
			self::who()
		);
		if ( ! is_wp_error( $row ) && 'yes' === $fee ) {
			$added = $row;
			$row   = AFEIC_MP_Members::decide( $row->id, 'approved', '', self::who(), 'admin' );
			if ( is_wp_error( $row ) ) {
				delete_transient( 'afeic_add_' . get_current_user_id() );
				self::back( self::url( array( 'status' => 'pending', 'open' => $added->id ) ), 'The member was added but not approved: ' . $row->get_error_message(), true );
			}
		}
		if ( is_wp_error( $row ) ) {
			array_map( array( 'AFEIC_MP_Files', 'delete' ), $files );
			self::back( $back, $row->get_error_message(), true );
		}
		delete_transient( 'afeic_add_' . get_current_user_id() );
		self::back(
			self::url( array( 'status' => $row->status, 'open' => $row->id ) ),
			'approved' === $row->status ? "{$row->full_name} is approved. Membership ID: {$row->membership_id}. Send the card link below." : "{$row->full_name} is added as pending. Approve when the fee arrives."
		);
	}

	public static function do_decide() {
		self::guard( 'decide' );
		$row    = self::posted_row();
		$reason = sanitize_text_field( wp_unslash( $_POST['reason'] ?? '' ) );
		$new    = AFEIC_MP_Members::decide( $row->id, sanitize_key( $_POST['status'] ?? '' ), $reason, self::who(), 'admin' );
		$url    = self::after( $row );
		if ( is_wp_error( $new ) ) {
			self::back( $url, $new->get_error_message(), true );
		}
		self::back( $url, 'approved' === $new->status ? "Approved. Membership ID: {$new->membership_id}" : ( 'rejected' === $new->status ? 'Rejected. The member can see your reason and send payment again.' : 'Moved back to pending.' ) );
	}

	public static function do_edit() {
		self::guard( 'edit' );
		$row = self::posted_row();
		$url = self::after( $row );
		$r   = new WP_REST_Request( 'POST' );
		$r->set_body_params( wp_unslash( $_POST ) );
		$data = AFEIC_MP_Rest::details( $r, '' !== $row->email );
		if ( is_wp_error( $data ) ) {
			self::back( $url, $data->get_error_message(), true );
		}
		$want  = array_filter( array( 'photo' => 'member photo', 'logo' => 'company logo' ), fn( $kind ) => ! empty( $_FILES[ $kind ]['name'] ), ARRAY_FILTER_USE_KEY );
		$files = self::uploads( $want );
		if ( is_wp_error( $files ) ) {
			self::back( $url, $files->get_error_message(), true );
		}
		AFEIC_MP_Members::edit( $row, $data + $files, self::who() );
		foreach ( array_keys( $files ) as $kind ) {
			AFEIC_MP_Files::delete( $row->$kind );
		}
		self::back( $url, 'Details saved. The card now shows the corrected details.' );
	}

	public static function do_delete() {
		self::guard( 'delete' );
		$row = self::posted_row();
		AFEIC_MP_Members::delete( $row );
		self::back( 'list' === ( $_POST['from'] ?? '' ) ? self::after( $row ) : self::url(), AFEIC_MP_Members::application_no( $row ) . ' was deleted. In the Google Sheet, choose AFEIC > Rebuild the whole list to remove its row.' );
	}

	public static function do_settings() {
		self::guard( 'settings' );
		$in  = wp_unslash( $_POST );
		$new = array(
			'open'        => empty( $in['open'] ) ? 0 : 1,
			'show_mobile' => empty( $in['show_mobile'] ) ? 0 : 1,
			'fee'         => sanitize_text_field( $in['fee'] ?? '' ),
			'accounts'    => sanitize_textarea_field( $in['accounts'] ?? '' ),
			'whatsapp'    => sanitize_text_field( $in['whatsapp'] ?? '' ),
			'office_email' => sanitize_email( $in['office_email'] ?? '' ),
			'page_id'     => absint( $in['page_id'] ?? 0 ),
		);
		if ( $new['whatsapp'] && ! AFEIC_MP_Settings::normalize_mobile( $new['whatsapp'] ) ) {
			self::back( self::url( array(), '-settings' ), 'Enter the WhatsApp number with country code, like +92 300 1234567. Nothing was saved.', true );
		}
		// Changed only when edited here, so an old open page cannot turn the counter back.
		$next = strtoupper( trim( sanitize_text_field( $in['next_id'] ?? '' ) ) );
		if ( $next !== ( $in['next_id_was'] ?? '' ) ) {
			$next = preg_match( '/^\d{1,6}$/', $next ) ? sprintf( 'AFEIC-%06d', $next ) : $next;
			if ( ! preg_match( AFEIC_MP_Members::ID_FORMAT, $next ) ) {
				self::back( self::url( array(), '-settings' ), 'Enter the next Membership ID like AFEIC-000251. Nothing was saved.', true );
			}
			update_option( 'afeic_mp_next_id', $next, false );
		}
		update_option( AFEIC_MP_Settings::OPTION, array_merge( AFEIC_MP_Settings::all(), $new ) );
		self::back( self::url( array(), '-settings' ), 'Settings saved.' );
	}

	public static function do_testmail() {
		self::guard( 'testmail' );
		$to = AFEIC_MP_Mail::office();
		$ok = AFEIC_MP_Mail::test();
		self::back( self::url( array(), '-settings' ), $ok ? "Test email handed to the mail server for $to. Check that inbox and its spam folder." : 'The website could not send the email. Ask your hosting company if email sending is allowed.', ! $ok );
	}

	public static function do_makepage() {
		self::guard( 'makepage' );
		$id = AFEIC_MP_Page::create();
		if ( is_wp_error( $id ) ) {
			self::back( self::url( array(), '-settings' ), $id->get_error_message(), true );
		}
		self::back( self::url( array(), '-settings' ), 'The page is ready: ' . get_permalink( $id ) . ' It is not in any menu.' );
	}

	public static function do_resend() {
		self::guard( 'resend' );
		$row = self::posted_row();
		$ok  = AFEIC_MP_Mail::notify( $row, 'pending' === $row->status ? 'received' : $row->status );
		self::back( self::url( array( 'id' => $row->id ) ), $ok ? "Email sent to {$row->email}." : 'The email could not be sent.', ! $ok );
	}

	public static function do_newkey() {
		self::guard( 'newkey' );
		AFEIC_MP_Sheet::key( true );
		self::back( self::url( array(), '-sheet' ), 'New key made. The old sheet and its receipt links have stopped working. Copy the new script into your sheet and run setup again.' );
	}

	/** CSV that Excel opens directly. */
	public static function do_export() {
		self::guard( 'export' );
		global $wpdb;
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="afeic-members-' . wp_date( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array( 'Application ID', 'Membership ID', 'Status', 'Full name', 'Company', 'City', 'Mobile', 'Email', 'Fee', 'Amount', 'Transaction ID', 'Paid on', 'Sent by', 'Reason', 'Submitted', 'Decided', 'Decided by' ), ',', '"', '' );
		foreach ( $wpdb->get_results( 'SELECT * FROM ' . AFEIC_MP_Members::table() . ' ORDER BY id' ) as $row ) {
			$s    = AFEIC_MP_Sheet::row( $row );
			$line = array( $s['application'], (string) $row->membership_id, $s['status'], $s['name'], $s['company'], $s['city'], $s['mobile'], $s['email'], $s['fee'], $s['amount'], $s['txn'], $s['paidOn'], $s['payer'], $s['reason'], $s['submitted'], $s['decided'], $s['decidedBy'] );
			// A leading apostrophe stops Excel from running member text as a formula.
			fputcsv( $out, array_map( fn( $v ) => preg_match( '/^[=+\-@\t\r]/', (string) $v ) && ! preg_match( '/^\+[\d ]+$/', (string) $v ) ? "'" . $v : $v, $line ), ',', '"', '' );
		}
		exit;
	}

	/* ---------- Screens ---------- */

	public static function page_members() {
		$row = isset( $_GET['id'] ) ? AFEIC_MP_Members::get( absint( $_GET['id'] ) ) : null;
		echo '<div class="wrap afeic-admin">';
		$row ? self::detail( $row ) : self::listing();
		echo '</div>';
	}

	private static function tag( $status ) {
		return '<span class="afeic-tag is-' . esc_attr( $status ) . '">' . esc_html( ucfirst( $status ) ) . '</span>';
	}

	private static function listing() {
		global $wpdb;
		$counts = AFEIC_MP_Members::counts();
		$status = sanitize_key( $_GET['status'] ?? 'pending' );
		$fee    = sanitize_key( $_GET['fee'] ?? '' );
		$search = trim( sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) ) );
		$paged  = max( 1, absint( $_GET['paged'] ?? 1 ) );
		$where  = array( '1=1' );
		$args   = array();
		if ( '' !== $search ) {
			// Search looks through every status, so an ID is always found.
			$like  = '%' . $wpdb->esc_like( $search ) . '%';
			$app   = preg_match( '/^APP-?0*(\d+)$/i', $search, $m ) ? (int) $m[1] : 0;
			$phone = preg_replace( '/^0+|\D+/', '', $search );
			$where[] = '(id = %d OR membership_id LIKE %s OR full_name LIKE %s OR company LIKE %s OR city LIKE %s OR txn_id LIKE %s OR mobile LIKE %s OR email LIKE %s)';
			array_push( $args, $app, $like, $like, $like, $like, $like, strlen( $phone ) > 4 ? '%' . $phone . '%' : $like, $like );
			$status = 'all';
		} elseif ( isset( $counts[ $status ] ) ) {
			$where[] = 'status = %s';
			$args[]  = $status;
		}
		if ( in_array( $fee, array( 'paid', 'unpaid', 'office', 'due' ), true ) ) {
			$where[] = 'fee_status = %s';
			$args[]  = $fee;
		}
		$sql   = 'FROM ' . AFEIC_MP_Members::table() . ' WHERE ' . implode( ' AND ', $where );
		$total = (int) $wpdb->get_var( $args ? $wpdb->prepare( "SELECT COUNT(*) $sql", $args ) : "SELECT COUNT(*) $sql" );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * $sql ORDER BY id DESC LIMIT 30 OFFSET %d", array_merge( $args, array( ( $paged - 1 ) * 30 ) ) ) );
		?>
		<div class="afeic-top"><?php if ( AFEIC_MP_Settings::logo_url() ) : ?><img src="<?php echo esc_url( AFEIC_MP_Settings::logo_url() ); ?>" alt=""><?php endif; ?>
			<div><h1>AFEIC Members</h1><p>Next Membership ID: <strong><?php echo esc_html( AFEIC_MP_Members::next_id() ); ?></strong></p></div>
			<a class="afeic-add" href="<?php echo esc_url( self::url( array(), '-add' ) ); ?>"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>Add member</a>
			<?php self::form_open( 'export' ); ?><button class="afeic-add is-plain"><span class="dashicons dashicons-download" aria-hidden="true"></span>Excel</button></form></div>
		<hr class="wp-header-end">
		<?php self::notice(); ?>
		<nav class="afeic-tiles" aria-label="Status">
			<?php
			foreach ( array( 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All' ) as $key => $label ) {
				printf( '<a href="%s" class="is-%s"%s><strong>%d</strong> %s</a>', esc_url( self::url( array( 'status' => $key ) ) ), esc_attr( $key ), $status === $key ? ' aria-current="page"' : '', 'all' === $key ? array_sum( $counts ) : $counts[ $key ], esc_html( $label ) );
			}
			?>
		</nav>
		<form method="get" class="afeic-filter">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>"><input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>">
			<label class="screen-reader-text" for="afeic-fee">Fee</label>
			<select id="afeic-fee" name="fee"><option value="">All fee answers</option><option value="paid" <?php selected( $fee, 'paid' ); ?>>Yes, already paid</option><option value="unpaid" <?php selected( $fee, 'unpaid' ); ?>>No, new payment</option><option value="office" <?php selected( $fee, 'office' ); ?>>Paid to the office</option><option value="due" <?php selected( $fee, 'due' ); ?>>Not paid yet</option></select>
			<label class="screen-reader-text" for="afeic-s">Search</label>
			<input id="afeic-s" type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="ID, name, company, mobile or transaction ID">
			<button class="button">Search</button>
		</form>
		<table class="widefat afeic-table"><thead><tr><th>Member</th><th>ID</th><th>Mobile</th><th>Fee</th><th>Status</th><th>Submitted</th><th>Actions</th></tr></thead><tbody>
		<?php if ( ! $rows ) : ?>
			<tr><td colspan="7">No applications here.</td></tr>
		<?php endif; ?>
		<?php foreach ( $rows as $row ) : $no = AFEIC_MP_Members::application_no( $row ); ?>
			<tr>
				<td data-label="Member"><div class="afeic-who"><img src="<?php echo esc_url( AFEIC_MP_Files::url( $row, 'photo' ) ); ?>" alt="" loading="lazy" width="48" height="48"><div><button type="button" class="button-link" data-open="view-<?php echo (int) $row->id; ?>"><?php echo esc_html( $row->full_name ); ?></button><br><?php echo esc_html( $row->company . ', ' . $row->city ); ?></div></div></td>
				<td data-label="ID"><?php echo $row->membership_id ? '<strong>' . esc_html( $row->membership_id ) . '</strong><br>' : ''; ?><?php echo esc_html( $no ); ?></td>
				<td data-label="Mobile"><?php echo esc_html( AFEIC_MP_Settings::pretty_mobile( $row->mobile ) ); ?></td>
				<td data-label="Fee"><?php echo esc_html( AFEIC_MP_Members::fee_label( $row ) . ( 'unpaid' === $row->fee_status ? ', Rs. ' . $row->paid_amount : '' ) ); ?>
					<?php foreach ( AFEIC_MP_Members::warnings( $row ) as $w ) : ?><br><span class="afeic-warn"><?php echo esc_html( $w ); ?></span><?php endforeach; ?></td>
				<td data-label="Status"><?php echo self::tag( $row->status ); // Escaped in tag(). ?></td>
				<td data-label="Submitted"><?php echo esc_html( AFEIC_MP_Settings::date( $row->created_at ) ); ?></td>
				<td data-label="Actions"><div class="afeic-icons">
					<button type="button" class="is-view" data-open="view-<?php echo (int) $row->id; ?>" title="View" aria-label="View <?php echo esc_attr( $row->full_name ); ?>"><span class="dashicons dashicons-visibility"></span></button>
					<button type="button" class="is-edit" data-open="edit-<?php echo (int) $row->id; ?>" title="Edit" aria-label="Edit <?php echo esc_attr( $row->full_name ); ?>"><span class="dashicons dashicons-edit"></span></button>
					<?php self::form_open( 'delete' ); ?><input type="hidden" name="from" value="list"><input type="hidden" name="id" value="<?php echo (int) $row->id; ?>"><button class="is-delete" title="Delete" aria-label="Delete <?php echo esc_attr( $row->full_name ); ?>" data-confirm="<?php echo esc_attr( "Delete $no, {$row->full_name}, with the photos and receipt? This cannot be undone." ); ?>"><span class="dashicons dashicons-trash"></span></button></form>
				</div></td>
			</tr>
		<?php endforeach; ?>
		</tbody></table>
		<?php foreach ( $rows as $row ) { self::dialogs( $row ); } ?>
		<?php
		echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( (string) paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => max( 1, (int) ceil( $total / 30 ) ) ) ) ) . '</div></div>';
	}

	private static function fee_part( $row ) {
		$new     = 'unpaid' === $row->fee_status;
		$facts   = $new
			? array( 'Amount' => 'Rs. ' . $row->paid_amount, 'Transaction ID' => $row->txn_id, 'Paid on' => $row->paid_on, 'Sent by' => $row->payer )
			: array( in_array( $row->fee_status, array( 'office', 'due' ), true ) ? 'Office note' : 'Member says' => $row->statement );
		$receipt = AFEIC_MP_Files::url( $row, 'receipt' );
		?>
					<p><?php echo esc_html( AFEIC_MP_Members::what_to_check( $row ) ); ?></p>
					<?php foreach ( AFEIC_MP_Members::warnings( $row ) as $w ) : ?><p class="afeic-warn"><?php echo esc_html( $w ); ?></p><?php endforeach; ?>
					<dl><?php foreach ( $facts as $k => $v ) : ?><div><dt><?php echo esc_html( $k ); ?></dt><dd><?php echo esc_html( $v ); ?></dd></div><?php endforeach; ?></dl>
					<?php if ( $receipt ) : ?><a href="<?php echo esc_url( $receipt ); ?>" target="_blank" rel="noopener"><img class="afeic-receipt" src="<?php echo esc_url( $receipt ); ?>" alt="Payment screenshot. Opens larger in a new tab."></a><?php endif; ?>
		<?php
	}

	private static function decide_part( $row, $list = false ) {
		?>
					<?php if ( $row->decided_at ) : ?><p><?php echo esc_html( ucfirst( $row->status ) . ' by ' . $row->decided_by . ' on ' . AFEIC_MP_Settings::date( $row->decided_at ) . ( $row->reason ? '. Reason: ' . $row->reason : '' ) ); ?></p><?php endif; ?>
					<?php self::form_open( 'decide', 'afeic-decide' ); ?>
						<input type="hidden" name="id" value="<?php echo esc_attr( $row->id ); ?>">
						<?php if ( $list ) : ?><input type="hidden" name="from" value="list"><?php endif; ?>
						<?php if ( 'approved' !== $row->status ) : ?><button class="button button-primary button-hero" name="status" value="approved">Approve member</button><?php endif; ?>
						<label for="afeic-reason-<?php echo (int) $row->id; ?>">Reason, needed to reject. The member sees this.</label>
						<input id="afeic-reason-<?php echo (int) $row->id; ?>" name="reason" type="text" maxlength="500" class="large-text" value="<?php echo esc_attr( $row->reason ); ?>">
						<p><button class="button afeic-danger" name="status" value="rejected"><?php echo 'approved' === $row->status ? 'Cancel membership' : 'Reject'; ?></button>
						<?php if ( 'pending' !== $row->status ) : ?><button class="button" name="status" value="pending">Back to pending</button><?php endif; ?></p>
					</form>
		<?php
	}

	private static function edit_part( $row, $list = false ) {
		?>
					<?php self::form_open( 'edit', 'afeic-edit' ); ?>
						<input type="hidden" name="id" value="<?php echo esc_attr( $row->id ); ?>">
						<?php if ( $list ) : ?><input type="hidden" name="from" value="list"><?php endif; ?>
						<?php foreach ( array( 'full_name' => 'Full name', 'company' => 'Company', 'city' => 'City', 'mobile' => 'Mobile', 'email' => 'Email' ) as $key => $label ) : ?>
							<p><label for="afeic-<?php echo esc_attr( $key . $row->id ); ?>"><?php echo esc_html( $label ); ?></label><input type="<?php echo 'mobile' === $key ? 'tel' : 'text'; ?>" class="large-text" id="afeic-<?php echo esc_attr( $key . $row->id ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( 'mobile' === $key ? AFEIC_MP_Settings::pretty_mobile( $row->mobile ) : $row->$key ); ?>"></p>
						<?php endforeach; ?>
						<?php foreach ( array( 'photo' => 'New photo, if it should change', 'logo' => 'New company logo, if it should change' ) as $key => $label ) : ?>
							<p><label for="afeic-<?php echo esc_attr( $key . $row->id ); ?>"><?php echo esc_html( $label ); ?></label><input type="file" accept="image/jpeg,image/png" id="afeic-<?php echo esc_attr( $key . $row->id ); ?>" name="<?php echo esc_attr( $key ); ?>"></p>
						<?php endforeach; ?>
						<button class="button button-primary">Save details</button>
					</form>
		<?php
	}

	private static function card_part( $row ) {
		$card = AFEIC_MP_Members::card_url( $row );
		?>
		<canvas class="afeic-admin-card" width="1080" height="1350" data-card="<?php echo esc_attr( wp_json_encode( AFEIC_MP_Members::card_data( $row ) ) ); ?>" role="img" aria-label="Member card"></canvas>
		<p class="afeic-links">
			<?php if ( 'approved' === $row->status ) : ?><button type="button" class="button button-primary" data-download>Download card</button><?php endif; ?>
			<button type="button" class="button" data-copy-text="<?php echo esc_attr( $card ); ?>">Copy card link</button>
			<a class="button" href="<?php echo esc_url( AFEIC_MP_Members::whatsapp_url( $row ) ); ?>" target="_blank" rel="noopener">Send on WhatsApp</a>
			<a class="button" href="<?php echo esc_url( $card ); ?>" target="_blank" rel="noopener">Open card page</a>
		</p>
		<?php
	}

	/** The View and Edit windows of one line in the list. */
	private static function dialogs( $row ) {
		$id = (int) $row->id;
		?>
		<dialog class="afeic-dialog is-wide" id="view-<?php echo $id; ?>" aria-labelledby="view-t-<?php echo $id; ?>" <?php echo absint( $_GET['open'] ?? 0 ) === $id ? 'data-now' : ''; ?>>
			<header><h2 id="view-t-<?php echo $id; ?>"><?php echo esc_html( $row->full_name ); ?></h2><?php echo self::tag( $row->status ); // Escaped in tag(). ?><button type="button" data-close aria-label="Close"><span class="dashicons dashicons-no-alt"></span></button></header>
			<div class="afeic-view"><div><?php self::card_part( $row ); ?></div><div>
				<dl><?php foreach ( array( 'Application' => AFEIC_MP_Members::application_no( $row ), 'Company' => $row->company, 'City' => $row->city, 'Mobile' => AFEIC_MP_Settings::pretty_mobile( $row->mobile ), 'Email' => $row->email ? $row->email : 'Not given' ) as $k => $v ) : ?><div><dt><?php echo esc_html( $k ); ?></dt><dd><?php echo esc_html( $v ); ?></dd></div><?php endforeach; ?></dl>
				<h3>Fee</h3><?php self::fee_part( $row ); ?>
				<h3>Decision</h3><?php self::decide_part( $row, true ); ?>
				<p><a href="<?php echo esc_url( self::url( array( 'id' => $id ) ) ); ?>">Full record and history</a></p>
			</div></div>
		</dialog>
		<dialog class="afeic-dialog" id="edit-<?php echo $id; ?>" aria-labelledby="edit-t-<?php echo $id; ?>">
			<header><h2 id="edit-t-<?php echo $id; ?>">Edit <?php echo esc_html( $row->full_name ); ?></h2><button type="button" data-close aria-label="Close"><span class="dashicons dashicons-no-alt"></span></button></header>
			<?php self::edit_part( $row, true ); ?>
		</dialog>
		<?php
	}

	public static function page_add() {
		$old = (array) get_transient( 'afeic_add_' . get_current_user_id() );
		$fee = $old['fee'] ?? '';
		?>
		<div class="wrap afeic-admin"><h1>Add member</h1><hr class="wp-header-end"><?php self::notice(); ?>
		<div class="afeic-detail"><div class="afeic-box">
		<?php self::form_open( 'add', 'afeic-edit' ); ?>
			<?php foreach ( array( 'full_name' => 'Full name', 'company' => 'Company', 'city' => 'City', 'mobile' => 'Mobile, like +92 300 1234567', 'email' => 'Email, optional. The card link is sent here.' ) as $key => $label ) : ?>
				<p><label for="add-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label><input type="<?php echo 'mobile' === $key ? 'tel' : ( 'email' === $key ? 'email' : 'text' ); ?>" class="large-text" id="add-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $old[ $key ] ?? '' ); ?>" <?php echo 'email' === $key ? '' : 'required'; ?>></p>
			<?php endforeach; ?>
			<p><label for="add-photo">Member photo, JPG or PNG</label><input type="file" accept="image/jpeg,image/png" id="add-photo" name="photo" required></p>
			<p><label for="add-logo">Company logo, JPG or PNG</label><input type="file" accept="image/jpeg,image/png" id="add-logo" name="logo" required></p>
			<fieldset class="afeic-fee"><legend>Has the fee been received?</legend>
				<label><input type="radio" name="fee" value="yes" required <?php checked( $fee, 'yes' ); ?>><span><strong>Yes, received</strong>Approved at once, with Membership ID and card.</span></label>
				<label><input type="radio" name="fee" value="no" <?php checked( $fee, 'no' ); ?>><span><strong>No, not yet</strong>Saved as pending. Approve it when the fee arrives.</span></label>
			</fieldset>
			<p><label for="add-note">Payment note, optional. For example a transaction ID.</label><input type="text" class="large-text" id="add-note" name="note" maxlength="120" value="<?php echo esc_attr( $old['note'] ?? '' ); ?>"></p>
			<button class="button button-primary button-hero">Add member</button>
		</form></div>
		<aside><canvas class="afeic-admin-card" id="afeic-add-card" width="1080" height="1350" data-card="{}" role="img" aria-label="Card preview"></canvas></aside></div></div>
		<?php
	}

	private static function detail( $row ) {
		?>
		<p><a href="<?php echo esc_url( self::url( array( 'status' => $row->status ) ) ); ?>">Back to the list</a></p>
		<div class="afeic-bar"><h1><?php echo esc_html( AFEIC_MP_Members::application_no( $row ) . ': ' . $row->full_name ); ?></h1><?php echo self::tag( $row->status ); // Escaped in tag(). ?></div>
		<hr class="wp-header-end">
		<?php self::notice(); ?>
		<div class="afeic-detail">
			<div>
				<section class="afeic-box is-main">
					<h2>1. Check the fee</h2>
					<?php self::fee_part( $row ); ?>

					<h2>2. Decide</h2>
					<?php self::decide_part( $row ); ?>

					<h2>3. Tell the member</h2>
					<?php if ( $row->email ) : self::form_open( 'resend' ); ?><input type="hidden" name="id" value="<?php echo esc_attr( $row->id ); ?>"><p>The member is emailed automatically at <?php echo esc_html( $row->email ); ?>. <button class="button-link">Send the email again</button></p></form><?php endif; ?>
					<p>Use the buttons under the card to send the card link.</p>
				</section>

				<section class="afeic-box">
					<h2>Correct the details</h2>
					<?php self::edit_part( $row ); ?>
				</section>

				<section class="afeic-box">
					<h2>History</h2>
					<ul><?php foreach ( AFEIC_MP_Members::history( $row ) as $h ) : ?><li><strong><?php echo esc_html( ucfirst( $h->action ) ); ?></strong> <?php echo 'email' === $h->via ? 'to' : 'by'; ?> <?php echo esc_html( $h->who . ( 'sheet' === $h->via ? ' (Google Sheet)' : '' ) . ', ' . AFEIC_MP_Settings::date( $h->at ) ); ?><?php echo $h->note ? '<br>' . esc_html( $h->note ) : ''; ?></li><?php endforeach; ?></ul>
					<?php self::form_open( 'delete' ); ?><input type="hidden" name="id" value="<?php echo esc_attr( $row->id ); ?>"><button class="button-link afeic-danger-link" data-confirm="Delete this application, its photos and receipt? This cannot be undone.">Delete this application</button></form>
				</section>
			</div>
			<aside>
				<?php self::card_part( $row ); ?>
			</aside>
		</div>
		<?php
	}

	public static function page_settings() {
		$s = AFEIC_MP_Settings::all();
		?>
		<div class="wrap afeic-admin"><h1>Portal Settings</h1><hr class="wp-header-end"><?php self::notice(); ?>
		<?php self::form_open( 'settings' ); ?>
		<table class="form-table">
			<tr><th>Registration</th><td><label><input type="checkbox" name="open" value="1" <?php checked( $s['open'] ); ?>> Accept new applications</label></td></tr>
			<tr><th><label for="af-fee">Membership fee (Rs.)</label></th><td><input id="af-fee" name="fee" type="text" class="regular-text" value="<?php echo esc_attr( $s['fee'] ); ?>"><p class="description">Example: 5,000 per year. Shown to members who choose No.</p></td></tr>
			<tr><th><label for="af-next">Next Membership ID</label></th><td><input id="af-next" name="next_id" type="text" class="regular-text" value="<?php echo esc_attr( AFEIC_MP_Members::next_id() ); ?>"><input type="hidden" name="next_id_was" value="<?php echo esc_attr( AFEIC_MP_Members::next_id() ); ?>"><p class="description">The next approved member gets this ID, then it counts up by one. IDs already given do not change.</p></td></tr>
			<tr><th><label for="af-acc">Where to pay</label></th><td><textarea id="af-acc" name="accounts" rows="7" class="large-text"><?php echo esc_textarea( $s['accounts'] ); ?></textarea><p class="description">Bank or wallet name, account title and number. This is public on the portal page.</p></td></tr>
			<tr><th><label for="af-wa">Office WhatsApp number</label></th><td><input id="af-wa" name="whatsapp" type="text" class="regular-text" value="<?php echo esc_attr( $s['whatsapp'] ); ?>" placeholder="+92 300 1234567"><p class="description">Members can tell you here that they have applied.</p></td></tr>
			<tr><th><label for="af-mail">Office email</label></th><td><input id="af-mail" name="office_email" type="email" class="regular-text" value="<?php echo esc_attr( $s['office_email'] ); ?>"><p class="description">New applications are sent here. Member emails come from this address and replies return to it.</p></td></tr>
			<tr><th>Mobile number on card</th><td><label><input type="checkbox" name="show_mobile" value="1" <?php checked( $s['show_mobile'] ); ?>> Print the member's mobile number on the card</label></td></tr>
			<tr><th><label for="af-page">Portal page</label></th><td><?php wp_dropdown_pages( array( 'name' => 'page_id', 'id' => 'af-page', 'selected' => (int) $s['page_id'], 'show_option_none' => 'Choose a page', 'option_none_value' => 0, 'post_status' => array( 'publish', 'draft', 'private' ) ) ); ?><p class="description">QR codes and card links open this page.</p></td></tr>
		</table>
		<?php submit_button( 'Save settings' ); ?></form>
		<?php if ( ! $s['page_id'] || ! get_post( $s['page_id'] ) ) : self::form_open( 'makepage' ); ?><p><button class="button button-primary">Create the portal page</button> Makes a new Elementor page with the three AFEIC widgets. It is not added to any menu.</p></form><?php endif; ?>
		<?php self::form_open( 'testmail' ); ?><p><button class="button">Send a test email to the office</button></p></form></div>
		<?php
	}

	public static function page_sheet() {
		$seen = (int) get_option( 'afeic_mp_sheet_seen' );
		$live = $seen > time() - 10 * MINUTE_IN_SECONDS;
		?>
		<div class="wrap afeic-admin"><h1>Google Sheet</h1><hr class="wp-header-end"><?php self::notice(); ?>
		<p class="afeic-live <?php echo $live ? 'is-on' : ''; ?>"><?php echo $live ? 'Connected. Last update ' . esc_html( human_time_diff( $seen ) ) . ' ago.' : ( $seen ? 'Not connected now. Last update was ' . esc_html( human_time_diff( $seen ) ) . ' ago.' : 'Not connected yet. Follow the steps below once.' ); ?></p>
		<div class="afeic-box"><h2>Connect your sheet</h2>
		<ol>
			<li>Open <a href="https://sheets.new" target="_blank" rel="noopener">sheets.new</a> with the Google account that will own the list. Name it "AFEIC Members".</li>
			<li>In the sheet, open Extensions, then Apps Script. Delete the code you see there.</li>
			<li>Press "Copy script" below, paste it there, and press the save icon.</li>
			<li>Choose "setup" next to Debug and press Run. Google asks for permission: choose your account, then Advanced, then "Go to project", then Allow.</li>
			<li>Go back to the sheet. The list is filled and stays up to date by itself.</li>
			<li>Press Share in the sheet and add the people who may approve members, as Editor.</li>
		</ol>
		<p><button class="button button-primary" type="button" data-copy="#afeic-script">Copy script</button></p>
		<textarea id="afeic-script" readonly rows="10" class="large-text code" aria-label="Script for the Google Sheet"><?php echo esc_textarea( AFEIC_MP_Sheet::script() ); ?></textarea>
		<p>This script contains a private key. Do not post it in a chat or on a website.</p></div>
		<div class="afeic-box"><h2>Make a new key</h2><p>Use this if someone who should not approve members had access to the sheet. The old sheet stops working until you paste the new script.</p>
		<?php self::form_open( 'newkey' ); ?><button class="button" data-confirm="Make a new key? The current sheet stops working until you paste the new script.">Make a new key</button></form></div></div>
		<?php
	}
}
