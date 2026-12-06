<?php

declare(strict_types=1);

namespace App\Services\Scanner;

use App\Models\Asset;
use App\Services\Scanner\Rules\AssetContext;
use App\Services\Scanner\Rules\ClearFtpRule;
use App\Services\Scanner\Rules\DatabaseExposureRule;
use App\Services\Scanner\Rules\EndOfLifeOsRule;
use App\Services\Scanner\Rules\ExcessivePortsRule;
use App\Services\Scanner\Rules\ExpiredTlsCertificateRule;
use App\Services\Scanner\Rules\ExpiringTlsCertificateRule;
use App\Services\Scanner\Rules\HttpManagementRule;
use App\Services\Scanner\Rules\LegacyServiceRule;
use App\Services\Scanner\Rules\LegacySshRule;
use App\Services\Scanner\Rules\MissingClickjackingProtectionRule;
use App\Services\Scanner\Rules\MissingCspRule;
use App\Services\Scanner\Rules\MissingFirmwareRule;
use App\Services\Scanner\Rules\MissingHstsRule;
use App\Services\Scanner\Rules\MissingHttpsRedirectRule;
use App\Services\Scanner\Rules\MissingNosniffRule;
use App\Services\Scanner\Rules\RdpExposureRule;
use App\Services\Scanner\Rules\RuleInterface;
use App\Services\Scanner\Rules\SelfSignedTlsCertificateRule;
use App\Services\Scanner\Rules\SmbExposureRule;
use App\Services\Scanner\Rules\TelnetRule;
use App\Services\Scanner\Rules\TlsHostnameMismatchRule;
use App\Services\Scanner\Rules\VersionDisclosureRule;
use App\Services\Scanner\Rules\VncExposureRule;

final class RuleEngine
{
    /** @var list<RuleInterface> */
    private array $rules;

    public function __construct()
    {
        $this->rules = [
            new TelnetRule, new ClearFtpRule, new SmbExposureRule, new RdpExposureRule,
            new VncExposureRule, new DatabaseExposureRule, new LegacyServiceRule,
            new HttpManagementRule, new LegacySshRule, new ExcessivePortsRule,
            new ExpiredTlsCertificateRule, new ExpiringTlsCertificateRule, new SelfSignedTlsCertificateRule,
            new TlsHostnameMismatchRule, new MissingHstsRule, new MissingCspRule,
            new MissingClickjackingProtectionRule, new MissingNosniffRule, new VersionDisclosureRule,
            new MissingHttpsRedirectRule, new EndOfLifeOsRule, new MissingFirmwareRule,
        ];
    }

    /** @param list<array{port:int,protocol:string,state:string,banner:?string}> $services
     *  @param array<string,mixed> $metadata
     *  @return list<array{rule_id:string,title:string,severity:string,recommendation:string,port:?int,evidence:string,id:string}> */
    public function evaluate(Asset $asset, array $services, array $metadata = []): array
    {
        $context = new AssetContext($asset, $services, $metadata);
        $findings = [];
        foreach ($this->rules as $rule) {
            array_push($findings, ...$rule->evaluate($context));
        }

        return $findings;
    }
}
