<?php
/**
 * Module: community-explorer, the Communities index's "Find your Community"
 * filter (hub COMMUNITY-INDEX-HANDOFF.md §3). The homepage explorer's sheet:
 * the shared opener (explorer-opener) with a Community's own intro, then its
 * cards. content-explorer.js runs unchanged.
 *
 * Each intro: the Community's name (no logo: it repeated the name; Cale 2026-12-17), its one-liner (its sales page's,
 * else the first sentence of its Contentful boilerplate), who it's for and two
 * buttons. With a sales page the buttons are "Explore the AEO Board" and "Apply
 * to join"; without one, "Read AEO Insights" and "Talk to us about joining", so
 * every Community is useful before it has a page. Under it: its three or
 * four newest Insights (ld-insights-card) beside its next Working Session (sales page) or
 * next Summit (ld-summit-card), and its member count and member-company strip
 * (sales page only). A practice with no Communities yet gets an intro that says
 * they're on their way, and no cards.
 *
 * Opens on the first Community with a sales page, else the first with
 * Insights. Without JavaScript the opening Community shows and the choices do
 * nothing. /communities/#aeo opens that Community.
 *
 * @var array $args { heading?: string, lead?: string, empty?: string }
 */

defined( 'ABSPATH' ) || exit;

$assemble_directory = function_exists( 'assemble_community_directory' ) ? assemble_community_directory() : array();
$assemble_join_url  = assemble_url( (string) assemble_setting( 'membership_url', '/contact-us/' ) );
$assemble_heading   = (string) ( $args['heading'] ?? '' );
$assemble_heading   = '' !== $assemble_heading ? $assemble_heading : __( 'Find your Community', 'assemble' );
$assemble_lead      = (string) ( $args['lead'] ?? '' );
$assemble_empty     = (string) ( $args['empty'] ?? '' );
$assemble_areas     = array();
$assemble_opening   = '';
$assemble_fallback  = '';

foreach ( assemble_practice_areas() as $assemble_key => $assemble_label ) {
	$assemble_communities = (array) ( $assemble_directory[ $assemble_key ] ?? array() );
	foreach ( $assemble_communities as $assemble_i => $assemble_community ) {
		$assemble_communities[ $assemble_i ]['stories'] = assemble_community_stories( $assemble_community['slug'], 4 );

		if ( '' === $assemble_opening && $assemble_community['page'] ) {
			$assemble_opening = $assemble_community['slug'];
		}
		if ( '' === $assemble_fallback && $assemble_communities[ $assemble_i ]['stories'] ) {
			$assemble_fallback = $assemble_community['slug'];
		}
	}

	$assemble_areas[ $assemble_key ] = array(
		'label'       => $assemble_label,
		'communities' => $assemble_communities,
	);
}

// No sales pages yet: open on the first Community with Insights, else the first panel.
if ( '' === $assemble_opening ) {
	$assemble_opening = $assemble_fallback;
}
if ( '' === $assemble_opening ) {
	$assemble_first   = reset( $assemble_areas );
	$assemble_opening = $assemble_first['communities'][0]['slug'] ?? 'area-' . array_key_first( $assemble_areas );
}

/** The panel id for a Community slug (or "area-<key>" for a practice with none). */
$assemble_panel_id = static fn ( string $slug ): string => 'find-' . sanitize_html_class( $slug );

// What each Community's intro and cards share.
$assemble_page_of = static fn ( array $community ): array => (array) ( $community['page'] ?? array() );

