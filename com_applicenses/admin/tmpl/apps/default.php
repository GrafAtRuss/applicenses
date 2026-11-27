<?php

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Ermakov\Component\Applicenses\Administrator\View\Apps\HtmlView $this */
?>
<form action="<?php echo Route::_('index.php?option=com_applicenses&view=apps'); ?>" method="post" name="adminForm" id="adminForm">
	<div class="row mb-3">
		<div class="col-md-6">
			<div class="input-group">
				<input
					type="text"
					name="filter_search"
					id="filter_search"
					class="form-control"
					value="<?php echo $this->escape($this->state->get('filter.search')); ?>"
					placeholder="<?php echo $this->escape(Text::_('COM_APPLICENSES_APPS_SEARCH')); ?>"
				>
				<button class="btn btn-primary" type="submit"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></button>
				<a class="btn btn-secondary" href="<?php echo Route::_('index.php?option=com_applicenses&view=apps&filter_search='); ?>"><?php echo Text::_('JSEARCH_FILTER_CLEAR'); ?></a>
			</div>
		</div>
	</div>

	<table class="table" id="appList">
		<caption class="visually-hidden"><?php echo Text::_('COM_APPLICENSES_APPS'); ?></caption>
		<thead>
			<tr>
				<td class="w-1 text-center"><input type="checkbox" name="checkall-toggle" value="" class="form-check-input" onclick="Joomla.checkAll(this)"></td>
				<th><?php echo Text::_('COM_APPLICENSES_FIELD_APP_TITLE'); ?></th>
				<th><?php echo Text::_('COM_APPLICENSES_FIELD_APP_CODE'); ?></th>
				<th><?php echo Text::_('COM_APPLICENSES_FIELD_NOTE'); ?></th>
				<th class="text-end"><?php echo Text::_('COM_APPLICENSES_FIELD_KEY_COUNT'); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ($this->items === []) : ?>
			<tr>
				<td colspan="5"><?php echo Text::_('COM_APPLICENSES_APPS_EMPTY'); ?></td>
			</tr>
		<?php endif; ?>
		<?php foreach ($this->items as $i => $item) : ?>
			<tr>
				<td class="text-center"><input type="checkbox" id="cb<?php echo (int) $i; ?>" name="cid[]" value="<?php echo (int) $item->id; ?>" class="form-check-input"></td>
				<td>
					<a href="<?php echo Route::_('index.php?option=com_applicenses&task=app.edit&id=' . (int) $item->id); ?>">
						<?php echo $this->escape($item->title); ?>
					</a>
				</td>
				<td><code class="applicenses-key"><?php echo $this->escape($item->code); ?></code></td>
				<td><?php echo $this->escape($item->note); ?></td>
				<td class="text-end"><?php echo (int) ($item->key_count ?? 0); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<?php echo $this->pagination->getListFooter(); ?>
	<input type="hidden" name="task" value="">
	<input type="hidden" name="boxchecked" value="0">
	<?php echo HTMLHelper::_('form.token'); ?>
</form>
