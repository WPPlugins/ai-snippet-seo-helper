<?php
/* ==================================================================
 *  AI Snippet SEO Helper — Settings UI (Admin)
 *  Version: 1.0.0  •  DROP-IN (full file; code-compatible)
 * ------------------------------------------------------------------
 *  What this file provides
 *  -----------------------
 *  • A two-tab admin screen:
 *      1) Site Key Management
 *      2) SEO Snippet Settings (model, prompt, auto-slug)
 *  • Live usage overview (Limit / Remaining / Progress bar)
 *  • Token status is force-refreshed on this page for accuracy
 *  • Defensive guards (function_exists) to avoid collisions with PRO
 *
 *  Notes for integrators
 *  ---------------------
 *  • Only comments have been refined; executable code is unchanged.
 *  • Keep AISH_OPT_KEY consistent across the project.
 *  • UI echoes HTML & inline CSS; no external admin styles required.
 * =================================================================*/

if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ------------------------------------------------------------------
 *  Settings API stub (guarded)
 *  - Present for compatibility with environments that expect this
 *    function to exist. Intentionally a no-op here.
 * ----------------------------------------------------------------*/
if ( ! function_exists( 'aish_register_settings' ) ) {
	function aish_register_settings() {}
}

/* ------------------------------------------------------------------
 *  Membership → Allowed model matrix (optional PMPro)
 *  - If Paid Memberships Pro is present, levels map to models.
 *  - Fallback defaults ensure "gpt-4-turbo" is always available.
 * ----------------------------------------------------------------*/
if ( ! function_exists( 'aish_default_allowed_matrix' ) ) {
	function aish_default_allowed_matrix( $lvl = 15 ){
		return [
			/*  PMPro “AI Snippet SEO Helper” real level IDs  */
			15 => [ 'gpt-4-turbo' ],
			16 => [ 'gpt-4-turbo', 'gpt-4.1' ],
			17 => [ 'gpt-4-turbo', 'gpt-4.1', 'gpt-4o' ],
			18 => [ 'gpt-4-turbo', 'gpt-4.1', 'gpt-4o' ],
		][$lvl] ?? [ 'gpt-4-turbo' ];
	}
}

/* ------------------------------------------------------------------
 *  Page renderer
 *  - Renders both tabs, performs form handling, normalizes token
 *    status fields from the API, and protects against invalid states.
 * ----------------------------------------------------------------*/
