<?php
/**
 * Title: Strona: Jak dołączyć
 * Slug: zhr-okreg/strona-dolacz
 * Categories: zhr-okreg-strony
 * Keywords: dołącz, rodzice, zapisy
 * Block Types: core/post-content
 * Post Types: page
 * Viewport Width: 1440
 * Description: Wiek (w latach), trzy kroki, koszty, bezpieczeństwo i częste pytania rodziców. Luki oznaczone [DO UZUPEŁNIENIA].
 *
 * @package zhr-okreg
 */

?>
<!-- wp:zhr-okreg/na-tej-stronie /-->
<!-- wp:heading {"anchor":"wiek"} -->
<h2 class="wp-block-heading" id="wiek"><?php esc_html_e( 'Dla kogo jest harcerstwo?', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Gromady i drużyny ZHR są osobne dla dziewcząt i chłopców. Dziecko trafia do jednostki według wieku.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:table -->
<figure class="wp-block-table"><table><thead><tr><th scope="col">Jednostka</th><th scope="col">Wiek</th><th scope="col">Co robią</th></tr></thead><tbody><tr><th scope="row">Gromady zuchenek i zuchów</th><td>7–11 lat (zwykle klasy 1–4)</td><td>zbiórki raz w tygodniu, biwaki, kolonia zuchowa (co najmniej 7 dni)</td></tr><tr><th scope="row">Drużyny harcerek i harcerzy</th><td>11–15 lat (zwykle od 5 klasy)</td><td>zbiórki zastępów i drużyny, biwaki, obóz pod namiotami (zwykle 2–4 tygodnie)</td></tr><tr><th scope="row">Drużyny wędrowniczek i wędrowników</th><td>od 15 lat</td><td>służba, wyczyn, wyprawa wędrownicza</td></tr><tr><th scope="row">Dorośli</th><td>od 18 lat</td><td>instruktorka albo instruktor, harcerstwo starsze albo koło przyjaciół harcerstwa</td></tr></tbody></table><figcaption class="wp-element-caption">Rodzaje jednostek według wieku</figcaption></figure>
<!-- /wp:table -->
<!-- wp:heading {"anchor":"kroki"} -->
<h2 class="wp-block-heading" id="kroki"><?php esc_html_e( 'Trzy kroki', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:pattern {"slug":"zhr-okreg/kroki"} /-->
<!-- wp:zhr-okreg/unit-map {"field":true} /-->
<!-- wp:heading {"anchor":"koszty"} -->
<h2 class="wp-block-heading" id="koszty"><?php esc_html_e( 'Ile to kosztuje?', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Każdy członek ZHR płaci składkę członkowską (Statut ZHR, §13). Za wyjazdy, np. biwak lub obóz, płaci się osobno – to składka programowa, nie wyższa niż koszt wyjazdu na osobę.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><?php echo wp_kses_post( __( '<a href="/skladki/">Składki – wysokość i sposób wpłaty</a>', 'zhr-okreg' ) ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading {"anchor":"bezpieczenstwo"} -->
<h2 class="wp-block-heading" id="bezpieczenstwo"><?php esc_html_e( 'Bezpieczeństwo dzieci', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php echo wp_kses_post( __( 'ZHR stosuje Standardy Ochrony Małoletnich. Sprawę dotyczącą bezpieczeństwa dziecka można zgłosić do Okręgowego Zespołu Kryzysowego albo do Zespołu Bezpieczny ZHR: <a href="mailto:bezpieczny@zhr.pl">bezpieczny@zhr.pl</a>. Szczegóły: <a href="/bezpieczenstwo-dzieci/">Bezpieczeństwo dzieci</a>.', 'zhr-okreg' ) ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading {"anchor":"pytania"} -->
<h2 class="wp-block-heading" id="pytania"><?php esc_html_e( 'Częste pytania', 'zhr-okreg' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:details -->
<details class="wp-block-details"><summary><?php esc_html_e( 'Od ilu lat można zacząć?', 'zhr-okreg' ); ?></summary><!-- wp:paragraph -->
<p><?php esc_html_e( 'Od 7 lat – w gromadzie zuchenek albo zuchów. Starsze dzieci trafiają od razu do drużyny harcerskiej (od 11 lat) lub wędrowniczej (od 15 lat).', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->
<!-- wp:details -->
<details class="wp-block-details"><summary><?php esc_html_e( 'Czy dziewczęta i chłopcy są w tych samych drużynach?', 'zhr-okreg' ); ?></summary><!-- wp:paragraph -->
<p><?php esc_html_e( 'Nie. W ZHR są dwie organizacje: Organizacja Harcerek i Organizacja Harcerzy. Dziewczęta należą do chorągwi harcerek, a chłopcy – do chorągwi harcerzy.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->
<!-- wp:details -->
<details class="wp-block-details"><summary><?php esc_html_e( 'Jak często są zbiórki?', 'zhr-okreg' ); ?></summary><!-- wp:paragraph -->
<p><?php esc_html_e( 'Zbiórki gromad, drużyn i zastępów odbywają się zwykle raz w tygodniu. Dzień i godzinę poda drużynowa albo drużynowy.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->
<!-- wp:details -->
<details class="wp-block-details"><summary><?php esc_html_e( 'Czy trzeba podpisać zgodę?', 'zhr-okreg' ); ?></summary><!-- wp:paragraph -->
<p><?php esc_html_e( 'Tak, dla osoby poniżej 16 lat. Przy przyjęciu do gromady albo drużyny rodzic lub opiekun prawny podpisuje pisemną zgodę.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->
<!-- wp:details -->
<details class="wp-block-details"><summary><?php esc_html_e( 'Czy od razu trzeba kupić mundur?', 'zhr-okreg' ); ?></summary><!-- wp:paragraph -->
<p><?php esc_html_e( '[DO UZUPEŁNIENIA: kiedy potrzebny jest mundur, ile kosztuje, czy można kupić używany]', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->
<!-- wp:details -->
<details class="wp-block-details"><summary><?php esc_html_e( 'Czy dziecko jest ubezpieczone na zbiórkach i wyjazdach?', 'zhr-okreg' ); ?></summary><!-- wp:paragraph -->
<p><?php esc_html_e( '[DO UZUPEŁNIENIA: zasady ubezpieczenia NNW/OC – kto ubezpiecza, czy w składce]', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->
<!-- wp:details -->
<details class="wp-block-details"><summary><?php esc_html_e( 'Czy trzeba być osobą wierzącą?', 'zhr-okreg' ); ?></summary><!-- wp:paragraph -->
<p><?php esc_html_e( '„Związek wychowuje w oparciu o wartości chrześcijańskie. Jest organizacją otwartą dla wszystkich osób poszukujących wiary, których postawa osobista jest inspirowana Prawem i Przyrzeczeniem Harcerskim, przy czym instruktorki i instruktorzy są chrześcijanami.” (Statut ZHR, §4 ust. 4)', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->
<!-- wp:details -->
<details class="wp-block-details"><summary><?php esc_html_e( 'Jak może dołączyć dorosły?', 'zhr-okreg' ); ?></summary><!-- wp:paragraph -->
<p><?php esc_html_e( 'Są trzy drogi: służba instruktorska, harcerstwo starsze albo koło przyjaciół harcerstwa (KPH) lub członkostwo współdziałające. Napisz do komendy chorągwi.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->
