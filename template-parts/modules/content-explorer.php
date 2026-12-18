<?php
/**
 * Module: explore-peer-intelligence / content-explorer
 * (web-style-guide.html → Web modules → Peer intelligence).
 *
 * One outlined sheet: the opener (explorer-opener: title, practice areas, the
 * current Community and its neighbours), then one panel per Community with the
 * Insights card (ld-insights-card) and the Latest benchmark card
 * (ld-benchmark-card). Communities come from the feed's
 * community directory, so Communities without reports still get a tab and an
 * empty state.
 *
 * Next Summit (ld-summit-card) is the soonest summit featured for the
 * Community, from executiveplatforms.com through assemble-core (Phase 5a).
 * With a Next Summit the side column runs about twice as tall, so the Insights
 * card lists seven stories instead of three to fill the space beside it. A
 * Community with fewer (or none yet) is topped up from its sister Communities in
 * the same practice area, newest first, under a "More from <area>" label.
 *
 * Not built yet, because nothing feeds them: the source-branding card
 * (topic-intro-source-card), Upcoming Working Sessions and Leaders to follow.
 * See docs/handoff.md → Placeholders.
 *
 * Without JavaScript the opening panel shows and the choices do nothing.
 */

defined( 'ABSPATH' ) || exit;

// The sheet takes the open practice's colour (Kristen's review, Cale
// 2026-11-06). Board logos in the panels were tried and dropped (Cale, same day).

// What the sorter leaves out (Cale, 2026-11-05; held 2026-11-10): no Finance
// & Legal area and no Councils. HR Network is left out by
// assemble_area_communities(); Community labels come from assemble_community_pill_label().
$assemble_hidden_areas = array( 'finance' );

$assemble_areas   = array();
$assemble_opening = '';
foreach ( array_diff_key( assemble_practice_areas(), array_flip( $assemble_hidden_areas ) ) as $assemble_key => $assemble_label ) {
	$assemble_communities = array_values(
		array_filter(
			assemble_area_communities( $assemble_key ),
			static fn ( array $c ): bool => ! preg_match( '/\bCouncil$/', $c['name'] )
		)
	);
	foreach ( $assemble_communities as $assemble_i => $assemble_community ) {
		$assemble_communities[ $assemble_i ]['label'] = assemble_community_pill_label( $assemble_community );
		$assemble_communities[ $assemble_i ]['stories'] = assemble_community_stories( $assemble_community['slug'], 7 );

		// Open on the first Community that has something to show.
		if ( '' === $assemble_opening && $assemble_communities[ $assemble_i ]['stories'] ) {
			$assemble_opening = $assemble_community['slug'];
		}
	}

	$assemble_areas[ $assemble_key ] = array(
		'label'       => $assemble_label,
		'communities' => $assemble_communities,
	);
}

// Nothing published anywhere: open on the first Community, else the first area.
if ( '' === $assemble_opening ) {
	foreach ( $assemble_areas as $assemble_key => $assemble_area ) {
		$assemble_opening = $assemble_area['communities'][0]['slug'] ?? 'area-' . $assemble_key;
		break;
	}
}

$assemble_feature = assemble_homepage_feature();

/** The panel id for a Community slug (or "area-<key>" for an area with none). */
$assemble_panel_id = static fn ( string $slug ): string => 'explore-' . sanitize_html_class( $slug );

