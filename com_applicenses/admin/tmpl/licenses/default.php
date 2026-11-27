<?php

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Ermakov\Component\Applicenses\Administrator\View\Licenses\HtmlView $this */

$now = \Joomla\CMS\Factory::getDate()->toSql();
?>
<form action="<?php echo Route::_('index.php?option=com_applicenses&view=licenses'); ?>" method="post" name="adminForm" id="adminForm">
	<div class="row mb-3">
		<div class="col-md-6">
			<div class="input-group">
				<input
					type="text"
					name="filter_search"
					id="filter_search"
					class="form-control"
					value="<?php echo $this->escape($this->state->get('filter.search')); ?>"
					placeholder="<?php echo $this->escape(Text::_('COM_APPLICENSES_SEARCH_PLACEHOLDER')); ?>"
				>
				<button class="btn btn-primary" type="submit"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></button>
				<a class="btn btn-secondary" href="<?php echo Route::_('index.php?option=com_applicenses&view=licenses&filter_search=&filter_status=&filter_app='); ?>"><?php echo Text::_('JSEARCH_FILTER_CLEAR'); ?></a>
			</div>
		</div>
		<div class="col-md-3">
			<select name="filter_status" class="form-select" onchange="this.form.submit()">
				<option value=""><?php echo Text::_('COM_APPLICENSES_FILTER_STATUS'); ?></option>
				<?php
                $current = (string) $this->state->get('filter.status');
                $options = [
                    'active' => 'COM_APPLICENSES_FILTER_ACTIVE',
                    'expired' => 'COM_APPLICENSES_FILTER_EXPIRED',
                    'revoked' => 'COM_APPLICENSES_FILTER_REVOKED',
                    'bound' => 'COM_APPLICENSES_FILTER_BOUND',
                    'unbound' => 'COM_APPLICENSES_FILTER_UNBOUND',
                ];
                foreach ($options as $value => $label) :
                    ?>
					<option value="<?php echo $value; ?>"<?php echo $current === $value ? ' selected' : ''; ?>><?php echo Text::_($label); ?></option>
                <?php endforeach; ?>
			</select>
		</div>
		<div class="col-md-3">
			<select name="filter_app" class="form-select" onchange="this.form.submit()">
				<option value=""><?php echo Text::_('COM_APPLICENSES_FILTER_APP'); ?></option>
				<?php
                $currentApp = (string) $this->state->get('filter.app');
                foreach ($this->apps as $app) :
                    $code = (string) ($app['code'] ?? '');
                    ?>
					<option value="<?php echo $this->escape($code); ?>"<?php echo $currentApp === $code ? ' selected' : ''; ?>><?php echo $this->escape((string) ($app['title'] ?? '') . ' — ' . $code); ?></option>
                <?php endforeach; ?>
			</select>
		</div>
	</div>

	<table class="table" id="licenseList">
		<caption class="visually-hidden"><?php echo Text::_('COM_APPLICENSES_LICENSES'); ?></caption>
		<thead>
			<tr>
				<td class="w-1 text-center"><input type="checkbox" name="checkall-toggle" value="" class="form-check-input" onclick="Joomla.checkAll(this)"></td>
				<th><?php echo Text::_('COM_APPLICENSES_FIELD_KEY'); ?></th>
				<th><?php echo Text::_('COM_APPLICENSES_FIELD_ISSUED_TO'); ?></th>
				<th><?php echo Text::_('COM_APPLICENSES_FIELD_APP'); ?></th>
				<th><?php echo Text::_('COM_APPLICENSES_FIELD_STATUS'); ?></th>
				<th><?php echo Text::_('COM_APPLICENSES_FIELD_EXPIRES'); ?></th>
				<th><?php echo Text::_('COM_APPLICENSES_FIELD_SERIAL'); ?></th>
				<th class="text-end"><?php echo Text::_('COM_APPLICENSES_FIELD_CHECKS'); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ($this->items === []) : ?>
			<tr>
				<td colspan="8"><?php echo Text::_('COM_APPLICENSES_EMPTY'); ?></td>
			</tr>
		<?php endif; ?>
		<?php foreach ($this->items as $i => $item) :
            $expired = (string) $item->status === 'active' && !empty($item->expires_at) && (string) $item->expires_at < $now;
            $badge = 'applicenses-badge is-idle';
            $label = 'COM_APPLICENSES_STATE_UNBOUND';

            if ((string) $item->status === 'revoked') {
                $badge = 'applicenses-badge is-revoked';
                $label = 'COM_APPLICENSES_STATUS_REVOKED';
            } elseif ($expired) {
                $badge = 'applicenses-badge is-expired';
                $label = 'COM_APPLICENSES_STATE_EXPIRED';
            } elseif (!empty($item->serial)) {
                $badge = 'applicenses-badge is-bound';
                $label = 'COM_APPLICENSES_STATE_BOUND';
            }
            ?>
			<tr>
				<td class="text-center"><input type="checkbox" id="cb<?php echo (int) $i; ?>" name="cid[]" value="<?php echo (int) $item->id; ?>" class="form-check-input"></td>
				<td>
					<a href="<?php echo Route::_('index.php?option=com_applicenses&task=license.edit&id=' . (int) $item->id); ?>">
						<code class="applicenses-key"><?php echo $this->escape($item->license_key); ?></code>
					</a>
				</td>
				<td><?php echo $this->escape((string) ($item->issued_to ?? '')) ?: '—'; ?></td>
				<td>
					<?php if (!empty($item->app_code)) : ?>
						<?php echo $this->escape((string) ($item->app_title ?? '')); ?>
						<div><code class="applicenses-key"><?php echo $this->escape((string) $item->app_code); ?></code></div>
					<?php else : ?>
						—
					<?php endif; ?>
				</td>
				<td><span class="<?php echo $badge; ?>"><?php echo Text::_($label); ?></span></td>
				<td><?php echo empty($item->expires_at) ? Text::_('COM_APPLICENSES_PERPETUAL') : HTMLHelper::_('date', $item->expires_at, 'DATE_FORMAT_LC4'); ?></td>
				<td><?php echo empty($item->serial) ? '—' : $this->escape($item->serial); ?></td>
				<td class="text-end"><?php echo (int) $item->activation_count; ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<?php echo $this->pagination->getListFooter(); ?>
	<input type="hidden" name="task" value="">
	<input type="hidden" name="boxchecked" value="0">
	<?php echo HTMLHelper::_('form.token'); ?>
</form>

