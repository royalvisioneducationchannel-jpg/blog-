<?php defined( 'ABSPATH' ) || exit; ?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title><?php echo esc_html( $title ); ?></title></head>
<body style="margin:0;padding:0;background:#edf1fa;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#edf1fa;"><tr><td align="center" style="padding:24px 12px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:14px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;color:#0b1845;">
<tr><td align="center" bgcolor="#1638a5" style="background:#1638a5;padding:28px 24px;">
<?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" width="92" height="92" alt="AFEIC Pakistan" style="display:block;border:0;border-radius:50%;"><?php endif; ?>
<p style="margin:14px 0 0;color:#ffffff;font-size:13px;line-height:19px;font-weight:bold;"><?php echo esc_html( AFEIC_MP_NAME ); ?></p>
</td></tr>
<tr><td style="padding:30px 28px 8px;">
<h1 style="margin:0 0 16px;font-size:24px;line-height:30px;color:#0b1845;"><?php echo esc_html( $title ); ?></h1>
<?php foreach ( $text as $line ) : ?><p style="margin:0 0 14px;font-size:16px;line-height:25px;"><?php echo esc_html( $line ); ?></p><?php endforeach; ?>
</td></tr>
<?php if ( $facts ) : ?>
<tr><td style="padding:4px 28px 8px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#edf1fa;border-radius:10px;">
<?php foreach ( $facts as $label => $value ) : ?>
<tr><td style="padding:10px 16px;font-size:14px;line-height:20px;color:#4a5685;width:34%;vertical-align:top;"><?php echo esc_html( $label ); ?></td><td style="padding:10px 16px 10px 0;font-size:15px;line-height:20px;font-weight:bold;vertical-align:top;"><?php echo esc_html( $value ); ?></td></tr>
<?php endforeach; ?>
</table></td></tr>
<?php endif; ?>
<?php if ( $button ) : ?>
<tr><td style="padding:18px 28px 6px;"><a href="<?php echo esc_url( $url ); ?>" style="display:inline-block;background:#1638a5;color:#ffffff;text-decoration:none;font-size:16px;font-weight:bold;padding:14px 26px;border-radius:10px;"><?php echo esc_html( $button ); ?></a></td></tr>
<?php endif; ?>
<?php if ( $private ) : ?>
<tr><td style="padding:10px 28px 0;font-size:14px;line-height:21px;color:#4a5685;">This is your private link. Please do not forward this email.</td></tr>
<?php endif; ?>
<tr><td style="padding:24px 28px 30px;font-size:14px;line-height:22px;color:#4a5685;">
AFEIC Pakistan<?php if ( $office ) : ?><br>Email: <a href="mailto:<?php echo esc_attr( $office ); ?>" style="color:#1638a5;"><?php echo esc_html( $office ); ?></a><?php endif; ?><?php if ( $whatsapp ) : ?><br>WhatsApp: <a href="https://wa.me/<?php echo esc_attr( $whatsapp ); ?>" style="color:#1638a5;"><?php echo esc_html( AFEIC_MP_Settings::pretty_mobile( $whatsapp ) ); ?></a><?php endif; ?>
</td></tr>
</table></td></tr></table>
</body>
</html>
