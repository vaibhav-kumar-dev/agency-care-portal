<?php
namespace ACP;

defined( 'ABSPATH' ) || exit;

/**
 * Sample data for demos and for agencies trying the plugin.
 * Runs only when asked: the "Load sample data" button, or ACP_DEMO set to true.
 * Every date is relative to today, so the demo always shows a live month.
 */
class Demo {

	public static function maybe_seed() {
		if ( defined( 'ACP_DEMO' ) && ACP_DEMO && ! get_option( 'acp_demo' ) ) {
			self::seed( true );
		}
	}

	public static function seed( $force = false ) {
		if ( ! $force ) {
			return;
		}
		Data::register();
		if ( ! get_role( 'acp_client' ) ) {
			Roles::activate();
		}
		self::clear();

		$tz    = wp_timezone();
		$now   = new \DateTimeImmutable( 'now', $tz );
		$today = (int) $now->format( 'j' );
		$prev  = $now->modify( 'first day of last month' );
		$ago   = function ( $days, $hour = 10 ) use ( $now ) {
			$d = $now->modify( '-' . (int) $days . ' days' )->setTime( $hour, 15 );
			return ( $d > $now ? $now->modify( '-10 minutes' ) : $d )->format( 'Y-m-d H:i:s' );
		};
		$in_month = function ( \DateTimeImmutable $month, $day, $hour = 11 ) use ( $now ) {
			$d = $month->setDate( (int) $month->format( 'Y' ), (int) $month->format( 'n' ), $day )->setTime( $hour, 0 );
			// Never in the future, or WordPress would schedule the post instead of publishing it.
			return ( $d > $now ? $now->modify( '-10 minutes' ) : $d )->format( 'Y-m-d H:i:s' );
		};
		$this_month = function ( $frac ) use ( $now, $today, $in_month ) {
			return $in_month( $now, max( 1, (int) ceil( $frac * $today ) ) );
		};

		$client = self::user( 'dana', 'Dana Whitfield', 'dana@example.com', 'acp_client' );
		$writer = self::user( 'leo', 'Leo Marsh', 'leo@example.com', 'author' );

		// Pages the blog posts link to.
		$pages = array();
		foreach ( array(
			'patios'          => array( 'Patios', 'Sandstone, granite and porcelain patios, built on a proper base with drainage planned from day one.' ),
			'retaining-walls' => array( 'Retaining walls', 'Timber, stone and block retaining walls for sloping gardens, with drainage behind every wall.' ),
			'contact'         => array( 'Contact', 'Book a free garden visit. We measure the space and send a written quote within three working days.' ),
		) as $slug => $p ) {
			$pages[ $slug ] = self::post( 'page', $p[0], '<p>' . $p[1] . '</p>', 'publish', array( 'post_name' => $slug ) );
		}
		$link = function ( $slug ) use ( $pages ) {
			return esc_url( get_permalink( $pages[ $slug ] ) );
		};

		// Published posts.
		self::post( 'post', '5 signs your retaining wall needs repair', '<p>Leaning sections, bulging stone, cracks that grow and water pooling behind the wall are the four signs we see most. The fifth is soil washing out through the joints after rain. Any of them means the drainage behind the wall needs a look.</p>', 'publish', array( 'post_date' => $in_month( $prev, 12 ), 'post_author' => $writer ) );
		self::post( 'post', 'Garden jobs that save you time in spring', '<p>Clean and oil your tools, cut back dead growth, check fences after storms and plan new beds while the garden is quiet. Half an hour a week now saves whole weekends later.</p>', 'publish', array( 'post_date' => $this_month( 0.2 ), 'post_author' => $writer ) );

		// Posts waiting for the client's OK.
		$patio = self::post( 'post', 'How to plan a patio: a simple guide for homeowners', self::patio_post( $link( 'patios' ), $link( 'contact' ) ), 'pending', array( 'post_author' => $writer, 'post_date' => $ago( 2, 16 ) ) );
		update_post_meta( $patio, '_acp_focus_keyword', 'plan a patio' );
		update_post_meta( $patio, '_acp_meta_description', 'Planning a patio? Learn how to size it, pick the right stone, get drainage right and compare quotes, so it still looks good in ten years.' );

		$lawn = self::post( 'post', 'Lawn care for clay soil: what actually works', self::lawn_post( $link( 'retaining-walls' ) ), 'pending', array( 'post_author' => $writer, 'post_date' => $ago( 0, 9 ) ) );
		update_post_meta( $lawn, '_acp_focus_keyword', 'lawn care for clay soil' );

		$path = self::post( 'post', 'Choosing stone for a garden path', '<p>Gravel, flagstones and setts each suit a different garden. This post compares cost, upkeep and how each one feels underfoot.</p>', 'draft', array( 'post_author' => $writer, 'post_date' => $ago( 6, 15 ) ) );
		update_post_meta( $path, '_acp_change_note', 'Please mention our 5-year workmanship guarantee and use a photo from the Hillcrest Road job instead of the stock photo.' );
		update_post_meta( $path, '_acp_change_requested_at', $ago( 4, 12 ) );

		// Requests.
		$req = array();
		$requests = array(
			'walls'   => array( 'Add a Retaining walls service page', 'We get a lot of calls about walls but have no page for it. Photos are in the shared folder.', 'normal', 'in_progress', 3, 'One new page in the same layout as Patios: a short intro, 6 project photos you send us, a short FAQ and a quote button. Includes adding it to the Services menu.', $ago( 10 ), $ago( 8, 14 ) ),
			'hours'   => array( 'Show our winter opening hours on every page', 'We close at 3pm until the end of February.', 'normal', 'estimated', 0.5, 'A slim notice bar under the header with an end date, so it removes itself in March. No new plugin.', $ago( 3 ), '' ),
			'booking' => array( 'Online booking for free garden visits', 'Customers keep asking if they can pick a time online instead of calling.', 'normal', 'estimated', 6, 'A booking form with three visit slots a day, a confirmation email to the customer, a notice to your team and a calendar invite. Built on the form plugin you already have, so there is no new subscription.', $ago( 5 ), '' ),
			'phone'   => array( 'Change the phone number in the footer', 'Our new office number is 555-0142. Please update the footer and the contact page.', 'urgent', 'new', 0, '', $ago( 0, 8 ), '' ),
			'gallery' => array( 'Fix the gallery not loading on iPhone', 'Two customers said the project photos do not open on their phones.', 'urgent', 'done', 1, 'Likely a conflict between the gallery and lazy loading. We will test on iPhone and Android after the fix.', $in_month( $prev, 3, 9 ), $in_month( $prev, 3, 15 ) ),
			'chat'    => array( 'Add a live chat box', 'Saw one on a competitor\'s site.', 'low', 'declined', 2, 'A chat box needs someone to answer it during opening hours. We suggest the booking form first and a review of chat after that.', $in_month( $prev, 15, 10 ), '' ),
		);
		foreach ( $requests as $key => $r ) {
			$id = self::post( Data::REQUEST, $r[0], $r[1], 'publish', array( 'post_author' => $client, 'post_date' => $r[6] ) );
			update_post_meta( $id, '_acp_priority', $r[2] );
			update_post_meta( $id, '_acp_status', $r[3] );
			if ( $r[4] ) {
				update_post_meta( $id, '_acp_estimate_hours', $r[4] );
				update_post_meta( $id, '_acp_estimate_note', $r[5] );
			}
			if ( $r[7] ) {
				update_post_meta( $id, '_acp_approved_at', $r[7] );
				update_post_meta( $id, '_acp_approved_by', $client );
			}
			if ( 'done' === $r[3] ) {
				update_post_meta( $id, '_acp_done_at', $in_month( $prev, 4, 16 ) );
			}
			$req[ $key ] = $id;
		}

		// Work log, this month (spread over the days so far) and last month.
		$logs = array(
			array( $this_month( 0.05 ), 'Updated WordPress core, 14 plugins and the theme, then tested the quote form', 45, 'maintenance' ),
			array( $this_month( 0.12 ), 'Fixed the quote form sending to an old inbox', 30, 'support' ),
			array( $this_month( 0.2 ), 'Keyword research for patio and paving pages', 60, 'seo' ),
			array( $this_month( 0.3 ), 'Wrote blog post: How to plan a patio', 120, 'content' ),
			array( $this_month( 0.5 ), 'Compressed 38 gallery images, home page 2.1 MB lighter', 40, 'maintenance' ),
			array( $this_month( 0.58 ), 'Added LocalBusiness schema and opening hours to the contact page', 45, 'seo' ),
			array( $this_month( 0.66 ), 'Built the Retaining walls page layout', 75, 'design', 'walls' ),
			array( $this_month( 0.75 ), 'Google Business Profile: 12 new project photos and updated hours', 30, 'seo' ),
			array( $this_month( 0.85 ), 'Backup restore test on staging', 20, 'maintenance' ),
			array( $this_month( 1 ), 'Wrote blog post: Lawn care for clay soil', 90, 'content' ),
			array( $in_month( $prev, 2 ), 'Updated WordPress core and 11 plugins, visual check of key pages', 40, 'maintenance' ),
			array( $in_month( $prev, 4 ), 'Fixed the gallery not loading on iPhone (lazy loading conflict)', 55, 'support', 'gallery' ),
			array( $in_month( $prev, 6 ), 'Wrote blog post: 5 signs your retaining wall needs repair', 110, 'content' ),
			array( $in_month( $prev, 9 ), 'Rewrote title tags and meta descriptions for 9 service pages', 80, 'seo' ),
			array( $in_month( $prev, 11 ), 'Search Console: fixed 6 pages blocked by a stray noindex tag', 35, 'seo' ),
			array( $in_month( $prev, 13 ), 'Seasonal offer banner on the home page', 45, 'design' ),
			array( $in_month( $prev, 16 ), 'GA4 tracking for phone number clicks', 40, 'seo' ),
			array( $in_month( $prev, 18 ), 'Competitor review for "landscaper near me" and 3 local terms', 60, 'seo' ),
			array( $in_month( $prev, 20 ), 'Removed 2 unused plugins and deferred non-critical scripts', 50, 'maintenance' ),
			array( $in_month( $prev, 23 ), 'Internal links from 4 older posts to the Patios page', 35, 'seo' ),
			array( $in_month( $prev, 25 ), 'Updated the team page with two new crew photos', 25, 'design' ),
			array( $in_month( $prev, 27 ), 'Backup restore test on staging', 20, 'maintenance' ),
			array( $in_month( $prev, 28 ), 'Monthly report and call with Dana', 45, 'support' ),
		);
		foreach ( $logs as $l ) {
			$id = self::post( Data::LOG, $l[1], '', 'publish', array( 'post_date' => $l[0] ) );
			update_post_meta( $id, '_acp_minutes', $l[2] );
			update_post_meta( $id, '_acp_category', $l[3] );
			update_post_meta( $id, '_acp_date', substr( $l[0], 0, 10 ) );
			if ( isset( $l[4] ) ) {
				update_post_meta( $id, '_acp_request_id', $req[ $l[4] ] );
			}
		}

		Settings::update(
			array(
				'agency_name'   => 'Larkspur Studio',
				'agency_url'    => 'https://example.com',
				'brand_color'   => '#3d2c8d',
				'client_name'   => 'Alder & Stone Landscaping',
				'plan_name'     => 'Growth care plan',
				'plan_hours'    => 12,
				'hourly_rate'   => 65,
				'contact_email' => 'hello@example.com',
				'next_month'    => "Publish the patio guide and the clay soil post once approved.\nBuild the booking form if you approve the estimate.\nAdd your photos to the Retaining walls page and link it from 3 older posts.\nQuarterly speed check on mobile.",
				'kpis'          => array(
					array( 'Clicks from Google search', '1284', '1091' ),
					array( 'Quote form leads', '23', '17' ),
					array( 'Calls from Google Business Profile', '41', '36' ),
					array( 'Mobile load time (seconds)', '2.1', '3.4', 'lower' ),
				),
				'top_queries'   => array(
					array( 'landscaper near me', '212', '6.4' ),
					array( 'retaining wall contractor', '97', '4.1' ),
					array( 'patio installation cost', '88', '8.9' ),
					array( 'garden design ideas', '64', '12.3' ),
					array( 'clay soil lawn', '41', '9.7' ),
				),
				'kpi_month'     => $now->format( 'Y-m' ),
				'notify'        => 1,
			)
		);
		update_option( 'acp_demo', 1, false );
	}