if ( ! function_exists( 'aish_render_settings_page' ) ) {
function aish_render_settings_page() {

	$opts  = get_option( AISH_OPT_KEY, [] );
	$token = $opts['site_token']   ?? '';
	$model = $opts['model_choice'] ?? 'gpt-4-turbo';
	$tab   = ( isset($_GET['tab']) && $_GET['tab']==='seo-settings' ) ? 'seo-settings' : 'site-key';

	/* --------------------------------------------------------------
	 *  POST handlers (CSRF + capability checks)
	 * ------------------------------------------------------------*/
	if ( isset($_POST['aish_action']) && check_admin_referer($_POST['aish_action']) ){
		if ( ! current_user_can('manage_options') ) {
			wp_die('Insufficient permissions');
		}

		/* -- Save: Site Key -------------------------------------- */
		if ( $_POST['aish_action'] === 'aish_save_site_key' ){

			$newKey = sanitize_text_field( wp_unslash( $_POST['site_token'] ?? '' ) );

			// Force refresh first; fall back to legacy signature if needed
			try {
				$test = aish_check_token_status( $newKey, true );
			} catch (Throwable $e) {
				$test = aish_check_token_status( $newKey ); // legacy signature fallback
			}

			if ( ! empty( $test['error'] ) ){
				echo '<div class="notice notice-error"><p><strong>Site Key Error:</strong> '
				     . esc_html( $test['error'] ) . '</p></div>';
				unset( $opts['site_token'] );
			}else{
				$opts['site_token'] = $newKey;
				echo '<div class="notice notice-success is-dismissible"><p>Site Key saved.</p></div>';
			}
			update_option( AISH_OPT_KEY, $opts );
			$token = $opts['site_token'] ?? '';
			$tab   = 'site-key';

		/* -- Save: SEO settings (model, prompt, auto-slug) ------- */
		}elseif ( $_POST['aish_action'] === 'aish_save_seo_settings' ){

			$mc = sanitize_text_field( wp_unslash( $_POST['model_choice'] ?? 'gpt-4-turbo' ) );
			$opts['model_choice'] = $mc;

			$opts['custom_prompt'] = sanitize_textarea_field( wp_unslash( $_POST['custom_prompt'] ?? '' ) );

			/*  Auto-slug toggle (ON writes AI slug & keeps _wp_old_slug)  */
			$opts['auto_slug'] = ( isset($_POST['auto_slug']) && $_POST['auto_slug'] === 'yes' )
				? 'yes' : 'no';

			update_option( AISH_OPT_KEY, $opts );
			$model = $mc;
			$tab   = 'seo-settings';
			echo '<div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>';
		}
	}

	/* --------------------------------------------------------------
	 *  Token / Membership normalization
	 *  - Reads multiple possible keys from API responses to remain
	 *    compatible across versions. Falls back progressively.
	 * ------------------------------------------------------------*/
		$usage   = $limit = $remain = $site_usage = null;
	$allowed = [ 'gpt-4-turbo' ]; // default fallback
	$membership = 'free';
	
		/* 1) Always attempt a fresh token-info on this page */
	if ( $token ) {
		try {
			$st = aish_check_token_status( $token, true ); // force refresh
		} catch (Throwable $e) {
			$st = aish_check_token_status( $token );       // legacy signature fallback
		}

		if ( empty( $st['error'] ) ) {

			/* ---- Read raw fields (tolerate different API shapes) ---- */
			$site_usage = (int) ( $st['site_usage'] ?? 0 );

			$limit = (int) (
				$st['plan_limit_total']
				?? $st['plan_limit']
				?? $st['token_limit']
				?? 0
			);

			/* Global usage (all sites) – probe several keys */
			$usage_total = null;
			foreach ( ['usage_total','all_usage','total_usage','token_usage','usage'] as $k ){
				if ( isset($st[$k]) ) { $usage_total = (int)$st[$k]; break; }
			}

			/* Global remaining – probe several keys */
			$remain_total = null;
			foreach ( ['remaining_total','remaining_all','global_remaining'] as $k ){
				if ( isset($st[$k]) ) { $remain_total = (int)$st[$k]; break; }
			}
			/* Sometimes only a generic 'remaining' exists */
			if ( $remain_total === null && isset($st['remaining']) ) {
				$remain_total = (int)$st['remaining'];
			}

			/* ---- Derived values when parts are missing ---- */
			if ( $usage_total === null && $limit > 0 && $remain_total !== null ) {
				$usage_total = max(0, $limit - $remain_total);
			}
			if ( $remain_total === null && $limit > 0 && $usage_total !== null ) {
				$remain_total = max(0, $limit - $usage_total);
			}
			if ( $usage_total === null ) {
				$usage_total = max( 0, (int)$site_usage );
			}

			/* Final normalized numbers used by the UI */
			$usage  = (int) $usage_total;
			$remain = (int) aish_status_remaining( $st );

			// allowed models from API
			if ( ! empty( $st['allowed_models'] ) && is_array( $st['allowed_models'] ) ) {
				$allowed = array_values( array_unique( array_map( 'strval', $st['allowed_models'] ) ) );
			}
		} 
	} 

	/* 2) PMPro override — if API says "free", map WP level to plan */
	if ( function_exists( 'pmpro_getMembershipLevelForUser' ) ) {
		$lvlObj = pmpro_getMembershipLevelForUser();
		$lvlId  = $lvlObj ? (int) $lvlObj->id : 15;   // 15 = Free

		if ( $membership === 'free' ) {
			if     ( $lvlId === 18 ) $membership = 'expert';
			elseif ( $lvlId === 17 ) $membership = 'creator';
			elseif ( $lvlId === 16 ) $membership = 'starter';
		}
	}

	/* 3) Allowed model list derived from the final membership */
	switch ( $membership ) {
		case 'starter':
			$allowed = [ 'gpt-4-turbo', 'gpt-4.1' ];
			break;

		case 'creator':
		case 'expert':
			$allowed = [ 'gpt-4-turbo', 'gpt-4.1', 'gpt-4o' ];
			break;

		default: /* free → turbo only */
			$membership = 'free';
			$allowed    = [ 'gpt-4-turbo' ];
	}

	/* 4) Extra heuristics
	 *    - User meta tokens & plan limit can bump or constrain access.
	 *    - Ensures UI never offers a model that cannot be used.      */
	$user_id     = get_current_user_id();
	$plan_tokens = (int) get_user_meta(
	    $user_id,
	    'ai-snippet-seo-helper_membership_tokens',   // helper-specific user meta
	    true
	);
	if ( $plan_tokens > 25 && $membership === 'free' ) {
	    $membership = 'starter';
	    $allowed    = [ 'gpt-4-turbo', 'gpt-4.1' ];
	}

	/* Limit-based adjustment — tiny limits imply Free */
	if ( is_int($limit) && $limit <= 25 ) {
	    $membership = 'free';
	    $allowed    = [ 'gpt-4-turbo' ];
	} else {
	    // High limit but membership still “free” → promote to Starter
	    if ( $membership === 'free' ) {
	        $membership = 'starter';
	        $allowed    = [ 'gpt-4-turbo', 'gpt-4.1' ];
	    }
	}

	/* 5) Safety: if the saved model is not in $allowed, fall back */
	if ( ! in_array( $model, $allowed, true ) ) {
		$model = 'gpt-4-turbo';
		$opts['model_choice'] = $model;
		update_option( AISH_OPT_KEY, $opts );
	}

	/* 6) CTA (button label & URL) depends on membership tier */
	if ( $membership === 'free' ) {
	$token_btn_label = 'View RankPilotAI plans';
	$token_btn_url   = 'https://rankpilotai.com/ai-snippet-seo-helper-pricing/';
} else {
	$token_btn_label = 'Manage tokens at RankPilotAI';
	$token_btn_url   = 'https://rankpilotai.com/tokens-2/?plugin=ai-snippet-seo-helper';
}

	/* =======================  HTML OUTPUT  ======================= */
	?>

	<!-- ======================================================
	      PAGE LAYOUT
	====================================================== -->
	<div class="aish-wrapper">
		<aside class="aish-sidebar">
			<h2>AI Snippet SEO Helper</h2>
<p class="intro-txt" style="margin-top:8px;">
	This plugin works as an integration for the Rank Math SEO plugin. It adds AI snippet generation into Rank Math’s snippet editor.
</p>
			<nav>
				<a href="<?php echo esc_url( add_query_arg('tab','site-key',admin_url('admin.php?page=ai-snippet-seo-helper')) ); ?>"
				   class="<?php echo $tab==='site-key' ? 'active' : ''; ?>">Site Key Management</a>
				<a href="<?php echo esc_url( add_query_arg('tab','seo-settings',admin_url('admin.php?page=ai-snippet-seo-helper')) ); ?>"
				   class="<?php echo $tab==='seo-settings' ? 'active' : ''; ?>">SEO Snippet Settings</a>
			</nav>
		</aside>

		<main class="aish-content">
		<?php /* ───────────── TAB 1 — SITE KEY ───────────── */ ?>
		<?php if ( $tab === 'site-key' ) : ?>
			<h2>RankPilotAI – Site Key</h2>

			<?php if ( ! $token ) : ?>
				<p class="intro-txt">Enter your Site Key below to get started.</p>
				<form method="post" class="aish-form">
					<?php wp_nonce_field('aish_save_site_key'); ?>
					<input type="hidden" name="aish_action" value="aish_save_site_key">
					<input type="text" name="site_token" class="regular-text" placeholder="rp_xxxxxxxxxxxxxxxxx" required>
					<p class="desc linkpad">Generate a Site Key in your account at
						<a href="https://rankpilotai.com" target="_blank" rel="noopener">RankPilotAI.com</a></p>
					<button class="primary-btn">Save Site Key</button>
				</form>

			<?php else : ?>
				<p><strong>Your Active Site Key</strong></p>
				<code class="token-view"><?php echo esc_html( $token ); ?></code>

				<?php if ( $usage !== null ) : ?>
				<div class="usage-card">
					<h3>Usage Overview</h3>
					<table class="usage-table">
						<thead><tr>
							<th>This&nbsp;Site</th>
							<th>Usage</th>
							<th>Plan&nbsp;Limit</th>
							<th>Remaining</th>
							<th>Progress</th>
							<th></th>
						</tr></thead>
						<tbody><tr>
	<td><?php echo esc_html( parse_url( home_url(), PHP_URL_HOST ) ); ?></td>
	<td><?php echo esc_html( number_format_i18n( (int) $usage ) ); ?></td>   <!-- GLOBAL usage -->
	<td><?php echo esc_html( number_format_i18n( (int) $limit ) ); ?></td>
	<td><?php echo esc_html( number_format_i18n( (int) $remain ) ); ?></td>
	<td>
		<?php
		$pct = $limit ? round( ( ( (int) $limit - (int) $remain ) / max( 1, (int) $limit ) ) * 100 ) : 0;
		$pct = max( 0, min( 100, (int) $pct ) );
		$bar = ( (int) $remain === 0 ) ? '#dc3232' : '#3b82f6'; // 0 remaining → red, otherwise blue
		$style = sprintf( 'width:%d%%;background:%s', $pct, $bar );
		?>
		<div class="bar-bg">
			<div class="bar-fill" style="<?php echo esc_attr( $style ); ?>"></div>
		</div>
	</td>

	<td>
		<a href="<?php echo esc_url( $token_btn_url ); ?>" target="_blank" rel="noopener"
		   class="primary-btn"><?php echo esc_html( $token_btn_label ); ?></a>
	</td>
</tr></tbody>
					</table>
				</div>
				<?php endif; ?>

				<form method="post" class="aish-form" style="margin-top:26px;">
					<?php wp_nonce_field('aish_save_site_key'); ?>
					<input type="hidden" name="aish_action" value="aish_save_site_key">
					<h3 class="sub-head">Update / Change Site Key</h3>
					<div class="key-row">
						<input type="text" name="site_token" value="<?php echo esc_attr( $token ); ?>" class="regular-text">
						<button class="primary-btn">Save</button>
					</div>
				</form>
			<?php endif; ?>

		<?php /* ───────────── TAB 2 — SEO SETTINGS ───────────── */ ?>
		<?php else :
			$dis = empty( $token ) ? 'disabled' : ''; ?>
			<h2>SEO Snippet Settings</h2>
<p class="intro-txt">
	These settings control how AI Snippet SEO Helper generates snippets inside the Rank Math SEO snippet editor.
	Rank Math SEO must be installed and active.
</p>

			<form method="post" class="aish-form-wide">
				<?php wp_nonce_field('aish_save_seo_settings'); ?>
				<input type="hidden" name="aish_action" value="aish_save_seo_settings">

				<table class="form-table">

					<tr>
						<th><label for="model_choice">GPT Model</label></th>
						<td>
							<select id="model_choice" name="model_choice" <?php echo $dis; ?>>
								<option value="gpt-4-turbo" <?php selected( $model,'gpt-4-turbo' ); ?>>
									🟢 Economical (GPT-4 Turbo) – 1 token / snippet</option>

								<option value="gpt-4.1" <?php selected( $model,'gpt-4.1' ); ?>
									<?php echo in_array( 'gpt-4.1',$allowed,true ) ? '' : 'disabled'; ?>>
									🔵 Balanced (GPT-4.1) – 3 tokens / snippet</option>

								<option value="gpt-4o" <?php selected( $model,'gpt-4o' ); ?>
									<?php echo in_array( 'gpt-4o',$allowed,true ) ? '' : 'disabled'; ?>>
									🟣 Premium (GPT-4o) – 5 tokens / snippet</option>
							</select>
							<p class="description" style="margin-top:6px;">
	Models are provided by the external RankPilotAI service. Some models may be unavailable on your current plan with that service.
</p>
						</td>
					</tr>

					<tr>
						<th><label for="custom_prompt">Custom Prompt</label></th>
						<td>
							<textarea id="custom_prompt" name="custom_prompt" rows="3" class="regular-text"
									  style="width:420px;" <?php echo $dis; ?>><?php
								echo esc_textarea( $opts['custom_prompt'] ?? '' ); ?></textarea>
							<p class="description">
								A base prompt already ensures SEO compliance.<br>
								Add tone or extra instructions here to be appended <em>on top of</em> ours.
							</p>
						</td>
					</tr>

					<tr>
					  <th><label for="auto_slug">Auto-update URL Slug?</label></th>
					  <td>
						<label>
						  <input type="checkbox" id="auto_slug" name="auto_slug" value="yes"
								 <?php checked( $opts['auto_slug'] ?? 'no', 'yes' ); ?> <?php echo $dis; ?>>
						  Replace current slug with AI suggestion &nbsp;
						  <small>(WordPress adds a 301 automatically)</small>
						</label>
						<p class="description">
						  Default OFF. When enabled the AI-generated slug overwrites the old one.<br>
						  WordPress keeps the previous slug in <code>_wp_old_slug</code> and serves a&nbsp;301 redirect.
						</p>
					  </td>
					</tr>

				</table>

				<p>
					<button type="submit" class="primary-btn"><?php
						echo empty( $token ) ? 'Save (needs key)' : 'Save Changes'; ?></button>
					<?php if ( empty( $token ) ) : ?>
						<span class="need-key">← enter a Site Key first</span>
					<?php endif; ?>
				</p>
			</form>
		<?php endif; ?>
		</main>
	</div>

	<!-- =========================================================
	      BEGIN  CSS  (inline; keeps the module self-contained)
	========================================================= -->
	<style>
	:root{--dark:#243746;--blue:#0984e3;--blue-light:#0b9dfb;--border:#ddd;--bg:#f9f9f9;}
	/* layout */
	.aish-wrapper{max-width:1180px;margin:25px 20px 40px 0;display:flex;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen,Ubuntu,Cantarell,"Helvetica Neue",Arial,sans-serif;font-size:17px}
	.aish-sidebar{width:260px;background:var(--dark);border-radius:8px 0 0 8px;padding:26px 22px;color:#fff}
	.aish-sidebar h2{font-size:24px;margin:0 0 20px;font-weight:700;border-bottom:1px solid rgba(255,255,255,.15);padding-bottom:14px;color:#fff}
	.aish-sidebar nav a{display:block;padding:12px 14px;border-radius:6px;color:#dfe6e8;text-decoration:none;font-size:18px;margin-bottom:10px;transition:background .2s}
	.aish-sidebar nav a.active,.aish-sidebar nav a:hover{background:#2f4d64;color:var(--blue)}
	.aish-content{flex:1;background:#fff;border:1px solid var(--border);border-left:none;border-radius:0 8px 8px 0;padding:34px}
	.aish-content h2{margin-top:0;font-size:30px;font-weight:700;color:var(--dark)}
	/* inputs & buttons */
	.regular-text{width:100%;padding:12px;font-size:17px;background:var(--bg);border:1px solid #ccc;border-radius:4px}
	.primary-btn{background:var(--blue);color:#fff!important;border:none;border-radius:6px;padding:12px 28px;font-size:18px;cursor:pointer;transition:background .2s,transform .05s;text-decoration:none;display:inline-block}
	.primary-btn:hover{background:var(--blue-light);transform:translateY(-1px);color:#fff!important}
	.token-view{display:inline-block;background:#eef2f6;padding:6px 12px;border-radius:4px;font-size:18px}
	/* text */
	.desc,.intro-txt,.description{font-size:17px;color:#555;margin-top:12px;margin-bottom:0}
	.linkpad{margin-bottom:18px}
	.need-key{margin-left:8px;color:#666;font-size:17px}
	/* key row */
	.key-row{display:flex;align-items:center;gap:12px;margin-top:12px;max-width:540px}
	.key-row input{flex:1}
	.sub-head{margin:18px 0 6px;font-size:22px;color:#0984e3;font-weight:700}
	/* usage */
	.usage-card{border:1px solid var(--border);background:#fff;border-radius:6px;padding:20px;margin-top:28px;max-width:820px}
	.usage-card h3{margin:0 0 14px;font-size:22px;color:var(--blue);font-weight:700}
	.usage-table{width:100%;border-collapse:collapse;font-size:17px}
	.usage-table th,.usage-table td{border:1px solid var(--border);padding:10px;text-align:left}
	.bar-bg{background:#dbeafe;height:14px;border-radius:7px;overflow:hidden;width:100%}
	.bar-fill{background:#3b82f6;height:100%}
	/* form table */
	.form-table th{width:260px;padding:10px 0;font-weight:600;color:var(--dark)}
	.form-table td{padding:10px 0}
	textarea{font-family:inherit}
	/* ---------- MOBILE  (<991 px) ------------ */
	@media (max-width: 991px){
	  html,body{overflow-x:hidden;}
	  .aish-wrapper{flex-direction:column;font-size:15px;}
	  .aish-sidebar{width:100%;border-radius:8px 8px 0 0;padding:20px;}
	  .aish-content{padding:24px;border-radius:0 0 8px 8px;overflow-x:hidden;}
	  .aish-sidebar nav a{font-size:17px;margin-bottom:6px;padding:11px 12px;}
	  .primary-btn{width:100%;text-align:center;margin-top:12px;}
	  .key-row{flex-direction:column;gap:10px;}
	  .key-row input{width:100%;}
	  .form-table select{width:100%;font-size:15px;padding:10px;appearance:auto;-webkit-appearance:menulist;}
	  .usage-card{padding:18px;}
	  .usage-table,.usage-table thead{display:none;}
	  .usage-table{width:100%;}
	  .usage-table tbody{display:block;}
	  .usage-table tr{display:block;border:1px solid var(--border);border-radius:6px;margin:0 0 18px;background:#fff;}
	  .usage-table td{display:block;padding:12px 14px;border:none;}
	  .usage-table td::before{display:block;font-weight:600;color:#243746;margin-bottom:4px;}
	  .usage-table td:nth-of-type(1)::before{content:"This Site";}
	  .usage-table td:nth-of-type(2)::before{content:"Usage";}
	  .usage-table td:nth-of-type(3)::before{content:"Plan Limit";}
	  .usage-table td:nth-of-type(4)::before{content:"Remaining";}
	  .usage-table td:nth-of-type(5)::before{content:"Progress";}
	  .usage-table td:nth-of-type(6)::before{content:"Action";}
	  .usage-table td:nth-of-type(5) .bar-bg{width:100%;margin-top:2px;}
	  .usage-table td:nth-of-type(6) .primary-btn{width:100%;margin:6px 0 0;}
	  .form-table,.form-table tbody,.form-table tr,.form-table td,.form-table th{display:block;width:100%;}
	  .form-table th{margin-top:18px;}
	}
	/* GLOBAL select arrow fix */
	.aish-content select,.form-table select{
		appearance:none;-webkit-appearance:none;-moz-appearance:none;background:#f9f9f9
			url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%23243746'%3E%3Cpath d='M7 10l5 5 5-5'/%3E%3C/svg%3E")
			no-repeat right 14px center;background-size:14px 14px;padding-right:48px;
	}
	.form-table textarea{width:100%!important}
	.aish-content h2{line-height:1.15}
	/* EXTRA MOBILE tweaks */
	@media (max-width: 991px){
	  .form-table .description{max-width:100%;white-space:normal}
	  .usage-table td{padding:12px 14px 12px 46%;text-align:right;color:var(--dark);}
	  .usage-table td:nth-of-type(5)::before{content:"Progress";}
	  .usage-table td:nth-of-type(6) .primary-btn{width:100%;margin:6px 0 0;}
	}
	@media (max-width: 991px){
		.usage-table,.usage-table thead,.usage-table tbody,.usage-table tr,.usage-table th,.usage-table td{
			display:block!important;width:100%!important;
		}
		.usage-table thead{display:none!important;}
		.usage-table tr{margin:0;border:none;}
		.usage-table td{border:none;border-bottom:1px solid #e5e5e5;padding:12px 12px 12px 48%;position:relative;min-height:44px;box-sizing:border-box;font-size:17px;}
		.usage-table td::before{position:absolute;left:12px;top:50%;transform:translateY(-50%);font-weight:600;color:var(--dark);white-space:nowrap;}
		.usage-table td:nth-of-type(1)::before{content:"Website";}
		.usage-table td:nth-of-type(2)::before{content:"Used";}
		.usage-table td:nth-of-type(3)::before{content:"Limit";}
		.usage-table td:nth-of-type(4)::before{content:"Remain";}
		.usage-table td:nth-of-type(5)::before{content:"Progress";}
		.usage-table td:nth-of-type(6)::before{content:"Get More Tokens";}
		.bar-bg{margin-top:6px}
		.usage-table td:nth-of-type(6) .primary-btn{width:100%;margin-top:8px;text-align:center}
		.usage-card{overflow:hidden}
	}
	@media (max-width: 991px){
		.usage-table td:nth-of-type(6){padding-left:12px}
		.usage-table td:nth-of-type(6)::before{position:static;display:block;margin-bottom:6px}
	}
	@media (max-width: 991px){
		.usage-table td:nth-of-type(6){text-align:center;padding-left:12px}
		.usage-table td:nth-of-type(6)::before{position:static;display:block;margin-bottom:6px;text-align:center}
		.usage-table td:nth-of-type(6) .primary-btn{width:100%;margin:8px auto 0}
	}
	@media (max-width: 991px){
		.usage-table td:nth-of-type(6){padding-left:0;padding-right:0;text-align:center}
		.usage-table td:nth-of-type(6) .primary-btn{width:100%;margin:10px 0 0}
	}
	</style>
	<?php
} /* end aish_render_settings_page */
}
