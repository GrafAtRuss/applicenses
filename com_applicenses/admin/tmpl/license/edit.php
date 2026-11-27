<?php

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Ermakov\Component\Applicenses\Administrator\View\License\HtmlView $this */

$id = (int) ($this->item->id ?? 0);
?>
<form action="<?php echo Route::_('index.php?option=com_applicenses&layout=edit&id=' . $id); ?>" method="post" name="adminForm" id="adminForm" class="form-validate">
	<div class="row">
		<div class="col-lg-7">
			<div class="card mb-3">
				<div class="card-body">
					<?php if ($id > 0) : ?>
						<p class="applicenses-label"><?php echo Text::_('COM_APPLICENSES_FIELD_KEY'); ?></p>
						<p><code class="applicenses-key applicenses-key-lg"><?php echo $this->escape($this->item->license_key); ?></code></p>
						<p class="applicenses-label"><?php echo Text::_('COM_APPLICENSES_FIELD_SERIAL'); ?></p>
						<p><?php echo empty($this->item->serial) ? Text::_('COM_APPLICENSES_SERIAL_EMPTY') : $this->escape($this->item->serial); ?></p>
						<?php if (!empty($this->item->activated_at)) : ?>
							<p class="text-muted"><?php echo Text::sprintf('COM_APPLICENSES_ACTIVATED_AT', HTMLHelper::_('date', $this->item->activated_at, 'DATE_FORMAT_LC2')); ?></p>
						<?php endif; ?>
					<?php else : ?>
						<p><?php echo Text::_('COM_APPLICENSES_NEW_HINT'); ?></p>
					<?php endif; ?>
					<?php echo $this->form->renderField('issued_to'); ?>
					<?php echo $this->form->renderField('app_id'); ?>
					<?php echo $this->form->renderField('note'); ?>
					<?php echo $this->form->renderField('expires_at'); ?>
					<?php echo $this->form->renderField('status'); ?>
					<?php if ($id > 0) : ?>
						<?php echo $this->form->renderField('clear_serial'); ?>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<div class="col-lg-5">
			<div class="card">
				<div class="card-body">
					<h2 class="h5"><?php echo Text::_('COM_APPLICENSES_LOG'); ?></h2>
					<?php if ($this->log === []) : ?>
						<p class="text-muted mb-0"><?php echo Text::_('COM_APPLICENSES_LOG_EMPTY'); ?></p>
					<?php else : ?>
						<ul class="list-unstyled mb-0 applicenses-log">
							<?php foreach ($this->log as $entry) : ?>
								<li>
									<strong><?php echo $this->escape($entry['code']); ?></strong>
									<span class="text-muted"><?php echo HTMLHelper::_('date', $entry['created'], 'DATE_FORMAT_LC2'); ?></span>
									<?php if ($entry['message'] !== '') : ?>
										<div><?php echo $this->escape($entry['message']); ?></div>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
	<input type="hidden" name="task" value="">
	<?php echo $this->form->renderField('id'); ?>
	<?php echo HTMLHelper::_('form.token'); ?>
</form>
