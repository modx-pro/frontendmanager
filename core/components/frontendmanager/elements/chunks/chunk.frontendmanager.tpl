{set $managerUrl = $_modx->config.manager_url}
<div id="frontendManager" class="fm-panel">
	<a href="{$managerUrl}" target="_blank" rel="noopener noreferrer" class="fm-mode" aria-label="{'frontendmanager_manager_title' | lexicon}"><img src="{$managerUrl}templates/default/images/modx-icon-color.svg" alt=""></a>
	<div class="fm-row">
		{foreach $items as $item}
		<a href="{$item.url|escape}" data-action="{$item.action}" aria-label="{$item.label | lexicon}"><span class="fm-icon-{$item.icon}"></span> <span class="fm-link-text">{$item.label | lexicon}</span></a>
		{/foreach}
	</div>
</div>
