<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Group;

use HiTechCloud\Reseller\Action;
use HiTechCloud\Reseller\ActionResult;
use HiTechCloud\Reseller\ApiClient;
use HiTechCloud\Reseller\ServiceGroup;
use HiTechCloud\Reseller\ServiceMethods;

/**
 * V-Hosting, Email Relay, HiTechMail / vMail / Email Server (mail filtering on the PMG platform).
 * Control-panel logins are not exposed by the User API, so there is no single sign-on: the
 * service page shows the panel URL and username the upstream service record carries.
 */
final class HostingEmailGroup extends ServiceGroup
{
    public function slug(): string
    {
        return 'hostingemail';
    }

    public function title(): array
    {
        return self::t('Hosting & Email', 'Hosting & Email');
    }

    public function categoryKeywords(): array
    {
        return ['hosting', 'email', 'mail', 'relay'];
    }

    public function actions(): array
    {
        return [
            new Action('mail_domain_add', self::t('Thêm tên miền lọc thư', 'Add filtered mail domain'), [['POST /service/@id/htcpmg/domains']],
                static function (ApiClient $api, int $id, array $in): ActionResult {
                    $domain = strtolower(trim((string) $in['domain']));
                    if (!preg_match('/^(?=.{3,253}$)([a-z0-9-]+\.)+[a-z]{2,}$/', $domain)) {
                        return ActionResult::fail('invalid domain');
                    }
                    $api->post('/service/' . $id . '/htcpmg/domains', ['domain' => $domain]);

                    return ActionResult::ok('domain added');
                }, true, false, [Action::input('domain', self::t('Tên miền', 'Domain'))]),
            new Action('mail_transport', self::t('Đặt máy chủ thư đích', 'Set destination mail server'), [['POST /service/@id/htcpmg/transport']],
                static function (ApiClient $api, int $id, array $in): ActionResult {
                    $body = ['domain' => (string) $in['domain'], 'host' => (string) $in['host']];
                    if (!empty($in['port'])) {
                        $body['port'] = (int) $in['port'];
                    }
                    $api->post('/service/' . $id . '/htcpmg/transport', $body);

                    return ActionResult::ok('transport saved');
                }, true, false, [
                    Action::input('domain', self::t('Tên miền', 'Domain')),
                    Action::input('host', self::t('Máy chủ thư đích', 'Destination host')),
                    Action::input('port', self::t('Cổng (mặc định 25)', 'Port (default 25)'), 'text', false),
                ]),
            new Action('reset', self::t('Đặt lại tài khoản hosting', 'Reset hosting account'), [['POST /service/@id/reset']],
                self::simple('POST', '/service/@id/reset', [], 'reset requested'), false, true),
        ];
    }

    public function overview(ApiClient $api, int $serviceId, ServiceMethods $methods): array
    {
        $data = parent::overview($api, $serviceId, $methods);
        foreach (['mail_config' => '/service/@id/htcpmg/config', 'mail_stats' => '/service/@id/htcpmg/stats', 'status' => '/service/@id/status', 'bandwidth' => '/service/@id/bandwidth'] as $key => $route) {
            if ($methods->has('GET', $route)) {
                $data[$key] = $api->get(str_replace('@id', (string) $serviceId, $route));
            }
        }

        return $data;
    }
}
