<?php
/** @var object $row */
defined( 'ABSPATH' ) || exit;
$afeic_new   = 'unpaid' === $row->fee_status;
$afeic_facts = array(
	'Full name'     => $row->full_name,
	'Company'       => $row->company,
	'City'          => $row->city,
	'Mobile'        => AFEIC_MP_Settings::pretty_mobile( $row->mobile ),
	'Email'         => $row->email,
	'Submitted'     => AFEIC_MP_Settings::date( $row->created_at ),
	'Membership ID' => 'approved' === $row->status ? $row->membership_id : '',
);
$afeic_pay   = $afeic_new ? array(
	'Amount'         => 'Rs. ' . $row->paid_amount,
	'Transaction ID' => $row->txn_id,
	'Paid on'        => wp_date( 'd M Y', strtotime( $row->paid_on ), new DateTimeZone( 'UTC' ) ),
	'Sent by'        => $row->payer,
) : array( in_array( $row->fee_status, array( 'office', 'due' ), true ) ? 'Office note' : 'Member says' => $row->statement );
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo esc_html( AFEIC_MP_Members::application_no( $row ) ); ?></title>
<link rel="stylesheet" href="<?php echo esc_url( AFEIC_MP_URL . 'assets/review.css?v=' . AFEIC_MP_VERSION ); ?>"></head>
<body><main>
<header><h1><?php echo esc_html( AFEIC_MP_Members::application_no( $row ) ); ?></h1><span class="tag <?php echo esc_attr( $row->status ); ?>"><?php echo esc_html( ucfirst( $row->status ) ); ?></span></header>
<section class="check"><h2>What to check</h2><p><?php echo esc_html( AFEIC_MP_Members::what_to_check( $row ) ); ?></p>
<?php foreach ( AFEIC_MP_Members::warnings( $row ) as $afeic_w ) : ?><p class="warn"><?php echo esc_html( $afeic_w ); ?></p><?php endforeach; ?>
<p>Then go back to the Google Sheet and choose Approve or Reject in the Decision column.</p></section>
<section><h2>Payment</h2><dl><?php foreach ( $afeic_pay as $afeic_k => $afeic_v ) : ?><div><dt><?php echo esc_html( $afeic_k ); ?></dt><dd><?php echo esc_html( $afeic_v ); ?></dd></div><?php endforeach; ?></dl>
<?php if ( $row->receipt ) : ?><img class="receipt" src="<?php echo esc_url( AFEIC_MP_Files::url( $row, 'receipt' ) ); ?>" alt="Payment screenshot"><?php endif; ?></section>
<section><h2>Member</h2><div class="pics"><img src="<?php echo esc_url( AFEIC_MP_Files::url( $row, 'photo' ) ); ?>" alt="Member photo"><img class="logo" src="<?php echo esc_url( AFEIC_MP_Files::url( $row, 'logo' ) ); ?>" alt="Company logo"></div>
<dl><?php foreach ( array_filter( $afeic_facts ) as $afeic_k => $afeic_v ) : ?><div><dt><?php echo esc_html( $afeic_k ); ?></dt><dd><?php echo esc_html( $afeic_v ); ?></dd></div><?php endforeach; ?></dl></section>
</main></body></html>
