<?php declare(strict_types=1);

namespace Yireo\GraphQlRateLimiting\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * Config constructor.
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig
    ) {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * @return bool
     */
    public function enabled(): bool
    {
        return (bool)$this->scopeConfig->getValue(
            'graphql_rate_limiting/settings/enabled',
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * @return bool
     */
    public function limitMutations(): bool
    {
        return (bool)$this->scopeConfig->getValue(
            'graphql_rate_limiting/settings/limit_mutations',
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * @return bool
     */
    public function limitQueries(): bool
    {
        return (bool)$this->scopeConfig->getValue(
            'graphql_rate_limiting/settings/limit_queries',
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * @return int
     */
    public function getMaxMutations(): int
    {
        return (int)$this->scopeConfig->getValue(
            'graphql_rate_limiting/settings/max_mutations',
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * @return int
     */
    public function getMaxQueries(): int
    {
        return (int)$this->scopeConfig->getValue(
            'graphql_rate_limiting/settings/max_queries',
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * @return int
     */
    public function getTimeFrameInSeconds(): int
    {
        return (int)$this->scopeConfig->getValue(
            'graphql_rate_limiting/settings/timeframe',
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * @return bool
     */
    public function identifyByUserAgent(): bool
    {
        return (bool)$this->scopeConfig->getValue(
            'graphql_rate_limiting/settings/identify_by_user_agent',
            ScopeInterface::SCOPE_STORE
        );
    }
}
