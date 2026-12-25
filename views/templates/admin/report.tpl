{**
 * Social Share Buttons - share report
 *
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2019-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
<div class="panel" id="sp-report">
  <div class="panel-heading"><i class="icon-bar-chart"></i> {l s='Share report' mod='socialpower'}</div>
  {if !$sp_report_on}
    <p>{l s='Counting is switched off. Turn on "Count share button presses" above to see which networks, pages and products get shared.' mod='socialpower'}</p>
  {else}
    <p class="help-block">{l s='Presses of the share buttons. Whether a visitor then really posted something cannot be known. Nothing about the visitor is stored.' mod='socialpower'}</p>
    <div class="row">
      <div class="col-md-4"><strong style="font-size:1.6em">{$sp_report.today|intval}</strong><br>{l s='Today' mod='socialpower'}</div>
      <div class="col-md-4"><strong style="font-size:1.6em">{$sp_report.d7|intval}</strong><br>{l s='Last 7 days' mod='socialpower'}</div>
      <div class="col-md-4"><strong style="font-size:1.6em">{$sp_report.d30|intval}</strong><br>{l s='Last 30 days' mod='socialpower'}</div>
    </div>
    {if $sp_report.d30 > 0}
      <h4 style="margin-top:18px">{l s='Last 14 days' mod='socialpower'}</h4>
      <div style="display:flex;align-items:flex-end;gap:4px;height:90px;max-width:560px">
        {foreach from=$sp_report.days key=day item=count}
          <div title="{$day|escape:'html':'UTF-8'}: {$count|intval}" style="flex:1;background:#25b9d7;min-height:2px;height:{if $sp_report.max > 0}{math equation='max(2, round(c * 100 / m))' c=$count m=$sp_report.max}{else}2{/if}%"></div>
        {/foreach}
      </div>
      <div class="row" style="margin-top:18px">
        <div class="col-md-4">
          <h4>{l s='By network' mod='socialpower'}</h4>
          <table class="table"><tbody>
            {foreach from=$sp_report_networks item=row}<tr><td>{$row.label|escape:'html':'UTF-8'}</td><td class="text-right">{$row.count|intval}</td></tr>{/foreach}
          </tbody></table>
        </div>
        <div class="col-md-4">
          <h4>{l s='By page type' mod='socialpower'}</h4>
          <table class="table"><tbody>
            {foreach from=$sp_report_pages item=row}<tr><td>{$row.label|escape:'html':'UTF-8'}</td><td class="text-right">{$row.count|intval}</td></tr>{/foreach}
          </tbody></table>
        </div>
        <div class="col-md-4">
          <h4>{l s='Most shared products' mod='socialpower'}</h4>
          {if $sp_report_products}
            <table class="table"><tbody>
              {foreach from=$sp_report_products item=row}<tr><td>{$row.label|escape:'html':'UTF-8'}</td><td class="text-right">{$row.count|intval}</td></tr>{/foreach}
            </tbody></table>
          {else}
            <p>{l s='No product was shared in the last 30 days.' mod='socialpower'}</p>
          {/if}
        </div>
      </div>
    {else}
      <p style="margin-top:12px">{l s='No share button was pressed in the last 30 days.' mod='socialpower'}</p>
    {/if}
  {/if}
  {if $sp_coupon_on}
    <p style="margin-top:12px">{l s='Thank-you vouchers given so far:' mod='socialpower'} <strong>{$sp_coupon_given|intval}</strong></p>
  {/if}
</div>
