<?php

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Ermakov\Component\Applicenses\Administrator\View\App\HtmlView $this */

$id = (int) ($this->item->id ?? 0);
?>
<form action="<?php echo Route::_('index.php?option=com_applicenses&layout=edit&id=' . $id); ?>" method="post" name="adminForm" id="adminForm" class="form-validate">
	<div class="row">
		<div class="col-lg-7">
			<div class="card">
				<div class="card-body">
					<p><?php echo Text::_('COM_APPLICENSES_APP_HINT'); ?></p>
					<?php echo $this->form->renderField('title'); ?>
					<?php echo $this->form->renderField('code'); ?>
					<?php echo $this->form->renderField('note'); ?>
				</div>
			</div>
		</div>
	</div>
	<input type="hidden" name="task" value="">
	<?php echo $this->form->renderField('id'); ?>
	<?php echo HTMLHelper::_('form.token'); ?>
</form>
