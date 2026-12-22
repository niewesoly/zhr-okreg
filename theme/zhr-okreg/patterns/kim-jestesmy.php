<?php
/**
 * Title: Kim jesteśmy (pas oliwkowy z mapą)
 * Slug: zhr-okreg/kim-jestesmy
 * Categories: zhr-okreg
 * Keywords: o nas, liczby, kontur
 * Viewport Width: 1440
 * Description: Pas oliwkowy: opis okręgu, liczby, przyciski. Obok mapa gromad i drużyn, a bez danych ze spisu kontur regionu z Ustawień okręgu jako ozdoba.
 *
 * @package zhr-okreg
 */

?>
<!-- wp:group {"tagName":"section","align":"full","className":"is-style-pas-oliwka zo-sekcja zo-kim","templateLock":"contentOnly","layout":{"type":"constrained","contentSize":"var(--zo-szerokosc)"}} -->
<section class="wp-block-group alignfull is-style-pas-oliwka zo-sekcja zo-kim"><!-- wp:group {"className":"zo-kontur zo-kontur--kim","layout":{"type":"default"}} -->
<div class="wp-block-group zo-kontur zo-kontur--kim"></div>
<!-- /wp:group -->
<!-- wp:group {"align":"wide","className":"zo-kim__tekst","layout":{"type":"default"}} -->
<div class="wp-block-group alignwide zo-kim__tekst"><!-- wp:heading {"className":"zo-bar"} -->
<h2 class="wp-block-heading zo-bar"><?php esc_html_e( 'Kim jesteśmy', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Okręg to terenowa jednostka organizacyjna Związku Harcerstwa Rzeczypospolitej. W skład okręgu wchodzą chorągwie harcerek i harcerzy. Gromady i drużyny prowadzą wolontariusze.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:list {"className":"zo-liczby"} -->
<ul class="wp-block-list zo-liczby"><!-- wp:list-item -->
<li><strong>[liczba]</strong> <?php esc_html_e( 'drużyn', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><strong>[liczba]</strong> <?php esc_html_e( 'harcerek i harcerzy', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><strong>[liczba]</strong> <?php esc_html_e( 'instruktorek i instruktorów', 'zhr-okreg' ); ?></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
<!-- wp:paragraph {"className":"zo-przypis"} -->
<p class="zo-przypis"><?php esc_html_e( 'Stan na: [data]', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-na-ciemnym"} -->
<div class="wp-block-button is-style-na-ciemnym"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/o-nas/' ) ); ?>"><?php esc_html_e( 'Poznaj okręg', 'zhr-okreg' ); ?></a></div>
<!-- /wp:button -->
<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/choragwie/' ) ); ?>"><?php esc_html_e( 'Chorągwie', 'zhr-okreg' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
<!-- wp:zhr-okreg/unit-map {"dark":true} /--></section>
<!-- /wp:group -->
