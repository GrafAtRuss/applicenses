<?php

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

$moduleId = (int) ($module->id ?? 0);
$result = \is_array($result ?? null) ? $result : null;
$code = (string) ($result['code'] ?? '');
$ok = !empty($result['ok']);
$apps = \is_array($apps ?? null) ? $apps : [];

$esc = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
};
?>
<div class="applicenses-offline">
	<h2><?php echo Text::_('COM_APPLICENSES_OFFLINE_TITLE'); ?></h2>
	<p class="applicenses-lead"><?php echo Text::_('COM_APPLICENSES_OFFLINE_LEAD'); ?></p>

	<?php if ($result !== null) : ?>
		<div class="applicenses-result <?php echo $ok ? 'is-ok' : 'is-bad'; ?>" role="status">
			<p class="applicenses-result-code"><?php echo $esc($code); ?></p>
			<p><?php echo $esc((string) ($result['message'] ?? '')); ?></p>
			<?php if (!empty($result['license']) && \is_array($result['license'])) :
                $license = $result['license'];
                ?>
				<dl>
					<div>
						<dt><?php echo Text::_('COM_APPLICENSES_FIELD_ISSUED_TO'); ?></dt>
						<dd><?php echo $esc((string) ($license['issued_to'] ?? '')) !== '' ? $esc((string) $license['issued_to']) : '—'; ?></dd>
					</div>
					<div>
						<dt><?php echo Text::_('COM_APPLICENSES_FIELD_APP'); ?></dt>
						<dd><?php echo $esc((string) ($license['app_title'] ?? '')) !== '' ? $esc((string) $license['app_title']) : '—'; ?></dd>
					</div>
					<div>
						<dt><?php echo Text::_('COM_APPLICENSES_FIELD_EXPIRES'); ?></dt>
						<dd><?php echo empty($license['expires_at']) ? Text::_('COM_APPLICENSES_PERPETUAL') : $esc((string) $license['expires_at']) . ' UTC'; ?></dd>
					</div>
					<div>
						<dt><?php echo Text::_('COM_APPLICENSES_FIELD_STATUS'); ?></dt>
						<dd><?php echo !empty($license['expired']) ? Text::_('COM_APPLICENSES_STATE_EXPIRED') : $esc((string) ($license['status'] ?? '')); ?></dd>
					</div>
				</dl>
			<?php endif; ?>
			<?php if ($ok && !empty($result['secret'])) : ?>
				<div class="applicenses-secret">
					<p><?php echo Text::_('COM_APPLICENSES_FIELD_SECRET'); ?></p>
					<p class="applicenses-secret-hint"><?php echo Text::_('COM_APPLICENSES_OFFLINE_SECRET_HINT'); ?></p>
					<code><?php echo $esc((string) $result['secret']); ?></code>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<form action="<?php echo $esc((string) Uri::getInstance()); ?>" method="post" class="applicenses-form">
		<input type="hidden" name="mod_applicenses" value="1">
		<div>
			<label for="applicenses-mod-key-<?php echo $moduleId; ?>"><?php echo Text::_('COM_APPLICENSES_FIELD_KEY'); ?></label>
			<input id="applicenses-mod-key-<?php echo $moduleId; ?>" name="key" type="text" required maxlength="64" autocomplete="off" spellcheck="false">
		</div>
		<div>
			<label for="applicenses-mod-serial-<?php echo $moduleId; ?>"><?php echo Text::_('COM_APPLICENSES_FIELD_SERIAL'); ?></label>
			<input id="applicenses-mod-serial-<?php echo $moduleId; ?>" name="serial" type="text" required maxlength="190" autocomplete="off" spellcheck="false">
		</div>
		<div>
			<label for="applicenses-mod-app-<?php echo $moduleId; ?>"><?php echo Text::_('COM_APPLICENSES_FIELD_APP'); ?></label>
			<select id="applicenses-mod-app-<?php echo $moduleId; ?>" name="app" required>
				<option value=""><?php echo Text::_('COM_APPLICENSES_OFFLINE_APP_PICK'); ?></option>
				<?php foreach ($apps as $item) :
                    $itemCode = (string) ($item['code'] ?? '');
                    $title = (string) ($item['title'] ?? '');

                    if ($itemCode === '' || $title === '') {
                        continue;
                    }
                    ?>
					<option value="<?php echo $esc($itemCode); ?>"><?php echo $esc($title); ?></option>
                <?php endforeach; ?>
			</select>
		</div>
		<button type="submit"><?php echo Text::_('COM_APPLICENSES_OFFLINE_SUBMIT'); ?></button>
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
</div>
