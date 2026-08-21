<?php
/*  AI Snippet SEO Helper — Settings Page (Admin)
 *  Version: 1.0.12
 *  Three modes: Trial (25 free), BYOK (own OpenAI key), Pro (RankPilotAI)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! function_exists( 'aish_register_settings' ) ) {
	function aish_register_settings() {}
}

if ( ! function_exists( 'aish_render_settings_page' ) ) {
function aish_render_settings_page() {

	$opts  = get_option( AISH_OPT_KEY, [] );
	$token = $opts['site_token']   ?? '';
	$model = $opts['model_choice'] ?? 'gpt-4-turbo';
	$mode  = aish_active_mode();

	/* ───────────── FORM SUBMISSIONS ───────────── */
	$aish_action = isset($_POST['aish_action']) ? sanitize_key( wp_unslash( $_POST['aish_action'] ) ) : '';
	if ( $aish_action !== '' && check_admin_referer( $aish_action ) ){
		if ( ! current_user_can('manage_options') ) wp_die('Insufficient permissions');

		if ( $aish_action === 'aish_save_site_key' ){
			$newKey = sanitize_text_field( wp_unslash( $_POST['site_token'] ?? '' ) );
			try { $test = aish_check_token_status( $newKey, true ); }
			catch (Throwable $e) { $test = aish_check_token_status( $newKey ); }

			if ( ! empty( $test['error'] ) ){
				echo '<div class="notice notice-error"><p><strong>Site Key Error:</strong> '
				     . esc_html( $test['error'] ) . '</p></div>';
				unset( $opts['site_token'] );
			} else {
				$opts['site_token'] = $newKey;
				echo '<div class="notice notice-success is-dismissible"><p>Site Key saved. Pro mode activated!</p></div>';
			}
			update_option( AISH_OPT_KEY, $opts );
			$token = $opts['site_token'] ?? '';
			$mode  = aish_active_mode();

		} elseif ( $aish_action === 'aish_save_seo_settings' ){
			$mc = sanitize_text_field( wp_unslash( $_POST['model_choice'] ?? 'gpt-4-turbo' ) );
			$opts['model_choice'] = $mc;
			$opts['custom_prompt'] = sanitize_textarea_field( wp_unslash( $_POST['custom_prompt'] ?? '' ) );
			$opts['auto_slug'] = ( isset($_POST['auto_slug']) && sanitize_key( wp_unslash( $_POST['auto_slug'] ) ) === 'yes' ) ? 'yes' : 'no';
			update_option( AISH_OPT_KEY, $opts );
			$model = $mc;
			echo '<div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>';
		}
	}

	/* ───────────── PRO: TOKEN / USAGE ───────────── */
	$usage=$limit=$remain=$site_usage=null;
	$membership='free';
	$allowed_models = ['gpt-4-turbo'];
	$is_pro = $mode === 'pro';

	if ( $token && $is_pro ) {
		try { $st = aish_check_token_status( $token, true ); }
		catch (Throwable $e) { $st = aish_check_token_status( $token ); }

		if ( empty( $st['error'] ) ) {
			$site_usage = (int)($st['site_usage'] ?? 0);
			$limit = (int)( $st['plan_limit_total'] ?? $st['plan_limit'] ?? $st['token_limit'] ?? 0 );

			$usage_total = null;
			foreach ( ['usage_total','all_usage','total_usage','token_usage','usage'] as $k ){
				if ( isset($st[$k]) ) { $usage_total = (int)$st[$k]; break; }
			}
			if ( $usage_total === null ) $usage_total = max(0, (int)$site_usage);

			$remain = aish_status_remaining( $st );
			$usage  = (int)$usage_total;

			if ( ! empty( $st['allowed_models'] ) && is_array( $st['allowed_models'] ) ) {
				$allowed_models = array_values( array_unique( array_map( 'strval', $st['allowed_models'] ) ) );
			}

			$membership = strtolower( trim( $st['membership'] ?? 'free' ) );
		}

		$gate = [
			'free'    => ['gpt-4-turbo'],
			'starter' => ['gpt-4-turbo','gpt-4.1'],
			'creator' => ['gpt-4-turbo','gpt-4.1','gpt-4o'],
			'expert'  => ['gpt-4-turbo','gpt-4.1','gpt-4o'],
		];
		if ( isset($gate[$membership]) ) {
			$allowed_models = $gate[$membership];
		}

		if ( ! in_array($model, $allowed_models, true) ) {
			$model = 'gpt-4-turbo';
			$opts['model_choice'] = $model;
			update_option( AISH_OPT_KEY, $opts );
		}
	}

	$trial_remaining = (int)( $opts['trial_remaining'] ?? 0 );
	$byok_key_masked = '';
	if ( ! empty( $opts['openai_key'] ) ) {
		$k = $opts['openai_key'];
		$byok_key_masked = substr($k, 0, 7) . '...' . substr($k, -4);
	}
	?>

	<div class="aish-settings-wrap">

		<!-- HEADER -->
		<div class="aish-header">
			<div class="aish-header-inner">
				<div class="aish-header-left">
					<div class="aish-logo-icon">
						<img src="<?php echo esc_url( AISH_URL . 'admin/assets/img/header-logo.png' ); ?>" alt="AI Snippet SEO Helper" width="36" height="36">
					</div>
					<div>
						<h1 class="aish-header-title">AI Snippet SEO Helper</h1>
						<p class="aish-header-subtitle">Rank Math SEO Integration</p>
					</div>
				</div>
				<div class="aish-header-right">
					<?php if ( $mode !== 'none' ) : ?>
					<span class="aish-mode-pill aish-mode-pill-<?php echo esc_attr( $mode ); ?>">
						<?php echo esc_html( strtoupper( $mode ) ); ?> MODE
					</span>
					<?php endif; ?>
					<span class="aish-version-badge">v<?php echo esc_html( AISH_VERSION ); ?></span>
				</div>
			</div>
		</div>

		<!-- MAIN CONTENT -->
		<div class="aish-main-content">

		<!-- ==================== SECTION 1: MODE SELECTION ==================== -->
		<div class="aish-section">
			<div class="aish-section-header">
				<h2>Getting Started</h2>
				<p>Choose how you want to generate SEO snippets for your posts.</p>
			</div>

			<?php if ( $mode === 'none' ) : ?>
			<div class="aish-mode-cards">

				<!-- Trial Card -->
				<div class="aish-mode-card aish-mode-card-trial">
					<div class="aish-mode-card-badge">FREE</div>
					<h3>Free Trial</h3>
					<p class="aish-mode-card-desc">Start instantly with 25 free snippet generations. No API key needed.</p>
					<ul class="aish-mode-card-features">
						<li>25 lifetime tokens</li>
						<li>GPT-4 Turbo model</li>
						<li>Single post generation</li>
						<li>SEO snippet score</li>
						<li class="aish-feature-na">No bulk generation</li>
						<li class="aish-feature-na">No custom prompt</li>
						<li class="aish-feature-na">No auto-slug</li>
					</ul>
					<button type="button" class="aish-btn aish-btn-trial" id="aish-start-trial">
						Start Free Trial
					</button>
					<p class="aish-mode-card-note">No credit card required</p>
				</div>

				<!-- BYOK Card -->
				<div class="aish-mode-card aish-mode-card-byok">
					<div class="aish-mode-card-badge">UNLIMITED</div>
					<h3>Your Own API Key</h3>
					<p class="aish-mode-card-desc">Use your own OpenAI API key. You pay OpenAI directly, we don't touch your key.</p>
					<ul class="aish-mode-card-features">
						<li>Unlimited generations</li>
						<li>GPT-4.1 Mini model</li>
						<li>Single post generation</li>
						<li>SEO snippet score</li>
						<li class="aish-feature-na">No bulk generation</li>
						<li class="aish-feature-na">No custom prompt</li>
						<li class="aish-feature-na">No auto-slug</li>
					</ul>
					<div class="aish-byok-inline-form" id="aish-byok-form" style="display:none;">
						<input type="text" id="aish-byok-key" placeholder="sk-..." autocomplete="off">
						<button type="button" class="aish-btn aish-btn-byok-save" id="aish-save-byok">Save Key</button>
					</div>
					<button type="button" class="aish-btn aish-btn-byok" id="aish-show-byok-form">
						Enter OpenAI Key
					</button>
					<p class="aish-mode-card-note">Your key stays on your server</p>
				</div>

				<!-- Pro Card -->
				<div class="aish-mode-card aish-mode-card-pro">
					<div class="aish-mode-card-badge">PRO</div>
					<h3>RankPilotAI Pro</h3>
					<p class="aish-mode-card-desc">Full power: bulk generate, auto-slug, custom prompts, all models.</p>
					<ul class="aish-mode-card-features">
						<li>No API key needed</li>
						<li>Bulk generation</li>
						<li>Auto-Slug replacement</li>
						<li>All models (Turbo/4.1/4o)</li>
						<li>Custom prompt</li>
						<li>SEO snippet score</li>
						<li>Priority support</li>
					</ul>
					<form method="post" class="aish-pro-inline-form" id="aish-pro-form" style="display:none;">
						<?php wp_nonce_field('aish_save_site_key'); ?>
						<input type="hidden" name="aish_action" value="aish_save_site_key">
						<input type="text" name="site_token" placeholder="rp_xxxxxxxxxxxxxxxxx" required>
						<button type="submit" class="aish-btn aish-btn-pro-save">Save Key</button>
					</form>
					<button type="button" class="aish-btn aish-btn-pro" id="aish-show-pro-form">
						Enter Site Key
					</button>
					<p class="aish-mode-card-note">
						<a href="https://rankpilotai.com/ai-snippet-seo-helper-pricing/" target="_blank" rel="noopener">Get a Site Key</a>
					</p>
				</div>
			</div>

			<?php elseif ( $mode === 'trial' ) : ?>
			<div class="aish-active-mode-panel aish-panel-trial">
				<div class="aish-panel-header">
					<div class="aish-panel-icon">
						<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
					</div>
					<div>
						<h3>Free Trial Active</h3>
						<p><?php echo esc_html( $trial_remaining ); ?> of 25 tokens remaining</p>
					</div>
				</div>
				<div class="aish-trial-bar-wrap">
					<div class="aish-trial-bar">
						<div class="aish-trial-bar-fill" style="width:<?php echo esc_attr( round( ($trial_remaining / 25) * 100 ) ); ?>%"></div>
					</div>
					<span class="aish-trial-bar-label"><?php echo esc_html( $trial_remaining ); ?> / 25</span>
				</div>

				<?php if ( $trial_remaining <= 0 ) : ?>
				<div class="aish-trial-exhausted">
					<p>Your trial tokens are used up. Choose one of these options to continue:</p>
					<div class="aish-trial-cta-row">
						<button type="button" class="aish-btn aish-btn-byok" id="aish-show-byok-form">Use Your OpenAI Key (Free)</button>
						<a href="https://rankpilotai.com/ai-snippet-seo-helper-pricing/" target="_blank" rel="noopener" class="aish-btn aish-btn-pro">Upgrade to Pro</a>
					</div>
				</div>
				<?php endif; ?>

				<div class="aish-byok-inline-form" id="aish-byok-form" style="display:none;">
					<input type="text" id="aish-byok-key" placeholder="sk-..." autocomplete="off">
					<button type="button" class="aish-btn aish-btn-byok-save" id="aish-save-byok">Save Key</button>
				</div>

				<div class="aish-panel-footer">
					<a href="https://rankpilotai.com/ai-snippet-seo-helper-pricing/" target="_blank" rel="noopener" class="aish-upsell-link">
						Upgrade to Pro for bulk generation, auto-slug, all models &amp; custom prompts
					</a>
				</div>
			</div>

			<?php elseif ( $mode === 'byok' ) : ?>
			<div class="aish-active-mode-panel aish-panel-byok">
				<div class="aish-panel-header">
					<div class="aish-panel-icon">
						<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
					</div>
					<div>
						<h3>OpenAI API Key Active</h3>
						<p>Unlimited single post generations</p>
					</div>
				</div>

				<div class="aish-byok-key-display">
					<code><?php echo esc_html( $byok_key_masked ); ?></code>
					<button type="button" class="aish-btn aish-btn-sm aish-btn-danger" id="aish-remove-byok">Remove Key</button>
				</div>

				<div class="aish-panel-footer">
					<a href="https://rankpilotai.com/ai-snippet-seo-helper-pricing/" target="_blank" rel="noopener" class="aish-upsell-link">
						Upgrade to Pro for bulk generation, auto-slug, all models &amp; custom prompts
					</a>
				</div>
			</div>

			<?php elseif ( $mode === 'pro' ) : ?>
			<div class="aish-active-mode-panel aish-panel-pro">
				<div class="aish-panel-header">
					<div class="aish-panel-icon aish-panel-icon-pro">
						<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
					</div>
					<div>
						<h3>Pro Mode Active</h3>
						<p>Full access to all features</p>
					</div>
					<span class="aish-badge aish-badge-success">Connected</span>
				</div>

				<div class="aish-token-display">
					<code><?php echo esc_html( $token ); ?></code>
				</div>

				<?php if ( $usage !== null ) : ?>
				<div class="aish-usage-grid">
					<div class="aish-usage-stat">
						<span class="aish-usage-label">Website</span>
						<span class="aish-usage-value"><?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?></span>
					</div>
					<div class="aish-usage-stat">
						<span class="aish-usage-label">Used</span>
						<span class="aish-usage-value aish-usage-number"><?php echo esc_html( number_format_i18n( (int) $usage ) ); ?></span>
					</div>
					<div class="aish-usage-stat">
						<span class="aish-usage-label">Limit</span>
						<span class="aish-usage-value aish-usage-number"><?php echo esc_html( number_format_i18n( (int) $limit ) ); ?></span>
					</div>
					<div class="aish-usage-stat">
						<span class="aish-usage-label">Remaining</span>
						<span class="aish-usage-value aish-usage-number <?php echo (int)$remain === 0 ? 'aish-danger' : 'aish-success'; ?>">
							<?php echo esc_html( number_format_i18n( (int) $remain ) ); ?>
						</span>
					</div>
				</div>

				<?php
				$pct = $limit ? round( ( ( (int) $limit - (int) $remain ) / max( 1, (int) $limit ) ) * 100 ) : 0;
				$pct = max( 0, min( 100, (int) $pct ) );
				$bar_color = ( (int) $remain === 0 ) ? '#ef4444' : '#3b82f6';
				?>
				<div class="aish-progress-wrap">
					<div class="aish-progress-bar">
						<div class="aish-progress-fill" style="width:<?php echo (int) $pct; ?>%;background:<?php echo esc_attr( $bar_color ); ?>;"></div>
					</div>
					<span class="aish-progress-label"><?php echo (int) $pct; ?>% used</span>
				</div>

				<div class="aish-usage-cta">
					<?php
					$btn_label = ( $membership === 'free' ) ? 'GET PREMIUM NOW' : 'BUY TOKENS';
					$btn_url   = ( $membership === 'free' )
						? 'https://rankpilotai.com/ai-snippet-seo-helper-pricing/'
						: 'https://rankpilotai.com/tokens-2/?plugin=ai-snippet-seo-helper';
					?>
					<a href="<?php echo esc_url( $btn_url ); ?>" target="_blank" rel="noopener" class="aish-btn aish-btn-primary">
						<?php echo esc_html( $btn_label ); ?>
					</a>
				</div>
				<?php endif; ?>

				<div class="aish-update-key">
					<form method="post" class="aish-field-row">
						<?php wp_nonce_field('aish_save_site_key'); ?>
						<input type="hidden" name="aish_action" value="aish_save_site_key">
						<input type="text" name="site_token" value="<?php echo esc_attr( $token ); ?>" placeholder="rp_xxxxxxxxxxxxxxxxx">
						<button type="submit" class="aish-btn aish-btn-primary">Update</button>
					</form>
				</div>
			</div>
			<?php endif; ?>
		</div>

		<!-- ==================== SECTION 2: SEO SETTINGS ==================== -->
		<?php if ( $mode !== 'none' ) : ?>
		<div class="aish-section">
			<div class="aish-section-header">
				<h2>SEO Snippet Settings</h2>
				<p>Configure how AI generates SEO snippets for your posts.</p>
			</div>

			<form method="post">
				<?php wp_nonce_field('aish_save_seo_settings'); ?>
				<input type="hidden" name="aish_action" value="aish_save_seo_settings">

				<!-- Model Selection -->
				<div class="aish-card">
					<div class="aish-card-header">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
						<h3>AI Model</h3>
						<?php if ( ! $is_pro ) : ?>
						<span class="aish-lock-badge">
							<svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zM12 3c1.66 0 3 1.34 3 3v2H9V6c0-1.66 1.34-3 3-3zm0 14c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2z"/></svg>
							<?php echo $mode === 'byok' ? 'Mini only' : 'Turbo only'; ?>
						</span>
						<?php endif; ?>
					</div>

					<div class="aish-model-grid">
						<label class="aish-model-card <?php echo ($model === 'gpt-4-turbo') ? 'selected' : ''; ?> <?php echo ($mode === 'byok') ? 'disabled' : ''; ?>">
							<input type="radio" name="model_choice" value="gpt-4-turbo"
								   <?php checked( $model, 'gpt-4-turbo' ); ?>
								   <?php echo ($mode === 'byok') ? 'disabled' : ''; ?>>
							<div class="aish-model-card-inner">
								<span class="aish-model-dot" style="background:#22c55e;"></span>
								<div class="aish-model-info">
									<strong>GPT-4 Turbo</strong>
									<span class="aish-model-tag">Economical</span>
								</div>
								<span class="aish-model-cost">1 token</span>
							</div>
						</label>

						<label class="aish-model-card <?php echo ($model === 'gpt-4.1') ? 'selected' : ''; ?> <?php echo ( ! $is_pro || ! in_array('gpt-4.1',$allowed_models,true) ) ? 'disabled' : ''; ?>">
							<input type="radio" name="model_choice" value="gpt-4.1"
								   <?php checked( $model, 'gpt-4.1' ); ?>
								   <?php echo ( ! $is_pro || ! in_array('gpt-4.1',$allowed_models,true) ) ? 'disabled' : ''; ?>>
							<div class="aish-model-card-inner">
								<span class="aish-model-dot" style="background:#3b82f6;"></span>
								<div class="aish-model-info">
									<strong>GPT-4.1</strong>
									<span class="aish-model-tag">Balanced</span>
								</div>
								<span class="aish-model-cost">3 tokens</span>
								<?php if ( ! $is_pro ) : ?><span class="aish-pro-tag">PRO</span><?php endif; ?>
							</div>
						</label>

						<label class="aish-model-card <?php echo ($model === 'gpt-4o') ? 'selected' : ''; ?> <?php echo ( ! $is_pro || ! in_array('gpt-4o',$allowed_models,true) ) ? 'disabled' : ''; ?>">
							<input type="radio" name="model_choice" value="gpt-4o"
								   <?php checked( $model, 'gpt-4o' ); ?>
								   <?php echo ( ! $is_pro || ! in_array('gpt-4o',$allowed_models,true) ) ? 'disabled' : ''; ?>>
							<div class="aish-model-card-inner">
								<span class="aish-model-dot" style="background:#a855f7;"></span>
								<div class="aish-model-info">
									<strong>GPT-4o</strong>
									<span class="aish-model-tag">Premium</span>
								</div>
								<span class="aish-model-cost">5 tokens</span>
								<?php if ( ! $is_pro ) : ?><span class="aish-pro-tag">PRO</span><?php endif; ?>
							</div>
						</label>
					</div>
					<?php if ( $mode === 'byok' ) : ?>
					<p class="aish-card-hint">BYOK mode uses GPT-4.1 Mini for optimal cost. Model selection is hidden as it routes directly to OpenAI.</p>
					<?php endif; ?>
				</div>

				<!-- Custom Prompt (Pro only) -->
				<div class="aish-card <?php echo ! $is_pro ? 'aish-card-locked' : ''; ?>">
					<div class="aish-card-header">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
						<h3>Custom Prompt</h3>
						<?php if ( ! $is_pro ) : ?><span class="aish-pro-tag">PRO</span><?php endif; ?>
					</div>

					<div class="aish-field">
						<?php if ( $is_pro ) : ?>
						<textarea id="custom_prompt" name="custom_prompt" rows="4"
								  placeholder="e.g. Write in a friendly, conversational tone..."><?php
							echo esc_textarea( $opts['custom_prompt'] ?? '' ); ?></textarea>
						<p class="aish-field-hint">
							A base prompt already ensures SEO compliance. Add tone or extra instructions here.
						</p>
						<?php else : ?>
						<div class="aish-locked-placeholder">
							<p>Add custom tone or style instructions to your snippet generation.</p>
							<span class="aish-pro-tag">Available with Pro</span>
						</div>
						<?php endif; ?>
					</div>
				</div>

				<!-- Auto Slug (Pro only) -->
				<div class="aish-card <?php echo ! $is_pro ? 'aish-card-locked' : ''; ?>">
					<div class="aish-card-header">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
						<h3>Auto-update URL Slug</h3>
						<?php if ( ! $is_pro ) : ?><span class="aish-pro-tag">PRO</span><?php endif; ?>
					</div>

					<?php if ( $is_pro ) : ?>
					<label class="aish-toggle-row">
						<span class="aish-toggle">
							<input type="checkbox" id="auto_slug" name="auto_slug" value="yes"
								   <?php checked( $opts['auto_slug'] ?? 'no', 'yes' ); ?>>
							<span class="aish-toggle-slider"></span>
						</span>
						<div class="aish-toggle-label">
							<strong>Replace URL slug with AI suggestion</strong>
							<p>WordPress keeps the previous slug in <code>_wp_old_slug</code> and serves a 301 redirect.</p>
						</div>
					</label>
					<?php else : ?>
					<div class="aish-locked-placeholder">
						<p>Automatically replace URL slugs with AI-optimized, keyword-rich alternatives.</p>
						<span class="aish-pro-tag">Available with Pro</span>
					</div>
					<?php endif; ?>
				</div>

				<!-- Save Button -->
				<?php if ( $is_pro ) : ?>
				<div class="aish-form-actions">
					<button type="submit" class="aish-btn aish-btn-primary aish-btn-lg">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
						Save Settings
					</button>
				</div>
				<?php endif; ?>
			</form>
		</div>
		<?php endif; ?>

		<!-- ==================== SECTION 3: FEATURE COMPARISON ==================== -->
		<div class="aish-section">
			<div class="aish-section-header">
				<h2>Feature Comparison</h2>
				<p>See what's available in each mode.</p>
			</div>

			<div class="aish-card">
				<table class="aish-compare-table">
					<thead>
						<tr>
							<th>Feature</th>
							<th>Free Trial</th>
							<th>Own API Key</th>
							<th>Pro</th>
						</tr>
					</thead>
					<tbody>
						<tr>
							<td>No API Key Needed</td>
							<td><span class="aish-check">&#10003;</span></td>
							<td><span class="aish-cross">&#10005;</span> <small>Your OpenAI key</small></td>
							<td><span class="aish-check">&#10003;</span> <small>We handle it</small></td>
						</tr>
						<tr>
							<td>Single Post Generation</td>
							<td><span class="aish-check">&#10003;</span></td>
							<td><span class="aish-check">&#10003;</span></td>
							<td><span class="aish-check">&#10003;</span></td>
						</tr>
						<tr>
							<td>Bulk Generation</td>
							<td><span class="aish-cross">&#10005;</span></td>
							<td><span class="aish-cross">&#10005;</span></td>
							<td><span class="aish-check">&#10003;</span></td>
						</tr>
						<tr>
							<td>Auto-Slug Replacement</td>
							<td><span class="aish-cross">&#10005;</span></td>
							<td><span class="aish-cross">&#10005;</span></td>
							<td><span class="aish-check">&#10003;</span></td>
						</tr>
						<tr>
							<td>SEO Snippet Score</td>
							<td><span class="aish-check">&#10003;</span></td>
							<td><span class="aish-check">&#10003;</span></td>
							<td><span class="aish-check">&#10003;</span></td>
						</tr>
						<tr>
							<td>AI Models</td>
							<td>Turbo</td>
							<td>Mini</td>
							<td>Turbo / 4.1 / 4o</td>
						</tr>
						<tr>
							<td>Custom Prompt</td>
							<td><span class="aish-cross">&#10005;</span></td>
							<td><span class="aish-cross">&#10005;</span></td>
							<td><span class="aish-check">&#10003;</span></td>
						</tr>
						<tr>
							<td>Generations</td>
							<td>25 lifetime</td>
							<td>Unlimited</td>
							<td>Plan-based</td>
						</tr>
					</tbody>
				</table>

				<?php if ( $mode !== 'pro' ) : ?>
				<div class="aish-compare-cta">
					<a href="https://rankpilotai.com/ai-snippet-seo-helper-pricing/" target="_blank" rel="noopener" class="aish-btn aish-btn-pro aish-btn-lg">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
						Get Pro
					</a>
				</div>
				<?php endif; ?>
			</div>
		</div>

		</div>
	</div>

	<!-- ========================================================= SETTINGS PAGE CSS ========================================================= -->
	<style>
	.aish-settings-wrap{max-width:1100px;margin:0 20px 40px 0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen,Ubuntu,Cantarell,"Helvetica Neue",Arial,sans-serif;font-size:14px;color:#1e293b;line-height:1.6;}
	.aish-settings-wrap *{box-sizing:border-box;}
	.aish-header{background:linear-gradient(135deg,#0f172a 0%,#1e3a5f 50%,#1e40af 100%);border-radius:12px 12px 0 0;margin-top:20px;}
	.aish-header-inner{display:flex;align-items:center;justify-content:space-between;padding:24px 32px;}
	.aish-header-left{display:flex;align-items:center;gap:16px;}
	.aish-logo-icon{width:48px;height:48px;background:rgba(255,255,255,.12);border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
	.aish-logo-icon img{border-radius:6px;}
	.aish-header-title{font-size:22px;font-weight:700;color:#fff;margin:0;line-height:1.2;}
	.aish-header-subtitle{font-size:13px;color:rgba(255,255,255,.65);margin:2px 0 0;}
	.aish-header-right{display:flex;align-items:center;gap:10px;}
	.aish-version-badge{background:rgba(255,255,255,.15);color:rgba(255,255,255,.85);padding:4px 12px;border-radius:20px;font-size:12px;font-weight:600;}
	.aish-mode-pill{padding:4px 14px;border-radius:20px;font-size:11px;font-weight:700;letter-spacing:.5px;}
	.aish-mode-pill-trial{background:#dcfce7;color:#16a34a;}
	.aish-mode-pill-byok{background:#dbeafe;color:#2563eb;}
	.aish-mode-pill-pro{background:#fef3c7;color:#d97706;}
	.aish-main-content{background:#f8fafc;border:1px solid #e2e8f0;border-top:none;border-radius:0 0 12px 12px;padding:32px;}
	.aish-section{margin-bottom:36px;}.aish-section:last-child{margin-bottom:0;}
	.aish-section-header{margin-bottom:20px;}
	.aish-section-header h2{font-size:20px;font-weight:700;color:#0f172a;margin:0 0 4px;}
	.aish-section-header p{font-size:14px;color:#64748b;margin:0;}
	.aish-mode-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;}
	.aish-mode-card{background:#fff;border:2px solid #e2e8f0;border-radius:12px;padding:28px 24px;position:relative;display:flex;flex-direction:column;transition:border-color .2s,box-shadow .2s;}
	.aish-mode-card:hover{border-color:#93c5fd;box-shadow:0 4px 16px rgba(0,0,0,.06);}
	.aish-mode-card-badge{position:absolute;top:-1px;right:20px;padding:4px 14px;border-radius:0 0 8px 8px;font-size:10px;font-weight:700;letter-spacing:1px;}
	.aish-mode-card-trial .aish-mode-card-badge{background:#dcfce7;color:#16a34a;}
	.aish-mode-card-byok .aish-mode-card-badge{background:#dbeafe;color:#2563eb;}
	.aish-mode-card-pro .aish-mode-card-badge{background:#fef3c7;color:#d97706;}
	.aish-mode-card h3{font-size:18px;font-weight:700;color:#0f172a;margin:0 0 8px;}
	.aish-mode-card-desc{font-size:13px;color:#64748b;margin:0 0 16px;line-height:1.5;}
	.aish-mode-card-features{list-style:none;padding:0;margin:0 0 20px;flex:1;}
	.aish-mode-card-features li{font-size:13px;color:#334155;padding:5px 0 5px 22px;position:relative;}
	.aish-mode-card-features li::before{content:"\2713";position:absolute;left:0;top:5px;color:#22c55e;font-weight:700;font-size:13px;}
	.aish-mode-card-features li.aish-feature-na{color:#94a3b8;}
	.aish-mode-card-features li.aish-feature-na::before{content:"\2715";color:#ef4444;}
	.aish-mode-card-note{font-size:11px;color:#94a3b8;text-align:center;margin:10px 0 0;}
	.aish-mode-card-note a{color:#3b82f6;text-decoration:none;}
	.aish-mode-card-note a:hover{text-decoration:underline;}
	.aish-active-mode-panel{background:#fff;border:2px solid #e2e8f0;border-radius:12px;padding:28px;}
	.aish-panel-trial{border-color:#86efac;}.aish-panel-byok{border-color:#93c5fd;}.aish-panel-pro{border-color:#fbbf24;}
	.aish-panel-header{display:flex;align-items:center;gap:16px;margin-bottom:20px;}
	.aish-panel-icon{width:44px;height:44px;background:#f0fdf4;color:#16a34a;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
	.aish-panel-byok .aish-panel-icon{background:#eff6ff;color:#2563eb;}
	.aish-panel-icon-pro{background:#fef3c7 !important;color:#d97706 !important;}
	.aish-panel-header h3{font-size:16px;font-weight:700;color:#0f172a;margin:0;}
	.aish-panel-header p{font-size:13px;color:#64748b;margin:4px 0 0;}
	.aish-panel-footer{margin-top:20px;padding-top:16px;border-top:1px solid #f1f5f9;}
	.aish-upsell-link{font-size:13px;color:#3b82f6;text-decoration:none;font-weight:500;}
	.aish-upsell-link:hover{text-decoration:underline;}
	.aish-trial-bar-wrap{display:flex;align-items:center;gap:12px;margin-bottom:16px;}
	.aish-trial-bar{flex:1;height:12px;background:#e2e8f0;border-radius:12px;overflow:hidden;}
	.aish-trial-bar-fill{height:100%;border-radius:12px;background:linear-gradient(90deg,#22c55e,#16a34a);transition:width .6s ease;}
	.aish-trial-bar-label{font-size:13px;font-weight:600;color:#334155;white-space:nowrap;}
	.aish-trial-exhausted{background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:16px;margin-bottom:16px;}
	.aish-trial-exhausted p{margin:0 0 12px;font-size:13px;color:#991b1b;}
	.aish-trial-cta-row{display:flex;gap:10px;flex-wrap:wrap;}
	.aish-byok-key-display{display:flex;align-items:center;gap:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 16px;}
	.aish-byok-key-display code{flex:1;font-size:14px;color:#334155;background:none;word-break:break-all;}
	.aish-byok-inline-form{display:flex;gap:10px;margin-top:12px;}
	.aish-byok-inline-form input{flex:1;padding:10px 14px;font-size:14px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#1e293b;}
	.aish-byok-inline-form input:focus{outline:none;border-color:#3b82f6;box-shadow:0 0 0 3px rgba(59,130,246,.12);}
	.aish-pro-inline-form{display:flex;gap:10px;margin-top:12px;}
	.aish-pro-inline-form input[type="text"]{flex:1;padding:10px 14px;font-size:14px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#1e293b;}
	.aish-card{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:24px;margin-bottom:20px;transition:box-shadow .2s ease;}
	.aish-card:hover{box-shadow:0 1px 8px rgba(0,0,0,.04);}
	.aish-card-locked{opacity:.75;}
	.aish-card-header{display:flex;align-items:center;gap:10px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #f1f5f9;color:#334155;}
	.aish-card-header h3{font-size:16px;font-weight:600;margin:0;color:#0f172a;flex:1;}
	.aish-card-hint{font-size:12px;color:#94a3b8;margin:16px 0 0;line-height:1.5;}
	.aish-badge{padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;letter-spacing:.3px;text-transform:uppercase;}
	.aish-badge-success{background:#dcfce7;color:#16a34a;}
	.aish-lock-badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:600;background:#f1f5f9;color:#64748b;}
	.aish-pro-tag{display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:4px;font-size:10px;font-weight:700;background:#fef3c7;color:#d97706;letter-spacing:.3px;}
	.aish-locked-placeholder{padding:16px;background:#f8fafc;border:1px dashed #e2e8f0;border-radius:8px;text-align:center;}
	.aish-locked-placeholder p{margin:0 0 8px;font-size:13px;color:#94a3b8;}
	.aish-field{display:flex;flex-direction:column;gap:6px;}
	.aish-field textarea{width:100%;padding:10px 14px;font-size:14px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#1e293b;font-family:inherit;resize:vertical;min-height:100px;}
	.aish-field textarea:focus{outline:none;border-color:#3b82f6;box-shadow:0 0 0 3px rgba(59,130,246,.12);}
	.aish-field-hint{font-size:12px;color:#94a3b8;margin:0;line-height:1.5;}
	.aish-field-row{display:flex;gap:10px;align-items:center;}
	.aish-field-row input[type="text"]{flex:1;padding:10px 14px;font-size:14px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#1e293b;}
	.aish-field-row input[type="text"]:focus{outline:none;border-color:#3b82f6;box-shadow:0 0 0 3px rgba(59,130,246,.12);}
	.aish-toggle-row{display:flex;align-items:flex-start;gap:14px;cursor:pointer;}
	.aish-toggle{position:relative;width:44px;height:24px;flex-shrink:0;margin-top:2px;}
	.aish-toggle input{opacity:0;width:0;height:0;position:absolute;}
	.aish-toggle-slider{position:absolute;inset:0;background:#cbd5e1;border-radius:24px;transition:background .2s ease;cursor:pointer;}
	.aish-toggle-slider::after{content:'';position:absolute;left:3px;top:3px;width:18px;height:18px;background:#fff;border-radius:50%;transition:transform .2s ease;box-shadow:0 1px 3px rgba(0,0,0,.15);}
	.aish-toggle input:checked + .aish-toggle-slider{background:#3b82f6;}
	.aish-toggle input:checked + .aish-toggle-slider::after{transform:translateX(20px);}
	.aish-toggle-label strong{display:block;font-size:14px;color:#0f172a;margin-bottom:2px;}
	.aish-toggle-label p{font-size:13px;color:#64748b;margin:0;}
	.aish-toggle-label code{background:#f1f5f9;padding:1px 6px;border-radius:3px;font-size:11px;}
	.aish-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:10px 20px;font-size:14px;font-weight:600;border:none;border-radius:8px;cursor:pointer;text-decoration:none;transition:all .15s ease;line-height:1.4;}
	.aish-btn-primary{background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff !important;box-shadow:0 1px 3px rgba(37,99,235,.3);}
	.aish-btn-primary:hover{background:linear-gradient(135deg,#3b82f6,#2563eb);box-shadow:0 2px 8px rgba(37,99,235,.35);transform:translateY(-1px);color:#fff !important;}
	.aish-btn-trial{background:linear-gradient(135deg,#22c55e,#16a34a);color:#fff !important;width:100%;box-shadow:0 1px 3px rgba(22,163,74,.3);}
	.aish-btn-trial:hover{background:linear-gradient(135deg,#4ade80,#22c55e);box-shadow:0 2px 8px rgba(22,163,74,.35);transform:translateY(-1px);}
	.aish-btn-byok{background:linear-gradient(135deg,#3b82f6,#2563eb);color:#fff !important;width:100%;box-shadow:0 1px 3px rgba(37,99,235,.3);}
	.aish-btn-byok:hover{background:linear-gradient(135deg,#60a5fa,#3b82f6);transform:translateY(-1px);}
	.aish-btn-byok-save{background:#2563eb;color:#fff !important;padding:10px 16px;white-space:nowrap;}
	.aish-btn-pro{background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff !important;width:100%;box-shadow:0 1px 3px rgba(217,119,6,.3);}
	.aish-btn-pro:hover{background:linear-gradient(135deg,#fbbf24,#f59e0b);transform:translateY(-1px);}
	.aish-btn-pro-save{background:#d97706;color:#fff !important;padding:10px 16px;white-space:nowrap;}
	.aish-btn-sm{padding:6px 14px;font-size:12px;}
	.aish-btn-danger{background:#ef4444;color:#fff !important;}
	.aish-btn-danger:hover{background:#dc2626;}
	.aish-btn-lg{padding:12px 28px;font-size:15px;}
	.aish-btn:disabled,.aish-btn[disabled]{opacity:.5;cursor:not-allowed;transform:none !important;}
	.aish-token-display{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 16px;margin-bottom:20px;}
	.aish-token-display code{font-size:14px;color:#334155;background:none;word-break:break-all;}
	.aish-usage-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:20px;}
	.aish-usage-stat{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px 16px;text-align:center;}
	.aish-usage-label{display:block;font-size:11px;font-weight:600;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;}
	.aish-usage-value{display:block;font-size:14px;font-weight:700;color:#0f172a;word-break:break-all;}
	.aish-usage-number{font-size:20px;}
	.aish-usage-value.aish-danger{color:#ef4444;}
	.aish-usage-value.aish-success{color:#22c55e;}
	.aish-progress-wrap{display:flex;align-items:center;gap:12px;margin-bottom:20px;}
	.aish-progress-bar{flex:1;height:10px;background:#e2e8f0;border-radius:10px;overflow:hidden;}
	.aish-progress-fill{height:100%;border-radius:10px;transition:width .6s ease;}
	.aish-progress-label{font-size:12px;font-weight:600;color:#64748b;white-space:nowrap;}
	.aish-usage-cta{padding-top:4px;margin-bottom:16px;}
	.aish-update-key{border-top:1px solid #f1f5f9;padding-top:16px;}
	.aish-model-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;}
	.aish-model-card{position:relative;border:2px solid #e2e8f0;border-radius:10px;padding:16px;cursor:pointer;transition:all .15s ease;background:#fff;}
	.aish-model-card:hover:not(.disabled){border-color:#93c5fd;background:#f8fafc;}
	.aish-model-card.selected{border-color:#3b82f6;background:linear-gradient(135deg,#eff6ff,#dbeafe);box-shadow:0 0 0 1px rgba(59,130,246,.2);}
	.aish-model-card.disabled{opacity:.45;cursor:not-allowed;pointer-events:none;}
	.aish-model-card input[type="radio"]{position:absolute;opacity:0;width:0;height:0;pointer-events:none;}
	.aish-model-card-inner{display:flex;align-items:center;gap:10px;}
	.aish-model-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0;}
	.aish-model-info{flex:1;min-width:0;}
	.aish-model-info strong{display:block;font-size:14px;color:#0f172a;}
	.aish-model-tag{font-size:11px;color:#64748b;}
	.aish-model-cost{font-size:12px;font-weight:600;color:#3b82f6;white-space:nowrap;background:#eff6ff;padding:3px 8px;border-radius:6px;}
	.aish-compare-table{width:100%;border-collapse:collapse;}
	.aish-compare-table th,.aish-compare-table td{padding:12px 16px;text-align:center;border-bottom:1px solid #f1f5f9;font-size:13px;}
	.aish-compare-table th{font-weight:600;color:#64748b;text-transform:uppercase;font-size:11px;letter-spacing:.5px;}
	.aish-compare-table th:first-child,.aish-compare-table td:first-child{text-align:left;font-weight:500;color:#334155;}
	.aish-compare-table tbody tr:hover{background:#f8fafc;}
	.aish-check{color:#22c55e;font-weight:700;font-size:16px;}
	.aish-cross{color:#ef4444;font-weight:700;font-size:16px;}
	.aish-compare-cta{text-align:center;padding-top:20px;}
	.aish-compare-cta .aish-btn{width:auto;}
	.aish-form-actions{padding-top:8px;}
	@media (max-width:900px){
		.aish-settings-wrap{margin:0 10px 30px 0;}.aish-header-inner{padding:20px 24px;}.aish-main-content{padding:24px 20px;}
		.aish-mode-cards{grid-template-columns:1fr;}.aish-usage-grid{grid-template-columns:repeat(2,1fr);}.aish-model-grid{grid-template-columns:1fr;}
		.aish-field-row{flex-direction:column;}.aish-field-row input[type="text"]{width:100%;}.aish-btn{width:100%;justify-content:center;}
		.aish-byok-inline-form{flex-direction:column;}.aish-pro-inline-form{flex-direction:column;}
	}
	@media (max-width:480px){.aish-header-inner{flex-direction:column;align-items:flex-start;gap:12px;}.aish-header-right{align-self:flex-end;}.aish-usage-grid{grid-template-columns:1fr 1fr;}}
	</style>

	<script>
	jQuery(document).ready(function($){
		var cards = document.querySelectorAll('.aish-model-card');
		cards.forEach(function(card){
			var radio = card.querySelector('input[type="radio"]');
			if(!radio) return;
			card.addEventListener('click', function(){
				if(card.classList.contains('disabled') || radio.disabled) return;
				cards.forEach(function(c){ c.classList.remove('selected'); });
				card.classList.add('selected');
				radio.checked = true;
			});
		});

		$(document).on('click', '#aish-show-byok-form', function(){
			$(this).hide();
			$('#aish-byok-form').show().find('input').focus();
		});

		$('#aish-show-pro-form').on('click', function(){
			$(this).hide();
			$('#aish-pro-form').show().find('input[name="site_token"]').focus();
		});

		$('#aish-start-trial').on('click', function(){
			var btn = $(this);
			if(typeof AISH_Ajax === 'undefined'){
				alert('Script loading error. Please refresh the page.');
				return;
			}
			btn.prop('disabled', true).text('Activating...');
			$.post(AISH_Ajax.ajaxurl, {
				action: 'aish_trial_register',
				nonce:  AISH_Ajax.nonce
			}, function(res){
				if(res.success) location.reload();
				else {
					alert(res.data && res.data.msg ? res.data.msg : 'Registration failed.');
					btn.prop('disabled', false).text('Start Free Trial');
				}
			}).fail(function(xhr, status, err){
				alert('Network error: ' + status + ' ' + err);
				btn.prop('disabled', false).text('Start Free Trial');
			});
		});

		$('#aish-save-byok').on('click', function(){
			var key = $('#aish-byok-key').val().trim();
			if(!key || key.indexOf('sk-') !== 0){
				alert('Please enter a valid OpenAI API key (starts with sk-)');
				return;
			}
			var btn = $(this);
			btn.prop('disabled', true).text('Saving...');
			$.post(AISH_Ajax.ajaxurl, {
				action: 'aish_save_byok_key',
				nonce:  AISH_Ajax.nonce,
				openai_key: key
			}, function(res){
				if(res.success) location.reload();
				else {
					alert(res.data && res.data.msg ? res.data.msg : 'Save failed.');
					btn.prop('disabled', false).text('Save Key');
				}
			}).fail(function(){
				alert('Network error.');
				btn.prop('disabled', false).text('Save Key');
			});
		});

		$('#aish-remove-byok').on('click', function(){
			if(!confirm('Remove your OpenAI API key?')) return;
			$.post(AISH_Ajax.ajaxurl, {
				action: 'aish_remove_byok_key',
				nonce:  AISH_Ajax.nonce
			}, function(res){
				if(res.success) location.reload();
			});
		});
	});
	</script>
	<?php
} /* end aish_render_settings_page */
}
