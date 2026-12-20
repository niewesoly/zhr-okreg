<?php
/**
 * Title: Strona: Gromady i drużyny
 * Slug: zhr-okreg/strona-jednostki
 * Categories: zhr-okreg-strony
 * Keywords: jednostki, drużyny, spis, arkusz
 * Block Types: core/post-content
 * Post Types: page
 * Viewport Width: 1440
 * Description: Karty jednostek ze Spisu jednostek ZHR (województwa z Ustawień okręgu; jednostka nadrzędna, e-mail, linki, wyszukiwarka), pod nią tabela z Arkusza Google (np. kontakty, miejsca zbiórek; podpis tabeli zamiast nagłówka, bo nieskonfigurowany blok znika) i podpowiedź, gdy w miejscowości nie ma drużyny. Nieskonfigurowany blok jest niewidoczny dla odwiedzających — usuń ten, którego nie używasz.
 *
 * @package zhr-okreg
 */

?>
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Gromady zuchowe i drużyny działające w okręgu. Wpisz nazwę, numer albo hufiec, żeby szybko znaleźć jednostkę, i napisz do niej e-mail.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:zhr-okreg/jednostki {"align":"wide"} /-->
<!-- wp:zhr-okreg/arkusz {"align":"wide"} /-->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'W miejscowości nie ma drużyny? Napisz do komendy chorągwi – wskaże najbliższą.', 'zhr-okreg' ); ?></p>
<!-- /wp:paragraph -->