	/** Removes the portal data and anything the demo created. */
	public static function clear() {
		$ids = get_posts(
			array(
				'post_type'      => array( Data::REQUEST, Data::LOG ),
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		$demo = get_posts(
			array(
				'post_type'      => array( 'post', 'page' ),
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => '_acp_demo',
				'meta_value'     => 1,
			)
		);
		foreach ( array_merge( $ids, $demo ) as $id ) {
			wp_delete_post( $id, true );
		}
		delete_option( 'acp_demo' );
	}

	private static function user( $login, $name, $email, $role ) {
		$u = get_user_by( 'login', $login );
		if ( $u ) {
			return $u->ID;
		}
		list( $first, $last ) = explode( ' ', $name, 2 );
		return wp_insert_user(
			array(
				'user_login'   => $login,
				'user_pass'    => wp_generate_password( 24 ),
				'user_email'   => $email,
				'display_name' => $name,
				'first_name'   => $first,
				'last_name'    => $last,
				'role'         => $role,
			)
		);
	}

	private static function post( $type, $title, $content, $status, $extra = array() ) {
		$id = wp_insert_post(
			array_merge(
				array(
					'post_type'    => $type,
					'post_title'   => $title,
					'post_content' => $content,
					'post_status'  => $status,
				),
				$extra
			)
		);
		if ( in_array( $type, array( 'post', 'page' ), true ) ) {
			update_post_meta( $id, '_acp_demo', 1 );
		}
		return $id;
	}

	private static function patio_post( $patios, $contact ) {
		return <<<HTML
<p>If you want to plan a patio that you will still love in ten years, start with how you will use it, not with the stone. A few decisions made early save money and stop the most common problems: puddles, wobbly slabs and a space that is too small for the table.</p>
<h2>Start with how you will use the space</h2>
<p>Write down what will happen on the patio. Morning coffee for two needs very little room. Family dinners need space for a table, chairs that slide back and a path around them. A barbecue needs a spot away from the back door and the fence.</p>
<p>As a rough guide, a table for six needs an area of about 4 by 4 metres. Add a metre if you want a grill or a pair of loungers as well. Mark the shape on the lawn with string or a garden hose and leave it for a few days. Walk around it, put chairs inside it and see how it feels at different times of the day.</p>
<p>Watch where the sun falls. A patio that gets the evening sun is used far more in summer. If the only sunny spot is far from the house, a path and a smaller seating area near the door can work better than one big patio.</p>
<h2>Choose materials that suit your garden</h2>
<p>Natural stone such as sandstone or granite looks warm and lasts for decades. It costs more and some types need sealing. Porcelain pavers are thin, very hard and almost stain-proof, which makes them a good choice under a dining table. Concrete pavers are the budget option and come in many sizes and colours.</p>
<p>Match the colour to your house rather than to a brochure. Grey stone next to red brick can look cold, while buff and warm tones usually sit better. Ask for a few sample pieces and look at them wet and dry, because many stones change colour in the rain.</p>
<p>Think about what will stand on the surface. Pots, a grill and garden furniture all leave marks. Lighter stone shows dirt sooner, and rough surfaces are harder to sweep but less slippery after rain.</p>
<h2>Plan drainage and levels before anything else</h2>
<p>Water is the main reason patios fail. Every patio needs a slight fall away from the house, usually around 1 in 60, so rain runs off instead of pooling against the wall. The finished surface should also sit at least 150 mm below the damp proof course of the house.</p>
<p>On clay soil, water drains slowly, so the base matters even more. A good installer digs out the soil, lays a compacted layer of crushed stone and checks the levels before the first slab goes down. If water already collects on that part of the lawn, plan a channel drain or a soakaway from the start.</p>
<p>Ask how deep the base will be and what it is made of. A cheap quote often saves money here, and it is the one part you cannot fix later without lifting the whole patio.</p>
<h2>Set a budget and a timeline</h2>
<p>Most of the cost is in the ground work and the labour, not the stone. Digging out, removing soil and building a solid base can be half of the total. Steps, curves, walls and built-in lighting all add time, so decide early which of them really matter to you.</p>
<p>A simple rectangular patio usually takes three to five working days. Larger jobs with steps or raised beds can take two weeks or more. Spring and early summer are the busiest months for landscapers, so booking your visit in winter often gets you an earlier start date.</p>
<p>Before you compare quotes, check that each one lists the same things: the area in square metres, the depth of the base, the type of jointing, drainage and the removal of waste soil. A quote that leaves these out is not cheaper, only less clear.</p>
<h2>What to ask a landscaper</h2>
<p>A good contractor is happy to answer a few direct questions. Ask to see patios they built at least two years ago, not only new ones. Ask who will be on site each day and how they protect your lawn and driveway while they work.</p>
<p>Ask about the guarantee and what it covers. A written guarantee on workmanship, including sinking or loose slabs, is a sign the installer trusts their base work.</p>
<p>You can see finished work on our <a href="{$patios}">patios page</a>. When you are ready, <a href="{$contact}">book a free garden visit</a> and we will measure the space, talk through materials and send you a clear written quote.</p>
HTML;
	}

	private static function lawn_post( $walls ) {
		return <<<HTML
<p>Clay holds water in winter and sets hard as brick in summer. That makes grass shallow-rooted, patchy and quick to turn brown. The good news is that a clay lawn can look great with the right routine.</p>
<h2>Aerate every year</h2>
<p>Compacted clay is behind most lawn problems. Hollow-tine aeration pulls out small cores of soil so air and water can reach the roots. Do it in early autumn, when the soil is moist but not waterlogged. For a small lawn a hand tool works. For anything larger, hire a machine for a day.</p>
<p>Brush sharp sand or fine compost into the holes afterwards. Over a few years this slowly opens up the top layer of soil.</p>
<h2>Feed, mow and water the clay-friendly way</h2>
<p>Use a slow-release feed in spring and an autumn feed with more potassium and less nitrogen. Mow higher than you think, at around 4 cm, because longer grass grows deeper roots and shades the soil so it cracks less.</p>
<p>Water less often but for longer. A deep soak once a week in dry spells is better than a light sprinkle every evening. Keep off the lawn when it is wet, as clay compacts very easily.</p>
<p>If moss keeps coming back, it is usually a sign of poor drainage or too much shade, not a lack of moss killer. Fix the cause first.</p>
<p>For a lawn that never drains, a simple French drain along the lowest edge can change everything. We cover drainage in our guide to <a href="{$walls}">retaining walls</a>.</p>
HTML;
	}
}
