<?php
/**
 * Settings → Citara page.
 *
 * @package Citara
 *
 * @var array<string, mixed> $view Prepared in Admin::render().
 */

use Citara\Admin\Admin;
use Citara\Settings;

defined( 'ABSPATH' ) || exit;

$citara_settings      = $view['settings'];
$citara_file          = $view['file'];
$citara_check         = $view['check'];
$citara_live          = $view['live'];
$citara_remote        = $view['remote'];
$citara_name          = Settings::OPTION;
$citara_sources       = array(
	'basic'  => array( __( 'Basic', 'citara' ), __( 'Built from your pages, menus, posts and products. Free, no account needed.', 'citara' ) ),
	'custom' => array( __( 'Custom', 'citara' ), __( 'Write the file yourself. Citara serves it exactly as written.', 'citara' ) ),
	'citara' => array( __( 'Citara-optimised', 'citara' ), __( 'Built by Citara from an audit of your site, so AI assistants find the pages that matter. Needs a Citara account.', 'citara' ) ),
);
$citara_source_labels = array_map(
	static function ( $source ) {
		return $source[0];
	},
	$citara_sources
);
?>
<div class="wrap citara" data-source="<?php echo esc_attr( $citara_settings['source'] ); ?>">
	<h1 class="citara-title">
		<span class="citara-mark" aria-hidden="true">C</span>
		<?php esc_html_e( 'Citara', 'citara' ); ?>
	</h1>

	<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Citara sections', 'citara' ); ?>">
		<a href="<?php echo esc_url( Admin::page_url() ); ?>" class="nav-tab nav-tab-active" aria-current="page">llms.txt</a>
	</nav>

	<?php if ( $view['message'] ) : ?>
		<div class="notice notice-<?php echo esc_attr( $view['message']['level'] ); ?> is-dismissible"><p><?php echo esc_html( $view['message']['text'] ); ?></p></div>
	<?php endif; ?>

	<?php foreach ( $view['conflicts'] as $citara_conflict ) : ?>
		<div class="notice notice-<?php echo esc_attr( 'error' === $citara_conflict['level'] ? 'error' : 'warning' ); ?>">
			<p><?php echo esc_html( $citara_conflict['message'] ); ?></p>
			<?php if ( 'foreign_file' === $citara_conflict['code'] ) : ?>
				<p><?php Admin::action_button( 'take_over', __( 'Back it up and use Citara’s file', 'citara' ), 'button button-secondary' ); ?></p>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>

	<?php if ( $view['bypassed'] ) : ?>
		<div class="notice notice-warning">
			<p><?php esc_html_e( 'Your web server answers /llms.txt without asking WordPress, so visitors get a “not found” page. Citara can write the file to your site’s root folder instead and keep it up to date.', 'citara' ); ?></p>
			<p><?php Admin::action_button( 'write_static', __( 'Write the file to the root folder', 'citara' ), 'button button-secondary' ); ?></p>
		</div>
	<?php endif; ?>

	<div class="citara-grid">
		<div class="citara-main">

			<section class="citara-card" aria-labelledby="citara-status-title">
				<h2 id="citara-status-title"><?php esc_html_e( 'Status', 'citara' ); ?></h2>
				<dl class="citara-facts">
					<dt><?php esc_html_e( 'Address', 'citara' ); ?></dt>
					<dd><a href="<?php echo esc_url( $view['file_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $view['file_url'] ); ?></a></dd>

					<dt><?php esc_html_e( 'Publishing', 'citara' ); ?></dt>
					<dd>
						<?php
						if ( ! $citara_settings['enabled'] ) {
							esc_html_e( 'Off', 'citara' );
						} elseif ( 'static' === $citara_settings['delivery'] ) {
							esc_html_e( 'On, written to the root folder', 'citara' );
						} else {
							esc_html_e( 'On, served by WordPress', 'citara' );
						}
						?>
					</dd>

					<dt><?php esc_html_e( 'Content', 'citara' ); ?></dt>
					<dd>
						<?php echo esc_html( $citara_source_labels[ $citara_file['source'] ] ); ?>
						<?php if ( $citara_file['source'] !== $citara_settings['source'] ) : ?>
							<span class="citara-muted">
								<?php
								/* translators: %s: chosen content source. */
								printf( esc_html__( '(%s has no file yet, so the basic file is used)', 'citara' ), esc_html( $citara_source_labels[ $citara_settings['source'] ] ) );
								?>
							</span>
						<?php endif; ?>
					</dd>

					<dt><?php esc_html_e( 'Last check', 'citara' ); ?></dt>
					<dd>
						<?php if ( ! $citara_live ) : ?>
							<?php esc_html_e( 'Not checked yet', 'citara' ); ?>
						<?php elseif ( ! empty( $citara_live['ours'] ) ) : ?>
							<span class="citara-ok"><?php esc_html_e( 'Live: your site serves Citara’s file', 'citara' ); ?></span>
						<?php elseif ( '' !== $citara_live['error'] ) : ?>
							<span class="citara-bad"><?php esc_html_e( 'Your site could not be reached from itself', 'citara' ); ?></span>
						<?php else : ?>
							<span class="citara-bad">
								<?php
								/* translators: %d: HTTP status code. */
								printf( esc_html__( 'Something else answered (HTTP %d)', 'citara' ), (int) $citara_live['status'] );
								?>
							</span>
						<?php endif; ?>
						<?php if ( $citara_live ) : ?>
							<span class="citara-muted"><?php echo esc_html( human_time_diff( (int) $citara_live['checked_at'] ) ); ?> <?php esc_html_e( 'ago', 'citara' ); ?></span>
						<?php endif; ?>
					</dd>
				</dl>
				<p class="citara-actions">
					<?php Admin::action_button( 'check_live', __( 'Check now', 'citara' ) ); ?>
					<?php Admin::action_button( 'rebuild', __( 'Rebuild now', 'citara' ) ); ?>
				</p>
			</section>

			<form method="post" action="options.php" class="citara-card" aria-labelledby="citara-settings-title">
				<h2 id="citara-settings-title"><?php esc_html_e( 'Settings', 'citara' ); ?></h2>
				<?php settings_fields( Admin::PAGE ); ?>
				<input type="hidden" name="<?php echo esc_attr( $citara_name ); ?>[delivery]" value="<?php echo esc_attr( $citara_settings['delivery'] ); ?>" />

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Publish llms.txt', 'citara' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( $citara_name ); ?>[enabled]" value="1" <?php checked( $citara_settings['enabled'] ); ?> />
								<?php esc_html_e( 'Serve /llms.txt from this site', 'citara' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Content', 'citara' ); ?></th>
						<td>
							<fieldset class="citara-sources">
								<legend class="screen-reader-text"><?php esc_html_e( 'Content', 'citara' ); ?></legend>
								<?php foreach ( $citara_sources as $citara_value => $citara_source ) : ?>
									<label class="citara-source">
										<input type="radio" name="<?php echo esc_attr( $citara_name ); ?>[source]" value="<?php echo esc_attr( $citara_value ); ?>" <?php checked( $citara_settings['source'], $citara_value ); ?> <?php disabled( 'citara' === $citara_value && ! $view['connected'] ); ?> />
										<span>
											<strong><?php echo esc_html( $citara_source[0] ); ?></strong>
											<span class="description"><?php echo esc_html( $citara_source[1] ); ?></span>
										</span>
									</label>
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="citara-site-name"><?php esc_html_e( 'Site name', 'citara' ); ?></label></th>
						<td><input type="text" id="citara-site-name" class="regular-text" maxlength="200" name="<?php echo esc_attr( $citara_name ); ?>[site_name]" value="<?php echo esc_attr( $citara_settings['site_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="citara-summary"><?php esc_html_e( 'Summary', 'citara' ); ?></label></th>
						<td>
							<input type="text" id="citara-summary" class="large-text" maxlength="500" name="<?php echo esc_attr( $citara_name ); ?>[summary]" value="<?php echo esc_attr( $citara_settings['summary'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'description' ) ); ?>" />
							<p class="description"><?php esc_html_e( 'One sentence saying what the site offers. Defaults to your tagline.', 'citara' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="citara-notes"><?php esc_html_e( 'Notes', 'citara' ); ?></label></th>
						<td><textarea id="citara-notes" class="large-text" rows="3" maxlength="2000" name="<?php echo esc_attr( $citara_name ); ?>[notes]"><?php echo esc_textarea( $citara_settings['notes'] ); ?></textarea></td>
					</tr>
					<tr class="citara-when-basic">
						<th scope="row"><?php esc_html_e( 'Include', 'citara' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Include', 'citara' ); ?></legend>
								<?php foreach ( $view['post_types'] as $citara_type => $citara_label ) : ?>
									<label class="citara-check">
										<input type="checkbox" name="<?php echo esc_attr( $citara_name ); ?>[post_types][]" value="<?php echo esc_attr( $citara_type ); ?>" <?php checked( in_array( $citara_type, (array) $citara_settings['post_types'], true ) ); ?> />
										<?php echo esc_html( $citara_label ); ?>
									</label>
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
					<tr class="citara-when-basic">
						<th scope="row"><label for="citara-post-limit"><?php esc_html_e( 'Latest posts', 'citara' ); ?></label></th>
						<td>
							<input type="number" id="citara-post-limit" class="small-text" min="0" max="100" name="<?php echo esc_attr( $citara_name ); ?>[post_limit]" value="<?php echo esc_attr( $citara_settings['post_limit'] ); ?>" />
							<?php if ( post_type_exists( 'product' ) ) : ?>
								<label for="citara-product-limit" class="citara-inline-label"><?php esc_html_e( 'Top products', 'citara' ); ?></label>
								<input type="number" id="citara-product-limit" class="small-text" min="0" max="200" name="<?php echo esc_attr( $citara_name ); ?>[product_limit]" value="<?php echo esc_attr( $citara_settings['product_limit'] ); ?>" />
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="citara-exclude"><?php esc_html_e( 'Leave out', 'citara' ); ?></label></th>
						<td>
							<input type="text" id="citara-exclude" class="regular-text" name="<?php echo esc_attr( $citara_name ); ?>[exclude_ids]" value="<?php echo esc_attr( implode( ', ', (array) $citara_settings['exclude_ids'] ) ); ?>" inputmode="numeric" />
							<p class="description"><?php esc_html_e( 'Post or page IDs to leave out, separated by commas. Pages marked noindex in Yoast SEO or Rank Math are left out automatically.', 'citara' ); ?></p>
						</td>
					</tr>
					<tr class="citara-when-custom">
						<th scope="row"><label for="citara-custom"><?php esc_html_e( 'Your file', 'citara' ); ?></label></th>
						<td>
							<textarea id="citara-custom" class="large-text code" rows="14" name="<?php echo esc_attr( $citara_name ); ?>[custom_text]" spellcheck="false"><?php echo esc_textarea( '' !== $citara_settings['custom_text'] ? $citara_settings['custom_text'] : $citara_file['text'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Plain text in the llms.txt format: a # title, a > summary, then ## sections of [Title](https://…) links.', 'citara' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save changes', 'citara' ) ); ?>
			</form>

			<section class="citara-card" aria-labelledby="citara-preview-title">
				<h2 id="citara-preview-title"><?php esc_html_e( 'Preview', 'citara' ); ?></h2>
				<p class="citara-muted">
					<?php
					printf(
						/* translators: 1: number of links, 2: number of sections, 3: file size. */
						esc_html__( '%1$d links in %2$d sections · %3$s', 'citara' ),
						(int) $citara_check['links'],
						(int) $citara_check['sections'],
						esc_html( size_format( strlen( $citara_file['text'] ) ) )
					);
					?>
				</p>
				<?php if ( $citara_check['issues'] ) : ?>
					<ul class="citara-issues">
						<?php foreach ( $citara_check['issues'] as $citara_issue ) : ?>
							<li class="citara-issue-<?php echo esc_attr( $citara_issue['level'] ); ?>"><?php echo esc_html( $citara_issue['message'] ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="citara-ok"><?php esc_html_e( 'The file follows the llms.txt format.', 'citara' ); ?></p>
				<?php endif; ?>
				<ol class="citara-code" aria-label="<?php esc_attr_e( 'llms.txt contents', 'citara' ); ?>">
					<?php foreach ( explode( "\n", rtrim( $citara_file['text'], "\n" ) ) as $citara_line ) : ?>
						<li><code><?php echo esc_html( $citara_line ); ?></code></li>
					<?php endforeach; ?>
				</ol>
			</section>
		</div>

		<aside class="citara-side">
			<section class="citara-card" aria-labelledby="citara-connect-title">
				<h2 id="citara-connect-title"><?php esc_html_e( 'Citara account', 'citara' ); ?></h2>
				<?php if ( $view['connected'] ) : ?>
					<p>
						<?php esc_html_e( 'Connected with key', 'citara' ); ?>
						<code><?php echo esc_html( $view['key_hint'] ); ?></code>
					</p>
					<?php if ( $citara_remote ) : ?>
						<p class="<?php echo esc_attr( $citara_remote['ok'] ? 'citara-ok' : 'citara-bad' ); ?>">
							<?php echo esc_html( $citara_remote['message'] ); ?>
							<span class="citara-muted"><?php echo esc_html( human_time_diff( (int) $citara_remote['at'] ) ); ?> <?php esc_html_e( 'ago', 'citara' ); ?></span>
						</p>
						<?php if ( '' !== $citara_remote['upgrade_url'] ) : ?>
							<p><a class="button button-primary" href="<?php echo esc_url( $citara_remote['upgrade_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See plans', 'citara' ); ?></a></p>
						<?php endif; ?>
					<?php endif; ?>
					<p class="citara-actions"><?php Admin::action_button( 'disconnect', __( 'Disconnect', 'citara' ), 'button-link button-link-delete' ); ?></p>
				<?php else : ?>
					<p><?php esc_html_e( 'Connect a Citara account to replace the basic file with one built from an audit of your site.', 'citara' ); ?></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="citara_connect" />
						<?php wp_nonce_field( 'citara_connect' ); ?>
						<?php if ( ! $view['base_locked'] ) : ?>
							<p>
								<label for="citara-api-base"><?php esc_html_e( 'Citara address', 'citara' ); ?></label>
								<input type="url" id="citara-api-base" class="widefat" name="citara_api_base" value="<?php echo esc_attr( $view['api_base'] ); ?>" placeholder="https://" required />
							</p>
						<?php endif; ?>
						<p>
							<label for="citara-api-key"><?php esc_html_e( 'API key', 'citara' ); ?></label>
							<input type="password" id="citara-api-key" class="widefat" name="citara_api_key" autocomplete="off" spellcheck="false" required />
							<span class="description"><?php esc_html_e( 'Create one in Citara under Account & team → API keys.', 'citara' ); ?></span>
						</p>
						<p class="citara-muted"><?php esc_html_e( 'When connected, this site sends its address and its list of published pages to Citara once a day. Nothing else is sent.', 'citara' ); ?></p>
						<?php submit_button( __( 'Connect', 'citara' ), 'primary', 'submit', false ); ?>
					</form>
				<?php endif; ?>
			</section>
		</aside>
	</div>
</div>
