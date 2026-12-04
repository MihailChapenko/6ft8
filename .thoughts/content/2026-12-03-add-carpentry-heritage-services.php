<?php
/**
 * Adds Carpentry and Heritage Restoration services, sourced from the
 * contractor's previous website. Idempotent: skips a service whose slug exists.
 */

function cc_make_placeholder( $title, $slug ) {
	$w  = 800;
	$h  = 600;
	$im = imagecreatetruecolor( $w, $h );
	$bg = imagecolorallocate( $im, 0x33, 0x33, 0x33 );
	$dk = imagecolorallocate( $im, 0x22, 0x22, 0x22 );
	$or = imagecolorallocate( $im, 0xbb, 0x4c, 0x00 );
	$wh = imagecolorallocate( $im, 0xff, 0xff, 0xff );
	imagefilledrectangle( $im, 0, 0, $w, $h, $bg );
	imagefilledpolygon( $im, array( 320, 0, 520, 0, 0, 360, 0, 590 ), $dk );
	imagefilledrectangle( $im, 0, $h - 10, $w, $h, $or );
	$line1 = $title;
	$line2 = '(sample placeholder photo)';
	imagestring( $im, 5, (int) ( ( $w - imagefontwidth( 5 ) * strlen( $line1 ) ) / 2 ), 290, $line1, $wh );
	imagestring( $im, 3, (int) ( ( $w - imagefontwidth( 3 ) * strlen( $line2 ) ) / 2 ), 320, $line2, $wh );
	$upload = wp_upload_dir();
	$file   = trailingslashit( $upload['path'] ) . $slug . '-placeholder-' . wp_rand() . '.png';
	imagepng( $im, $file );
	imagedestroy( $im );
	$label = $title . ' (sample placeholder photo)';
	$id    = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $label, 'post_status' => 'inherit' ), $file );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $label );
	return $id;
}

$services = array(
	array(
		'slug'    => 'carpentry',
		'title'   => 'Carpentry',
		'short'   => 'Door replacements, interior trim and custom carpentry — from a single exterior door to rot repair and one-off pieces built for your home.',
		'content' => "Carpentry is where 6ft8 Construction started, and it is still a large part of what we do. A lot of the jobs that make the biggest difference in a home are not full renovations: a door that finally closes properly, trim that is cut and fitted cleanly, or a rotten section of framing that is repaired before it spreads.\n\nOur carpentry work covers three main areas. Door replacement, both interior and exterior, including custom exterior doors for heritage homes where an off-the-shelf unit would look wrong. Interior trim: baseboards, casings and other finish carpentry. And custom carpentry, where a piece is designed and built for a specific space; custom radiator grilles are a good example of the kind of one-off work we enjoy.\n\nWe also handle rot remediation. Water damage around doors, windows and exterior trim is common, and the longer it is left the more of the surrounding structure it takes with it. We open the area up, remove the damaged material, repair what is behind it and finish it to match.\n\nWe focus on small to medium projects, so a single-door job is not too small to ask about. The quickest way to get an accurate answer is to send a few photos of the area, along with any inspiration photos of the finished look you have in mind.",
		'items'   => array( 'Interior and exterior door replacement', 'Custom exterior doors for heritage homes', 'Interior trim and finish carpentry', 'Custom carpentry, including radiator grilles', 'Rot remediation and repair', 'Small to medium projects welcome' ),
		'faq'     => array(
			array( 'question' => 'Is my job too small?', 'answer' => 'Probably not. We focus on small to medium projects, so single-door replacements, trim work and individual custom pieces are all things we take on.' ),
			array( 'question' => 'How do I get a quote for carpentry work?', 'answer' => 'Send us a message with a few photos of the area, plus any inspiration photos of the finished look you want. Photos let us give you a much more useful first answer, and we can follow up with a phone or on-site consultation.' ),
		),
	),
	array(
		'slug'    => 'heritage-restoration',
		'title'   => 'Heritage Restoration',
		'short'   => 'Renovation and restoration work for older and heritage homes — balancing a historic exterior with a modern interior.',
		'content' => "Older homes need a different approach. The goal is usually to keep what makes the house special on the outside while making the inside work for how people live today, and getting that balance right takes experience with how these houses were built.\n\nOur team has worked on heritage-listed homes, including Heritage A and Heritage B(M) designated houses and a home dating from around 1890. That work ranges from renovations that modernise an interior behind a historic facade to carpentry details such as custom exterior door replacements built to suit the original character of the house.\n\nHeritage work often turns up surprises once walls and trim are opened up, so we take the time to assess what is there before committing to a plan, and we talk you through anything unexpected before it is covered back up. Where original material can be repaired instead of replaced, we will tell you; where it cannot, we look for replacements that suit the house.\n\nIf you own an older or heritage home and are planning work, get in touch with photos of the areas involved and what you would like to achieve. Copies of our licence and insurance are available on request.",
		'items'   => array( 'Renovations that balance historic exteriors with modern interiors', 'Experience with Heritage A and Heritage B(M) homes', 'Custom heritage exterior doors', 'Repair-first approach to original material', 'Assessment before committing to a plan' ),
		'faq'     => array(
			array( 'question' => 'Have you worked on designated heritage homes before?', 'answer' => 'Yes. Our team has worked on Heritage A and Heritage B(M) designated homes and on a house dating from around 1890.' ),
			array( 'question' => 'Can you modernise the inside without changing the exterior?', 'answer' => 'That balance — keeping a historic exterior while updating the interior — is exactly the kind of project we enjoy. Send us photos and a description of what you have in mind and we will talk through what is possible.' ),
		),
	),
);

foreach ( $services as $s ) {
	if ( get_page_by_path( $s['slug'], OBJECT, 'service' ) ) {
		WP_CLI::log( "Skip {$s['slug']} (exists)" );
		continue;
	}
	$id = wp_insert_post( array( 'post_type' => 'service', 'post_status' => 'publish', 'post_title' => $s['title'], 'post_name' => $s['slug'], 'post_content' => $s['content'] ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, 'cc_short_description', $s['short'] );
	update_post_meta( $id, 'cc_included_items', $s['items'] );
	update_post_meta( $id, 'cc_faq', $s['faq'] );
	$term = term_exists( $s['slug'], 'service_type' );
	if ( ! $term ) {
		$term = wp_insert_term( $s['title'], 'service_type', array( 'slug' => $s['slug'] ) );
	}
	set_post_thumbnail( $id, cc_make_placeholder( $s['title'], $s['slug'] ) );
	WP_CLI::success( "Created {$s['slug']} (#{$id}), service_type term " . ( is_array( $term ) ? $term['term_id'] : $term ) );
}