// The opener's intros: each Community's name, its one-liner (not the
// boilerplate every Board shares) and the directors who run it.
$assemble_directory = array();
if ( function_exists( 'assemble_community_directory' ) ) {
	foreach ( assemble_community_directory() as $assemble_listed ) {
		foreach ( $assemble_listed as $assemble_listed_one ) {
			$assemble_directory[ $assemble_listed_one['slug'] ] = $assemble_listed_one;
		}
	}
}
$assemble_opener       = array();
$assemble_opening_area = '';
foreach ( $assemble_areas as $assemble_key => $assemble_area ) {
	$assemble_opener[ $assemble_key ] = array(
		'label'  => $assemble_area['label'],
		'items'  => array(),
		'intros' => array(),
	);

	foreach ( $assemble_area['communities'] as $assemble_community ) {
		$assemble_panel = $assemble_panel_id( $assemble_community['slug'] );

		$assemble_opener[ $assemble_key ]['items'][]                   = array(
			'panel' => $assemble_panel,
			'label' => $assemble_community['label'],
		);
		$assemble_entry = $assemble_directory[ $assemble_community['slug'] ] ?? array();
		$assemble_facts = assemble_explorer_facts( $assemble_community['slug'] );
		// No one-liner under the name (Cale, 2026-12-18): the Membership and Focus lines say it better. A Board without them gets "For <audience>.".
		$assemble_line = '' === $assemble_facts && $assemble_entry ? assemble_explorer_line( $assemble_entry ) : '';

		$assemble_opener[ $assemble_key ]['intros'][ $assemble_panel ] = '<h3 class="explorer-name">' . esc_html( $assemble_community['label'] ) . '</h3>'
			. ( '' !== $assemble_line ? '<p>' . esc_html( $assemble_line ) . '</p>' : '' )
			. $assemble_facts
			. assemble_explorer_people( $assemble_community['slug'], $assemble_entry ? assemble_community_in_sentence( $assemble_entry['name'] ) : $assemble_community['label'] );
	}

	if ( ! $assemble_area['communities'] ) {
		$assemble_opener[ $assemble_key ]['intros'][ $assemble_panel_id( 'area-' . $assemble_key ) ] = '<h3 class="explorer-name">' . esc_html( $assemble_area['label'] ) . '</h3><p>'
			/* translators: 1: practice area, 2: "Communities". */
			. esc_html( sprintf( __( '%1$s %2$s are on their way. Subscribe to hear when they launch.', 'assemble' ), $assemble_area['label'], assemble_label( 'communities' ) ) )
			. '</p><a class="link-arrow" href="' . esc_url( assemble_account_link( 'register' ) ) . '">' . esc_html( assemble_label( 'create' ) ) . '</a>';
	}

	if ( isset( $assemble_opener[ $assemble_key ]['intros'][ $assemble_panel_id( $assemble_opening ) ] ) ) {
		$assemble_opening_area = $assemble_key;
	}
}
?>
<section class="content-explorer" aria-labelledby="content-explorer-title" data-content-explorer>
	<div class="wrap">
		<div class="explorer-sheet" data-explorer-sheet data-area="<?php echo esc_attr( $assemble_opening_area ); ?>">
			<?php
			get_template_part(
				'template-parts/modules/explorer-opener',
				null,
				array(
					'title'    => __( 'Explore peer intelligence', 'assemble' ),
					'title_id' => 'content-explorer-title',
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
						<div class="tab-panel" id="<?php echo esc_attr( $assemble_panel_id( $assemble_community['slug'] ) ); ?>" data-area="<?php echo esc_attr( $assemble_key ); ?>"<?php echo $assemble_community['slug'] === $assemble_opening ? '' : ' hidden'; ?>>
							<?php
							$assemble_summit               = assemble_next_summit( $assemble_key, $assemble_community['slug'] );
							$assemble_slots                = $assemble_summit ? 7 : 3;
							$assemble_community['stories'] = array_slice( $assemble_community['stories'], 0, $assemble_slots );
							$assemble_community['more']    = array();
							$assemble_need                 = $assemble_slots - count( $assemble_community['stories'] );
							if ( $assemble_summit && $assemble_need > 0 ) {
								$assemble_seen = array_column( $assemble_community['stories'], 'id' );
								foreach ( $assemble_area['communities'] as $assemble_sister ) {
									foreach ( $assemble_sister['stories'] as $assemble_story ) {
										if ( ! in_array( $assemble_story['id'], $assemble_seen, true ) ) {
											$assemble_seen[]                = $assemble_story['id'];
											$assemble_community['more'][] = $assemble_story;
										}
									}
								}
								usort( $assemble_community['more'], static fn ( $a, $b ) => get_post_timestamp( $b['id'] ) <=> get_post_timestamp( $a['id'] ) );
								$assemble_community['more']       = array_slice( $assemble_community['more'], 0, $assemble_need );
								$assemble_community['more_label'] = $assemble_area['label'];
							}
							?>
							<div class="ld-card-grid<?php echo $assemble_feature || $assemble_summit ? ' ld-card-grid--two' : ' ld-card-grid--one'; ?>">
								<?php
								get_template_part(
									'template-parts/modules/ld-insights-card',
									null,
									array( 'community' => $assemble_community )
								);

								if ( $assemble_feature || $assemble_summit ) {
									echo '<div class="ld-side-stack">';
									if ( $assemble_feature ) {
										get_template_part( 'template-parts/modules/ld-benchmark-card', null, array( 'feature' => $assemble_feature ) );
									}
									if ( $assemble_summit ) {
										get_template_part( 'template-parts/modules/ld-summit-card', null, array( 'summit' => $assemble_summit ) );
									}
									echo '</div>';
								}
								?>
							</div>
						</div>
					<?php endforeach; ?>
				<?php endforeach; ?>
			</div>
		</div>

		<?php
		if ( ! is_user_logged_in() ) {
			get_template_part( 'template-parts/modules/learn-more-band' );
		}
		?>
	</div>
</section>
