<?php

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Ermakov\Component\Applicenses\Site\View\Activate\HtmlView $this */

$result = \is_array($this->result) ? $this->result : null;
$code = (string) ($result['code'] ?? '');
$ok = !empty($result['ok']);
?>
<div class="applicenses-offline">
	<h1><?php echo Text::_('COM_APPLICENSES_OFFLINE_TITLE'); ?></h1>
	<p class="applicenses-lead"><?php echo Text::_('COM_APPLICENSES_OFFLINE_LEAD'); ?></p>

	<?php if ($result !== null) : ?>
		<div class="applicenses-result <?php echo $ok ? 'is-ok' : 'is-bad'; ?>" role="status">
			<p class="applicenses-result-code"><?php echo $this->escape($code); ?></p>
			<p><?php echo $this->escape((string) ($result['message'] ?? '')); ?></p>
			<?php if (!empty($result['license']) && \is_array($result['license'])) :
                $license = $result['license'];
                ?>
				<dl>
					<div>
						<dt><?php echo Text::_('COM_APPLICENSES_FIELD_ISSUED_TO'); ?></dt>
						<dd><?php echo $this->escape((string) ($license['issued_to'] ?? '')) !== '' ? $this->escape((string) $license['issued_to']) : '—'; ?></dd>
					</div>
					<div>
						<dt><?php echo Text::_('COM_APPLICENSES_FIELD_APP'); ?></dt>
						<dd><?php echo $this->escape((string) ($license['app_title'] ?? '')) !== '' ? $this->escape((string) $license['app_title']) : '—'; ?></dd>
					</div>
					<div>
						<dt><?php echo Text::_('COM_APPLICENSES_FIELD_EXPIRES'); ?></dt>
						<dd><?php echo empty($license['expires_at']) ? Text::_('COM_APPLICENSES_PERPETUAL') : $this->escape((string) $license['expires_at']) . ' UTC'; ?></dd>
					</div>
					<div>
						<dt><?php echo Text::_('COM_APPLICENSES_FIELD_STATUS'); ?></dt>
						<dd><?php echo !empty($license['expired']) ? Text::_('COM_APPLICENSES_STATE_EXPIRED') : $this->escape((string) ($license['status'] ?? '')); ?></dd>
					</div>
				</dl>
			<?php endif; ?>
			<?php if ($ok && !empty($result['secret'])) : ?>
				<div class="applicenses-secret">
					<p><?php echo Text::_('COM_APPLICENSES_FIELD_SECRET'); ?></p>
					<p class="applicenses-secret-hint"><?php echo Text::_('COM_APPLICENSES_OFFLINE_SECRET_HINT'); ?></p>
					<code><?php echo $this->escape((string) $result['secret']); ?></code>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<form action="<?php echo Route::_('index.php?option=com_applicenses&view=activate'); ?>" method="post" class="applicenses-form">
		<input type="hidden" name="task" value="activate.submit">
		<div>
			<label for="applicenses-key"><?php echo Text::_('COM_APPLICENSES_FIELD_KEY'); ?></label>
			<input id="applicenses-key" name="key" type="text" required maxlength="64" autocomplete="off" spellcheck="false">
		</div>
		<div>
			<label for="applicenses-serial"><?php echo Text::_('COM_APPLICENSES_FIELD_SERIAL'); ?></label>
			<input id="applicenses-serial" name="serial" type="text" required maxlength="190" autocomplete="off" spellcheck="false">
		</div>
		<div>
			<label for="applicenses-app"><?php echo Text::_('COM_APPLICENSES_FIELD_APP'); ?></label>
			<select id="applicenses-app" name="app" required>
				<option value=""><?php echo Text::_('COM_APPLICENSES_OFFLINE_APP_PICK'); ?></option>
				<?php foreach ($this->apps as $app) :
                    $code = (string) ($app['code'] ?? '');
                    $title = (string) ($app['title'] ?? '');

                    if ($code === '' || $title === '') {
                        continue;
                    }
                    ?>
					<option value="<?php echo $this->escape($code); ?>"><?php echo $this->escape($title); ?></option>
                <?php endforeach; ?>
			</select>
		</div>
		<button type="submit"><?php echo Text::_('COM_APPLICENSES_OFFLINE_SUBMIT'); ?></button>
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
</div>
