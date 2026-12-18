<section class="monitoring-health">
    <h3>$Title.XML</h3>
    <% if $Rows %>
        <table class="table">
            <tbody>
                <% loop $Rows %>
                    <tr class="$row_class.ATT" data-health-group="$group_key.ATT">
                        <th scope="row"><% if $is_detail %><span class="monitoring-health__detail-marker" aria-hidden="true">↳</span> <% end_if %>$title.XML</th>
                        <td class="monitoring-health--$status.ATT"><strong>$label.XML</strong></td>
                        <td>
                            $message.XML
                            <br><small>$checked_at.XML</small>
                            <br><small><strong>$category.XML</strong> | $source.XML | $state_label.XML | <%t Clesson\Silverstripe\DeveloperTools\Services\HealthReportRenderer.SEVERITY 'severity:' %> $severity_label.XML | <%t Clesson\Silverstripe\DeveloperTools\Services\HealthReportRenderer.PRIORITY 'priority:' %> $priority_label.XML</small>
                            <% if $target %><br><small><%t Clesson\Silverstripe\DeveloperTools\Services\HealthReportRenderer.TARGET 'Target:' %> $target.XML</small><% end_if %>
                            <% if $evidence %><br><small><%t Clesson\Silverstripe\DeveloperTools\Services\HealthReportRenderer.EVIDENCE 'Evidence:' %> $evidence.XML</small><% end_if %>
                            <% if $impact %><br><small><%t Clesson\Silverstripe\DeveloperTools\Services\HealthReportRenderer.IMPACT 'Impact:' %> $impact.XML</small><% end_if %>
                            <% if $remediation %><br><small><%t Clesson\Silverstripe\DeveloperTools\Services\HealthReportRenderer.REMEDIATION 'Remediation:' %> $remediation.XML</small><% end_if %>
                            <% if $limitations %><br><small><%t Clesson\Silverstripe\DeveloperTools\Services\HealthReportRenderer.LIMITATIONS 'Limitations:' %> $limitations.XML</small><% end_if %>
                            <% if $reference %><br><small><%t Clesson\Silverstripe\DeveloperTools\Services\HealthReportRenderer.REFERENCE 'Reference:' %> $reference.XML</small><% end_if %>
                        </td>
                    </tr>
                <% end_loop %>
            </tbody>
        </table>
    <% else %>
        <p>$Empty.XML</p>
    <% end_if %>
</section>
