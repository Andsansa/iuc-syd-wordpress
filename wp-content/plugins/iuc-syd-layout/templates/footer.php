<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

?>

<!-- PORTAL-SIDFOT -->
	<footer class="iuc-footer">
		<div class="iuc-container iuc-footer__inner">
			<div class="iuc-footer__brand">
				<img
					src="<?php echo esc_url( IUC_LAYOUT_URL . 'assets/images/iuc-syd-petrol.svg' ); ?>"
					alt="IUC Syd"
					class="iuc-footer__logo"
				>
				<p class="iuc-footer__org">Org.nr: 556101-2153</p>
			</div>

			<div class="iuc-footer__col">
				<h3>Adress</h3>
				<p>Kosterögatan 15<br>211 24 Malmö</p>
			</div>

			<div class="iuc-footer__col">
				<h3>Kontakt</h3>
				<p>
					<a href="tel:+46733448080">0733-44 80 80</a><br>
					<a href="mailto:info@iucsyd.se">info@iucsyd.se</a>
				</p>
			</div>

			<div class="iuc-footer__col iuc-footer__col--legal">
				<h3>Information</h3>
				<p>
					<a href="<?php echo esc_url( get_privacy_policy_url() ?: 'https://iucsyd.se/integritetspolicy/' ); ?>">
						Integritetspolicy
					</a>
				</p>
				<p class="iuc-footer__copy">&copy; <?php echo esc_html( date( 'Y' ) ); ?> IUC Syd</p>
			</div>
		</div>
	</footer>