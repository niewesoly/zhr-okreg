<?php
/**
 * Block „Kontakty do spraw”: table built from the roles in the district settings (matter → role → contact).
 *
 * @package zhr-okreg-ustawienia
 */

defined( 'ABSPATH' ) || exit;

$zhr_o           = zhr_okreg_settings();
$zhr_link        = static fn( $e, $t ) => implode(
	'<br>',
	array_filter(
		array(
			'' !== $e ? '<a href="' . esc_attr( 'mailto:' . sanitize_email( $e ) ) . '">' . esc_html( $e ) . '</a>' : '',
			'' !== $t ? zhr_okreg_tel_links( $t ) : '',
		)
	)
);
$zhr_rows        = array();
$zhr_crisis_team = $zhr_link( (string) ( $zhr_o['ozk_email'] ?? '' ), (string) ( $zhr_o['ozk_telefon'] ?? '' ) );
$zhr_rows[]      = array( 'Bezpieczeństwo dziecka, zgłoszenie krzywdy', 'Okręgowy Zespół Kryzysowy', ( '' !== $zhr_crisis_team ? $zhr_crisis_team . '<br>' : '' ) . 'Zespół Bezpieczny ZHR: <a href="mailto:bezpieczny@zhr.pl">bezpieczny@zhr.pl</a>' );
foreach ( zhr_okreg_role() as $zhr_r ) {
	$zhr_k = $zhr_link( $zhr_r['email'], $zhr_r['telefon'] );
	if ( '' !== $zhr_k ) {
		$zhr_rows[] = array( '' !== $zhr_r['sprawy'] ? $zhr_r['sprawy'] : $zhr_r['tytul'], $zhr_r['tytul'], $zhr_k );
	}
}
$zhr_office = $zhr_link( (string) ( $zhr_o['email'] ?? '' ), (string) ( $zhr_o['telefon'] ?? '' ) );
if ( '' !== $zhr_office ) {
	$zhr_rows[] = array( 'Wszystkie inne sprawy', 'Biuro okręgu', $zhr_office );
}
$zhr_columns = array( 'Sprawa', 'Kto', 'Kontakt' );
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- funkcja rdzenia zwraca bezpieczne atrybuty. ?>>
	<div class="zo-przewijana zo-scrollable" role="region" tabindex="0" aria-label="Adresy do konkretnych spraw (przewiń w poziomie, jeśli się nie mieści)">
	<table class="zo-tabela zo-table zo-kontakty zo-contacts">
		<caption>Adresy do konkretnych spraw</caption>
		<thead><tr>
		<?php
		foreach ( $zhr_columns as $zhr_c ) :
			?>
			<th scope="col"><?php echo esc_html( $zhr_c ); ?></th><?php endforeach; ?></tr></thead>
		<tbody>
			<?php foreach ( $zhr_rows as $zhr_w ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $zhr_w[0] ); ?></th>
					<td data-label="<?php echo esc_attr( $zhr_columns[1] ); ?>"><?php echo esc_html( $zhr_w[1] ); ?></td>
					<td data-label="<?php echo esc_attr( $zhr_columns[2] ); ?>">
					<?php
					echo wp_kses(
						$zhr_w[2],
						array(
							'a'  => array( 'href' => true ),
							'br' => array(),
						)
					);
					?>
									</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	</div>
</div>