// The opener's intros, one per Community (or per practice with none yet).
$assemble_opener       = array();
$assemble_opening_area = '';
foreach ( $assemble_areas as $assemble_key => $assemble_area ) {
	$assemble_opener[ $assemble_key ] = array(
		'label'  => $assemble_area['label'],
		'items'  => array(),
		'intros' => array(),
	);

	foreach ( $assemble_area['communities'] as $assemble_community ) {
		$assemble_page    = $assemble_page_of( $assemble_community );
		$assemble_in_text = assemble_community_in_sentence( $assemble_community['name'] );
		$assemble_one     = '' !== (string) ( $assemble_page['one_liner'] ?? '' ) ? (string) $assemble_page['one_liner'] : assemble_first_sentence( $assemble_community['boilerplate'] );
		$assemble_panel   = $assemble_panel_id( $assemble_community['slug'] );

		ob_start();
		?>
		<?php if ( 'council' === $assemble_community['kind'] ) : ?>
			<p class="eyebrow"><?php esc_html_e( 'Council', 'assemble' ); ?></p>
		<?php endif; ?>
		<h3 class="explorer-name"><?php echo esc_html( $assemble_community['name'] ); ?></h3>
		<?php if ( '' !== $assemble_one ) : ?>
			<p><?php echo esc_html( $assemble_one ); ?></p>
		<?php endif; ?>
		<?php $assemble_facts = assemble_explorer_facts( $assemble_community['slug'] ); ?>
		<?php if ( '' !== $assemble_facts ) : ?>
			<?php echo $assemble_facts; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
		<?php elseif ( $assemble_page && '' !== $assemble_community['audience'] ) : ?>
			<p class="community-panel-for">
				<?php
				/* translators: %s: e.g. "senior L&D leaders at the world's largest companies". */
				printf( esc_html__( 'For %s.', 'assemble' ), esc_html( $assemble_community['audience'] ) );
				?>
			</p>
		<?php endif; ?>
		<?php echo assemble_explorer_people( $assemble_community['slug'], $assemble_in_text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>
		<div class="community-cta-row">
			<?php if ( $assemble_page ) : ?>
				<a class="btn-solid" href="<?php echo esc_url( $assemble_page['url'] ); ?>">
					<?php
					/* translators: %s: "the AEO Board". */
					printf( esc_html__( 'Explore %s', 'assemble' ), esc_html( $assemble_in_text ) );
					?>
				</a>
				<a class="btn-outline" href="<?php echo esc_url( $assemble_page['url'] . '#apply' ); ?>"><?php esc_html_e( 'Apply to join', 'assemble' ); ?></a>
			<?php else : ?>
				<a class="btn-solid" href="<?php echo esc_url( assemble_community_url( $assemble_community['slug'] ) ); ?>">
					<?php
					/* translators: 1: Community label, e.g. "AEO", 2: "Insights". */
					printf( esc_html__( 'Read %1$s %2$s', 'assemble' ), esc_html( $assemble_community['label'] ), esc_html( assemble_label( 'insights' ) ) );
					?>
				</a>
				<a class="btn-outline" href="<?php echo esc_url( $assemble_join_url ); ?>"><?php esc_html_e( 'Talk to us about joining', 'assemble' ); ?></a>
			<?php endif; ?>
		</div>
		<?php
		$assemble_opener[ $assemble_key ]['intros'][ $assemble_panel ] = (string) ob_get_clean();
		$assemble_opener[ $assemble_key ]['items'][]                   = array(
			'panel' => $assemble_panel,
			'label' => $assemble_community['label'],
		);
	}

	if ( ! $assemble_area['communities'] ) {
		ob_start();
		?>
		<h3 class="explorer-name"><?php echo esc_html( $assemble_area['label'] ); ?></h3>
		<p>
			<?php
			echo esc_html(
				'' !== $assemble_empty
					? strtr( $assemble_empty, array( '{practice}' => $assemble_area['label'] ) )
					/* translators: %s: practice name. */
					: sprintf( __( '%s Communities are on their way. Tell us what you’d want from one.', 'assemble' ), $assemble_area['label'] )
			);
			?>
		</p>
		<div class="community-cta-row">
			<a class="btn-solid" href="<?php echo esc_url( $assemble_join_url ); ?>"><?php esc_html_e( 'Talk to us', 'assemble' ); ?></a>
			<?php if ( ! is_user_logged_in() ) : ?>
				<a class="link-arrow" href="<?php echo esc_url( assemble_account_link( 'register' ) ); ?>"><?php echo esc_html( assemble_label( 'create' ) ); ?></a>
			<?php endif; ?>
		</div>
		<?php
		$assemble_opener[ $assemble_key ]['intros'][ $assemble_panel_id( 'area-' . $assemble_key ) ] = (string) ob_get_clean();
	}

	if ( isset( $assemble_opener[ $assemble_key ]['intros'][ $assemble_panel_id( $assemble_opening ) ] ) ) {
		$assemble_opening_area = $assemble_key;
	}
}
?>
<section class="community-explorer" aria-labelledby="find-title" data-content-explorer data-explorer-hash="find-">
	<?php if ( '' !== $assemble_lead ) : // With a lead, the heading sits above the sheet with it. ?>
		<div class="community-explorer-head">
			<h2 class="stories-section-heading" id="find-title"><?php echo esc_html( $assemble_heading ); ?></h2>
			<p class="body-lead"><?php echo esc_html( $assemble_lead ); ?></p>
		</div>
	<?php endif; ?>
	<div class="explorer-sheet" data-explorer-sheet data-area="<?php echo esc_attr( $assemble_opening_area ); ?>">
		<?php
		get_template_part(
			'template-parts/modules/explorer-opener',
			null,
			array(
				'title'    => '' === $assemble_lead ? $assemble_heading : '',
				'title_id' => 'find-title',
				'opening'  => $assemble_panel_id( $assemble_opening ),
				'areas'    => $assemble_opener,
			)
		);
		?>
		<div class="explorer-page">
			<?php foreach ( $assemble_areas as $assemble_key => $assemble_area ) : ?>
				<?php if ( ! $assemble_area['communities'] ) : ?>
					<div class="tab-panel is-empty" id="<?php echo esc_attr( $assemble_panel_id( 'area-' . $assemble_key ) ); ?>" data-area="<?php echo esc_attr( $assemble_key ); ?>"<?php echo 'area-' . $assemble_key === $assemble_opening ? '' : ' hidden'; ?>></div>
					<?php continue; ?>
				<?php endif; ?>

				<?php foreach ( $assemble_area['communities'] as $assemble_community ) : ?>
					<?php
					$assemble_page    = $assemble_page_of( $assemble_community );
					$assemble_session = $assemble_page['session'] ?? null;
					$assemble_summit  = $assemble_session ? null : assemble_next_summit( $assemble_key, $assemble_community['slug'] );
					$assemble_members = '' !== (string) ( $assemble_page['member_count'] ?? '' ) || ! empty( $assemble_page['logos'] );
					$assemble_side    = $assemble_session || $assemble_summit || $assemble_members;

					// The side column is taller with both a card and the member strip: a fourth story fills the space.
					$assemble_slots                = $assemble_members && ( $assemble_session || $assemble_summit ) ? 4 : 3;
					$assemble_community['stories'] = array_slice( $assemble_community['stories'], 0, $assemble_slots );
					?>
					<div class="tab-panel" id="<?php echo esc_attr( $assemble_panel_id( $assemble_community['slug'] ) ); ?>" data-area="<?php echo esc_attr( $assemble_key ); ?>"<?php echo $assemble_community['slug'] === $assemble_opening ? '' : ' hidden'; ?>>
						<div class="ld-card-grid <?php echo $assemble_side ? 'ld-card-grid--two' : 'ld-card-grid--one'; ?>">
							<?php get_template_part( 'template-parts/modules/ld-insights-card', null, array( 'community' => $assemble_community ) ); ?>
							<?php if ( $assemble_side ) : ?>
								<div class="ld-side-stack">
									<?php
									if ( $assemble_session ) {
										$assemble_time = strtotime( (string) $assemble_session['date'] );
										?>
										<div class="ld-card community-session-card">
											<div class="ld-card-header">
												<h4 class="ld-card-title"><?php esc_html_e( 'Next Working Session', 'assemble' ); ?></h4>
											</div>
											<div class="session-card">
												<time class="session-date" datetime="<?php echo esc_attr( wp_date( 'Y-m-d', $assemble_time ) ); ?>">
													<span class="session-month"><?php echo esc_html( wp_date( 'M', $assemble_time ) ); ?></span>
													<span class="session-day"><?php echo esc_html( wp_date( 'j', $assemble_time ) ); ?></span>
												</time>
												<div>
													<h5><?php echo esc_html( (string) $assemble_session['title'] ); ?></h5>
													<a class="link-arrow" href="<?php echo esc_url( $assemble_page['url'] . '#apply' ); ?>"><?php esc_html_e( 'Join the conversation', 'assemble' ); ?></a>
												</div>
											</div>
										</div>
										<?php
									} elseif ( $assemble_summit ) {
										get_template_part( 'template-parts/modules/ld-summit-card', null, array( 'summit' => $assemble_summit ) );
									}
									?>
									<?php if ( $assemble_members ) : ?>
										<div class="community-panel-members">
											<?php if ( '' !== (string) ( $assemble_page['member_count'] ?? '' ) ) : ?>
												<p class="community-panel-count">
													<span class="community-panel-stat"><?php echo esc_html( (string) $assemble_page['member_count'] ); ?></span>
													<?php echo empty( $assemble_page['logos'] ) ? esc_html__( 'members', 'assemble' ) : esc_html__( 'members, including', 'assemble' ); ?>
												</p>
											<?php endif; ?>
											<?php if ( ! empty( $assemble_page['logos'] ) ) : ?>
												<ul class="community-panel-logos" aria-label="<?php esc_attr_e( 'Member companies include', 'assemble' ); ?>">
													<?php foreach ( array_slice( (array) $assemble_page['logos'], 0, 6 ) as $assemble_member ) : ?>
														<li>
															<?php if ( ! empty( $assemble_member['url'] ) ) : ?>
																<img src="<?php echo esc_url( (string) $assemble_member['url'] ); ?>" alt="<?php echo esc_attr( (string) $assemble_member['name'] ); ?>" loading="lazy" decoding="async">
															<?php else : ?>
																<span class="logo-placeholder"><?php echo esc_html( (string) $assemble_member['name'] ); ?></span>
															<?php endif; ?>
														</li>
													<?php endforeach; ?>
												</ul>
											<?php endif; ?>
										</div>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			<?php endforeach; ?>
		</div>
	</div>
</section>
