<?php
/**
 * Module: explorer-opener, the shared top of every "pick a Community" section:
 * the homepage and Insights explorer (content-explorer), the Communities index
 * (community-explorer) and Summits (summits-selector).
 *
 * Title and practice areas on one line. Under them the "drawer": a band with
 * the chosen practice's Communities, centred, the chosen practice sitting on a
 * tab cut from the band (Cale, 2026-12-18; Kristen found the list beside the
 * intro disconnected and easy to miss). Then the current Community, large, with
 * its Membership and Focus lines. Choices are type only: the current one takes
 * the practice colour and a short rule (Cale, 2026-12-17; it replaced two rows
 * of pills).
 *
 * The caller wraps this and its panels in .explorer-sheet, inside an element
 * with data-content-explorer. content-explorer.js shows the matching intro,
 * list and panel, and moves data-area on the sheet. Without JavaScript the
 * opening Community shows and the choices do nothing.
 *
 * @var array $args {
 *     title: string, title_id: string,
 *     opening: string (panel id),
 *     areas: array of area key => {
 *         label: string,
 *         items: array of { panel: string, label: string },
 *         intros: array of panel id => intro HTML, already escaped
 *     }
 * }
 */

defined( 'ABSPATH' ) || exit;

$assemble_areas   = (array) ( $args['areas'] ?? array() );
$assemble_opening = (string) ( $args['opening'] ?? '' );
$assemble_title   = (string) ( $args['title'] ?? '' );
?>
<div class="explorer-opener">
	<div class="explorer-bar">
		<?php if ( '' !== $assemble_title ) : ?>
			<h2 class="explorer-title" id="<?php echo esc_attr( (string) ( $args['title_id'] ?? '' ) ); ?>"><?php echo esc_html( $assemble_title ); ?></h2>
		<?php endif; ?>
		<div class="explorer-areas" role="group" aria-label="<?php esc_attr_e( 'Practice areas', 'assemble' ); ?>">
			<?php foreach ( $assemble_areas as $assemble_key => $assemble_area ) : ?>
				<button class="explorer-area" type="button" data-area="<?php echo esc_attr( $assemble_key ); ?>" aria-pressed="<?php echo isset( $assemble_area['intros'][ $assemble_opening ] ) ? 'true' : 'false'; ?>" data-explorer-area="<?php echo esc_attr( $assemble_key ); ?>" data-explorer-target="<?php echo esc_attr( (string) array_key_first( $assemble_area['intros'] ) ); ?>"><?php echo esc_html( $assemble_area['label'] ); ?></button>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="explorer-lists">
		<?php foreach ( $assemble_areas as $assemble_key => $assemble_area ) : ?>
			<?php
			if ( ! $assemble_area['items'] ) {
				continue;
			}
			?>
			<div role="group" aria-label="<?php echo esc_attr( $assemble_area['label'] . ' ' . assemble_label( 'communities' ) ); ?>" data-explorer-group="<?php echo esc_attr( $assemble_key ); ?>"<?php echo isset( $assemble_area['intros'][ $assemble_opening ] ) ? '' : ' hidden'; ?>>
				<ul class="explorer-list">
					<?php foreach ( $assemble_area['items'] as $assemble_item ) : ?>
						<li><button class="explorer-item" type="button" aria-pressed="<?php echo $assemble_item['panel'] === $assemble_opening ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $assemble_item['panel'] ); ?>" data-explorer-target="<?php echo esc_attr( $assemble_item['panel'] ); ?>"><span><?php echo esc_html( $assemble_item['label'] ); ?></span></button></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>
	</div>

	<div class="explorer-open">
		<div class="explorer-now">
			<?php foreach ( $assemble_areas as $assemble_area ) : ?>
				<?php foreach ( $assemble_area['intros'] as $assemble_panel => $assemble_intro ) : ?>
					<div class="explorer-intro" data-explorer-intro="<?php echo esc_attr( (string) $assemble_panel ); ?>"<?php echo (string) $assemble_panel === $assemble_opening ? '' : ' hidden'; ?>>
						<?php echo $assemble_intro; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the calling module. ?>
					</div>
				<?php endforeach; ?>
			<?php endforeach; ?>
		</div>
	</div>
</div>
